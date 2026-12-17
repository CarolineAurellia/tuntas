<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdatePhotoRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Profil warga (PRD halaman 14): identitas, gelar, ringkasan laporan, ubah profil dan password.
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('warga.profil', [
            'user' => $user,
            'maskedNik' => $user->maskedNik(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update(['username' => $request->validated('username')]);

        return redirect()->route('warga.profil')->with('status', 'Username disimpan.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return redirect()->route('warga.profil')->with('status', 'Password diganti. Pakai password baru saat masuk berikutnya.');
    }

    public function updatePhoto(UpdatePhotoRequest $request): RedirectResponse
    {
        $user = $request->user();
        $name = $user->id.'-'.Str::random(10).'.'.UpdatePhotoRequest::ALLOWED_TYPES[$request->imageMime()];

        // Dipindah langsung (bukan lewat Storage) supaya tetap jalan tanpa ekstensi PHP fileinfo
        $request->file('photo')->move(self::photoDirectory(), $name);

        $this->deletePhotoFile($user);
        $user->update(['avatar' => 'avatars/'.$name]);

        return redirect()->route('warga.profil')->with('status', 'Foto profil diganti.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $this->deletePhotoFile($request->user());
        $request->user()->update(['avatar' => null]);

        return redirect()->route('warga.profil')->with('status', 'Foto profil dihapus.');
    }

    /**
     * Foto profil disimpan di folder privat dan hanya dikirim ke pemiliknya.
     * Content-Type diisi sendiri supaya tidak perlu menebak jenis file.
     */
    public function photo(Request $request): BinaryFileResponse
    {
        $path = self::photoPath($request->user()->avatar);
        abort_unless($path && is_file($path), 404);

        $mime = array_search(pathinfo($path, PATHINFO_EXTENSION), UpdatePhotoRequest::ALLOWED_TYPES, true) ?: 'image/jpeg';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    /**
     * Hapus akun warga. Data diri dihapus permanen dan akun tidak bisa dipakai masuk lagi.
     *
     * Baris akun tetap ada sebagai "Akun dihapus" (tanpa data pribadi) supaya laporan yang sudah
     * diverifikasi tetap bisa dituntaskan petugas dan jumlah dukungan di laporan lain tidak berubah.
     * Laporan yang belum dicek petugas, pengajuan relawan (foto KTP), dan foto profil ikut dihapus.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isDemoAccount()) {
            return back()->withErrors(['password' => 'Akun demo untuk juri tidak bisa dihapus.'], 'deleteAccount');
        }

        $request->validateWithBag('deleteAccount', [
            'password' => ['required', 'current_password'],
            'confirm' => ['required', 'in:HAPUS'],
        ], [
            'password.required' => 'Masukkan password untuk menghapus akun.',
            'password.current_password' => 'Password salah.',
            'confirm.required' => 'Ketik HAPUS untuk konfirmasi.',
            'confirm.in' => 'Ketik HAPUS dengan huruf besar.',
        ]);

        DB::transaction(function () use ($user): void {
            // Laporan yang belum dicek petugas: dihapus beserta fotonya, seperti hapus laporan biasa
            $user->reports()->where('status', 'menunggu')->get()->each(function (Report $report): void {
                foreach (['photo_path', 'context_photo_path'] as $column) {
                    $path = ReportController::photoPath($report->{$column});
                    if ($path && is_file($path)) {
                        @unlink($path);
                    }
                }
                $report->delete();
            });

            $user->rewardClaims()->whereIn('status', ['disiapkan', 'siap_diambil'])->update(['status' => 'dibatalkan']);

            $user->volunteerApplications()->get()->each(function ($application): void {
                $application->deletePhotos();
                $application->delete();
            });

            $this->deletePhotoFile($user);

            $user->forceFill([
                'name' => 'Akun dihapus',
                'username' => null,
                'email' => 'dihapus-'.$user->id.'-'.Str::lower(Str::random(8)).'@akun-dihapus.invalid',
                'email_verified_at' => null,
                'password' => Str::random(64),
                'remember_token' => null,
                'role' => 'dihapus',
                'nik_encrypted' => null,
                'nik_hash' => null,
                'birth_date' => null,
                'gender' => null,
                'avatar' => null,
                'points' => 0,
                'lifetime_points' => 0,
                'is_volunteer' => false,
                'show_public_profile' => false,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Akun Anda sudah dihapus. Terima kasih sudah ikut menjaga kebersihan Semarang.');
    }

    /** Folder foto profil, di luar folder public. */
    public static function photoDirectory(): string
    {
        return storage_path('app/private/avatars');
    }

    /** Lokasi file foto dari nilai kolom avatar ("avatars/nama-file"). */
    public static function photoPath(?string $avatar): ?string
    {
        return $avatar ? self::photoDirectory().'/'.basename($avatar) : null;
    }

    private function deletePhotoFile(User $user): void
    {
        $path = self::photoPath($user->avatar);
        if ($path && is_file($path)) {
            unlink($path);
        }
    }
}

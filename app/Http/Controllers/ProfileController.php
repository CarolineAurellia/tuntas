<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdatePhotoRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

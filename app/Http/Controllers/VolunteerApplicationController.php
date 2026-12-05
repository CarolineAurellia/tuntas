<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVolunteerApplicationRequest;
use App\Http\Requests\UpdatePhotoRequest;
use App\Models\Report;
use App\Models\VolunteerApplication;
use App\Rules\RealImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Warga mendaftar menjadi relawan: lihat syarat, isi formulir (KTP + swafoto), pantau status pengajuan.
 */
class VolunteerApplicationController extends Controller
{
    /**
     * Halaman Jadi relawan: syarat pelapor aktif, tombol daftar (terkunci jika belum memenuhi), dan status pengajuan.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('warga.relawan', [
            'eligibility' => $user->volunteerEligibility(),
            'application' => $user->latestVolunteerApplication(),
            'isVolunteer' => $user->isVolunteer(),
        ]);
    }

    /**
     * Formulir pendaftaran. Hanya untuk pelapor aktif yang belum relawan dan tidak punya pengajuan menunggu.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $application = $user->latestVolunteerApplication();

        if ($user->isVolunteer() || $application?->status === 'menunggu' || ! $user->volunteerEligibility()['eligible']) {
            return redirect()->route('warga.relawan');
        }

        return view('warga.relawan-daftar', [
            'districts' => Report::DISTRICTS,
            'lastDistrict' => $user->reports()->latest()->value('district'),
            'maskedNik' => $user->maskedNik(),
        ]);
    }

    public function store(StoreVolunteerApplicationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $prefix = $user->id.'-'.Str::lower(Str::random(10));

        $user->volunteerApplications()->create([
            'district' => $request->validated('district'),
            'motivation' => $request->validated('motivation'),
            'ktp_photo_path' => $this->storePhoto($request->file('ktp_photo'), $prefix.'-ktp'),
            'selfie_photo_path' => $this->storePhoto($request->file('selfie_photo'), $prefix.'-swafoto'),
        ]);

        return redirect()->route('warga.relawan')->with('status', 'Pengajuan terkirim. Petugas akan memeriksa KTP dan swafoto Anda.');
    }

    /**
     * Warga membatalkan pengajuan yang masih menunggu. Foto KTP dan swafoto ikut dihapus.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $application = $request->user()->volunteerApplications()->where('status', 'menunggu')->first();

        if (! $application) {
            return redirect()->route('warga.relawan')->with('error', 'Tidak ada pengajuan yang bisa dibatalkan.');
        }

        $application->deletePhotos();
        $application->delete();

        return redirect()->route('warga.relawan')->with('status', 'Pengajuan dibatalkan. Foto KTP dan swafoto Anda sudah dihapus.');
    }

    /**
     * Disimpan di folder privat, dipindah langsung (tanpa Storage) karena ekstensi PHP fileinfo diblokir.
     */
    private function storePhoto(UploadedFile $file, string $name): string
    {
        $extension = UpdatePhotoRequest::ALLOWED_TYPES[RealImage::mimeOf($file) ?? ''] ?? 'jpg';
        $file->move(VolunteerApplication::photoDirectory(), $name.'.'.$extension);

        return 'volunteers/'.$name.'.'.$extension;
    }
}

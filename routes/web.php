<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PetugasReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportAnalysisController;
use Illuminate\Support\Facades\Route;

// Halaman Selamat Datang / Beranda Pengunjung
Route::get('/', function () {
    return view('welcome');
});

// Peta laporan: warga yang login mendapat versi warga (filter "Laporan saya" + Dukung),
// selain itu peta publik (tanpa laporan Menunggu dicek dan Ditolak).
Route::get('/peta', function () {
    $user = auth()->user();
    $isResident = $user && $user->role !== 'petugas' && $user->email_verified_at !== null;

    return view($isResident ? 'warga.peta' : 'peta');
})->name('peta');

// Peringkat pelapor: publik (PRD halaman 5). Warga yang login melihat posisinya disorot.
Route::get('/peringkat', function () {
    $user = auth()->user();
    $isResident = $user && $user->role !== 'petugas' && $user->email_verified_at !== null;

    return view('peringkat', ['isResident' => $isResident]);
})->name('peringkat');

// Statistik publik (PRD halaman 4 & bagian 16)
Route::get('/statistik', function () {
    $user = auth()->user();
    $isResident = $user && $user->role !== 'petugas' && $user->email_verified_at !== null;

    return view('statistik', ['isResident' => $isResident]);
})->name('statistik');

// Halaman Styleguide Desain Tuntas (acuan design system)
Route::get('/styleguide', function () {
    return view('styleguide');
});

// Autentikasi (Masuk & Keluar)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Registrasi warga + verifikasi email dengan kode OTP
Route::get('/register', [RegistrationController::class, 'create'])->name('register');
Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
Route::get('/register/verifikasi', [RegistrationController::class, 'showOtp'])->name('register.otp');
Route::post('/register/verifikasi', [RegistrationController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('register.otp.verify');
Route::post('/register/verifikasi/kirim-ulang', [RegistrationController::class, 'resendOtp'])->middleware('throttle:5,1')->name('register.otp.resend');

// Rute Khusus Warga (Hanya untuk pengguna yang login dengan peran 'warga')
Route::middleware(['auth', 'role:warga'])->group(function () {
    Route::get('/beranda', function () {
        return view('warga.beranda');
    })->name('warga.beranda');

    // Tampilan dulu, penyimpanan laporan dibuat menyusul
    Route::get('/lapor', function () {
        return view('warga.lapor');
    })->name('warga.lapor');

    // Saran kategori dari foto (Gemini). Dibatasi supaya kuota gratis tidak cepat habis.
    Route::post('/lapor/analisis', ReportAnalysisController::class)->middleware('throttle:15,1')->name('warga.lapor.analyze');

    Route::get('/poin', function () {
        return view('warga.poin');
    })->name('warga.poin');

    Route::get('/laporanku', function () {
        return view('warga.laporanku');
    })->name('warga.laporanku');

    Route::get('/laporan/{code}', function (string $code) {
        return view('warga.laporan-detail', ['code' => $code]);
    })->name('warga.laporan.show');

    Route::get('/profil', [ProfileController::class, 'show'])->name('warga.profil');
    Route::put('/profil', [ProfileController::class, 'update'])->name('warga.profil.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('warga.profil.password');
    Route::get('/profil/foto', [ProfileController::class, 'photo'])->name('warga.profil.photo');
    Route::post('/profil/foto', [ProfileController::class, 'updatePhoto'])->middleware('throttle:10,1')->name('warga.profil.photo.update');
    Route::delete('/profil/foto', [ProfileController::class, 'destroyPhoto'])->name('warga.profil.photo.destroy');
});

// Rute Khusus Petugas (Hanya untuk pengguna yang login dengan peran 'petugas')
Route::middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/petugas', function () {
        return redirect()->route('petugas.ringkasan');
    });

    Route::get('/petugas/ringkasan', [PetugasReportController::class, 'dashboard'])->name('petugas.ringkasan');
    Route::get('/petugas/laporan', [PetugasReportController::class, 'index'])->name('petugas.laporan');
    Route::post('/petugas/laporan/reset', [PetugasReportController::class, 'reset'])->name('petugas.laporan.reset');
    Route::get('/petugas/laporan/{code}', [PetugasReportController::class, 'show'])->name('petugas.laporan.show');
    Route::get('/petugas/laporan/{code}/bukti', [PetugasReportController::class, 'proofPhoto'])->name('petugas.laporan.proof');
    Route::post('/petugas/laporan/{code}/status', [PetugasReportController::class, 'update'])->name('petugas.laporan.update');

    Route::get('/petugas/akun', function () {
        return view('petugas.akun');
    })->name('petugas.akun');
});

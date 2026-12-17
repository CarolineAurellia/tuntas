<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PetugasReportController;
use App\Http\Controllers\PetugasRewardController;
use App\Http\Controllers\PetugasVolunteerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportAnalysisController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\VolunteerApplicationController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

// Halaman Selamat Datang / Beranda Pengunjung
Route::get('/', [ResidentController::class, 'home']);

// Peta laporan: warga yang login mendapat versi warga (filter "Laporan saya" + Dukung),
// selain itu peta publik (tanpa laporan Menunggu dicek dan Ditolak).
Route::get('/peta', [ResidentController::class, 'map'])->name('peta');

// Peringkat pelapor: publik (PRD halaman 5). Warga yang login melihat posisinya disorot.
Route::get('/peringkat', [ResidentController::class, 'peringkat'])->name('peringkat');

// Statistik publik (PRD halaman 4 & bagian 16)
Route::get('/statistik', [ResidentController::class, 'statistik'])->name('statistik');

// Halaman Styleguide Desain Tuntas (acuan design system)
Route::get('/styleguide', function () {
    return view('styleguide');
});

// Autentikasi (Masuk & Keluar)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Lupa password: kode OTP ke email, lalu buat password baru
Route::get('/lupa-password', [PasswordResetController::class, 'create'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
Route::get('/lupa-password/kode', [PasswordResetController::class, 'edit'])->name('password.code');
Route::post('/lupa-password/kode', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
Route::post('/lupa-password/kirim-ulang', [PasswordResetController::class, 'resend'])->middleware('throttle:5,1')->name('password.resend');

// Registrasi warga + verifikasi email dengan kode OTP
Route::get('/register', [RegistrationController::class, 'create'])->name('register');
Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
Route::get('/register/verifikasi', [RegistrationController::class, 'showOtp'])->name('register.otp');
Route::post('/register/verifikasi', [RegistrationController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('register.otp.verify');
Route::post('/register/verifikasi/kirim-ulang', [RegistrationController::class, 'resendOtp'])->middleware('throttle:5,1')->name('register.otp.resend');

// Rute Khusus Warga (Hanya untuk pengguna yang login dengan peran 'warga')
Route::middleware(['auth', 'role:warga'])->group(function () {
    Route::get('/beranda', [ResidentController::class, 'beranda'])->name('warga.beranda');
    Route::get('/dukung', [ResidentController::class, 'dukung'])->name('warga.dukung');

    Route::get('/lapor', [ReportController::class, 'create'])->name('warga.lapor');

    Route::post('/lapor', [ReportController::class, 'store'])->middleware('throttle:12,1')->name('warga.lapor.store');
    Route::post('/lapor/cek', [ReportController::class, 'duplicates'])->middleware('throttle:30,1')->name('warga.lapor.duplicates');
    Route::post('/laporan/{report:code}/dukung', [ReportController::class, 'support'])->middleware('throttle:30,1')->name('warga.laporan.support');
    Route::delete('/laporan/{report:code}', [ReportController::class, 'destroy'])->name('warga.laporan.destroy');

    // Saran kategori dari foto (Gemini). Dibatasi supaya kuota gratis tidak cepat habis.
    Route::post('/lapor/analisis', ReportAnalysisController::class)->middleware('throttle:15,1')->name('warga.lapor.analyze');

    Route::get('/poin', [ResidentController::class, 'poin'])->name('warga.poin');
    Route::post('/poin/tukar', [ResidentController::class, 'redeem'])->middleware('throttle:10,1')->name('warga.poin.redeem');
    Route::post('/poin/klaim/{claim}/batal', [ResidentController::class, 'cancelClaim'])->name('warga.poin.claim.cancel');

    // Daftar relawan: syarat pelapor aktif, formulir KTP + swafoto
    Route::get('/relawan', [VolunteerApplicationController::class, 'show'])->name('warga.relawan');
    Route::get('/relawan/daftar', [VolunteerApplicationController::class, 'create'])->name('warga.relawan.create');
    Route::post('/relawan/daftar', [VolunteerApplicationController::class, 'store'])->middleware('throttle:5,1')->name('warga.relawan.store');
    Route::post('/relawan/batal', [VolunteerApplicationController::class, 'cancel'])->name('warga.relawan.cancel');
    Route::get('/laporanku', [ResidentController::class, 'laporanku'])->name('warga.laporanku');
    Route::get('/laporan/{code}', [ResidentController::class, 'show'])->name('warga.laporan.show');

    Route::get('/profil', [ProfileController::class, 'show'])->name('warga.profil');
    Route::put('/profil', [ProfileController::class, 'update'])->name('warga.profil.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('warga.profil.password');
    Route::get('/profil/foto', [ProfileController::class, 'photo'])->name('warga.profil.photo');
    Route::post('/profil/foto', [ProfileController::class, 'updatePhoto'])->middleware('throttle:10,1')->name('warga.profil.photo.update');
    Route::delete('/profil/foto', [ProfileController::class, 'destroyPhoto'])->name('warga.profil.photo.destroy');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->middleware('throttle:5,1')->name('warga.profil.destroy');
});

// Relawan: menilai laporan Menunggu dicek (PRD bagian 6)
Route::middleware(['auth', 'role:relawan'])->group(function () {
    Route::get('/nilai', [VolunteerController::class, 'index'])->name('relawan.nilai');
    Route::get('/nilai/riwayat', [VolunteerController::class, 'history'])->name('relawan.nilai.riwayat');
    Route::get('/nilai/{report:code}', [VolunteerController::class, 'show'])->name('relawan.nilai.show');
    Route::post('/nilai/{report:code}', [VolunteerController::class, 'store'])->middleware('throttle:30,1')->name('relawan.nilai.store');
    Route::delete('/nilai/{report:code}', [VolunteerController::class, 'destroy'])->middleware('throttle:30,1')->name('relawan.nilai.destroy');
});

// Foto laporan untuk semua akun yang login (hak akses dicek di controller)
Route::get('/laporan/{report:code}/foto/{kind}', [ReportController::class, 'photo'])
    ->middleware('auth')
    ->whereIn('kind', ['photo', 'context', 'proof'])
    ->name('laporan.foto');

// Rute Khusus Petugas (Hanya untuk pengguna yang login dengan peran 'petugas')
Route::middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/petugas', function () {
        return redirect()->route('petugas.ringkasan');
    });

    Route::get('/petugas/ringkasan', [PetugasReportController::class, 'dashboard'])->name('petugas.ringkasan');
    Route::get('/petugas/laporan', [PetugasReportController::class, 'index'])->name('petugas.laporan');
    Route::get('/petugas/laporan/{code}', [PetugasReportController::class, 'show'])->name('petugas.laporan.show');
    Route::post('/petugas/laporan/{code}/status', [PetugasReportController::class, 'update'])->name('petugas.laporan.update');

    Route::get('/petugas/akun', [PetugasReportController::class, 'account'])->name('petugas.akun');
    Route::get('/petugas/hadiah', [PetugasRewardController::class, 'index'])->name('petugas.hadiah');
    Route::post('/petugas/hadiah/{claim}', [PetugasRewardController::class, 'update'])->name('petugas.hadiah.update');
    Route::get('/petugas/relawan', [PetugasVolunteerController::class, 'index'])->name('petugas.relawan');
    Route::get('/petugas/relawan/{application}', [PetugasVolunteerController::class, 'show'])->name('petugas.relawan.show');
    Route::get('/petugas/relawan/{application}/foto/{kind}', [PetugasVolunteerController::class, 'photo'])->whereIn('kind', ['ktp', 'swafoto'])->name('petugas.relawan.photo');
    Route::post('/petugas/relawan/{application}', [PetugasVolunteerController::class, 'update'])->name('petugas.relawan.update');
});

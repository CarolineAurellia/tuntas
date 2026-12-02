<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Halaman Selamat Datang / Beranda Pengunjung
Route::get('/', function () {
    return view('welcome');
});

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

    Route::get('/laporan/{code}', function (string $code) {
        return view('warga.laporan-detail', ['code' => $code]);
    })->name('warga.laporan.show');
});

// Rute Khusus Petugas (Hanya untuk pengguna yang login dengan peran 'petugas')
Route::middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/petugas', function () {
        return redirect()->route('petugas.ringkasan');
    });

    Route::get('/petugas/ringkasan', function () {
        return view('petugas.ringkasan');
    })->name('petugas.ringkasan');
});

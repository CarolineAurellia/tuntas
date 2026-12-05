<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman formulir masuk.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        // Jika sudah login, langsung arahkan ke dashboard masing-masing
        if (Auth::check()) {
            return Auth::user()->role === 'petugas'
                ? redirect()->route('petugas.ringkasan')
                : redirect()->route('warga.beranda');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi pengguna dengan rate limiter.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Kunci unik rate limiter berdasarkan email + IP pengguna
        $throttleKey = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

        // Batasi maksimal 5 percobaan gagal per menit
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        // Coba login dengan Auth bawaan Laravel
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            // Akun yang emailnya belum diverifikasi belum boleh masuk: arahkan ke halaman kode OTP
            $user = Auth::user();
            if ($user->email_verified_at === null) {
                Auth::logout();
                $request->session()->put('registration_user_id', $user->id);

                return redirect()->route('register.otp')
                    ->with('unverified', 'Akun Anda belum aktif. Masukkan kode yang telah dikirim ke email Anda.');
            }

            // Arahkan ke rute sesuai peran pengguna
            return Auth::user()->role === 'petugas'
                ? redirect()->intended(route('petugas.ringkasan'))
                : redirect()->intended(route('warga.beranda'));
        }

        // Jika gagal login, catat percobaan gagal
        RateLimiter::hit($throttleKey);

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    /**
     * Keluar dari sesi akun (Logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

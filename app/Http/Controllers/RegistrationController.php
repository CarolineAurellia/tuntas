<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Registrasi warga (data diri + NIK) lalu aktivasi akun lewat kode OTP email.
 */
class RegistrationController extends Controller
{
    /** Masa berlaku kode OTP, dalam menit. */
    private const OTP_MINUTES = 10;

    /** Jeda sebelum boleh kirim ulang kode, dalam detik (PRD bagian 7). */
    private const RESEND_SECONDS = 60;

    /** Batas salah memasukkan kode sebelum harus kirim ulang. */
    private const MAX_ATTEMPTS = 5;

    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('warga.beranda');
        }

        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'warga',
            'nik_encrypted' => Crypt::encryptString($data['nik']),
            'nik_hash' => hash('sha256', $data['nik']),
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'],
            'points' => 0,
            'lifetime_points' => 0,
            'tier' => 1,
            'verification_level' => 'dasar',
        ]);

        $request->session()->put('registration_user_id', $user->id);
        $this->sendOtp($user);

        return redirect()->route('register.otp');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register');
        }

        // Datang dari halaman login (akun belum aktif) atau belum ada kode aktif: kirim kode baru otomatis
        $devOtp = session('dev_otp');
        if (session()->has('unverified') || ! Cache::has($this->otpKey($user))) {
            $devOtp = $this->sendOtp($user);
        }

        $sentAt = Cache::get($this->sentKey($user));
        $resendIn = $sentAt ? max(0, self::RESEND_SECONDS - (now()->timestamp - $sentAt)) : 0;

        return view('auth.verify-otp', [
            'email' => $user->email,
            'minutes' => self::OTP_MINUTES,
            'resendIn' => $resendIn,
            'devOtp' => app()->isLocal() ? $devOtp : null,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register');
        }

        $request->validate(
            ['otp' => ['required', 'digits:6']],
            ['otp.required' => 'Masukkan 6 angka kode dari email.', 'otp.digits' => 'Kode harus 6 angka.'],
        );

        $stored = Cache::get($this->otpKey($user));
        if (! $stored) {
            return back()->withErrors(['otp' => 'Kode sudah kedaluwarsa. Kirim ulang kode baru.']);
        }

        if ($stored['attempts'] >= self::MAX_ATTEMPTS) {
            return back()->withErrors(['otp' => 'Terlalu banyak percobaan. Kirim ulang kode baru.']);
        }

        if (! Hash::check($request->input('otp'), $stored['hash'])) {
            $stored['attempts']++;
            Cache::put($this->otpKey($user), $stored, now()->addMinutes(self::OTP_MINUTES));

            return back()->withErrors(['otp' => 'Kode tidak cocok. Periksa kembali email Anda.']);
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        Cache::forget($this->otpKey($user));
        Cache::forget($this->sentKey($user));
        $request->session()->forget('registration_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('warga.beranda')->with('status', 'Akun Anda sudah aktif. Selamat datang di Tuntas!');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register');
        }

        $sentAt = Cache::get($this->sentKey($user));
        if ($sentAt && now()->timestamp - $sentAt < self::RESEND_SECONDS) {
            return back()->withErrors(['otp' => 'Tunggu sebentar sebelum kirim ulang kode.']);
        }

        $this->sendOtp($user);

        return back()->with('status', 'Kode baru telah dikirim ke email Anda.');
    }

    /**
     * Buat kode 6 angka, simpan hash-nya di cache, lalu kirim ke email pengguna.
     * Mengembalikan kodenya (dipakai untuk catatan mode pengembangan).
     */
    private function sendOtp(User $user): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->otpKey($user), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::OTP_MINUTES));
        Cache::put($this->sentKey($user), now()->timestamp, now()->addMinutes(self::OTP_MINUTES));

        Mail::raw(
            "Halo {$user->name},\n\nKode verifikasi Tuntas Anda: {$code}\nBerlaku ".self::OTP_MINUTES." menit. Jangan bagikan kode ini ke siapa pun.\n\nTim Tuntas",
            fn ($message) => $message->to($user->email)->subject('Kode verifikasi Tuntas: '.$code),
        );

        // Saat pengembangan email hanya masuk ke log, jadi kode ditampilkan di halaman supaya bisa dicoba.
        if (app()->isLocal()) {
            session()->flash('dev_otp', $code);
        }

        return $code;
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('registration_user_id');

        return $id ? User::whereNull('email_verified_at')->find($id) : null;
    }

    private function otpKey(User $user): string
    {
        return 'email-otp:'.$user->id;
    }

    private function sentKey(User $user): string
    {
        return 'email-otp-sent:'.$user->id;
    }
}

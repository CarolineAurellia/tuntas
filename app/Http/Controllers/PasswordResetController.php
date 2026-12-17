<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Lupa password: kode 6 angka dikirim ke email terdaftar, lalu warga membuat password baru.
 *
 * Halaman selalu lanjut ke langkah kode walau emailnya tidak terdaftar, supaya orang lain tidak bisa
 * menebak email siapa saja yang punya akun. Akun demo juri tidak bisa diganti passwordnya.
 */
class PasswordResetController extends Controller
{
    /** Masa berlaku kode, dalam menit. */
    private const OTP_MINUTES = 10;

    /** Jeda sebelum boleh kirim ulang kode, dalam detik. */
    private const RESEND_SECONDS = 60;

    /** Batas salah memasukkan kode sebelum harus kirim ulang. */
    private const MAX_ATTEMPTS = 5;

    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('login');
        }

        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'string', 'email', 'max:255']],
            ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.'],
        );

        $email = strtolower(trim($data['email']));
        $request->session()->put('reset_email', $email);

        $user = $this->resettableUser($email);
        if ($user) {
            $this->sendCode($user);
        }

        return redirect()->route('password.code');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $sentAt = Cache::get($this->sentKey($email));
        $resendIn = $sentAt ? max(0, self::RESEND_SECONDS - (now()->timestamp - $sentAt)) : 0;

        return view('auth.reset-password', [
            'email' => $email,
            'minutes' => self::OTP_MINUTES,
            'resendIn' => $resendIn,
            'devOtp' => app()->isLocal() ? session('dev_otp') : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
        ], [
            'otp.required' => 'Masukkan 6 angka kode dari email.',
            'otp.digits' => 'Kode harus 6 angka.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.regex' => 'Password baru harus gabungan huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
        ]);

        $stored = Cache::get($this->otpKey($email));
        $user = $this->resettableUser($email);

        // Email tidak terdaftar diperlakukan sama dengan kode kedaluwarsa
        if (! $stored || ! $user) {
            return back()->withErrors(['otp' => 'Kode salah atau sudah kedaluwarsa. Kirim ulang kode baru.']);
        }

        if ($stored['attempts'] >= self::MAX_ATTEMPTS) {
            return back()->withErrors(['otp' => 'Terlalu banyak percobaan. Kirim ulang kode baru.']);
        }

        if (! Hash::check($request->input('otp'), $stored['hash'])) {
            $stored['attempts']++;
            Cache::put($this->otpKey($email), $stored, now()->addMinutes(self::OTP_MINUTES));

            return back()->withErrors(['otp' => 'Kode tidak cocok. Periksa kembali email Anda.']);
        }

        // Password baru; "ingat saya" dan sesi di perangkat lain ikut tidak berlaku lagi
        $user->forceFill([
            'password' => $request->input('password'),
            'remember_token' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        Cache::forget($this->otpKey($email));
        Cache::forget($this->sentKey($email));
        $request->session()->forget('reset_email');

        return redirect()->route('login')->with('status', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $sentAt = Cache::get($this->sentKey($email));
        if ($sentAt && now()->timestamp - $sentAt < self::RESEND_SECONDS) {
            return back()->withErrors(['otp' => 'Tunggu sebentar sebelum kirim ulang kode.']);
        }

        $user = $this->resettableUser($email);
        if ($user) {
            $this->sendCode($user);
        } else {
            Cache::put($this->sentKey($email), now()->timestamp, now()->addMinutes(self::OTP_MINUTES));
        }

        return back()->with('status', 'Jika email terdaftar, kode baru sudah dikirim.');
    }

    /**
     * Akun yang boleh diganti passwordnya: terdaftar dan bukan akun demo juri.
     */
    private function resettableUser(string $email): ?User
    {
        $user = User::where('email', $email)->first();

        return $user && ! $user->isDemoAccount() ? $user : null;
    }

    private function sendCode(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $email = strtolower($user->email);

        Cache::put($this->otpKey($email), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::OTP_MINUTES));
        Cache::put($this->sentKey($email), now()->timestamp, now()->addMinutes(self::OTP_MINUTES));

        Mail::raw(
            "Halo {$user->name},\n\nKode untuk mengganti password Tuntas Anda: {$code}\nBerlaku ".self::OTP_MINUTES." menit. Jangan bagikan kode ini ke siapa pun.\n\nJika Anda tidak meminta ganti password, abaikan email ini. Password Anda tidak berubah.\n\nTim Tuntas",
            fn ($message) => $message->to($user->email)->subject('Kode ganti password Tuntas: '.$code),
        );

        // Saat pengembangan email hanya masuk ke log, jadi kode ditampilkan di halaman supaya bisa dicoba.
        if (app()->isLocal()) {
            session()->flash('dev_otp', $code);
        }
    }

    private function otpKey(string $email): string
    {
        return 'reset-otp:'.sha1($email);
    }

    private function sentKey(string $email): string
    {
        return 'reset-otp-sent:'.sha1($email);
    }
}

<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * Data daftar yang valid: perempuan lahir 15-09-2004 -> digit 7-12 NIK = 55 09 04.
 *
 * @return array<string, mixed>
 */
function validRegistration(array $overrides = []): array
{
    return array_merge([
        'name' => 'Rina Septiani',
        'username' => 'rina_septi',
        'nik' => '3374025509040003',
        'birth_date' => '2004-09-15',
        'gender' => 'P',
        'email' => 'rina@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'agree_nik' => '1',
        'agree_honest' => '1',
    ], $overrides);
}

test('halaman daftar dapat dibuka', function () {
    $this->get('/register')->assertOk()->assertSee('Buat akun baru');
});

test('daftar dengan data valid membuat akun belum aktif dan menuju verifikasi', function () {
    $this->post('/register', validRegistration())->assertRedirect('/register/verifikasi');

    $user = User::where('email', 'rina@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->nik_hash)->toBe(hash('sha256', '3374025509040003'));
});

test('jenis kelamin yang tidak cocok dengan NIK ditolak', function () {
    $this->post('/register', validRegistration(['gender' => 'L']))
        ->assertSessionHasErrors(['gender' => 'Jenis kelamin tidak cocok dengan NIK.']);
});

test('tanggal lahir yang tidak cocok dengan NIK ditolak', function () {
    $this->post('/register', validRegistration(['birth_date' => '2004-09-16']))
        ->assertSessionHasErrors(['birth_date' => 'Tanggal lahir tidak cocok dengan NIK.']);
});

test('satu NIK hanya untuk satu akun', function () {
    $this->post('/register', validRegistration());
    $this->post('/register', validRegistration(['username' => 'rina_dua', 'email' => 'rina2@example.com']))
        ->assertSessionHasErrors('nik');
});

test('kode OTP yang benar mengaktifkan akun dan login', function () {
    $this->post('/register', validRegistration());
    $user = User::where('email', 'rina@example.com')->first();
    Cache::put('email-otp:'.$user->id, ['hash' => Hash::make('123456'), 'attempts' => 0], now()->addMinutes(10));

    $this->post('/register/verifikasi', ['otp' => '123456'])->assertRedirect('/beranda');

    expect($user->fresh()->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user->fresh());
});

test('kode OTP yang salah ditolak', function () {
    $this->post('/register', validRegistration());
    $user = User::where('email', 'rina@example.com')->first();
    Cache::put('email-otp:'.$user->id, ['hash' => Hash::make('123456'), 'attempts' => 0], now()->addMinutes(10));

    $this->post('/register/verifikasi', ['otp' => '000000'])->assertSessionHasErrors('otp');

    expect($user->fresh()->email_verified_at)->toBeNull();
    $this->assertGuest();
});

test('akun yang belum verifikasi email diarahkan ke halaman kode saat login', function () {
    $this->post('/register', validRegistration());
    $this->post('/logout');

    $this->post('/login', ['email' => 'rina@example.com', 'password' => 'rahasia123'])
        ->assertRedirect('/register/verifikasi');

    $this->assertGuest();
});

test('halaman kode mengirim kode baru otomatis jika belum ada', function () {
    $this->post('/register', validRegistration());
    $user = User::where('email', 'rina@example.com')->first();
    Cache::forget('email-otp:'.$user->id);

    $this->get('/register/verifikasi')->assertOk();

    expect(Cache::has('email-otp:'.$user->id))->toBeTrue();
});

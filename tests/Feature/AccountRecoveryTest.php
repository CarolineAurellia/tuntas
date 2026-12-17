<?php

use App\Models\Report;
use App\Models\RewardClaim;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
    $this->user = User::factory()->create(['email' => 'rina@example.com', 'role' => 'warga', 'username' => 'rina']);
});

function resetKey(string $email): string
{
    return 'reset-otp:'.sha1($email);
}

// ---------- Lupa password ----------

test('tautan lupa password di halaman masuk membuka formulir email', function () {
    $this->get('/login')->assertOk()->assertSee(route('password.request'), false);
    $this->get('/lupa-password')->assertOk()->assertSee('Lupa password?')->assertSee('Kirim kode');
});

test('kode dikirim ke email terdaftar lalu password baru bisa dipakai masuk', function () {
    Mail::fake();

    $this->post('/lupa-password', ['email' => 'Rina@Example.com'])->assertRedirect('/lupa-password/kode');
    expect(Cache::has(resetKey('rina@example.com')))->toBeTrue();

    $this->get('/lupa-password/kode')->assertOk()->assertSee('rina@example.com');

    // Kode diganti dengan yang diketahui supaya bisa diuji
    Cache::put(resetKey('rina@example.com'), ['hash' => Hash::make('123456'), 'attempts' => 0], now()->addMinutes(10));

    $this->post('/lupa-password/kode', ['otp' => '123456', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
        ->assertRedirect('/login')
        ->assertSessionHas('status');

    expect(Hash::check('baru12345', $this->user->fresh()->password))->toBeTrue()
        ->and(Cache::has(resetKey('rina@example.com')))->toBeFalse();

    $this->post('/login', ['email' => 'rina@example.com', 'password' => 'baru12345'])->assertRedirect(route('warga.beranda'));
});

test('kode salah ditolak dan password tidak berubah', function () {
    Cache::put(resetKey('rina@example.com'), ['hash' => Hash::make('123456'), 'attempts' => 0], now()->addMinutes(10));

    $this->withSession(['reset_email' => 'rina@example.com'])
        ->post('/lupa-password/kode', ['otp' => '000000', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
        ->assertSessionHasErrors(['otp' => 'Kode tidak cocok. Periksa kembali email Anda.']);

    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();
});

test('email yang tidak terdaftar tetap lanjut ke langkah kode tanpa membocorkan apa pun', function () {
    Mail::fake();

    $this->post('/lupa-password', ['email' => 'tidakada@example.com'])->assertRedirect('/lupa-password/kode');
    expect(Cache::has(resetKey('tidakada@example.com')))->toBeFalse();
    Mail::assertNothingOutgoing();
});

test('password akun demo juri tidak bisa direset', function () {
    Mail::fake();

    $this->post('/lupa-password', ['email' => 'warga@tuntas.test'])->assertRedirect('/lupa-password/kode');
    expect(Cache::has(resetKey('warga@tuntas.test')))->toBeFalse();
    Mail::assertNothingOutgoing();
});

// ---------- Hapus akun ----------

test('warga bisa menghapus akunnya: data diri hilang, laporan terverifikasi tetap ada', function () {
    $waiting = Report::factory()->for($this->user)->create(['status' => 'menunggu']);
    $verified = Report::factory()->verified()->for($this->user)->create();
    $claim = RewardClaim::factory()->for($this->user)->create(['status' => 'disiapkan']);

    $this->actingAs($this->user)->get('/profil')->assertOk()->assertSee('Hapus akun');

    $this->actingAs($this->user)->delete('/profil', ['password' => 'password', 'confirm' => 'HAPUS'])
        ->assertRedirect('/login')
        ->assertSessionHas('status');

    $this->assertGuest();
    $user = $this->user->fresh();
    expect($user->name)->toBe('Akun dihapus')
        ->and($user->email)->not->toContain('rina')
        ->and($user->username)->toBeNull()
        ->and($user->nik_hash)->toBeNull()
        ->and($user->role)->toBe('dihapus')
        ->and(Report::find($waiting->id))->toBeNull()
        ->and(Report::find($verified->id))->not->toBeNull()
        ->and($claim->fresh()->status)->toBe('dibatalkan');

    // Tidak bisa masuk lagi, tapi email yang sama bisa dipakai daftar ulang
    $this->post('/login', ['email' => 'rina@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    expect(User::where('email', 'rina@example.com')->exists())->toBeFalse();
});

test('hapus akun butuh password benar dan ketik HAPUS', function () {
    $this->actingAs($this->user)->delete('/profil', ['password' => 'salah', 'confirm' => 'hapus'])
        ->assertSessionHasErrorsIn('deleteAccount', ['password', 'confirm']);

    expect($this->user->fresh()->name)->not->toBe('Akun dihapus');
    $this->assertAuthenticatedAs($this->user);
});

test('akun demo juri tidak bisa dihapus', function () {
    $demo = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($demo)->get('/profil')->assertSee('akun demo untuk juri, jadi tidak bisa dihapus');
    $this->actingAs($demo)->delete('/profil', ['password' => 'password', 'confirm' => 'HAPUS'])
        ->assertSessionHasErrorsIn('deleteAccount', ['password']);

    expect($demo->fresh()->email)->toBe('warga@tuntas.test');
});

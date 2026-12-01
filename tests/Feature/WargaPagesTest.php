<?php

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
});

test('warga dapat membuka beranda dengan tombol lapor', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/beranda')
        ->assertOk()
        ->assertSee('Lapor sekarang')
        ->assertSee('Warga Peduli');
});

test('warga dapat membuka halaman lapor', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/lapor')
        ->assertOk()
        ->assertSee('Kirim laporan')
        ->assertSee('Patokan');
});

test('warga dapat membuka detail laporan', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/laporan/TN-20261130-0013')
        ->assertOk()
        ->assertSee('TN-20261130-0013')
        ->assertSee('Riwayat status');
});

test('petugas diarahkan ke ringkasan saat membuka halaman lapor', function () {
    $petugas = User::where('email', 'petugas@tuntas.test')->first();

    $this->actingAs($petugas)->get('/lapor')
        ->assertRedirect('/petugas/ringkasan');
});

test('petugas melihat bagian perlu tindakan di ringkasan', function () {
    $petugas = User::where('email', 'petugas@tuntas.test')->first();

    $this->actingAs($petugas)->get('/petugas/ringkasan')
        ->assertOk()
        ->assertSee('Perlu tindakan');
});

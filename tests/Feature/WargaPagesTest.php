<?php

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Database\Seeders\DemoReportsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DemoAccountsSeeder::class, DemoReportsSeeder::class]);
});

test('warga dapat membuka beranda dengan tombol lapor', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/beranda')
        ->assertOk()
        ->assertSee('Lapor sekarang')
        ->assertSee($warga->fresh()->tierTitle());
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

test('warga dapat membuka laporanku dan menyaring per status', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/laporanku')
        ->assertOk()
        ->assertSee('Laporan Saya')
        ->assertSee('TN-20261128-0042');

    $this->actingAs($warga)->get('/laporanku?status=ditolak')
        ->assertOk()
        ->assertSee('TN-20261129-0004')
        ->assertDontSee('TN-20261128-0042');
});

test('pengunjung melihat peta publik tanpa laporan menunggu dicek dan ditolak', function () {
    $this->get('/peta')
        ->assertOk()
        ->assertSee('Peta laporan')
        ->assertSee('TN-20261128-0042')
        ->assertDontSee('TN-20261202-0004')
        ->assertDontSee('TN-20261129-0004')
        ->assertDontSee('Laporan saya');
});

test('warga melihat peta dengan filter laporan saya', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/peta')
        ->assertOk()
        ->assertSee('Laporan saya')
        ->assertSee('TN-20261202-0004');
});

test('warga dapat membuka poin dan hadiah beserta tab-nya', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/poin')->assertOk()->assertSee('Cara dapat poin')->assertSee('Tumbler stainless');
    $this->actingAs($warga)->get('/poin?tab=riwayat')->assertOk()->assertSee('Laporan diverifikasi petugas');
    $this->actingAs($warga)->get('/poin?tab=peringkat&periode=tahun')->assertOk()->assertSee('dewi_relawan');
});

test('peringkat bisa dibuka publik dan diurutkan dari laporan tuntas', function () {
    $this->get('/peringkat')
        ->assertOk()
        ->assertSee('Peringkat bulan ini')
        // Podium ditampilkan 2-1-3 (juara 1 di tengah), lalu daftar mulai peringkat 4
        ->assertSeeInOrder(['dewi_relawan', 'sitirahma', 'arif.tmb', 'nadia.smg'])
        ->assertSee('Mau masuk peringkat?');

    $this->get('/peringkat?periode=semua')
        ->assertOk()
        ->assertSee('Legenda Tuntas');
});

test('warga melihat posisinya di halaman peringkat', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/peringkat')
        ->assertOk()
        ->assertSee('Posisi Anda')
        ->assertSee('budisantoso');
});

test('statistik publik bisa dibuka dan disaring per kecamatan dan bulan', function () {
    $this->get('/statistik')
        ->assertOk()
        ->assertSee('Statistik penanganan')
        ->assertSee('Alasan laporan ditolak')
        ->assertSee('Kota Semarang · 6 bulan terakhir');

    $this->get('/statistik?kecamatan=Tembalang&bulan=2026-11')
        ->assertOk()
        ->assertSee('Tembalang · November 2026');
});

test('landing menampilkan pin laporan asli dan statistik singkat', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('TN-20261128-0042')
        ->assertDontSee('TN-20261202-0004')
        ->assertSee('Kinerja layanan yang bisa diawasi warga')
        ->assertSee('Kecamatan paling aktif')
        ->assertSee('Buka statistik lengkap');
});

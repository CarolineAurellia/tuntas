<?php

use App\Models\Report;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Database\Seeders\DemoReportsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DemoAccountsSeeder::class, DemoReportsSeeder::class]);
    $this->petugas = User::where('email', 'petugas@tuntas.test')->first();
});

test('petugas melihat daftar laporan dengan tanda kemungkinan duplikat', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan?status=semua')
        ->assertOk()
        ->assertSee('Daftar laporan')
        ->assertSee('TN-20261205-0021')
        ->assertSee('Kemungkinan duplikat dari TN-20261203-0011');
});

test('daftar laporan bisa disaring berdasarkan langkah', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan?status=tuntas')
        ->assertOk()
        ->assertSee('TN-20261201-0012')
        ->assertDontSee('TN-20261205-0021');
});

test('daftar laporan bisa diurutkan berdasarkan dukungan', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan?status=menunggu&urut=dukungan')
        ->assertOk()
        ->assertSeeInOrder(['TN-20261204-0009', 'TN-20261205-0021', 'TN-20261204-0016']);
});

test('detail laporan menunggu dicek menampilkan tombol valid dan tolak', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan/TN-20261205-0021')
        ->assertOk()
        ->assertSee('Periksa laporan ini')
        ->assertSee('Valid')
        ->assertSee('Tolak laporan')
        ->assertSee('Rina Wulandari');
});

test('nomor laporan yang tidak ada menampilkan 404', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan/TN-00000000-0000')->assertNotFound();
});

test('petugas memverifikasi, mulai proses, lalu menandai selesai dengan foto bukti wajib', function () {
    $this->actingAs($this->petugas)
        ->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'verify'])
        ->assertRedirect('/petugas/laporan/TN-20261205-0021')
        ->assertSessionHas('status');

    $this->get('/petugas/laporan/TN-20261205-0021')->assertSee('Mulai proses penanganan');

    // Tahap 2 -> Tahap 3: Mulai proses
    $this->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'process'])
        ->assertRedirect('/petugas/laporan/TN-20261205-0021')
        ->assertSessionHas('status');

    $this->get('/petugas/laporan/TN-20261205-0021')->assertSee('Selesaikan penanganan');

    // Tahap 3 -> Tahap 4: Wajib kirim bukti untuk selesai
    $this->post('/petugas/laporan/TN-20261205-0021/status', [
        'action' => 'complete',
        'completion_type' => 'ditangani_petugas',
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertSessionHasNoErrors();

    $this->get('/petugas/laporan/TN-20261205-0021')->assertSee('Laporan tuntas');
});

test('aksi yang tidak sesuai urutan status ditolak', function () {
    // Belum diverifikasi dan belum diproses tidak bisa langsung selesai
    $this->actingAs($this->petugas)
        ->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'complete', 'completion_type' => 'ditangani_petugas', 'proof' => UploadedFile::fake()->image('bukti.jpg')])
        ->assertSessionHasErrors('action');

    // Baru diverifikasi (belum mulai proses) juga tidak bisa langsung selesai
    $this->post('/petugas/laporan/TN-20261203-0011/status', ['action' => 'complete', 'completion_type' => 'ditangani_petugas', 'proof' => UploadedFile::fake()->image('bukti.jpg')])
        ->assertSessionHasErrors('action');
});

test('tolak wajib memilih alasan', function () {
    $this->actingAs($this->petugas)
        ->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'reject'])
        ->assertSessionHasErrors('reason');
});

test('tolak dengan alasan lain wajib catatan', function () {
    $this->actingAs($this->petugas)
        ->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'reject', 'reason' => 'lainnya'])
        ->assertSessionHasErrors('note');
});

test('tolak sebagai duplikat wajib menautkan laporan dengan kategori sama', function () {
    $this->actingAs($this->petugas)
        ->post('/petugas/laporan/TN-20261205-0019/status', ['action' => 'reject', 'reason' => 'duplikat', 'original_code' => 'TN-20261204-0016'])
        ->assertSessionHasErrors('original_code');

    $this->post('/petugas/laporan/TN-20261205-0019/status', ['action' => 'reject', 'reason' => 'duplikat', 'original_code' => 'TN-20261203-0011'])
        ->assertSessionHasNoErrors();

    $this->get('/petugas/laporan/TN-20261205-0019')
        ->assertSee('Laporan ditolak')
        ->assertSee('Lihat laporan asli TN-20261203-0011');
});

test('tandai tuntas wajib foto bukti dan keterangan penyelesaian', function () {
    $this->actingAs($this->petugas)
        ->post('/petugas/laporan/TN-20261202-0015/status', ['action' => 'complete'])
        ->assertSessionHasErrors(['proof', 'completion_type']);

    $this->post('/petugas/laporan/TN-20261202-0015/status', [
        'action' => 'complete',
        'completion_type' => 'sudah_bersih',
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertSessionHasNoErrors();

    $this->get('/petugas/laporan/TN-20261202-0015')
        ->assertSee('Laporan tuntas')
        ->assertSee('Sudah bersih saat dicek');
});

test('daftar laporan dibuka di tahap 1 dengan tombol valid dan tolak serta menampilkan 4 tahap', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan')
        ->assertOk()
        ->assertSeeInOrder(['Cek laporan', 'Siap diproses', 'Sedang diproses', 'Selesai'], false)
        ->assertSee('Valid')
        ->assertSee('data-bs-target="#rejectModal"', false)
        ->assertDontSee('TN-20261202-0015');
});

test('tahap 2 siap diproses menampilkan tombol mulai proses dan tahap 3 sedang diproses menampilkan kirim bukti', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan?status=diverifikasi')
        ->assertOk()
        ->assertSee('TN-20261203-0011')
        ->assertSee('Mulai proses');

    $this->actingAs($this->petugas)->get('/petugas/laporan?status=diproses')
        ->assertOk()
        ->assertSee('TN-20261202-0015')
        ->assertSee('Kirim bukti &amp; selesai', false)
        ->assertSee('data-bs-target="#completeModal"', false);
});

test('laporan ditolak menampilkan alasannya dan tombol lihat alasan', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan?status=ditolak')
        ->assertOk()
        ->assertSee('Alasan: Bukan di ruang publik')
        ->assertSee('Lihat alasan');
});

test('laporan selesai menampilkan tombol lihat bukti', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan?status=tuntas')
        ->assertOk()
        ->assertSee('Ditangani petugas · ada foto bukti')
        ->assertSee('Lihat bukti');
});

test('aksi cepat dari daftar langsung menggeser ke tahap berikutnya, sedangkan tolak tetap di tahap saat ini', function () {
    $this->actingAs($this->petugas)
        ->from('/petugas/laporan?status=menunggu')
        ->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'verify', 'from' => 'list'])
        ->assertRedirect('/petugas/laporan?status=diverifikasi')
        ->assertSessionHas('status');

    $this->from('/petugas/laporan?status=diverifikasi')
        ->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'process', 'from' => 'list'])
        ->assertRedirect('/petugas/laporan?status=diproses')
        ->assertSessionHas('status');

    $this->from('/petugas/laporan?status=diproses')
        ->post('/petugas/laporan/TN-20261205-0021/status', [
            'action' => 'complete', 'from' => 'list', 'completion_type' => 'ditangani_petugas',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])
        ->assertRedirect('/petugas/laporan?status=tuntas');

    $this->get('/petugas/laporan?status=tuntas')->assertSee('TN-20261205-0021');

    // Penolakan tidak lanjut ke tahap 2, tetap di halaman daftar tahap 1
    $this->from('/petugas/laporan?status=menunggu')
        ->post('/petugas/laporan/TN-20261204-0016/status', [
            'action' => 'reject', 'from' => 'list', 'reason' => 'foto_tidak_jelas',
        ])
        ->assertRedirect('/petugas/laporan?status=menunggu');
});

test('laporan valid memberi poin ke pelapor dan mencatat riwayat', function () {
    $report = Report::where('code', 'TN-20261205-0021')->first();
    $pointsBefore = $report->user->points;

    $this->actingAs($this->petugas)->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'verify']);

    expect($report->user->fresh()->points)->toBe($pointsBefore + 10)
        ->and($report->fresh()->logs()->where('status', 'diverifikasi')->exists())->toBeTrue();
});

test('petugas dapat membuka halaman akun', function () {
    $this->actingAs($this->petugas)->get('/petugas/akun')
        ->assertOk()
        ->assertSee('UPT Kebersihan Tembalang')
        ->assertSee('Keluar');
});

test('warga tidak bisa membuka daftar laporan petugas', function () {
    $warga = User::where('email', 'warga@tuntas.test')->first();

    $this->actingAs($warga)->get('/petugas/laporan')->assertRedirect('/beranda');
    $this->actingAs($warga)->post('/petugas/laporan/TN-20261205-0021/status', ['action' => 'verify'])->assertRedirect('/beranda');
});

test('ringkasan menampilkan antrean urut dukungan terbanyak tanpa laporan selesai', function () {
    $this->actingAs($this->petugas)->get('/petugas/ringkasan')
        ->assertOk()
        ->assertSee('Antrean tugas')
        ->assertSee('Perlu kirim bukti')
        ->assertSeeInOrder(['TN-20261204-0009', 'TN-20261202-0015', 'TN-20261203-0011'])
        ->assertDontSee('TN-20261129-0003');
});

test('valid dari panel ringkasan kembali ke ringkasan', function () {
    $this->actingAs($this->petugas)
        ->from('/petugas/ringkasan')
        ->post('/petugas/laporan/TN-20261204-0009/status', ['action' => 'verify', 'from' => 'ringkasan'])
        ->assertRedirect('/petugas/ringkasan')
        ->assertSessionHas('status');

    $this->get('/petugas/ringkasan')->assertSee('TN-20261204-0009: Laporan diverifikasi');
});

test('tolak dari ringkasan langsung membuka pilihan alasan', function () {
    $this->actingAs($this->petugas)->get('/petugas/laporan/TN-20261205-0021?aksi=tolak')
        ->assertOk()
        ->assertSee('id="verifyForm" class="d-none"', false);
});

test('data demo memberi relawan riwayat penilaian dan akurasi yang dihitung dari riwayat itu', function () {
    $dewi = User::where('username', 'dewi_relawan')->first();
    $settled = $dewi->volunteerReviews()->whereNotNull('agreed_by_officer');
    $total = (clone $settled)->count();
    $agreed = (clone $settled)->where('agreed_by_officer', true)->count();

    expect($total)->toBeGreaterThan(0)
        ->and((float) $dewi->volunteer_accuracy)->toBe(round($agreed / $total * 100, 2));
});

<?php

use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerReview;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
    $this->dewi = User::where('email', 'relawan@tuntas.test')->first();
    $this->budi = User::where('email', 'warga@tuntas.test')->first();
    $this->petugas = User::where('email', 'petugas@tuntas.test')->first();
});

test('relawan melihat laporan menunggu dicek tanpa identitas pelapor dan tanpa laporannya sendiri', function () {
    $others = Report::factory()->for($this->budi)->create(['landmark' => 'Depan musala Al-Ikhlas']);
    Report::factory()->for($this->dewi)->create(['landmark' => 'Laporan milik Dewi']);

    $this->actingAs($this->dewi)->get('/nilai')
        ->assertOk()
        ->assertSee($others->code)
        ->assertSee('Depan musala Al-Ikhlas')
        ->assertDontSee('Laporan milik Dewi')
        ->assertDontSee($this->budi->name);
});

test('relawan mengirim penilaian lalu laporan itu keluar dari antreannya', function () {
    $report = Report::factory()->for($this->budi)->create();

    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'tidak_layak', 'reason' => 'foto_tidak_jelas'])
        ->assertRedirect('/nilai')
        ->assertSessionHasNoErrors();

    expect($report->volunteerReviews()->sole()->reason)->toBe('foto_tidak_jelas')
        ->and(Report::volunteerQueueFor($this->dewi))->toHaveCount(0)
        ->and($report->fresh()->status)->toBe('menunggu');
});

test('tidak layak wajib memilih alasan', function () {
    $report = Report::factory()->for($this->budi)->create();

    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'tidak_layak'])
        ->assertSessionHasErrors('reason');
});

test('warga biasa tidak bisa membuka halaman relawan', function () {
    $this->actingAs($this->budi)->get('/nilai')->assertRedirect();
    expect(User::find($this->budi->id)->isVolunteer())->toBeFalse();
});

test('laporan dari kecamatan mana pun yang dinilai layak oleh relawan masuk ke Cek laporan petugas', function () {
    $report = Report::factory()->for($this->budi)->create(['district' => 'Semarang Tengah', 'landmark' => 'Dekat Balai Kota']);
    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'layak'])->assertRedirect(route('relawan.nilai'));

    $this->actingAs($this->petugas)->get('/petugas/laporan')
        ->assertOk()
        ->assertSee($report->code)
        ->assertSee('Dekat Balai Kota');
    $this->get("/petugas/laporan/{$report->code}")->assertOk()->assertSee('Kec. Semarang Tengah');
});

test('keputusan petugas menghitung akurasi relawan', function () {
    $report = Report::factory()->for($this->budi)->create(['district' => config('demo.unit.district')]);
    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'layak']);

    $this->actingAs($this->petugas)->post("/petugas/laporan/{$report->code}/status", ['action' => 'verify']);

    expect($report->volunteerReviews()->sole()->agreed_by_officer)->toBeTrue()
        ->and((float) $this->dewi->fresh()->volunteer_accuracy)->toBe(100.0);
});

test('halaman bantu dukung menampilkan semua laporan publik, hanya laporan warga lain yang berjalan bisa didukung', function () {
    $active = Report::factory()->verified()->for($this->dewi)->create(['landmark' => 'Halte yang perlu dukungan']);
    $done = Report::factory()->completed()->for($this->dewi)->create(['landmark' => 'Sudah bersih']);
    $own = Report::factory()->verified()->for($this->budi)->create(['landmark' => 'Laporan milik sendiri']);
    Report::factory()->for($this->dewi)->create(['landmark' => 'Belum dicek petugas']);

    $this->actingAs($this->budi)->get('/dukung')
        ->assertOk()
        ->assertSee('Halte yang perlu dukungan')
        ->assertSee(route('warga.laporan.support', $active->code))
        ->assertSee('Sudah bersih')
        ->assertDontSee(route('warga.laporan.support', $done->code))
        ->assertSee('Laporan Anda')
        ->assertDontSee(route('warga.laporan.support', $own->code))
        ->assertDontSee('Belum dicek petugas');
});

test('tab riwayat dukungan menampilkan laporan yang pernah didukung', function () {
    $report = Report::factory()->verified()->for($this->dewi)->create(['landmark' => 'Pernah saya dukung']);
    Report::factory()->verified()->for($this->dewi)->create(['landmark' => 'Belum saya dukung']);
    $this->actingAs($this->budi)->postJson("/laporan/{$report->code}/dukung")->assertOk();

    $this->get('/dukung?tab=riwayat')
        ->assertOk()
        ->assertSee(route('warga.laporan.show', $report->code))
        ->assertSee('Anda dukung')
        ->assertSee('Riwayat dukungan');
});

test('daftar nilai menampilkan satu kartu untuk tiap laporan yang menunggu', function () {
    $reports = Report::factory()->count(4)->for($this->budi)->create();

    $response = $this->actingAs($this->dewi)->get('/nilai')->assertOk()->assertSee('4 perlu dinilai');
    foreach ($reports as $report) {
        $response->assertSee(route('relawan.nilai.show', $report->code));
    }

    $this->get(route('relawan.nilai.show', $reports->first()->code))
        ->assertOk()
        ->assertSee($reports->first()->code)
        ->assertSee('Laporan ini layak?');
});

test('laporan yang sudah dinilai tidak bisa dibuka lagi dari halaman nilai', function () {
    $report = Report::factory()->for($this->budi)->create();
    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'layak']);

    $this->get(route('relawan.nilai.show', $report->code))->assertRedirect(route('relawan.nilai'));
});

test('riwayat penilaian menampilkan hasil sesuai, tidak sesuai, dan menunggu petugas', function () {
    $agreed = Report::factory()->verified()->for($this->budi)->create();
    $missed = Report::factory()->rejected()->for($this->budi)->create();
    $waiting = Report::factory()->for($this->budi)->create();

    VolunteerReview::factory()->for($agreed)->for($this->dewi)->create(['verdict' => 'layak', 'agreed_by_officer' => true]);
    VolunteerReview::factory()->for($missed)->for($this->dewi)->create(['verdict' => 'layak', 'agreed_by_officer' => false]);
    VolunteerReview::factory()->for($waiting)->for($this->dewi)->create(['verdict' => 'layak']);

    $this->actingAs($this->dewi)->get(route('relawan.nilai.riwayat'))
        ->assertOk()
        ->assertSee([$agreed->code, $missed->code, $waiting->code])
        ->assertSee('Sesuai keputusan petugas')
        ->assertSee('Tidak sesuai keputusan petugas')
        ->assertSee('Menunggu keputusan petugas');

    $this->get(route('relawan.nilai.riwayat', ['hasil' => 'tidak_sesuai']))
        ->assertOk()
        ->assertSee($missed->code)
        ->assertDontSee($agreed->code)
        ->assertDontSee($waiting->code);

    $this->get(route('relawan.nilai.riwayat', ['hasil' => 'menunggu']))
        ->assertSee($waiting->code)
        ->assertDontSee($missed->code);
});

test('angka ringkas di halaman nilai menuju riwayat penilaian', function () {
    $this->actingAs($this->dewi)->get('/nilai')
        ->assertOk()
        ->assertSee(route('relawan.nilai.riwayat'));
});

test('warga biasa tidak bisa membuka riwayat penilaian', function () {
    $this->actingAs($this->budi)->get(route('relawan.nilai.riwayat'))->assertRedirect();
});

test('petugas melihat relawan aktif beserta akurasi dari penilaian yang sudah diputuskan', function () {
    VolunteerReview::factory()->for(Report::factory()->verified()->for($this->budi))->for($this->dewi)->create(['agreed_by_officer' => true]);
    VolunteerReview::factory()->for(Report::factory()->rejected()->for($this->budi))->for($this->dewi)->create(['agreed_by_officer' => false]);
    VolunteerReview::factory()->for(Report::factory()->for($this->budi))->for($this->dewi)->create();
    $deleted = Report::factory()->for($this->budi)->create();
    VolunteerReview::factory()->for($deleted)->for($this->dewi)->create();
    $deleted->delete();

    $this->actingAs($this->petugas)->get(route('petugas.relawan', ['status' => 'aktif']))
        ->assertOk()
        ->assertSee($this->dewi->name)
        ->assertSee('4 dinilai · 2 sudah diputuskan · 1 menunggu')
        ->assertSee('50%')
        ->assertSee('1 dari 2 sesuai');
});

test('penilaian untuk laporan yang dihapus pelapor tidak masuk menunggu petugas', function () {
    $deleted = Report::factory()->for($this->budi)->create();
    VolunteerReview::factory()->for($deleted)->for($this->dewi)->create();
    $deleted->delete();

    $this->actingAs($this->dewi)->get(route('relawan.nilai.riwayat'))
        ->assertOk()
        ->assertSee('Laporan dihapus pelapor, tidak dihitung');

    $this->get(route('relawan.nilai.riwayat', ['hasil' => 'menunggu']))
        ->assertSee('Belum ada penilaian di sini');
});

test('relawan membatalkan penilaian yang belum diputuskan lalu laporan kembali ke antreannya', function () {
    $report = Report::factory()->for($this->budi)->create();
    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'layak']);

    $this->get(route('relawan.nilai.riwayat'))->assertSee('Batalkan penilaian');

    $this->delete(route('relawan.nilai.destroy', $report->code))
        ->assertRedirect(route('relawan.nilai.riwayat'))
        ->assertSessionHas('status');

    expect($report->volunteerReviews()->count())->toBe(0)
        ->and(Report::volunteerQueueFor($this->dewi)->pluck('id'))->toContain($report->id);
});

test('penilaian yang sudah diputuskan petugas tidak bisa dibatalkan', function () {
    $report = Report::factory()->for($this->budi)->create(['district' => config('demo.unit.district')]);
    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'layak']);
    $this->actingAs($this->petugas)->post("/petugas/laporan/{$report->code}/status", ['action' => 'verify']);

    $this->actingAs($this->dewi)->get(route('relawan.nilai.riwayat'))->assertDontSee('Batalkan penilaian');

    $this->delete(route('relawan.nilai.destroy', $report->code))
        ->assertRedirect(route('relawan.nilai.riwayat'))
        ->assertSessionHas('error');

    expect($report->volunteerReviews()->sole()->agreed_by_officer)->toBeTrue();
});

test('relawan tidak bisa membatalkan penilaian relawan lain', function () {
    $report = Report::factory()->for($this->budi)->create();
    VolunteerReview::factory()->for($report)->create();

    $this->actingAs($this->dewi)->delete(route('relawan.nilai.destroy', $report->code))
        ->assertSessionHas('error');

    expect($report->volunteerReviews()->count())->toBe(1);
});

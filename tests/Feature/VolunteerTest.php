<?php

use App\Models\Report;
use App\Models\User;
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

test('keputusan petugas menghitung akurasi relawan', function () {
    $report = Report::factory()->for($this->budi)->create(['district' => config('demo.unit.district')]);
    $this->actingAs($this->dewi)->post("/nilai/{$report->code}", ['verdict' => 'layak']);

    $this->actingAs($this->petugas)->post("/petugas/laporan/{$report->code}/status", ['action' => 'verify']);

    expect($report->volunteerReviews()->sole()->agreed_by_officer)->toBeTrue()
        ->and((float) $this->dewi->fresh()->volunteer_accuracy)->toBe(100.0);
});

test('halaman bantu dukung menampilkan laporan warga lain yang masih berjalan', function () {
    $active = Report::factory()->verified()->for($this->dewi)->create(['landmark' => 'Halte yang perlu dukungan']);
    Report::factory()->completed()->for($this->dewi)->create(['landmark' => 'Sudah bersih']);
    Report::factory()->verified()->for($this->budi)->create(['landmark' => 'Laporan milik sendiri']);

    $this->actingAs($this->budi)->get('/dukung')
        ->assertOk()
        ->assertSee('Halte yang perlu dukungan')
        ->assertDontSee('Sudah bersih')
        ->assertDontSee('Laporan milik sendiri');
});

test('daftar nilai menampilkan satu kartu untuk tiap laporan yang menunggu', function () {
    $reports = Report::factory()->count(4)->for($this->budi)->create();

    $response = $this->actingAs($this->dewi)->get('/nilai')->assertOk()->assertSee('4 menunggu');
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

<?php

use App\Http\Controllers\ReportController;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
    $this->budi = User::where('email', 'warga@tuntas.test')->first();
    $this->siti = User::where('email', 'siti@tuntas.test')->first();
});

afterEach(function () {
    foreach (glob(ReportController::photoDirectory().'/TN-*') ?: [] as $file) {
        unlink($file);
    }
});

function reportPayload(array $overrides = []): array
{
    return [
        'photo' => UploadedFile::fake()->image('sampah.jpg', 800, 600),
        'category' => 'tumpukan_liar',
        'latitude' => -6.99,
        'longitude' => 110.42,
        'address' => 'Jl. Pandanaran No. 10',
        'district' => 'Semarang Tengah',
        'landmark' => 'Depan halte',
        'description' => 'Sampah plastik menumpuk.',
        ...$overrides,
    ];
}

test('warga mengirim laporan dan melihat layar sukses dengan nomor laporan', function () {
    $this->actingAs($this->budi)->post('/lapor', reportPayload())
        ->assertRedirect('/lapor')
        ->assertSessionHasNoErrors();

    $report = Report::sole();
    expect($report->user_id)->toBe($this->budi->id)
        ->and($report->status)->toBe('menunggu')
        ->and($report->photo_path)->toStartWith('reports/')
        ->and(is_file(ReportController::photoPath($report->photo_path)))->toBeTrue()
        ->and($report->logs()->count())->toBe(1);

    $this->get('/lapor')->assertOk()->assertSee($report->code)->assertSee('Laporan terkirim');
    $this->get($report->photoUrl())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
});

test('file yang bukan foto ditolak', function () {
    $this->actingAs($this->budi)->post('/lapor', reportPayload([
        'photo' => UploadedFile::fake()->createWithContent('sampah.jpg', 'bukan gambar'),
    ]))->assertSessionHasErrors('photo');

    expect(Report::count())->toBe(0);
});

test('warga dibatasi 10 laporan per hari', function () {
    Report::factory()->count(10)->for($this->budi)->create();

    $this->actingAs($this->budi)->post('/lapor', reportPayload())->assertSessionHasErrors('photo');
    expect(Report::count())->toBe(10);
});

test('cek ganda menemukan laporan aktif kategori sama dalam 50 meter', function () {
    $existing = Report::factory()->verified()->for($this->siti)->create(['category' => 'tumpukan_liar', 'lat' => -6.99, 'lng' => 110.42]);
    Report::factory()->verified()->for($this->siti)->create(['category' => 'saluran_air', 'lat' => -6.99, 'lng' => 110.42]);
    Report::factory()->verified()->for($this->siti)->create(['category' => 'tumpukan_liar', 'lat' => -6.995, 'lng' => 110.42]);

    $this->actingAs($this->budi)->postJson('/lapor/cek', ['latitude' => -6.9902, 'longitude' => 110.42, 'category' => 'tumpukan_liar'])
        ->assertOk()
        ->assertJsonCount(1, 'reports')
        ->assertJsonPath('reports.0.code', $existing->code);
});

test('cek ganda mengenali titik yang hampir berimpit walau kategorinya berbeda', function () {
    $existing = Report::factory()->verified()->for($this->siti)->create(['category' => 'saluran_air', 'lat' => -6.99, 'lng' => 110.42]);

    $this->actingAs($this->budi)->postJson('/lapor/cek', ['latitude' => -6.99005, 'longitude' => 110.42, 'category' => 'tumpukan_liar'])
        ->assertOk()
        ->assertJsonCount(1, 'reports')
        ->assertJsonPath('reports.0.code', $existing->code)
        ->assertJsonPath('reports.0.match', 'titik');
});

test('cek ganda mengenali foto yang sama persis walau titiknya jauh', function () {
    $hash = sha1('foto-yang-sama');
    $existing = Report::factory()->verified()->for($this->siti)->create(['lat' => -7.05, 'lng' => 110.40, 'photo_hash' => $hash]);

    $this->actingAs($this->budi)->postJson('/lapor/cek', ['latitude' => -6.99, 'longitude' => 110.42, 'category' => 'tumpukan_liar', 'photo_hash' => $hash])
        ->assertOk()
        ->assertJsonPath('reports.0.code', $existing->code)
        ->assertJsonPath('reports.0.match', 'foto');
});

test('laporan baru menyimpan sidik foto dan ditautkan ke laporan dengan foto yang sama', function () {
    $photo = UploadedFile::fake()->image('sampah.jpg', 800, 600);
    $existing = Report::factory()->verified()->for($this->siti)->create(['lat' => -7.05, 'lng' => 110.40, 'photo_hash' => sha1_file($photo->getRealPath())]);

    $this->actingAs($this->budi)->post('/lapor', reportPayload(['photo' => $photo]))->assertSessionHasNoErrors();

    $report = Report::where('user_id', $this->budi->id)->sole();
    expect($report->photo_hash)->toBe($existing->photo_hash)
        ->and($report->duplicate_of_id)->toBe($existing->id);
});

test('warga tidak bisa mengirim ulang laporannya sendiri di titik yang sama', function () {
    $own = Report::factory()->for($this->budi)->create(['category' => 'tumpukan_liar', 'lat' => -6.99, 'lng' => 110.42]);

    $this->actingAs($this->budi)->post('/lapor', reportPayload())
        ->assertSessionHasErrors(['photo' => 'Anda sudah melaporkan titik ini ('.$own->code.'). Pantau perkembangannya di Laporan Saya.']);

    expect(Report::count())->toBe(1);
});

test('warga mendukung laporan orang lain sekali saja dan dapat poin jika sudah valid', function () {
    $report = Report::factory()->verified()->for($this->siti)->create();
    $pointsBefore = $this->budi->points;

    $this->actingAs($this->budi)->postJson("/laporan/{$report->code}/dukung")->assertOk()->assertJsonPath('supports', 1);
    $this->postJson("/laporan/{$report->code}/dukung")->assertOk()->assertJsonPath('supports', 1);

    expect($report->fresh()->supports_count)->toBe(1)
        ->and($this->budi->fresh()->pointTransactions()->where('type', 'support_verified')->count())->toBe(1)
        ->and($this->budi->fresh()->points)->not->toBe($pointsBefore);
});

test('hanya laporan yang sudah diverifikasi yang bisa didukung', function () {
    $waiting = Report::factory()->for($this->siti)->create();
    $processing = Report::factory()->processing()->for($this->siti)->create();
    $verified = Report::factory()->verified()->for($this->siti)->create();

    $this->actingAs($this->budi)->postJson("/laporan/{$waiting->code}/dukung")->assertUnprocessable();
    $this->postJson("/laporan/{$processing->code}/dukung")->assertUnprocessable();
    $this->postJson("/laporan/{$verified->code}/dukung")->assertOk();

    // Daftar menampilkan semua laporan publik; yang sedang diproses tampil tanpa tombol Dukung
    $this->get('/dukung')->assertOk()
        ->assertSee(route('warga.laporan.show', $verified->code))
        ->assertSee('Didukung')
        ->assertSee(route('warga.laporan.show', $processing->code))
        ->assertDontSee(route('warga.laporan.support', $processing->code))
        ->assertSee('Sedang ditangani')
        ->assertDontSee($waiting->code);
});

test('warga tidak bisa mendukung laporannya sendiri', function () {
    $report = Report::factory()->verified()->for($this->budi)->create();

    $this->actingAs($this->budi)->postJson("/laporan/{$report->code}/dukung")->assertUnprocessable();
    expect($report->fresh()->supports_count)->toBe(0);
});

test('warga bisa menghapus laporannya yang belum dicek petugas', function () {
    $report = Report::factory()->for($this->budi)->create();

    $this->actingAs($this->budi)->delete("/laporan/{$report->code}")
        ->assertRedirect('/laporanku')
        ->assertSessionHas('status');

    expect(Report::count())->toBe(0)->and(Report::withTrashed()->count())->toBe(1);
});

test('laporan yang sudah dicek atau milik orang lain tidak bisa dihapus', function () {
    $verified = Report::factory()->verified()->for($this->budi)->create();
    $others = Report::factory()->for($this->siti)->create();

    $this->actingAs($this->budi)->delete("/laporan/{$verified->code}")->assertForbidden();
    $this->delete("/laporan/{$others->code}")->assertForbidden();

    expect(Report::count())->toBe(2);
});

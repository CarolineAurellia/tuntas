<?php

use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerApplication;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
    $this->budi = User::where('email', 'warga@tuntas.test')->first();
    $this->petugas = User::where('email', 'petugas@tuntas.test')->first();
    $this->createdPhotos = [];
});

afterEach(function () {
    foreach (VolunteerApplication::all() as $application) {
        foreach (['ktp', 'swafoto'] as $kind) {
            $path = $application->photoPath($kind);
            if ($path && is_file($path)) {
                File::delete($path);
            }
        }
    }
});

/**
 * Jadikan warga pelapor aktif: laporan tuntas dan ditolak sesuai jumlah.
 */
function giveReportHistory(User $user, int $done, int $rejected = 0): void
{
    Report::factory()->count($done)->completed()->create(['user_id' => $user->id]);
    if ($rejected > 0) {
        Report::factory()->count($rejected)->rejected()->create(['user_id' => $user->id]);
    }
}

/**
 * @return array<string, mixed>
 */
function volunteerForm(): array
{
    return [
        'district' => 'Tembalang',
        'motivation' => 'Sering lewat pasar yang banyak sampah.',
        'ktp_photo' => UploadedFile::fake()->image('ktp.jpg', 856, 540),
        'selfie_photo' => UploadedFile::fake()->image('swafoto.jpg', 600, 800),
        'agree' => '1',
    ];
}

test('warga baru melihat tombol daftar terkunci dan tidak bisa membuka formulir', function () {
    $this->actingAs($this->budi)->get('/relawan')
        ->assertOk()
        ->assertSee('Jadilah pelapor aktif dulu')
        ->assertDontSee(route('warga.relawan.create'));

    $this->get('/relawan/daftar')->assertRedirect(route('warga.relawan'));
    $this->post('/relawan/daftar', volunteerForm())->assertForbidden();
    expect(VolunteerApplication::count())->toBe(0);
});

test('persentase tuntas di bawah 85 persen tetap mengunci pendaftaran', function () {
    giveReportHistory($this->budi, done: 15, rejected: 3);

    expect($this->budi->volunteerEligibility())
        ->toMatchArray(['done' => 15, 'rate' => 83, 'enoughDone' => true, 'eligible' => false]);
});

test('pelapor aktif bisa membuka formulir dan mengirim foto KTP serta swafoto', function () {
    giveReportHistory($this->budi, done: 16, rejected: 1);

    $this->actingAs($this->budi)->get('/relawan')->assertOk()->assertSee(route('warga.relawan.create'));
    $this->get('/relawan/daftar')->assertOk()->assertSee('Swafoto memegang KTP');

    $this->post('/relawan/daftar', volunteerForm())->assertRedirect(route('warga.relawan'));

    $application = VolunteerApplication::sole();
    expect($application->status)->toBe('menunggu')
        ->and($application->district)->toBe('Tembalang')
        ->and(is_file($application->photoPath('ktp')))->toBeTrue()
        ->and(is_file($application->photoPath('swafoto')))->toBeTrue()
        ->and(str_starts_with($application->photoPath('ktp'), storage_path('app/private')))->toBeTrue();

    $this->get('/relawan')->assertSee('Pengajuan sedang diperiksa');
});

test('formulir wajib berisi foto KTP, swafoto, dan persetujuan', function () {
    giveReportHistory($this->budi, done: 15);

    $this->actingAs($this->budi)
        ->post('/relawan/daftar', ['district' => 'Tembalang'])
        ->assertSessionHasErrors(['ktp_photo', 'selfie_photo', 'agree']);
});

test('pengajuan yang masih menunggu tidak bisa diajukan ulang', function () {
    giveReportHistory($this->budi, done: 15);
    VolunteerApplication::factory()->create(['user_id' => $this->budi->id]);

    $this->actingAs($this->budi)->get('/relawan/daftar')->assertRedirect(route('warga.relawan'));
    $this->post('/relawan/daftar', volunteerForm())->assertForbidden();
});

test('petugas menyetujui pengajuan dan warga menjadi relawan', function () {
    $application = VolunteerApplication::factory()->create(['user_id' => $this->budi->id]);

    $this->actingAs($this->petugas)->get('/petugas/relawan')->assertOk()->assertSee($this->budi->name);
    $this->get(route('petugas.relawan.show', $application))->assertOk()->assertSee('Foto verifikasi');

    $this->post(route('petugas.relawan.update', $application), ['action' => 'setujui'])
        ->assertRedirect(route('petugas.relawan'));

    expect($application->fresh()->status)->toBe('disetujui')
        ->and($application->fresh()->reviewed_by)->toBe($this->petugas->id)
        ->and($this->budi->fresh()->is_volunteer)->toBeTrue();
});

test('petugas wajib memilih alasan saat menolak dan warga bisa mengajukan ulang', function () {
    giveReportHistory($this->budi, done: 15);
    $application = VolunteerApplication::factory()->create(['user_id' => $this->budi->id]);

    $this->actingAs($this->petugas)
        ->post(route('petugas.relawan.update', $application), ['action' => 'tolak'])
        ->assertSessionHasErrors('reject_reason');
    $this->post(route('petugas.relawan.update', $application), ['action' => 'tolak', 'reject_reason' => 'lainnya'])
        ->assertSessionHasErrors('reject_note');

    $this->post(route('petugas.relawan.update', $application), ['action' => 'tolak', 'reject_reason' => 'wajah_beda']);
    expect($application->fresh()->status)->toBe('ditolak')
        ->and($this->budi->fresh()->is_volunteer)->toBeFalse();

    $this->actingAs($this->budi)->get('/relawan')->assertSee('Pengajuan sebelumnya ditolak');
    $this->get('/relawan/daftar')->assertOk();
});

test('foto KTP hanya bisa dibuka petugas', function () {
    giveReportHistory($this->budi, done: 15);
    $this->actingAs($this->budi)->post('/relawan/daftar', volunteerForm());
    $application = VolunteerApplication::sole();
    $photoUrl = route('petugas.relawan.photo', [$application, 'ktp']);

    $this->get($photoUrl)->assertRedirect();
    $this->get(route('petugas.relawan.show', $application))->assertRedirect();

    $this->actingAs($this->petugas)->get($photoUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
});

test('warga membatalkan pengajuan yang menunggu dan fotonya ikut terhapus', function () {
    giveReportHistory($this->budi, done: 15);
    $this->actingAs($this->budi)->post('/relawan/daftar', volunteerForm());
    $ktpPath = VolunteerApplication::sole()->photoPath('ktp');

    $this->get('/relawan')->assertSee('Batalkan pengajuan');
    $this->post('/relawan/batal')->assertRedirect(route('warga.relawan'));

    expect(VolunteerApplication::count())->toBe(0)
        ->and(is_file($ktpPath))->toBeFalse();
    $this->get('/relawan/daftar')->assertOk();
});

test('petugas membatalkan persetujuan dan status relawan dicabut', function () {
    $application = VolunteerApplication::factory()->create(['user_id' => $this->budi->id]);
    $this->actingAs($this->petugas)->post(route('petugas.relawan.update', $application), ['action' => 'setujui']);
    expect($this->budi->fresh()->is_volunteer)->toBeTrue();

    $this->get(route('petugas.relawan.show', $application))->assertSee('Batalkan keputusan');
    $this->post(route('petugas.relawan.update', $application), ['action' => 'batalkan'])
        ->assertRedirect(route('petugas.relawan.show', $application));

    expect($application->fresh()->status)->toBe('menunggu')
        ->and($application->fresh()->reviewed_by)->toBeNull()
        ->and($this->budi->fresh()->is_volunteer)->toBeFalse();
});

<?php

use App\Models\RewardClaim;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
    $this->budi = User::where('email', 'warga@tuntas.test')->first();
    $this->petugas = User::where('email', 'petugas@tuntas.test')->first();
    $this->budi->awardPoints('bonus', 300, 'Poin uji');
});

test('menukar barang membuat klaim dengan kode dan kantor kecamatan tempat ambil', function () {
    $this->actingAs($this->budi)->postJson('/poin/tukar', ['reward' => 1, 'pickup_district' => 'Tembalang'])
        ->assertOk()
        ->assertJsonPath('method', 'ambil')
        ->assertJsonPath('place', 'Kantor Kecamatan Tembalang');

    $claim = RewardClaim::sole();
    expect($claim->status)->toBe('disiapkan')
        ->and($claim->code)->toMatch('/^TNH-[A-Z2-9]{6}$/')
        ->and($this->budi->fresh()->points)->toBe(260);

    $this->get('/poin?tab=klaim')->assertOk()->assertSee($claim->code)->assertSee('Kantor Kecamatan Tembalang');
});

test('menukar barang wajib memilih kecamatan dan pulsa wajib nomor HP yang benar', function () {
    $this->actingAs($this->budi)->postJson('/poin/tukar', ['reward' => 1])->assertJsonValidationErrors('pickup_district');
    $this->postJson('/poin/tukar', ['reward' => 4, 'phone' => '12345'])->assertJsonValidationErrors('phone');

    $this->postJson('/poin/tukar', ['reward' => 4, 'phone' => '081234567890'])->assertOk()->assertJsonPath('place', '0812****7890');
    expect(RewardClaim::sole()->method)->toBe('pulsa');
});

test('warga membatalkan klaim yang masih disiapkan dan poinnya kembali tanpa menaikkan total poin', function () {
    $this->actingAs($this->budi)->postJson('/poin/tukar', ['reward' => 1, 'pickup_district' => 'Tembalang']);
    $claim = RewardClaim::sole();
    $lifetimeBefore = $this->budi->fresh()->lifetime_points;

    $this->post("/poin/klaim/{$claim->code}/batal")->assertRedirect('/poin?tab=klaim');

    expect($claim->fresh()->status)->toBe('dibatalkan')
        ->and($this->budi->fresh()->points)->toBe(300)
        ->and($this->budi->fresh()->lifetime_points)->toBe($lifetimeBefore);
});

test('klaim yang sudah siap diambil tidak bisa dibatalkan warga dan klaim orang lain tidak bisa disentuh', function () {
    $ready = RewardClaim::factory()->readyForPickup()->for($this->budi)->create();
    $other = RewardClaim::factory()->create();

    $this->actingAs($this->budi)->post("/poin/klaim/{$ready->code}/batal")->assertSessionHas('error');
    $this->post("/poin/klaim/{$other->code}/batal")->assertNotFound();

    expect($ready->fresh()->status)->toBe('siap_diambil')->and($other->fresh()->status)->toBe('disiapkan');
});

test('petugas menyiapkan hadiah lalu menyerahkannya setelah kode klaim cocok', function () {
    $claim = RewardClaim::factory()->for($this->budi)->create(['pickup_district' => 'Tembalang']);

    $this->actingAs($this->petugas)->get('/petugas/hadiah')->assertOk()->assertSee('Perlu disiapkan')->assertSee($claim->reward_name);

    $this->post("/petugas/hadiah/{$claim->code}", ['action' => 'siap'])->assertSessionHas('status');
    expect($claim->fresh()->status)->toBe('siap_diambil')
        ->and($claim->fresh()->expires_at->isFuture())->toBeTrue();

    $this->post("/petugas/hadiah/{$claim->code}", ['action' => 'serahkan', 'code' => 'TNH-SALAH1'])->assertSessionHas('error');
    expect($claim->fresh()->status)->toBe('siap_diambil');

    $typed = strtolower(str_replace('TNH-', '', $claim->code));
    $this->get('/petugas/hadiah?kode='.$typed)->assertOk()->assertSee('Serahkan hadiah');
    $this->post("/petugas/hadiah/{$claim->code}", ['action' => 'serahkan', 'code' => $typed])->assertSessionHas('status');

    expect($claim->fresh()->status)->toBe('selesai')->and($claim->fresh()->handled_by)->toBe($this->petugas->id);
});

test('petugas menandai pulsa terkirim', function () {
    $claim = RewardClaim::factory()->pulsa()->for($this->budi)->create();

    $this->actingAs($this->petugas)->post("/petugas/hadiah/{$claim->code}", ['action' => 'kirim'])->assertSessionHas('status');

    expect($claim->fresh()->status)->toBe('selesai');
});

test('hadiah yang tidak diambil sampai batas waktu dibatalkan dan poinnya kembali', function () {
    $claim = RewardClaim::factory()->readyForPickup()->for($this->budi)->create(['expires_at' => now()->subDay()]);
    $before = $this->budi->fresh()->points;

    $this->actingAs($this->budi)->get('/poin?tab=klaim')->assertOk()->assertSee('Tidak diambil sampai batas waktu');

    expect($claim->fresh()->status)->toBe('dibatalkan')
        ->and($this->budi->fresh()->points)->toBe($before + $claim->cost);
});

test('warga diarahkan keluar dari halaman klaim hadiah petugas', function () {
    $claim = RewardClaim::factory()->pulsa()->for($this->budi)->create();

    $this->actingAs($this->budi)->get('/petugas/hadiah')->assertRedirect();
    $this->post("/petugas/hadiah/{$claim->code}", ['action' => 'kirim'])->assertRedirect();

    expect($claim->fresh()->status)->toBe('disiapkan');
});

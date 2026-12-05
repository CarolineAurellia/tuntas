<?php

use App\Http\Controllers\ProfileController;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
    $this->siti = User::where('email', 'siti@tuntas.test')->first();
});

afterEach(function () {
    // Bersihkan foto uji supaya tidak menumpuk di storage
    foreach (glob(ProfileController::photoDirectory().'/'.$this->siti->id.'-*') ?: [] as $file) {
        unlink($file);
    }
});

test('warga melihat profil dengan nik tersamar tanpa deretan angka', function () {
    $this->actingAs($this->siti)->get('/profil')
        ->assertOk()
        ->assertSee('@sitirahma')
        ->assertSee('Penjaga Lingkungan')
        ->assertSee('3374••••••••0002')
        ->assertDontSee('3374026104920002')
        ->assertDontSee('Sudah dibersihkan')
        ->assertDontSee('Poin kamu')
        ->assertSee('Tambah foto')
        ->assertDontSee('Akurasi');
});

test('warga dapat mengganti username', function () {
    $this->actingAs($this->siti)->put('/profil', ['username' => 'Siti.Semarang'])
        ->assertRedirect('/profil')
        ->assertSessionHasNoErrors();

    expect($this->siti->fresh()->username)->toBe('siti.semarang');
});

test('username yang sudah dipakai ditolak', function () {
    $this->actingAs($this->siti)->put('/profil', ['username' => 'budisantoso'])
        ->assertSessionHasErrors('username');
});

test('warga dapat mengganti password dengan password lama yang benar', function () {
    $this->actingAs($this->siti)->put('/profil/password', [
        'current_password' => 'password',
        'password' => 'baru12345',
        'password_confirmation' => 'baru12345',
    ])->assertRedirect('/profil')->assertSessionHasNoErrors();

    expect(Hash::check('baru12345', $this->siti->fresh()->password))->toBeTrue();
});

test('ganti password ditolak jika password lama salah', function () {
    $this->actingAs($this->siti)->put('/profil/password', [
        'current_password' => 'salah123',
        'password' => 'baru12345',
        'password_confirmation' => 'baru12345',
    ])->assertSessionHasErrorsIn('password', 'current_password');
});

test('petugas tidak membuka profil warga', function () {
    $petugas = User::where('email', 'petugas@tuntas.test')->first();

    $this->actingAs($petugas)->get('/profil')->assertRedirect('/petugas/ringkasan');
});

test('warga dapat memasang foto profil dan hanya dia yang bisa melihatnya', function () {
    $this->actingAs($this->siti)
        ->post('/profil/foto', ['photo' => UploadedFile::fake()->image('saya.png', 300, 300)])
        ->assertRedirect('/profil')
        ->assertSessionHasNoErrors();

    $avatar = $this->siti->fresh()->avatar;
    expect($avatar)->toStartWith('avatars/'.$this->siti->id.'-')->toEndWith('.png');
    expect(ProfileController::photoPath($avatar))->toBeFile();

    $this->get('/profil/foto')->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get('/profil')->assertSee('Ganti foto')->assertSee('Hapus');
});

test('foto profil yang bukan gambar ditolak', function () {
    $this->actingAs($this->siti)
        ->post('/profil/foto', ['photo' => UploadedFile::fake()->createWithContent('palsu.jpg', 'bukan gambar')])
        ->assertSessionHasErrorsIn('photo', 'photo');

    expect($this->siti->fresh()->avatar)->toBeNull();
});

test('mengganti lalu menghapus foto profil membersihkan file lama', function () {
    $this->actingAs($this->siti);

    $this->post('/profil/foto', ['photo' => UploadedFile::fake()->image('a.jpg')]);
    $first = $this->siti->fresh()->avatar;
    $this->post('/profil/foto', ['photo' => UploadedFile::fake()->image('b.jpg')]);
    $second = $this->siti->fresh()->avatar;

    expect(ProfileController::photoPath($first))->not->toBeFile();
    expect(ProfileController::photoPath($second))->toBeFile();

    $this->delete('/profil/foto')->assertRedirect('/profil');
    expect(ProfileController::photoPath($second))->not->toBeFile();
    expect($this->siti->fresh()->avatar)->toBeNull();
    $this->get('/profil/foto')->assertNotFound();
});

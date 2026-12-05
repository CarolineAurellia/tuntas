<?php

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
    $this->warga = User::where('email', 'warga@tuntas.test')->first();
    config(['services.gemini.key' => 'kunci-uji']);
});

test('foto dianalisis dan mengembalikan saran kategori', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'outputs' => [['type' => 'text', 'text' => json_encode([
                'category' => 'saluran_air', 'confidence' => 87.4, 'is_trash' => true,
                'severity' => 'sedang', 'description' => 'Sampah plastik menyumbat saluran air.',
            ])]],
        ]),
    ]);

    $this->actingAs($this->warga)
        ->post('/lapor/analisis', ['photo' => UploadedFile::fake()->image('sampah.jpg')])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'category' => 'saluran_air',
            'label' => 'Sampah di saluran air/sungai',
            'confidence' => 87,
            'severity' => 'sedang',
        ]);

    Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'kunci-uji')
        && $request['input'][1]['type'] === 'image');
});

test('tanpa kunci API, analisis gagal dengan rapi', function () {
    config(['services.gemini.key' => null]);

    $this->actingAs($this->warga)
        ->post('/lapor/analisis', ['photo' => UploadedFile::fake()->image('sampah.jpg')])
        ->assertStatus(503)
        ->assertJson(['ok' => false, 'message' => 'Kategori belum terdeteksi, pilih manual.']);
});

test('kuota AI habis dianggap gagal', function () {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota'], 429)]);

    $this->actingAs($this->warga)
        ->post('/lapor/analisis', ['photo' => UploadedFile::fake()->image('sampah.jpg')])
        ->assertJson(['ok' => false]);
});

test('kategori di luar daftar dianggap gagal', function () {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['output_text' => '{"category":"kucing"}'])]);

    $this->actingAs($this->warga)
        ->post('/lapor/analisis', ['photo' => UploadedFile::fake()->image('sampah.jpg')])
        ->assertJson(['ok' => false]);
});

test('file selain gambar ditolak', function () {
    $this->actingAs($this->warga)
        ->postJson('/lapor/analisis', ['photo' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')])
        ->assertStatus(422);
});

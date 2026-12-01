<?php

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DemoAccountsSeeder::class);
});

test('halaman login dapat dibuka', function () {
    $response = $this->get('/login');
    $response->assertStatus(200);
});

test('warga dapat login dan diarahkan ke beranda', function () {
    $user = User::where('email', 'warga@tuntas.test')->first();

    $response = $this->post('/login', [
        'email' => 'warga@tuntas.test',
        'password' => 'password',
    ]);

    $response->assertRedirect('/beranda');
    $this->assertAuthenticatedAs($user);
});

test('petugas dapat login dan diarahkan ke petugas ringkasan', function () {
    $petugas = User::where('email', 'petugas@tuntas.test')->first();

    $response = $this->post('/login', [
        'email' => 'petugas@tuntas.test',
        'password' => 'password',
    ]);

    $response->assertRedirect('/petugas/ringkasan');
    $this->assertAuthenticatedAs($petugas);
});

test('relawan dapat login dan mengakses beranda warga', function () {
    $relawan = User::where('email', 'relawan@tuntas.test')->first();

    $response = $this->post('/login', [
        'email' => 'relawan@tuntas.test',
        'password' => 'password',
    ]);

    $response->assertRedirect('/beranda');
    $this->assertAuthenticatedAs($relawan);
});

test('warga ditolak mengakses halaman petugas dan diarahkan kembali ke beranda', function () {
    $user = User::where('email', 'warga@tuntas.test')->first();

    $response = $this->actingAs($user)->get('/petugas/ringkasan');
    $response->assertRedirect('/beranda');
});

test('petugas ditolak mengakses halaman warga dan diarahkan ke ringkasan', function () {
    $petugas = User::where('email', 'petugas@tuntas.test')->first();

    $response = $this->actingAs($petugas)->get('/beranda');
    $response->assertRedirect('/petugas/ringkasan');
});

test('login gagal jika password salah dan menampilkan error', function () {
    $response = $this->post('/login', [
        'email' => 'warga@tuntas.test',
        'password' => 'password_salah',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('pengguna dapat logout dan diarahkan ke login', function () {
    $user = User::where('email', 'warga@tuntas.test')->first();

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect('/login');
    $this->assertGuest();
});

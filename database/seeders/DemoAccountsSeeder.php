<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    /**
     * Jalankan seeder akun demo untuk juri:
     * - 1 warga tier 1 (Budi Santoso)
     * - 1 warga tier 3 (Siti Rahmawati)
     * - 1 petugas (Hendra Setiawan)
     * - 1 relawan (Dewi Lestari)
     * Password semua akun: password
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // 1. Warga Tier 1 (Warga Peduli)
        User::updateOrCreate(
            ['email' => 'warga@tuntas.test'],
            [
                'name' => 'Budi Santoso',
                'username' => 'budisantoso',
                'password' => $defaultPassword,
                'role' => 'warga',
                'nik_encrypted' => Crypt::encryptString('3374011708950001'),
                'nik_hash' => hash('sha256', '3374011708950001'),
                'birth_date' => '1995-08-17',
                'gender' => 'L',
                'points' => 25,
                'lifetime_points' => 25,
                'tier' => 1,
                'verification_level' => 'dasar',
                'is_volunteer' => false,
            ]
        );

        // 2. Warga Tier 3 (Penjaga Lingkungan)
        User::updateOrCreate(
            ['email' => 'siti@tuntas.test'],
            [
                'name' => 'Siti Rahmawati',
                'username' => 'sitirahma',
                'password' => $defaultPassword,
                'role' => 'warga',
                'nik_encrypted' => Crypt::encryptString('3374026104920002'),
                'nik_hash' => hash('sha256', '3374026104920002'),
                'birth_date' => '1992-04-21',
                'gender' => 'P',
                'points' => 180,
                'lifetime_points' => 220,
                'tier' => 3,
                'verification_level' => 'dasar',
                'is_volunteer' => false,
            ]
        );

        // 3. Petugas Lapangan
        User::updateOrCreate(
            ['email' => 'petugas@tuntas.test'],
            [
                'name' => 'Hendra Setiawan',
                'username' => 'hendra_petugas',
                'password' => $defaultPassword,
                'role' => 'petugas',
                'birth_date' => '1988-11-10',
                'gender' => 'L',
                'points' => 0,
                'lifetime_points' => 0,
                'tier' => 1,
                'verification_level' => 'dasar',
            ]
        );

        // 4. Relawan (Warga Terpercaya - Relawan Tuntas Tier 4)
        User::updateOrCreate(
            ['email' => 'relawan@tuntas.test'],
            [
                'name' => 'Dewi Lestari',
                'username' => 'dewi_relawan',
                'password' => $defaultPassword,
                'role' => 'relawan',
                'nik_encrypted' => Crypt::encryptString('3374035503900003'),
                'nik_hash' => hash('sha256', '3374035503900003'),
                'birth_date' => '1990-03-15',
                'gender' => 'P',
                'points' => 320,
                'lifetime_points' => 350,
                'tier' => 4,
                'verification_level' => 'lanjutan',
                'is_volunteer' => true,
                // Akurasi dihitung DemoReportsSeeder dari riwayat penilaian, bukan angka tetap
                'volunteer_accuracy' => null,
            ]
        );

        // Akun demo dianggap sudah verifikasi email supaya bisa langsung dipakai juri
        User::whereIn('email', ['warga@tuntas.test', 'siti@tuntas.test', 'petugas@tuntas.test', 'relawan@tuntas.test'])
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }
}

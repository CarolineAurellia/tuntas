<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Jalankan seeder database aplikasi.
     */
    public function run(): void
    {
        $this->call([
            DemoAccountsSeeder::class,
            DemoReportsSeeder::class,
        ]);
    }
}

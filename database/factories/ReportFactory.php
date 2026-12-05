<?php

namespace Database\Factories;

use App\Http\Controllers\ReportAnalysisController;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Laporan baru berstatus Menunggu dicek di sekitar pusat Kota Semarang.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'TN-'.fake()->unique()->numerify('2026####-####'),
            'user_id' => User::factory(),
            'category' => fake()->randomElement(array_keys(ReportAnalysisController::CATEGORIES)),
            'description' => fake()->sentence(10),
            'address' => 'Jl. '.fake()->streetName().', Semarang',
            'landmark' => 'Dekat '.fake()->randomElement(['halte', 'warung', 'musala', 'taman', 'jembatan']),
            'district' => fake()->randomElement(Report::DISTRICTS),
            'lat' => fake()->randomFloat(5, -7.06, -6.96),
            'lng' => fake()->randomFloat(5, 110.36, 110.46),
            'photo_path' => 'demo/hero.jpg',
            'status' => 'menunggu',
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (): array => ['status' => 'diverifikasi', 'verified_at' => now()]);
    }

    public function processing(): static
    {
        return $this->state(fn (): array => ['status' => 'diproses', 'verified_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => 'tuntas',
            'verified_at' => now(),
            'completed_at' => now(),
            'completion_type' => 'ditangani_petugas',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => ['status' => 'ditolak', 'reject_reason' => 'foto_tidak_jelas']);
    }
}

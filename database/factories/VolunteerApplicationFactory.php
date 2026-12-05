<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VolunteerApplication>
 */
class VolunteerApplicationFactory extends Factory
{
    /**
     * Pengajuan baru yang menunggu diperiksa petugas.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'district' => fake()->randomElement(Report::DISTRICTS),
            'motivation' => 'Ingin membantu petugas menyaring laporan di sekitar rumah.',
            'ktp_photo_path' => 'volunteers/contoh-ktp.jpg',
            'selfie_photo_path' => 'volunteers/contoh-swafoto.jpg',
            'status' => 'menunggu',
        ];
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => 'ditolak',
            'reviewed_at' => now(),
            'reject_reason' => 'ktp_buram',
        ]);
    }
}

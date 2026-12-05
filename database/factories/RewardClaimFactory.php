<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\RewardClaim;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RewardClaim>
 */
class RewardClaimFactory extends Factory
{
    /**
     * Klaim hadiah barang yang baru ditukar dan sedang disiapkan petugas.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reward_id' => 1,
            'reward_name' => 'Sedotan bambu',
            'cost' => 40,
            'code' => RewardClaim::newCode(),
            'method' => 'ambil',
            'pickup_district' => fake()->randomElement(Report::DISTRICTS),
            'status' => 'disiapkan',
        ];
    }

    public function readyForPickup(): static
    {
        return $this->state(fn (): array => [
            'status' => 'siap_diambil',
            'ready_at' => now(),
            'expires_at' => now()->addDays(RewardClaim::PICKUP_DAYS),
        ]);
    }

    public function pulsa(): static
    {
        return $this->state(fn (): array => [
            'reward_id' => 4,
            'reward_name' => 'Pulsa Rp10.000',
            'cost' => 100,
            'method' => 'pulsa',
            'pickup_district' => null,
            'phone' => '081234567890',
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PointTransaction>
 */
class PointTransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'report_id' => null,
            'type' => 'report_verified',
            'amount' => PointTransaction::REPORT_VERIFIED,
            'description' => 'Laporan diverifikasi petugas',
        ];
    }
}

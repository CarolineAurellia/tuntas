<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\ReportLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportLog>
 */
class ReportLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'report_id' => Report::factory(),
            'user_id' => null,
            'status' => 'menunggu',
            'note' => 'Laporan terkirim.',
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VolunteerReview>
 */
class VolunteerReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'report_id' => Report::factory(),
            'user_id' => User::factory()->state(['role' => 'relawan', 'is_volunteer' => true]),
            'verdict' => 'layak',
        ];
    }
}

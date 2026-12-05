<?php

namespace App\Models;

use Database\Factories\VolunteerReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penilaian awal relawan. Hanya saran, keputusan akhir tetap di petugas (PRD bagian 6).
 */
#[Fillable(['report_id', 'user_id', 'verdict', 'reason', 'suggested_category', 'duplicate_code', 'note', 'agreed_by_officer'])]
class VolunteerReview extends Model
{
    /** @use HasFactory<VolunteerReviewFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'agreed_by_officer' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

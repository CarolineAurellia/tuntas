<?php

namespace App\Models;

use Database\Factories\VolunteerApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan warga menjadi relawan.
 *
 * Syarat sebelum boleh mengajukan (pelapor aktif): minimal 5 laporan tuntas dan minimal 85% laporan yang
 * sudah diputuskan berakhir tuntas (bukan ditolak). Laporan yang masih berjalan tidak dihitung.
 * Pengajuan berisi foto KTP dan swafoto memegang KTP; petugas mencocokkan keduanya dengan data akun.
 */
#[Fillable([
    'user_id', 'district', 'motivation', 'ktp_photo_path', 'selfie_photo_path', 'status',
    'reviewed_by', 'reviewed_at', 'reject_reason', 'reject_note',
])]
class VolunteerApplication extends Model
{
    /** @use HasFactory<VolunteerApplicationFactory> */
    use HasFactory;

    public const MIN_DONE_REPORTS = 15;

    public const MIN_DONE_RATE = 85;

    /** @var array<string, string> */
    public const REJECT_REASONS = [
        'ktp_buram' => 'Foto KTP tidak jelas atau terpotong',
        'data_beda' => 'Nama atau NIK di KTP berbeda dengan data akun',
        'wajah_beda' => 'Wajah di swafoto tidak sesuai dengan foto KTP',
        'lainnya' => 'Alasan lain',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Folder privat foto KTP dan swafoto (tidak bisa dibuka langsung dari web).
     */
    public static function photoDirectory(): string
    {
        return storage_path('app/private/volunteers');
    }

    public function photoPath(string $kind): ?string
    {
        $stored = $kind === 'swafoto' ? $this->selfie_photo_path : $this->ktp_photo_path;

        return $stored ? self::photoDirectory().DIRECTORY_SEPARATOR.basename($stored) : null;
    }

    /**
     * Hapus foto KTP dan swafoto dari folder privat.
     */
    public function deletePhotos(): void
    {
        foreach (['ktp', 'swafoto'] as $kind) {
            $path = $this->photoPath($kind);
            if ($path && is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function rejectReasonLabel(): ?string
    {
        return $this->reject_reason ? (self::REJECT_REASONS[$this->reject_reason] ?? $this->reject_reason) : null;
    }
}

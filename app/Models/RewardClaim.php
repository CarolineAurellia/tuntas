<?php

namespace App\Models;

use Database\Factories\RewardClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Klaim hadiah hasil tukar poin.
 *
 * Alur:
 * - Diambil: Disiapkan -> Siap diambil (batas 14 hari) -> Selesai saat petugas mencocokkan kode di kantor kecamatan.
 * - Pulsa: Disiapkan -> Selesai saat petugas menandai pulsa terkirim.
 * Warga boleh membatalkan selama masih Disiapkan; poin kembali utuh. Yang tidak diambil sampai batasnya juga
 * dibatalkan otomatis dan poinnya kembali.
 */
#[Fillable([
    'user_id', 'reward_id', 'reward_name', 'cost', 'code', 'method', 'pickup_district', 'phone', 'status',
    'handled_by', 'ready_at', 'expires_at', 'completed_at', 'cancelled_at', 'cancel_reason',
])]
class RewardClaim extends Model
{
    /** @use HasFactory<RewardClaimFactory> */
    use HasFactory;

    /** Lama hadiah boleh diambil setelah siap (hari). */
    public const PICKUP_DAYS = 14;

    /** Status yang masih berjalan (mengurangi stok dan tampil di daftar kerja petugas). */
    public const OPEN_STATUSES = ['disiapkan', 'siap_diambil'];

    /** Huruf kode tanpa yang mudah tertukar (0/O, 1/I/L). */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost' => 'integer',
            'reward_id' => 'integer',
            'ready_at' => 'datetime',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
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
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Kode klaim unik, contoh TNH-7K2Q9M.
     */
    public static function newCode(): string
    {
        do {
            $code = 'TNH-'.collect(range(1, 6))->map(fn (): string => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])->implode('');
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Rapikan kode yang diketik petugas: huruf besar, tanpa spasi, awalan TNH- boleh tidak ditulis.
     */
    public static function normalizeCode(string $input): string
    {
        $code = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');

        return 'TNH-'.Str::after($code, 'TNH');
    }

    /**
     * Batalkan klaim yang tidak diambil sampai batasnya, poin dikembalikan.
     */
    public static function expireOverdue(): void
    {
        static::query()
            ->where('status', 'siap_diambil')
            ->where('expires_at', '<', now())
            ->get()
            ->each(fn (RewardClaim $claim) => $claim->cancel('Tidak diambil sampai batas waktu'));
    }

    public function isPickup(): bool
    {
        return $this->method === 'ambil';
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function canBeCancelledByOwner(): bool
    {
        return $this->status === 'disiapkan';
    }

    /**
     * Batalkan klaim dan kembalikan poinnya (tidak menambah total poin untuk gelar).
     */
    public function cancel(string $reason): void
    {
        DB::transaction(function () use ($reason): void {
            $this->update(['status' => 'dibatalkan', 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            $this->user->awardPoints('reward_refund', $this->cost, 'Poin kembali: '.$this->reward_name.' (kode '.$this->code.')');
        });
    }

    /**
     * Label, ikon, dan kelas warna untuk tiap status.
     *
     * @return array{label: string, icon: string, class: string}
     */
    public function statusMeta(): array
    {
        return match ($this->status) {
            'disiapkan' => ['label' => 'Sedang disiapkan', 'icon' => 'ph-package', 'class' => 'status-diproses'],
            'siap_diambil' => ['label' => 'Siap diambil', 'icon' => 'ph-storefront', 'class' => 'status-diverifikasi'],
            'selesai' => ['label' => $this->isPickup() ? 'Sudah diambil' : 'Terkirim', 'icon' => 'ph-check-circle', 'class' => 'status-tuntas'],
            default => ['label' => 'Dibatalkan', 'icon' => 'ph-x-circle', 'class' => 'status-menunggu'],
        };
    }

    /**
     * Nomor HP disamarkan untuk tampilan, contoh 0812****7890.
     */
    public function maskedPhone(): ?string
    {
        return $this->phone ? substr($this->phone, 0, 4).str_repeat('*', max(0, strlen($this->phone) - 8)).substr($this->phone, -4) : null;
    }
}

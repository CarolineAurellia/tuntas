<?php

namespace App\Models;

use Database\Factories\PointTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan poin masuk (positif) atau ditukar (negatif). Saldo pengguna selalu dihitung dari tabel ini.
 */
#[Fillable(['user_id', 'report_id', 'type', 'amount', 'description', 'created_at'])]
class PointTransaction extends Model
{
    /** @use HasFactory<PointTransactionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** Poin sesuai PRD bagian 5. */
    public const REPORT_VERIFIED = 10;

    public const REPORT_COMPLETED = 5;

    public const SUPPORT_VERIFIED = 1;

    /** Batas poin dukungan per hari. */
    public const SUPPORT_DAILY_LIMIT = 5;

    /**
     * Hadiah yang bisa ditukar. Sisa stok = stok awal dikurangi klaim yang tidak dibatalkan.
     * method: "ambil" (diambil di kantor kecamatan dengan kode klaim) atau "pulsa" (dikirim ke nomor HP).
     *
     * @var array<int, array{name: string, desc: string, cost: int, stock: int, icon: string, method: string}>
     */
    public const REWARDS = [
        1 => ['name' => 'Sedotan bambu', 'desc' => 'Satu set isi 4 dengan sikat pembersih', 'cost' => 40, 'stock' => 25, 'icon' => 'ph-leaf', 'method' => 'ambil'],
        2 => ['name' => 'Bibit tanaman', 'desc' => 'Bibit pohon buah untuk ditanam di rumah', 'cost' => 50, 'stock' => 40, 'icon' => 'ph-plant', 'method' => 'ambil'],
        3 => ['name' => 'Tas belanja kain', 'desc' => 'Tas lipat untuk belanja tanpa plastik', 'cost' => 80, 'stock' => 18, 'icon' => 'ph-tote', 'method' => 'ambil'],
        4 => ['name' => 'Pulsa Rp10.000', 'desc' => 'Untuk semua operator, dikirim ke nomor HP Anda', 'cost' => 100, 'stock' => 30, 'icon' => 'ph-device-mobile', 'method' => 'pulsa'],
        5 => ['name' => 'Botol minum lipat', 'desc' => 'Silikon tahan panas, 500 ml', 'cost' => 120, 'stock' => 0, 'icon' => 'ph-drop', 'method' => 'ambil'],
        6 => ['name' => 'Tumbler stainless', 'desc' => 'Menjaga minuman tetap dingin sampai 12 jam', 'cost' => 150, 'stock' => 12, 'icon' => 'ph-coffee', 'method' => 'ambil'],
        7 => ['name' => 'Voucher makan UMKM', 'desc' => 'Voucher fisik senilai Rp25.000 untuk warung mitra Tuntas', 'cost' => 200, 'stock' => 10, 'icon' => 'ph-bowl-food', 'method' => 'ambil'],
        8 => ['name' => 'Kaos Tuntas', 'desc' => 'Kaos katun dengan logo Tuntas', 'cost' => 250, 'stock' => 8, 'icon' => 'ph-t-shirt', 'method' => 'ambil'],
    ];

    /**
     * Daftar hadiah beserta sisa stoknya.
     *
     * @return list<array{id: int, name: string, desc: string, cost: int, stock: int, icon: string, method: string}>
     */
    public static function rewardsWithStock(): array
    {
        $claimed = RewardClaim::query()
            ->where('status', '!=', 'dibatalkan')
            ->selectRaw('reward_id, count(*) as total')
            ->groupBy('reward_id')
            ->pluck('total', 'reward_id');

        return collect(self::REWARDS)->map(fn (array $reward, int $id): array => [
            'id' => $id,
            ...$reward,
            'stock' => max(0, $reward['stock'] - (int) ($claimed[$id] ?? 0)),
        ])->values()->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'created_at' => 'datetime',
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
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}

<?php

namespace App\Models;

use App\Http\Controllers\ReportAnalysisController;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Laporan sampah warga (PRD bagian 7).
 */
#[Fillable([
    'code',
    'user_id',
    'category',
    'description',
    'address',
    'landmark',
    'kelurahan',
    'district',
    'lat',
    'lng',
    'gps_accuracy',
    'photo_path',
    'photo_hash',
    'context_photo_path',
    'ai_category',
    'ai_confidence',
    'status',
    'duplicate_of_id',
    'handled_by',
    'reject_reason',
    'reject_note',
    'completion_type',
    'completion_note',
    'proof_path',
    'supports_count',
    'verified_at',
    'completed_at',
    'created_at',
])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory, SoftDeletes;

    /** Status yang masih perlu dikerjakan petugas. */
    public const ACTIVE_STATUSES = ['menunggu', 'diverifikasi', 'diproses'];

    /** Status yang boleh tampil di peta dan halaman publik (PRD: Menunggu dicek dan Ditolak tidak tampil). */
    public const PUBLIC_STATUSES = ['diverifikasi', 'diproses', 'tuntas'];

    /** Hanya laporan yang sudah diverifikasi dan belum dikerjakan yang bisa didukung warga lain. */
    public const SUPPORTABLE_STATUSES = ['diverifikasi'];

    /** Batas waktu layanan: laporan dicek petugas paling lambat 24 jam, tuntas paling lambat 3 hari sejak dilaporkan. */
    public const SLA_CHECK_HOURS = 24;

    public const SLA_DONE_DAYS = 3;

    /** 16 kecamatan Kota Semarang. */
    public const DISTRICTS = [
        'Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan',
        'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara',
        'Tembalang', 'Tugu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'gps_accuracy' => 'integer',
            'ai_confidence' => 'integer',
            'supports_count' => 'integer',
            'verified_at' => 'datetime',
            'completed_at' => 'datetime',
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
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'duplicate_of_id');
    }

    /**
     * @return HasMany<ReportLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ReportLog::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function supporters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'report_supports')->withPivot('created_at');
    }

    /**
     * @return HasMany<VolunteerReview, $this>
     */
    public function volunteerReviews(): HasMany
    {
        return $this->hasMany(VolunteerReview::class);
    }

    /**
     * Laporan yang boleh dilihat publik (peta, statistik).
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->whereIn('status', self::PUBLIC_STATUSES);
    }

    /**
     * Laporan yang masih berjalan (belum tuntas atau ditolak).
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * Nomor laporan berikutnya untuk hari ini, contoh TN-20261205-0012.
     */
    public static function nextCode(): string
    {
        $prefix = 'TN-'.now()->format('Ymd').'-';
        $last = static::withTrashed()->where('code', 'like', $prefix.'%')->max('code');
        $number = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    public function categoryName(): string
    {
        return ReportAnalysisController::CATEGORIES[$this->category] ?? $this->category;
    }

    /**
     * Alamat foto laporan. Data contoh memakai gambar bawaan di public/images.
     */
    public function photoUrl(string $kind = 'photo'): ?string
    {
        $path = match ($kind) {
            'context' => $this->context_photo_path,
            'proof' => $this->proof_path,
            default => $this->photo_path,
        };

        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'demo/')) {
            return asset('images/'.substr($path, 5));
        }

        // File hilang dari disk: tampilkan ikon pengganti, bukan kotak kosong
        $file = \App\Http\Controllers\ReportController::photoPath($path);
        if ($file !== null && ! is_file($file)) {
            return null;
        }

        // ?v= berubah setiap kali file foto berganti, supaya browser tidak memakai foto lama dari cache
        return route('laporan.foto', ['report' => $this->code, 'kind' => $kind, 'v' => substr(md5($path), 0, 8)]);
    }

    /**
     * Laporan masih boleh dihapus pemiliknya selama belum dicek petugas.
     */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->user_id === $user->id && $this->status === 'menunggu';
    }

    /**
     * Warga lain boleh mendukung laporan yang masih berjalan, bukan laporannya sendiri.
     */
    /**
     * Batas waktu tahap yang sedang berjalan: dicek (Menunggu dicek) atau tuntas (Diverifikasi, Diproses).
     * Null untuk laporan yang sudah selesai atau ditolak.
     */
    public function deadline(): ?\Carbon\CarbonInterface
    {
        return match ($this->status) {
            'menunggu' => $this->created_at->copy()->addHours(self::SLA_CHECK_HOURS),
            'diverifikasi', 'diproses' => $this->created_at->copy()->addDays(self::SLA_DONE_DAYS),
            default => null,
        };
    }

    public function isOverdue(): bool
    {
        return $this->deadline()?->isPast() ?? false;
    }

    /** Untuk laporan tuntas: apakah selesai dalam batas waktu. Null jika belum tuntas. */
    public function finishedOnTime(): ?bool
    {
        if ($this->status !== 'tuntas' || $this->completed_at === null) {
            return null;
        }

        return $this->completed_at->lte($this->created_at->copy()->addDays(self::SLA_DONE_DAYS));
    }

    /** Keterangan batas waktu untuk ditampilkan, misalnya "Target tuntas 19 Des, 16.56" atau "Lewat batas 2 hari". */
    public function deadlineLabel(): ?string
    {
        $deadline = $this->deadline();
        if ($deadline === null) {
            return null;
        }
        $what = $this->status === 'menunggu' ? 'dicek' : 'tuntas';

        return $deadline->isPast()
            ? 'Lewat batas '.$what.' '.$deadline->locale('id')->diffForHumans(now(), ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 1])
            : 'Target '.$what.' '.$deadline->locale('id')->translatedFormat('j M, H.i');
    }

    public function canBeSupportedBy(User $user): bool
    {
        return $this->user_id !== $user->id && in_array($this->status, self::SUPPORTABLE_STATUSES, true);
    }

    /**
     * Jarak ke laporan lain dalam meter (rumus haversine).
     */
    public function distanceTo(float $lat, float $lng): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat - $this->lat);
        $dLng = deg2rad($lng - $this->lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($this->lat)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** Radius cek ganda untuk kategori yang sama (meter, PRD bagian 7). */
    public const DUPLICATE_RADIUS = 50;

    /** Titik yang hampir berimpit dianggap sama walau kategorinya berbeda (meter, selisih GPS). */
    public const SAME_SPOT_RADIUS = 20;

    /**
     * Laporan aktif yang kemungkinan sama dengan laporan baru (cek laporan ganda, PRD bagian 7):
     * - foto yang sama persis (sidik foto sama), di mana pun titiknya;
     * - titik hampir berimpit (≤ 20 m), apa pun kategorinya;
     * - kategori sama dalam radius 50 m.
     * Jarak ada di atribut "distance" (meter) dan alasannya di "match" (foto, titik, kategori).
     * Urutan: foto sama lebih dulu, lalu yang terdekat.
     *
     * @return Collection<int, Report>
     */
    public static function nearbyDuplicates(float $lat, float $lng, string $category, ?string $photoHash = null): Collection
    {
        $delta = 0.001; // kira-kira 110 m, disaring lagi dengan jarak sebenarnya

        return static::query()
            ->active()
            ->where(function (Builder $query) use ($lat, $lng, $delta, $photoHash): void {
                $query->where(fn (Builder $box) => $box
                    ->whereBetween('lat', [$lat - $delta, $lat + $delta])
                    ->whereBetween('lng', [$lng - $delta, $lng + $delta]));

                if ($photoHash) {
                    $query->orWhere('photo_hash', $photoHash);
                }
            })
            ->get()
            ->each(function (Report $report) use ($lat, $lng, $category, $photoHash): void {
                $distance = (int) round($report->distanceTo($lat, $lng));
                $report->setAttribute('distance', $distance);
                $report->setAttribute('match', match (true) {
                    $photoHash !== null && $report->photo_hash === $photoHash => 'foto',
                    $distance <= self::SAME_SPOT_RADIUS => 'titik',
                    $report->category === $category && $distance <= self::DUPLICATE_RADIUS => 'kategori',
                    default => null,
                });
            })
            ->filter(fn (Report $report): bool => $report->match !== null)
            ->sortBy([fn (Report $a, Report $b): int => ($a->match === 'foto' ? 0 : 1) <=> ($b->match === 'foto' ? 0 : 1), ['distance', 'asc']])
            ->values();
    }

    /**
     * Judul singkat untuk daftar, contoh "Saluran air Jl. Pandanaran".
     */
    public function title(): string
    {
        $prefix = match ($this->category) {
            'saluran_air' => 'Saluran air',
            'fasilitas_umum' => 'Sampah',
            'tempat_sampah_rusak' => 'Tempat sampah',
            default => 'Tumpukan sampah',
        };

        $place = trim(explode(',', (string) $this->address)[0]);

        return $place !== '' ? $prefix.' '.$place : $prefix.' di '.$this->district;
    }

    /**
     * Unit petugas yang menangani wilayah laporan.
     */
    public function unitName(): string
    {
        return 'Petugas UPT Kebersihan '.$this->district;
    }

    /**
     * Antrean penilaian relawan: laporan Menunggu dicek milik orang lain yang belum ia nilai.
     * Urutan diacak per relawan supaya pembagian laporan merata (PRD bagian 6).
     *
     * @return Collection<int, Report>
     */
    public static function volunteerQueueFor(User $user): Collection
    {
        return static::query()
            ->where('status', 'menunggu')
            ->where('user_id', '!=', $user->id)
            ->whereDoesntHave('volunteerReviews', fn (Builder $query) => $query->where('user_id', $user->id))
            ->oldest()
            ->get()
            ->shuffle($user->id)
            ->values();
    }
}

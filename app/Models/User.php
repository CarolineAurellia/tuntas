<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role',
    'nik_encrypted',
    'nik_hash',
    'birth_date',
    'gender',
    'avatar',
    'points',
    'lifetime_points',
    'tier',
    'verification_level',
    'is_volunteer',
    'volunteer_accuracy',
    'show_public_profile',
])]
#[Hidden(['password', 'remember_token', 'nik_encrypted', 'nik_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Tipe data bawaan atribut (casting).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
            'points' => 'integer',
            'lifetime_points' => 'integer',
            'tier' => 'integer',
            'is_volunteer' => 'boolean',
            'show_public_profile' => 'boolean',
            'volunteer_accuracy' => 'decimal:2',
        ];
    }

    /**
     * Cek apakah pengguna memiliki peran tertentu.
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Cek apakah pengguna adalah petugas.
     */
    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }

    /**
     * Akun demo untuk juri (email @tuntas.test dari seeder): password-nya tidak bisa direset dan
     * akunnya tidak bisa dihapus, supaya demo tetap bisa dicoba siapa saja.
     */
    public function isDemoAccount(): bool
    {
        return str_ends_with(strtolower($this->email), '@tuntas.test');
    }

    /**
     * Cek apakah pengguna adalah warga.
     */
    public function isWarga(): bool
    {
        return $this->role === 'warga';
    }

    /**
     * Gelar sesuai tier (PRD bagian 5).
     */
    public function tierTitle(): string
    {
        return match ((int) $this->tier) {
            2 => 'Pelapor Aktif',
            3 => 'Penjaga Lingkungan',
            4 => 'Relawan Tuntas',
            default => 'Warga Peduli',
        };
    }

    /**
     * Ambang total poin untuk tier berikutnya, null jika sudah tier tertinggi.
     *
     * @return array{title: string, points: int}|null
     */
    public function nextTier(): ?array
    {
        return match ((int) $this->tier) {
            1 => ['title' => 'Pelapor Aktif', 'points' => 50],
            2 => ['title' => 'Penjaga Lingkungan', 'points' => 150],
            3 => ['title' => 'Relawan Tuntas', 'points' => 300],
            default => null,
        };
    }

    /**
     * Alamat foto profil (hanya untuk pemiliknya), null jika belum ada foto.
     * Nama file ikut di query supaya browser memuat foto baru setelah diganti.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? route('warga.profil.photo', ['v' => substr(md5($this->avatar), 0, 8)]) : null;
    }

    /**
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * @return HasMany<PointTransaction, $this>
     */
    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    /**
     * @return HasMany<RewardClaim, $this>
     */
    public function rewardClaims(): HasMany
    {
        return $this->hasMany(RewardClaim::class);
    }

    /**
     * Laporan warga lain yang didukung pengguna ini.
     *
     * @return BelongsToMany<Report, $this>
     */
    public function supportedReports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'report_supports')->withPivot('created_at');
    }

    /**
     * @return HasMany<VolunteerReview, $this>
     */
    public function volunteerReviews(): HasMany
    {
        return $this->hasMany(VolunteerReview::class);
    }

    /**
     * Relawan boleh menilai laporan Menunggu dicek (PRD bagian 6).
     */
    public function isVolunteer(): bool
    {
        return $this->role === 'relawan' || $this->is_volunteer;
    }

    /**
     * @return HasMany<VolunteerApplication, $this>
     */
    public function volunteerApplications(): HasMany
    {
        return $this->hasMany(VolunteerApplication::class);
    }

    /**
     * Pengajuan relawan terbaru (null jika belum pernah mengajukan).
     */
    public function latestVolunteerApplication(): ?VolunteerApplication
    {
        return $this->volunteerApplications()->latest()->latest('id')->first();
    }

    /**
     * Syarat pelapor aktif untuk mendaftar relawan: jumlah laporan tuntas dan persentase tuntas
     * dari laporan yang sudah diputuskan (tuntas + ditolak). Laporan yang masih berjalan tidak dihitung.
     *
     * @return array{done: int, decided: int, rate: int, enoughDone: bool, enoughRate: bool, eligible: bool}
     */
    public function volunteerEligibility(): array
    {
        $counts = $this->reports()
            ->whereIn('status', ['tuntas', 'ditolak'])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $done = (int) ($counts['tuntas'] ?? 0);
        $decided = $done + (int) ($counts['ditolak'] ?? 0);
        $rate = $decided > 0 ? (int) floor($done / $decided * 100) : 0;
        $enoughDone = $done >= VolunteerApplication::MIN_DONE_REPORTS;
        $enoughRate = $decided > 0 && $rate >= VolunteerApplication::MIN_DONE_RATE;

        return [
            'done' => $done,
            'decided' => $decided,
            'rate' => $rate,
            'enoughDone' => $enoughDone,
            'enoughRate' => $enoughRate,
            'eligible' => $enoughDone && $enoughRate,
        ];
    }

    /**
     * NIK tersamar untuk tampilan, contoh 3374••••••••0003. Null jika belum ada atau gagal dibaca.
     */
    public function maskedNik(): ?string
    {
        if (! $this->nik_encrypted) {
            return null;
        }

        try {
            $nik = Crypt::decryptString($this->nik_encrypted);
        } catch (DecryptException) {
            return null;
        }

        return substr($nik, 0, 4).str_repeat('•', max(0, strlen($nik) - 8)).substr($nik, -4);
    }

    /**
     * Catat poin lalu hitung ulang saldo dan gelar.
     */
    public function awardPoints(string $type, int $amount, string $description, ?Report $report = null): PointTransaction
    {
        $transaction = $this->pointTransactions()->create([
            'report_id' => $report?->id,
            'type' => $type,
            'amount' => $amount,
            'description' => $description,
        ]);

        $this->recalculatePoints();

        return $transaction;
    }

    /**
     * Saldo = semua poin masuk dikurangi yang ditukar; total poin (dasar gelar) = poin masuk saja.
     */
    public function recalculatePoints(): void
    {
        $this->points = (int) $this->pointTransactions()->sum('amount');
        // Poin yang dikembalikan dari klaim batal bukan poin baru, jadi tidak dihitung untuk gelar
        $this->lifetime_points = (int) $this->pointTransactions()->where('amount', '>', 0)->where('type', '!=', 'reward_refund')->sum('amount');
        $this->tier = $this->calculateTier();
        $this->save();
    }

    /**
     * Persentase laporan valid dari laporan yang sudah diputuskan petugas, null jika belum ada.
     */
    public function reportAccuracy(): ?int
    {
        $valid = $this->reports()->whereIn('status', Report::PUBLIC_STATUSES)->count();
        $rejected = $this->reports()->where('status', 'ditolak')->count();

        return $valid + $rejected === 0 ? null : (int) round($valid / ($valid + $rejected) * 100);
    }

    /**
     * Gelar dari total poin + akurasi (PRD bagian 5).
     */
    private function calculateTier(): int
    {
        $accuracy = $this->reportAccuracy() ?? 100;
        $accountAgeInDays = $this->created_at ? $this->created_at->diffInDays(now()) : 0;

        return match (true) {
            $this->lifetime_points >= 300 && $accuracy >= 80 && $accountAgeInDays >= 30 => 4,
            $this->lifetime_points >= 150 && $accuracy >= 70 => 3,
            $this->lifetime_points >= 50 => 2,
            default => 1,
        };
    }

    /**
     * Peringkat pelapor: jumlah laporan tuntas pada periode, kalau sama dibandingkan total poin (PRD bagian 5).
     * Kecamatan pelapor = kecamatan yang paling sering ia laporkan.
     *
     * @param  'bulan'|'tahun'|'semua'  $period
     * @return list<array{id: int, username: string, title: string, district: ?string, points: int, done: int}>
     */
    public static function leaderboard(string $period = 'bulan', string $district = '', ?User $include = null): array
    {
        $since = match ($period) {
            'bulan' => now()->startOfMonth(),
            'tahun' => now()->startOfYear(),
            default => null,
        };

        $homeDistricts = Report::query()
            ->selectRaw('user_id, district, count(*) as total')
            ->groupBy('user_id', 'district')
            ->orderByDesc('total')
            ->get()
            ->unique('user_id')
            ->pluck('district', 'user_id');

        $rows = static::query()
            ->whereIn('role', ['warga', 'relawan'])
            ->where(fn (Builder $query) => $query->where('lifetime_points', '>', 0)->when($include, fn (Builder $query) => $query->orWhere('id', $include->id)))
            ->withCount(['reports as done_count' => fn (Builder $query) => $query
                ->where('status', 'tuntas')
                ->when($since, fn (Builder $query) => $query->where('completed_at', '>=', $since))])
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'username' => $user->username ?? $user->name,
                'title' => $user->tierTitle(),
                'district' => $homeDistricts[$user->id] ?? null,
                'points' => (int) $user->lifetime_points,
                'done' => (int) $user->done_count,
            ])
            ->filter(fn (array $row): bool => $district === '' || $row['district'] === $district)
            ->sort(fn (array $a, array $b): int => [$b['done'], $b['points']] <=> [$a['done'], $a['points']])
            ->values()
            ->all();

        return $rows;
    }
}

<?php

namespace Database\Seeders;

use App\Http\Controllers\PetugasReportController;
use App\Http\Controllers\ReportAnalysisController;
use App\Models\PointTransaction;
use App\Models\Report;
use App\Models\ReportLog;
use App\Models\RewardClaim;
use App\Models\User;
use App\Models\VolunteerReview;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Mengisi database dengan laporan contoh dari config/demo.php.
 * Poin setiap akun dihitung ulang dari catatan poin, jadi saldo, riwayat, dan peringkat selalu cocok.
 */
class DemoReportsSeeder extends Seeder
{
    /** Titik tengah kira-kira tiap kecamatan untuk laporan riwayat. */
    private const DISTRICT_CENTERS = [
        'Banyumanik' => [-7.0650, 110.4180], 'Candisari' => [-7.0100, 110.4280], 'Gajahmungkur' => [-7.0150, 110.4050],
        'Gayamsari' => [-6.9950, 110.4480], 'Genuk' => [-6.9600, 110.4700], 'Gunungpati' => [-7.0900, 110.3700],
        'Mijen' => [-7.0600, 110.3200], 'Ngaliyan' => [-7.0000, 110.3450], 'Pedurungan' => [-7.0050, 110.4700],
        'Semarang Barat' => [-6.9850, 110.3850], 'Semarang Selatan' => [-6.9950, 110.4180], 'Semarang Tengah' => [-6.9820, 110.4150],
        'Semarang Timur' => [-6.9750, 110.4350], 'Semarang Utara' => [-6.9600, 110.4100], 'Tembalang' => [-7.0550, 110.4400],
        'Tugu' => [-6.9750, 110.3300],
    ];

    /** Nama lengkap akun contoh yang belum dibuat DemoAccountsSeeder. */
    private const RESIDENT_NAMES = [
        'arif.tmb' => 'Arif Nugroho', 'nadia.smg' => 'Nadia Putri', 'rizal_bnyk' => 'Rizal Hakim',
        'putri.kotalama' => 'Putri Anggraini', 'sekar.candi' => 'Sekar Ayu', 'bayu_ngaliyan' => 'Bayu Saputra',
        'lina_gajah' => 'Lina Marlina', 'yoga.pdr' => 'Yoga Pratama', 'fajar.genuk' => 'Fajar Ramadhan',
        'maya_tugu' => 'Maya Sari', 'rina.tmb' => 'Rina Wulandari',
    ];

    /** @var array<string, User> */
    private array $users = [];

    /** @var list<string> */
    private array $photoPool = [];

    private int $photoIndex = 0;

    public function run(): void
    {
        mt_srand(2026);

        $this->clearReports();
        $this->prepareUsers();

        $reports = [
            ...$this->seedUnitReports(),
            ...$this->seedResidentReports(),
        ];
        $this->linkDuplicates($reports);
        $this->seedHistory();
        $this->seedSupports($reports);
        $this->seedRewardClaims();
        $this->seedVolunteerReviews();

        User::query()->whereIn('role', ['warga', 'relawan'])->each(fn (User $user) => $user->recalculatePoints());
    }

    /**
     * Foto contoh bergantian dari public/images/laporan supaya tiap laporan tidak memakai gambar yang sama.
     * Jika folder itu kosong, semua laporan memakai foto hero.
     */
    private function nextPhoto(): string
    {
        if ($this->photoPool === []) {
            $files = glob(public_path('images/laporan/*.{jpg,jpeg,png,webp}'), GLOB_BRACE) ?: [];
            sort($files);
            $this->photoPool = $files === []
                ? ['demo/hero.jpg']
                : array_map(fn (string $file): string => 'demo/laporan/'.basename($file), $files);
        }

        return $this->photoPool[$this->photoIndex++ % count($this->photoPool)];
    }

    private function clearReports(): void
    {
        DB::table('report_supports')->delete();
        VolunteerReview::query()->delete();
        PointTransaction::query()->delete();
        RewardClaim::query()->delete();
        ReportLog::query()->delete();
        Report::withTrashed()->forceDelete();
    }

    private function prepareUsers(): void
    {
        $password = Hash::make('password');
        $joinedAt = CarbonImmutable::parse('2025-06-01 08:00');

        foreach (self::RESIDENT_NAMES as $username => $name) {
            User::updateOrCreate(
                ['username' => $username],
                [
                    'name' => $name,
                    'email' => str_replace(['.', '_'], '', $username).'@tuntas.test',
                    'password' => $password,
                    'role' => 'warga',
                    'email_verified_at' => $joinedAt,
                ],
            );
        }

        User::updateOrCreate(
            ['username' => 'agus_petugas'],
            ['name' => 'Agus Prasetyo', 'email' => 'agus@tuntas.test', 'password' => $password, 'role' => 'petugas', 'email_verified_at' => $joinedAt],
        );

        // Akun contoh dianggap sudah lama bergabung supaya syarat gelar Relawan Tuntas (30 hari) masuk akal
        User::query()->where('email', 'like', '%@tuntas.test')->update(['created_at' => $joinedAt]);

        $this->users = User::query()->get()->keyBy('username')->all();
    }

    /**
     * Laporan di wilayah unit petugas demo (Tembalang).
     *
     * @return array<string, array{report: Report, duplicate_of: ?string}>
     */
    private function seedUnitReports(): array
    {
        $categories = ReportAnalysisController::CATEGORIES;
        $created = [];

        foreach (config('demo.unit.reports') as $row) {
            $reportedAt = CarbonImmutable::parse($row['reported_at']);
            $handler = collect($this->users)->first(fn (User $user): bool => $user->name === $row['handler']);
            $times = $this->statusTimes($row['status'], $reportedAt);

            $report = $this->createReport($row['reporter']['username'], [
                'code' => $row['code'],
                'category' => array_key_exists($row['category'], $categories) ? $row['category'] : 'tumpukan_liar',
                'description' => $row['description'],
                'address' => $row['address'],
                'landmark' => $row['landmark'],
                'kelurahan' => $row['kelurahan'],
                'district' => config('demo.unit.district'),
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'photo_path' => $row['photo'] ? $this->nextPhoto() : null,
                'status' => $row['status'],
                'handled_by' => $handler?->id,
                'reject_reason' => $row['reject']['reason'] ?? null,
                'reject_note' => $row['reject']['note'] ?? null,
                'completion_type' => $row['completion']['type'] ?? null,
                'completion_note' => $row['completion']['note'] ?? null,
                'proof_path' => isset($row['completion']) ? 'demo/hero.jpg' : null,
            ], $times, $handler);

            $created[$row['code']] = ['report' => $report, 'duplicate_of' => $row['duplicate_of'], 'supports' => $row['supports']];
        }

        return $created;
    }

    /**
     * Laporan contoh untuk tampilan warga. "mine" menjadi milik akun warga demo (budisantoso).
     *
     * @return array<string, array{report: Report, duplicate_of: ?string}>
     */
    private function seedResidentReports(): array
    {
        $categoryKeys = array_flip(ReportAnalysisController::CATEGORIES);
        $rejectKeys = array_flip(PetugasReportController::REJECT_REASONS);
        $completionKeys = array_flip(PetugasReportController::COMPLETION_TYPES);
        $leaders = collect(config('demo.leaderboard'));
        $created = [];

        foreach (config('demo.warga_reports') as $code => $row) {
            $owner = $row['mine']
                ? 'budisantoso'
                : ($leaders->firstWhere('district', $row['district'])['username'] ?? 'nadia.smg');

            $times = [];
            foreach ($row['timeline'] as $step) {
                $times[$step['status']] = ['at' => $this->parseIndonesianTime($step['time']), 'note' => $step['note']];
            }

            $completionType = $row['completion']['type'] ?? null;

            $report = $this->createReport($owner, [
                'code' => $code,
                'category' => $categoryKeys[$row['category']] ?? 'tumpukan_liar',
                'description' => $row['description'],
                'address' => $row['address'],
                'landmark' => $row['landmark'],
                'district' => $row['district'],
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'photo_path' => $row['photo'] ? $this->nextPhoto() : null,
                'status' => $row['status'],
                'reject_reason' => isset($row['reject']) ? ($rejectKeys[$row['reject']['reason']] ?? 'lainnya') : null,
                'reject_note' => $row['reject']['note'] ?? null,
                'completion_type' => $completionType ? ($completionKeys[$completionType] ?? 'ditangani_petugas') : null,
                'completion_note' => $row['completion']['note'] ?? null,
                'proof_path' => $completionType ? 'demo/hero.jpg' : null,
            ], $times, null);

            $created[$code] = ['report' => $report, 'duplicate_of' => null, 'supports' => $row['supports']];
        }

        return $created;
    }

    /**
     * Laporan tuntas lama supaya jumlah laporan tuntas tiap akun sesuai peringkat contoh.
     */
    private function seedHistory(): void
    {
        $now = CarbonImmutable::now();
        $monthStart = $now->startOfMonth();
        $yearStart = $now->startOfYear();
        $categories = array_keys(ReportAnalysisController::CATEGORIES);
        $number = 9000;

        foreach (config('demo.leaderboard') as $leader) {
            $user = $this->users[$leader['username']];
            $done = Report::query()->where('user_id', $user->id)->where('status', 'tuntas')->pluck('completed_at');
            $thisMonth = $done->filter(fn ($at): bool => $at >= $monthStart)->count();
            $thisYear = $done->filter(fn ($at): bool => $at >= $yearStart)->count();

            $buckets = [
                [max(0, $leader['done']['bulan'] - $thisMonth), $monthStart, $now->subHours(6)],
                [max(0, ($leader['done']['tahun'] - $leader['done']['bulan']) - ($thisYear - $thisMonth)), $yearStart, $monthStart->subDays(2)],
                [max(0, ($leader['done']['semua'] - $leader['done']['tahun']) - ($done->count() - $thisYear)), $yearStart->subYear()->addMonths(6), $yearStart->subDays(3)],
            ];

            foreach ($buckets as [$count, $from, $until]) {
                for ($i = 0; $i < $count; $i++) {
                    $completedAt = CarbonImmutable::createFromTimestamp(mt_rand($from->timestamp, $until->timestamp), config('app.timezone'));
                    $reportedAt = $completedAt->subHours(mt_rand(20, 60));
                    [$lat, $lng] = self::DISTRICT_CENTERS[$leader['district']];
                    $number++;

                    $this->createReport($leader['username'], [
                        'code' => 'TN-'.$reportedAt->format('Ymd').'-'.$number,
                        'category' => $categories[mt_rand(0, count($categories) - 1)],
                        'description' => 'Laporan lama yang sudah dibersihkan.',
                        'address' => 'Kecamatan '.$leader['district'],
                        'landmark' => 'Titik laporan warga',
                        'district' => $leader['district'],
                        'lat' => $lat + mt_rand(-80, 80) / 10000,
                        'lng' => $lng + mt_rand(-80, 80) / 10000,
                        'photo_path' => $this->nextPhoto(),
                        'status' => 'tuntas',
                        'completion_type' => 'ditangani_petugas',
                        'completion_note' => 'Lokasi sudah dibersihkan petugas.',
                        'proof_path' => 'demo/hero.jpg',
                    ], [
                        'menunggu' => ['at' => $reportedAt, 'note' => 'Laporan terkirim.'],
                        'diverifikasi' => ['at' => $reportedAt->addHours(2), 'note' => 'Laporan valid.'],
                        'diproses' => ['at' => $reportedAt->addHours(6), 'note' => 'Petugas sedang menangani lokasi.'],
                        'tuntas' => ['at' => $completedAt, 'note' => 'Ditangani petugas. Lokasi sudah bersih.'],
                    ], null);
                }
            }
        }
    }

    /**
     * Buat laporan beserta riwayat status dan poin pelapornya.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, array{at: CarbonImmutable, note: string}>  $times
     */
    private function createReport(string $username, array $attributes, array $times, ?User $handler): Report
    {
        $owner = $this->users[$username];
        $reportedAt = $times['menunggu']['at'];

        $report = Report::create([
            ...$attributes,
            'user_id' => $owner->id,
            'verified_at' => $times['diverifikasi']['at'] ?? null,
            'completed_at' => $times['tuntas']['at'] ?? null,
            'created_at' => $reportedAt,
        ]);
        $report->forceFill(['updated_at' => collect($times)->max('at')])->saveQuietly();

        foreach ($times as $status => $step) {
            ReportLog::create([
                'report_id' => $report->id,
                'user_id' => $status === 'menunggu' ? $owner->id : $handler?->id,
                'status' => $status,
                'note' => $step['note'],
                'created_at' => $step['at'],
            ]);
        }

        if (isset($times['diverifikasi'])) {
            $this->point($owner, 'report_verified', PointTransaction::REPORT_VERIFIED, 'Laporan diverifikasi petugas', $report, $times['diverifikasi']['at']);
        }

        if (isset($times['tuntas'])) {
            $this->point($owner, 'report_completed', PointTransaction::REPORT_COMPLETED, 'Laporan tuntas ditangani', $report, $times['tuntas']['at']);
        }

        return $report;
    }

    /**
     * Riwayat status otomatis untuk laporan unit petugas.
     *
     * @return array<string, array{at: CarbonImmutable, note: string}>
     */
    private function statusTimes(string $status, CarbonImmutable $reportedAt): array
    {
        $times = ['menunggu' => ['at' => $reportedAt, 'note' => 'Laporan terkirim.']];

        if ($status === 'ditolak') {
            return $times + ['ditolak' => ['at' => $reportedAt->addHours(3), 'note' => 'Laporan ditolak petugas.']];
        }

        $steps = ['diverifikasi' => [2, 'Laporan valid.'], 'diproses' => [4, 'Petugas sedang menangani lokasi.'], 'tuntas' => [24, 'Lokasi sudah bersih.']];

        $reached = array_search($status, array_keys($steps), true);

        if ($reached === false) {
            return $times;
        }

        foreach (array_slice($steps, 0, $reached + 1) as $step => [$hours, $note]) {
            $times[$step] = ['at' => $reportedAt->addHours($hours), 'note' => $note];
        }

        return $times;
    }

    /**
     * @param  array<string, array{report: Report, duplicate_of: ?string, supports: int}>  $reports
     */
    private function linkDuplicates(array $reports): void
    {
        foreach ($reports as $item) {
            if ($item['duplicate_of'] && isset($reports[$item['duplicate_of']])) {
                $item['report']->update(['duplicate_of_id' => $reports[$item['duplicate_of']]['report']->id]);
            }
        }
    }

    /**
     * Dukungan dari warga lain. Pendukung dapat +1 poin saat laporan diverifikasi (maks 5 per hari).
     *
     * @param  array<string, array{report: Report, duplicate_of: ?string, supports: int}>  $reports
     */
    private function seedSupports(array $reports): void
    {
        $residents = collect($this->users)->filter(fn (User $user): bool => $user->role !== 'petugas')->values();
        $supportPointsPerDay = [];

        foreach ($reports as $item) {
            $report = $item['report'];
            $supporters = $residents->reject(fn (User $user): bool => $user->id === $report->user_id)
                ->shuffle(mt_rand())
                ->take($item['supports']);

            foreach ($supporters as $supporter) {
                $supportedAt = $report->created_at->copy()->addMinutes(mt_rand(10, 90));
                DB::table('report_supports')->insert(['report_id' => $report->id, 'user_id' => $supporter->id, 'created_at' => $supportedAt]);

                if ($report->verified_at) {
                    $day = $supporter->id.'-'.$report->verified_at->toDateString();
                    $supportPointsPerDay[$day] = ($supportPointsPerDay[$day] ?? 0) + 1;

                    if ($supportPointsPerDay[$day] <= PointTransaction::SUPPORT_DAILY_LIMIT) {
                        $this->point($supporter, 'support_verified', PointTransaction::SUPPORT_VERIFIED, 'Laporan yang Anda dukung diverifikasi', $report, $report->verified_at->toImmutable());
                    }
                }
            }

            $report->forceFill(['supports_count' => $supporters->count()])->saveQuietly();
        }
    }

    private function seedRewardClaims(): void
    {
        // [hadiah, status, waktu tukar, kecamatan ambil]
        $claims = [
            'budisantoso' => [1, 'siap_diambil', '2026-11-26 10:00', 'Tembalang'],
            'sitirahma' => [1, 'selesai', '2026-11-18 16:00', 'Semarang Selatan'],
            'dewi_relawan' => [2, 'selesai', '2026-11-10 09:30', 'Banyumanik'],
        ];

        foreach ($claims as $username => [$rewardId, $status, $at, $district]) {
            if (! isset($this->users[$username])) {
                continue;
            }

            $reward = PointTransaction::REWARDS[$rewardId];
            $time = CarbonImmutable::parse($at);
            $claim = RewardClaim::forceCreate([
                'user_id' => $this->users[$username]->id,
                'reward_id' => $rewardId,
                'reward_name' => $reward['name'],
                'cost' => $reward['cost'],
                'code' => RewardClaim::newCode(),
                'method' => $reward['method'],
                'pickup_district' => $district,
                'status' => $status,
                'ready_at' => $time->addDays(2),
                'expires_at' => $status === 'siap_diambil' ? now()->addDays(RewardClaim::PICKUP_DAYS) : $time->addDays(2 + RewardClaim::PICKUP_DAYS),
                'completed_at' => $status === 'selesai' ? $time->addDays(3) : null,
                'created_at' => $time,
                'updated_at' => $time,
            ]);

            $this->point($this->users[$username], 'reward_claim', -$reward['cost'], 'Tukar hadiah: '.$reward['name'].' (kode '.$claim->code.')', null, $time);
        }
    }

    /**
     * Riwayat penilaian relawan demo pada laporan yang sudah diputuskan petugas, supaya riwayat dan akurasinya berasal dari data.
     * Satu dari tiap delapan penilaian sengaja berbeda dengan keputusan petugas.
     */
    private function seedVolunteerReviews(): void
    {
        $volunteer = $this->users['dewi_relawan'] ?? null;
        if ($volunteer === null) {
            return;
        }

        $decided = Report::query()
            ->whereIn('status', ['diverifikasi', 'diproses', 'tuntas', 'ditolak'])
            ->where('user_id', '!=', $volunteer->id)
            ->where('district', config('demo.unit.district'))
            ->oldest()
            ->limit(16)
            ->get();

        foreach ($decided->values() as $index => $report) {
            $officerSaysValid = $report->status !== 'ditolak';
            $agrees = $index % 8 !== 7;
            $saysValid = $agrees ? $officerSaysValid : ! $officerSaysValid;
            $reason = array_key_exists((string) $report->reject_reason, PetugasReportController::REJECT_REASONS) ? $report->reject_reason : 'foto_tidak_jelas';

            (new VolunteerReview)->forceFill([
                'report_id' => $report->id,
                'user_id' => $volunteer->id,
                'verdict' => $saysValid ? 'layak' : 'tidak_layak',
                'reason' => $saysValid ? null : $reason,
                'duplicate_code' => ! $saysValid && $reason === 'duplikat' ? $report->duplicateOf?->code : null,
                'agreed_by_officer' => $agrees,
                'created_at' => $report->created_at->addHour(),
                'updated_at' => $report->created_at->addHour(),
            ])->save();
        }

        $settled = $volunteer->volunteerReviews()->whereNotNull('agreed_by_officer');
        $total = (clone $settled)->count();
        $agreed = (clone $settled)->where('agreed_by_officer', true)->count();
        $volunteer->update(['volunteer_accuracy' => $total ? round($agreed / $total * 100, 2) : null]);
    }

    private function point(User $user, string $type, int $amount, string $description, ?Report $report, CarbonImmutable $at): void
    {
        PointTransaction::create([
            'user_id' => $user->id,
            'report_id' => $report?->id,
            'type' => $type,
            'amount' => $amount,
            'description' => $description,
            'created_at' => $at,
        ]);
    }

    /**
     * Ubah "2 Des 2026, 07.30" atau "Hari ini, 09.15" menjadi waktu.
     */
    private function parseIndonesianTime(string $text): CarbonImmutable
    {
        $months = ['Jan' => 1, 'Feb' => 2, 'Mar' => 3, 'Apr' => 4, 'Mei' => 5, 'Jun' => 6, 'Jul' => 7, 'Agu' => 8, 'Sep' => 9, 'Okt' => 10, 'Nov' => 11, 'Des' => 12];
        [$date, $time] = array_map('trim', explode(',', $text));
        [$hour, $minute] = array_map('intval', explode('.', $time));

        if ($date === 'Hari ini') {
            return CarbonImmutable::today()->setTime($hour, $minute);
        }

        [$day, $month, $year] = explode(' ', $date);

        return CarbonImmutable::create((int) $year, $months[$month], (int) $day, $hour, $minute);
    }
}

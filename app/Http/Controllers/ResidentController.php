<?php

namespace App\Http\Controllers;

use App\Models\PointTransaction;
use App\Models\Report;
use App\Models\RewardClaim;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman warga yang membaca data laporan dan poin dari database.
 */
class ResidentController extends Controller
{
    /** Titik tengah Kota Semarang, dipakai jika warga belum pernah melapor. */
    private const CITY_CENTER = [-6.9905, 110.4150];

    /**
     * Halaman depan. Angka ringkasan dihitung dari laporan yang sudah dicek petugas.
     */
    public function home(): View
    {
        $public = Report::query()->publiclyVisible();
        $total = (clone $public)->count();
        $done = (clone $public)->where('status', 'tuntas')->get(['created_at', 'completed_at']);
        $avgDays = $done->isEmpty() ? 0 : round($done->avg(fn (Report $report): float => $report->created_at->diffInHours($report->completed_at) / 24), 1);

        $publicReports = (clone $public)->latest()->get(['code', 'lat', 'lng', 'status', 'category', 'address', 'district', 'supports_count', 'created_at']);

        // Kecamatan dengan laporan terbanyak beserta persen yang sudah tuntas
        $districtStats = $publicReports->groupBy('district')
            ->map(fn ($items, string $name): array => [
                'name' => $name,
                'total' => $items->count(),
                'done' => (int) round($items->where('status', 'tuntas')->count() / $items->count() * 100),
            ])
            ->sortByDesc('total')->take(5)->values()->all();

        // Laporan masuk per bulan, 6 bulan terakhir
        $monthly = collect(range(5, 0))->map(function (int $monthsAgo) use ($publicReports): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);

            return [
                'label' => $month->locale('id')->translatedFormat('M'),
                'total' => $publicReports->filter(fn (Report $report): bool => $report->created_at->isSameMonth($month))->count(),
            ];
        })->all();

        return view('welcome', [
            'stats' => [
                ['icon' => 'ph-clipboard-text', 'value' => $total, 'decimals' => 0, 'suffix' => '+', 'label' => 'Laporan warga'],
                ['icon' => 'ph-check-circle', 'value' => $total ? (int) round($done->count() / $total * 100) : 0, 'decimals' => 0, 'suffix' => '%', 'label' => 'Sudah tuntas'],
                ['icon' => 'ph-lightning', 'value' => $avgDays, 'decimals' => 1, 'suffix' => ' hari', 'label' => 'Rata-rata penanganan'],
                ['icon' => 'ph-buildings', 'value' => count(Report::DISTRICTS), 'decimals' => 0, 'suffix' => '+', 'label' => 'Kecamatan'],
            ],
            'landingReports' => $publicReports->take(60)->map(fn (Report $report): array => [
                'code' => $report->code,
                'lat' => $report->lat,
                'lng' => $report->lng,
                'status' => $report->status,
                'category' => $report->categoryName(),
                'address' => $report->address,
                'supports' => $report->supports_count,
                'date' => $report->created_at->locale('id')->diffForHumans(),
            ])->values()->all(),
            'districtStats' => $districtStats,
            'monthly' => $monthly,
        ]);
    }

    public function beranda(Request $request): View
    {
        $user = $request->user();
        $reports = $user->reports()->latest()->get();

        $summary = collect(['tuntas', 'diproses', 'diverifikasi', 'menunggu'])
            ->mapWithKeys(fn (string $status): array => [$status => $reports->where('status', $status)->count()])
            ->all();
        $totalReports = $reports->count();
        $donePercent = $totalReports ? (int) round($summary['tuntas'] / $totalReports * 100) : 0;

        $latestReports = $reports->take(3)->map(fn (Report $report): array => [
            'code' => $report->code,
            'title' => $report->title(),
            'meta' => $report->landmark.' · '.$this->shortDate($report->created_at),
            'status' => $report->status,
        ])->all();

        $myReportUpdates = $reports
            ->whereIn('status', ['tuntas', 'ditolak'])
            ->filter(fn (Report $report): bool => $report->updated_at >= now()->subDays(7))
            ->sortByDesc('updated_at')
            ->take(2)
            ->map(fn (Report $report): array => $report->status === 'tuntas'
                ? [
                    'code' => $report->code, 'status' => 'tuntas', 'label' => 'Laporan Anda selesai',
                    'time' => $this->relativeDay($report->completed_at), 'title' => $report->title(),
                    'text' => 'Sudah dibersihkan petugas dan +5 poin masuk ke saldo Anda. Lihat foto sebelum dan sesudahnya.',
                    'action' => 'Lihat foto sebelum & sesudah',
                ]
                : [
                    'code' => $report->code, 'status' => 'ditolak', 'label' => 'Laporan Anda ditolak',
                    'time' => $this->relativeDay($report->updated_at), 'title' => $report->title(),
                    'text' => $report->reject_note ?: (PetugasReportController::REJECT_REASONS[$report->reject_reason] ?? 'Laporan tidak bisa diproses.'),
                    'action' => 'Lihat alasan & lapor ulang',
                ])
            ->values()
            ->all();

        $origin = $reports->first() ? [$reports->first()->lat, $reports->first()->lng] : self::CITY_CENTER;
        $nearby = $this->supportableReports($user, $origin)->take(3)->values()->all();
        $nearbyPoints = array_map(fn (array $item): array => [
            'id' => $item['code'], 'lat' => $item['lat'], 'lng' => $item['lng'], 'status' => $item['status'],
            'title' => $item['title'], 'meta' => $item['distance'].' dari Anda · '.$item['supports'].' dukungan',
            'url' => route('warga.laporan.show', $item['code']),
        ], $nearby);

        $rewards = collect(PointTransaction::REWARDS)->where('stock', '>', 0)->sortBy('cost');
        $nextReward = $rewards->first(fn (array $reward): bool => $reward['cost'] > $user->points);

        $board = User::leaderboard('bulan', '', $user);
        $myIndex = array_search($user->id, array_column($board, 'id'), true);
        $leaders = array_map(fn (array $row): array => ['username' => $row['username'], 'done' => $row['done']], array_slice($board, 0, 3));

        return view('warga.beranda', [
            'district' => $reports->countBy('district')->sortDesc()->keys()->first() ?? 'Kota Semarang',
            'summary' => $summary,
            'totalReports' => $totalReports,
            'donePercent' => $donePercent,
            'latestReports' => $latestReports,
            'myReportUpdates' => $myReportUpdates,
            'nearby' => $nearby,
            'nearbyPoints' => $nearbyPoints,
            'mapCenter' => $origin,
            'leaders' => $leaders,
            'boardCount' => count($board),
            'myRank' => $myIndex === false ? count($board) + 1 : $myIndex + 1,
            'myDone' => $myIndex === false ? 0 : $board[$myIndex]['done'],
            'affordableRewards' => $rewards->where('cost', '<=', $user->points)->count(),
            'nextReward' => $nextReward,
            'weeklyPoints' => (int) $user->pointTransactions()->where('amount', '>', 0)->where('created_at', '>=', now()->subDays(7))->sum('amount'),
            'volunteerQueueCount' => $user->isVolunteer() ? Report::volunteerQueueFor($user)->count() : 0,
        ]);
    }

    /**
     * Kumpulan laporan warga lain yang masih bisa didukung (PRD: dukungan menaikkan prioritas).
     */
    public function dukung(Request $request): View
    {
        $user = $request->user();
        $latest = $user->reports()->latest()->first();
        $origin = $latest ? [$latest->lat, $latest->lng] : self::CITY_CENTER;

        $categories = ReportAnalysisController::CATEGORIES;
        $category = array_key_exists((string) $request->query('kategori'), $categories) ? $request->query('kategori') : '';
        $district = in_array($request->query('kecamatan'), Report::DISTRICTS, true) ? $request->query('kecamatan') : '';
        $sort = in_array($request->query('urut'), ['terlama', 'terdekat', 'dukungan'], true) ? $request->query('urut') : 'terbaru';

        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'semua';

        // Tab Semua laporan: seluruh laporan publik (sudah diverifikasi, diproses, atau tuntas), termasuk milik sendiri.
        // Laporan sendiri yang baru dikirim langsung tampil (status Menunggu dicek) tanpa menunggu petugas.
        // Hanya yang masih Diverifikasi dan bukan milik sendiri yang bisa didukung.
        $reports = $this->supportableReports($user, $origin, includeSupported: true, publicOnly: true)
            ->when($category, fn (Collection $items) => $items->where('category_key', $category))
            ->when($district, fn (Collection $items) => $items->where('district', $district))
            // Terbaru: laporan paling baru di paling atas, apa pun statusnya
            ->when($sort === 'terbaru', fn (Collection $items) => $items->sortByDesc('created_ts'))
            // Terlama: laporan yang paling lama belum tertangani di atas, supaya tidak tenggelam
            ->when($sort === 'terlama', fn (Collection $items) => $items->sortBy('created_ts'))
            ->when($sort === 'dukungan', fn (Collection $items) => $items->sortByDesc('supports'))
            // Terlama, terdekat & dukungan: yang masih bisa didukung tampil lebih dulu, sisanya di bawah
            ->when($sort !== 'terbaru', fn (Collection $items) => $items
                ->partition(fn (array $item): bool => $item['can_support'] && ! $item['supported'])
                ->flatten(1))
            ->values();

        return view('warga.dukung', [
            'reports' => $reports,
            'categories' => $categories,
            'category' => $category,
            'district' => $district,
            'districts' => Report::DISTRICTS,
            'sort' => $sort,
            'supportedToday' => $user->supportedReports()->wherePivot('created_at', '>=', today())->count(),
            'tab' => $tab,
            'history' => $tab === 'riwayat' ? $this->supportHistory($user) : [],
            'historyCount' => $user->supportedReports()->count(),
        ]);
    }

    public function laporanku(Request $request): View
    {
        $reports = $request->user()->reports()->latest()->get()->map(fn (Report $report): array => [
            'code' => $report->code,
            'category' => $report->categoryName(),
            'address' => $report->address,
            'date' => $report->created_at->locale('id')->translatedFormat('j M Y'),
            'status' => $report->status,
            'supports' => $report->supports_count,
            'photo' => $report->photoUrl(),
            'reason' => PetugasReportController::REJECT_REASONS[$report->reject_reason] ?? 'Ditolak petugas',
        ])->all();

        return view('warga.laporanku', ['reports' => $reports]);
    }

    public function show(Request $request, string $code): View
    {
        $user = $request->user();
        $report = Report::query()->where('code', $code)->with(['logs.user', 'handler'])->firstOrFail();
        $isOwn = $report->user_id === $user->id;

        abort_unless($isOwn || in_array($report->status, Report::PUBLIC_STATUSES, true), 404);

        $item = [
            'mine' => $isOwn,
            'status' => $report->status,
            'category' => $report->categoryName(),
            'title' => $report->title(),
            'address' => $report->address,
            'district' => $report->district,
            'landmark' => $report->landmark,
            'description' => $report->description ?: 'Tidak ada keterangan tambahan.',
            'reported_at' => $this->dateTime($report->created_at),
            'supports' => $report->supports_count,
            'supported' => $report->supporters()->whereKey($user->id)->exists(),
            'can_support' => $report->canBeSupportedBy($user),
            'can_delete' => $report->canBeDeletedBy($user),
            'lat' => $report->lat,
            'lng' => $report->lng,
            'photo' => $report->photoUrl(),
            'proof' => $report->photoUrl('proof'),
            'deadline' => $report->deadlineLabel(),
            'overdue' => $report->isOverdue(),
            'on_time' => $report->finishedOnTime(),
            'timeline' => $report->logs->reverse()->map(fn ($log): array => [
                'status' => $log->status,
                'time' => $this->dateTime($log->created_at),
                'unit' => $log->status === 'menunggu' ? null : $report->unitName(),
                'note' => $log->note,
            ])->values()->all(),
        ];

        if ($report->status === 'tuntas') {
            $item['completion'] = [
                'type' => PetugasReportController::COMPLETION_TYPES[$report->completion_type] ?? 'Ditangani petugas',
                'note' => $report->completion_note,
                'completed_at' => $this->dateTime($report->completed_at),
            ];
        }

        if ($report->status === 'ditolak') {
            $item['reject'] = [
                'reason' => PetugasReportController::REJECT_REASONS[$report->reject_reason] ?? 'Ditolak petugas',
                'note' => $report->reject_note,
            ];
        }

        return view('warga.laporan-detail', ['code' => $report->code, 'item' => $item]);
    }

    public function poin(Request $request): View
    {
        $user = $request->user();

        $history = $user->pointTransactions()->with('report:id,code')->latest('created_at')->latest('id')->get()
            ->map(fn (PointTransaction $transaction): array => [
                'type' => $transaction->amount >= 0 ? 'in' : 'out',
                'amount' => abs($transaction->amount),
                'title' => $transaction->description,
                'ref' => $transaction->report?->code ?? 'Saldo poin',
                'date' => $transaction->created_at->locale('id')->translatedFormat('j M Y'),
            ])->all();

        $period = in_array($request->query('periode'), ['bulan', 'tahun', 'semua'], true) ? $request->query('periode') : 'bulan';
        $district = in_array($request->query('kecamatan'), Report::DISTRICTS, true) ? $request->query('kecamatan') : '';

        RewardClaim::expireOverdue();

        return view('warga.poin', [
            'rewards' => PointTransaction::rewardsWithStock(),
            'claims' => $user->rewardClaims()->latest()->latest('id')->get(),
            'districts' => Report::DISTRICTS,
            'lastDistrict' => $user->reports()->latest()->value('district'),
            'history' => $history,
            'ranked' => User::leaderboard($period, $district, $user),
            'myAllTime' => $user->reports()->where('status', 'tuntas')->count(),
        ]);
    }

    /**
     * Tukar poin dengan hadiah. Saldo dan stok dicek ulang di server, lalu dibuat klaim dengan kode unik:
     * barang diambil di kantor kecamatan pilihan warga, pulsa dikirim ke nomor HP yang diisi.
     */
    public function redeem(Request $request): JsonResponse
    {
        $request->validate(['reward' => ['required', 'integer', Rule::in(array_keys(PointTransaction::REWARDS))]]);
        $method = PointTransaction::REWARDS[(int) $request->input('reward')]['method'];
        $data = $request->validate([
            'reward' => ['required', 'integer'],
            'pickup_district' => [Rule::requiredIf($method === 'ambil'), 'nullable', Rule::in(Report::DISTRICTS)],
            'phone' => [Rule::requiredIf($method === 'pulsa'), 'nullable', 'regex:/^08[0-9]{8,11}$/'],
        ], [
            'pickup_district.required' => 'Pilih kantor kecamatan tempat Anda mengambil hadiah.',
            'pickup_district.in' => 'Kecamatan tidak dikenal.',
            'phone.required' => 'Isi nomor HP untuk pengiriman pulsa.',
            'phone.regex' => 'Nomor HP harus diawali 08 dan berisi 10–13 angka.',
        ]);
        $user = $request->user();
        $reward = collect(PointTransaction::rewardsWithStock())->firstWhere('id', (int) $data['reward']);

        if ($reward['stock'] < 1) {
            return response()->json(['ok' => false, 'message' => 'Stok '.$reward['name'].' sudah habis.'], 422);
        }

        if ($user->points < $reward['cost']) {
            return response()->json(['ok' => false, 'message' => 'Poin Anda kurang '.($reward['cost'] - $user->points).' untuk hadiah ini.'], 422);
        }

        $claim = DB::transaction(function () use ($user, $reward, $method, $data): RewardClaim {
            $claim = $user->rewardClaims()->create([
                'reward_id' => $reward['id'],
                'reward_name' => $reward['name'],
                'cost' => $reward['cost'],
                'code' => RewardClaim::newCode(),
                'method' => $method,
                'pickup_district' => $method === 'ambil' ? $data['pickup_district'] : null,
                'phone' => $method === 'pulsa' ? $data['phone'] : null,
            ]);
            $user->awardPoints('reward_claim', -$reward['cost'], 'Tukar hadiah: '.$reward['name'].' (kode '.$claim->code.')');

            return $claim;
        });

        return response()->json([
            'ok' => true,
            'code' => $claim->code,
            'method' => $claim->method,
            'place' => $claim->isPickup() ? 'Kantor Kecamatan '.$claim->pickup_district : $claim->maskedPhone(),
            'balance' => $user->fresh()->points,
        ]);
    }

    /**
     * Warga membatalkan klaim yang belum disiapkan selesai; poin kembali utuh.
     */
    public function cancelClaim(Request $request, RewardClaim $claim): RedirectResponse
    {
        abort_unless($claim->user_id === $request->user()->id, 404);

        if (! $claim->canBeCancelledByOwner()) {
            return back()->with('error', 'Hadiah ini sudah siap atau selesai, jadi tidak bisa dibatalkan.');
        }

        $claim->cancel('Dibatalkan oleh warga');

        return redirect()->route('warga.poin', ['tab' => 'klaim'])->with('status', 'Penukaran dibatalkan. '.$claim->cost.' poin sudah kembali ke saldo Anda.');
    }

    /**
     * Peringkat pelapor publik (PRD halaman 5). Warga yang login melihat posisinya disorot.
     */
    public function peringkat(Request $request): View
    {
        $user = $request->user();
        $isResident = $user && ! $user->isPetugas() && $user->email_verified_at !== null;
        $period = in_array($request->query('periode'), ['bulan', 'tahun', 'semua'], true) ? $request->query('periode') : 'bulan';
        $district = in_array($request->query('kecamatan'), Report::DISTRICTS, true) ? $request->query('kecamatan') : '';

        return view('peringkat', [
            'isResident' => $isResident,
            'ranked' => User::leaderboard($period, $district, $isResident ? $user : null),
        ]);
    }

    /**
     * Statistik terbuka (PRD halaman 4 & bagian 16). Laporan Menunggu dicek tidak dihitung.
     */
    public function statistik(Request $request): View
    {
        $user = $request->user();
        $isResident = $user && ! $user->isPetugas() && $user->email_verified_at !== null;

        $monthStarts = collect(range(5, 0))->map(fn (int $back) => now()->startOfMonth()->subMonths($back));
        $monthNames = $monthStarts->mapWithKeys(fn ($start): array => [
            $start->format('Y-m') => $start->locale('id')->translatedFormat('F Y').($start->isSameMonth(now()) ? ' (berjalan)' : ''),
        ])->all();
        $month = array_key_exists((string) $request->query('bulan'), $monthNames) ? $request->query('bulan') : '';

        $reports = Report::query()
            ->where('status', '!=', 'menunggu')
            ->where('created_at', '>=', $monthStarts->first())
            ->get(['district', 'status', 'category', 'reject_reason', 'completion_type', 'created_at', 'verified_at', 'completed_at']);
        // Laporan Menunggu dicek tidak masuk statistik, kecuali untuk menghitung yang lewat batas 24 jam
        $waitingLate = Report::query()->where('status', 'menunggu')->where('created_at', '<', now()->subHours(Report::SLA_CHECK_HOURS))->get(['district', 'created_at']);
        $scoped = $month ? $reports->filter(fn (Report $report): bool => $report->created_at->format('Y-m') === $month) : $reports;

        $districtData = [];
        foreach (Report::DISTRICTS as $name) {
            $items = $scoped->where('district', $name);
            $active = $items->whereIn('status', Report::PUBLIC_STATUSES);
            $done = $items->where('status', 'tuntas');
            $checked = $items->whereNotNull('verified_at');

            $districtData[$name] = [
                'verified' => $items->where('status', 'diverifikasi')->count(),
                'processing' => $items->where('status', 'diproses')->count(),
                'done' => $done->count(),
                'rejected' => $items->where('status', 'ditolak')->count(),
                'reasons' => collect(array_keys(PetugasReportController::REJECT_REASONS))
                    ->mapWithKeys(fn (string $key): array => [$key => $items->where('status', 'ditolak')->where('reject_reason', $key)->count()])
                    ->all(),
                'by_officer' => $done->where('completion_type', '!=', 'sudah_bersih')->count(),
                'clean_on_arrival' => $done->where('completion_type', 'sudah_bersih')->count(),
                'categories' => collect(array_keys(ReportAnalysisController::CATEGORIES))
                    ->mapWithKeys(fn (string $key): array => [$key => $active->where('category', $key)->count()])
                    ->all(),
                'avg_days' => $done->isEmpty() ? 0 : round($done->avg(fn (Report $report): float => $report->created_at->diffInHours($report->completed_at) / 24), 1),
                // Rapor kinerja unit: tuntas dalam batas 3 hari, dan laporan yang sedang lewat batas
                'on_time' => $done->filter(fn (Report $report): bool => (bool) $report->finishedOnTime())->count(),
                'overdue' => $items->whereIn('status', ['diverifikasi', 'diproses'])->filter(fn (Report $report): bool => $report->isOverdue())->count()
                    + ($month ? 0 : $waitingLate->where('district', $name)->count()),
                'avg_hours' => $checked->isEmpty() ? 0 : (int) round($checked->avg(fn (Report $report): float => $report->created_at->diffInMinutes($report->verified_at) / 60)),
            ];
        }

        $months = $monthStarts->mapWithKeys(fn ($start): array => [$start->format('Y-m') => [
            'label' => $start->locale('id')->translatedFormat('M'),
            'in' => $reports->filter(fn (Report $report): bool => $report->created_at->format('Y-m') === $start->format('Y-m'))->count(),
            'done' => $reports->filter(fn (Report $report): bool => $report->completed_at?->format('Y-m') === $start->format('Y-m'))->count(),
        ]])->all();

        return view('statistik', [
            'isResident' => $isResident,
            'districtData' => $districtData,
            'months' => $months,
            'monthNames' => $monthNames,
            'month' => $month,
        ]);
    }

    /**
     * Peta laporan. Warga melihat laporan publik + semua laporannya sendiri, pengunjung hanya laporan publik.
     */
    public function map(Request $request): View
    {
        $user = $request->user();
        $isResident = $user && ! $user->isPetugas() && $user->email_verified_at !== null;

        $reports = Report::query()
            ->where(fn ($query) => $query->publiclyVisible()->when($isResident, fn ($query) => $query->orWhere('user_id', $user->id)))
            ->when($isResident, fn ($query) => $query->withExists(['supporters as supported' => fn ($query) => $query->whereKey($user->id)]))
            ->latest()
            ->get();

        $mapReports = $reports->map(fn (Report $report): array => [
            'id' => $report->code,
            'lat' => $report->lat,
            'lng' => $report->lng,
            'status' => $report->status,
            'category' => $report->category,
            'address' => $report->address,
            'landmark' => $report->landmark,
            'date' => $report->created_at->locale('id')->translatedFormat('j M Y'),
            'supports' => $report->supports_count,
            'mine' => $isResident && $report->user_id === $user->id,
            'supported' => (bool) ($report->supported ?? false),
            'photo' => $report->photoUrl(),
            'support_url' => $isResident && $report->canBeSupportedBy($user) ? route('warga.laporan.support', $report->code) : null,
        ])->values()->all();

        return view($isResident ? 'warga.peta' : 'peta', ['mapReports' => $mapReports]);
    }

    /**
     * Laporan aktif warga lain, diurutkan dari yang terdekat dengan titik asal.
     *
     * @param  array{0: float, 1: float}  $origin
     * @return Collection<int, array<string, mixed>>
     */
    /**
     * Riwayat dukungan warga: laporan yang pernah ia dukung, terbaru dulu, dengan poin yang didapat.
     */
    private function supportHistory(User $user): array
    {
        $earned = $user->pointTransactions()->where('type', 'support_verified')->pluck('amount', 'report_id');

        return $user->supportedReports()->orderByPivot('created_at', 'desc')->get()
            ->map(fn (Report $report): array => [
                'code' => $report->code,
                'category' => $report->categoryName(),
                'address' => $report->address,
                'status' => $report->status,
                'supports' => $report->supports_count,
                'photo' => $report->photoUrl(),
                'supported_at' => $this->shortDate(\Illuminate\Support\Carbon::parse($report->pivot->created_at)),
                'points' => (int) ($earned[$report->id] ?? 0),
            ])->all();
    }

    private function supportableReports(User $user, array $origin, bool $includeSupported = false, bool $publicOnly = false): Collection
    {
        return Report::query()
            ->where(fn ($query) => $query
                ->whereIn('status', $publicOnly ? Report::PUBLIC_STATUSES : Report::SUPPORTABLE_STATUSES)
                // Daftar publik juga memuat laporan sendiri yang belum dicek petugas
                ->when($publicOnly, fn ($query) => $query->orWhere(fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->where('status', 'menunggu'))))
            ->when(! $publicOnly, fn ($query) => $query->where('user_id', '!=', $user->id))
            ->withExists(['supporters as supported' => fn ($query) => $query->whereKey($user->id)])
            ->get()
            ->reject(fn (Report $report): bool => ! $includeSupported && $report->supported)
            ->map(function (Report $report) use ($origin, $user): array {
                $meters = $report->distanceTo($origin[0], $origin[1]);

                return [
                    'code' => $report->code,
                    'title' => $report->title(),
                    'category' => $report->categoryName(),
                    'category_key' => $report->category,
                    'address' => $report->address,
                    'district' => $report->district,
                    'landmark' => $report->landmark,
                    'description' => $report->description,
                    'meters' => $meters,
                    'distance' => $meters < 1000 ? (int) round($meters).' m' : number_format($meters / 1000, 1, ',', '.').' km',
                    'supports' => $report->supports_count,
                    'supported' => (bool) $report->supported,
                    'mine' => $report->user_id === $user->id,
                    'can_support' => $report->canBeSupportedBy($user),
                    'status' => $report->status,
                    'lat' => $report->lat,
                    'lng' => $report->lng,
                    'photo' => $report->photoUrl(),
                    'time' => $report->created_at->locale('id')->diffForHumans(),
                    'created_ts' => $report->created_at->getTimestamp(),
                    'support_url' => route('warga.laporan.support', $report->code),
                ];
            })
            ->sortBy('meters')
            ->values();
    }

    private function shortDate(CarbonInterface $date): string
    {
        return $date->isToday() ? 'Hari ini, '.$date->format('H.i') : $date->locale('id')->translatedFormat('j M, H.i');
    }

    private function relativeDay(?CarbonInterface $date): string
    {
        return match (true) {
            $date === null => '-',
            $date->isToday() => 'Hari ini',
            $date->isYesterday() => 'Kemarin',
            default => $date->locale('id')->translatedFormat('j M'),
        };
    }

    private function dateTime(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        return $date->isToday() ? 'Hari ini, '.$date->format('H.i') : $date->locale('id')->translatedFormat('j M Y, H.i');
    }
}

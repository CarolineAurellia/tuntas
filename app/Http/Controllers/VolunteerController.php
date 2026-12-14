<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVolunteerReviewRequest;
use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman "Mulai menilai" untuk relawan (PRD bagian 6).
 * Relawan melihat daftar laporan Menunggu dicek, lalu menilai satu per satu. Identitas pelapor disembunyikan,
 * laporannya sendiri tidak muncul, dan keputusan akhir tetap di petugas.
 */
class VolunteerController extends Controller
{
    /** @var array<string, string> */
    public const HISTORY_TABS = [
        'semua' => 'Semua',
        'menunggu' => 'Menunggu petugas',
        'sesuai' => 'Sesuai',
        'tidak_sesuai' => 'Tidak sesuai',
    ];

    /**
     * Daftar semua laporan yang menunggu dinilai: satu kartu untuk satu laporan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $queue = Report::volunteerQueueFor($user);

        return view('warga.nilai', [
            'reports' => $queue,
            ...$this->stats($request),
            'categories' => ReportAnalysisController::CATEGORIES,
        ]);
    }

    /**
     * Halaman menilai satu laporan dari daftar.
     */
    public function show(Request $request, Report $report): View|RedirectResponse
    {
        $queue = Report::volunteerQueueFor($request->user());

        if (! $queue->contains('id', $report->id)) {
            return redirect()->route('relawan.nilai')->with('error', 'Laporan '.$report->code.' sudah dinilai atau sudah diputuskan petugas.');
        }

        return view('warga.nilai-detail', [
            'report' => $report,
            'position' => $queue->search(fn (Report $item): bool => $item->id === $report->id) + 1,
            ...$this->stats($request),
            'nearby' => $this->nearbyReports($report),
            'categories' => ReportAnalysisController::CATEGORIES,
            'rejectReasons' => PetugasReportController::REJECT_REASONS,
        ]);
    }

    /**
     * Riwayat penilaian relawan beserta hasilnya: menunggu keputusan, sesuai, atau tidak sesuai dengan petugas.
     */
    public function history(Request $request): View
    {
        $user = $request->user();
        $tab = array_key_exists($request->query('hasil'), self::HISTORY_TABS) ? $request->query('hasil') : 'semua';

        $reviews = $user->volunteerReviews()
            ->with(['report' => fn ($query) => $query->withTrashed()])
            ->latest()
            ->get();
        $waiting = $reviews->filter(fn (VolunteerReview $review): bool => $review->agreed_by_officer === null && $review->report?->trashed() === false);

        $counts = [
            'semua' => $reviews->count(),
            'menunggu' => $waiting->count(),
            'sesuai' => $reviews->whereStrict('agreed_by_officer', true)->count(),
            'tidak_sesuai' => $reviews->whereStrict('agreed_by_officer', false)->count(),
        ];

        return view('warga.nilai-riwayat', [
            'tabs' => self::HISTORY_TABS,
            'tab' => $tab,
            'counts' => $counts,
            'reviews' => match ($tab) {
                'menunggu' => $waiting,
                'sesuai' => $reviews->whereStrict('agreed_by_officer', true),
                'tidak_sesuai' => $reviews->whereStrict('agreed_by_officer', false),
                default => $reviews,
            },
            ...$this->stats($request),
            'rejectReasons' => PetugasReportController::REJECT_REASONS,
        ]);
    }

    public function store(StoreVolunteerReviewRequest $request, Report $report): RedirectResponse
    {
        $user = $request->user();
        $inQueue = Report::volunteerQueueFor($user)->contains('id', $report->id);

        if (! $inQueue) {
            return redirect()->route('relawan.nilai')->with('error', 'Laporan '.$report->code.' sudah dinilai atau sudah diputuskan petugas.');
        }

        $isRejected = $request->validated('verdict') === 'tidak_layak';
        $suggested = $request->validated('suggested_category');

        $report->volunteerReviews()->create([
            'user_id' => $user->id,
            'verdict' => $request->validated('verdict'),
            'reason' => $isRejected ? $request->validated('reason') : null,
            'duplicate_code' => $isRejected && $request->validated('reason') === 'duplikat' ? strtoupper($request->validated('duplicate_code')) : null,
            'suggested_category' => $suggested !== $report->category ? $suggested : null,
            'note' => $request->validated('note'),
        ]);

        return redirect()->route('relawan.nilai')->with('status', 'Penilaian '.$report->code.' tersimpan. Terima kasih, petugas akan memutuskan.');
    }

    /**
     * Batalkan penilaian selama petugas belum memutuskan laporannya. Laporan kembali ke daftar nilai relawan.
     */
    public function destroy(Request $request, Report $report): RedirectResponse
    {
        $review = $report->volunteerReviews()->where('user_id', $request->user()->id)->first();

        if ($review === null) {
            return redirect()->route('relawan.nilai.riwayat')->with('error', 'Anda belum menilai laporan '.$report->code.'.');
        }

        if ($review->agreed_by_officer !== null || $report->status !== 'menunggu') {
            return redirect()->route('relawan.nilai.riwayat')->with('error', 'Penilaian '.$report->code.' tidak bisa dibatalkan karena petugas sudah memutuskan laporannya.');
        }

        $review->delete();

        return redirect()->route('relawan.nilai.riwayat')->with('status', 'Penilaian '.$report->code.' dibatalkan. Laporan kembali ke daftar Nilai laporan bila Anda ingin menilai ulang.');
    }

    /**
     * Angka ringkas di kepala halaman relawan.
     *
     * @return array{remaining: int, reviewedToday: int, reviewedTotal: int, accuracy: ?float}
     */
    private function stats(Request $request): array
    {
        $user = $request->user();

        return [
            'remaining' => Report::volunteerQueueFor($user)->count(),
            'reviewedToday' => $user->volunteerReviews()->where('created_at', '>=', today())->count(),
            'reviewedTotal' => $user->volunteerReviews()->count(),
            'accuracy' => $this->accuracyOf($user),
        ];
    }

    /**
     * Persentase penilaian yang sesuai keputusan petugas. Null selama belum ada yang diputuskan.
     */
    private function accuracyOf(User $user): ?float
    {
        $settled = $user->volunteerReviews()->whereNotNull('agreed_by_officer');
        $total = (clone $settled)->count();

        return $total ? round((clone $settled)->where('agreed_by_officer', true)->count() / $total * 100, 2) : null;
    }

    /**
     * Laporan aktif lain dalam 100 m, untuk membantu menandai laporan ganda.
     *
     * @return list<array{code: string, category: string, same_category: bool, status: string, landmark: ?string, photo: ?string, distance: int}>
     */
    private function nearbyReports(Report $report): array
    {
        return Report::query()
            ->whereKeyNot($report->id)
            ->whereIn('status', ['menunggu', 'diverifikasi', 'diproses'])
            ->whereBetween('lat', [$report->lat - 0.001, $report->lat + 0.001])
            ->whereBetween('lng', [$report->lng - 0.001, $report->lng + 0.001])
            ->get()
            ->map(fn (Report $other): array => [
                'code' => $other->code,
                'category' => $other->categoryName(),
                'same_category' => $other->category === $report->category,
                'status' => $other->status,
                'landmark' => $other->landmark,
                'photo' => $other->photoUrl(),
                'distance' => (int) round($other->distanceTo($report->lat, $report->lng)),
            ])
            ->filter(fn (array $other): bool => $other['distance'] <= 100)
            ->sortBy('distance')
            ->values()
            ->all();
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVolunteerReviewRequest;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman "Mulai menilai" untuk relawan (PRD bagian 6).
 * Relawan menilai satu per satu laporan Menunggu dicek. Identitas pelapor disembunyikan,
 * laporannya sendiri tidak muncul, dan keputusan akhir tetap di petugas.
 */
class VolunteerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $queue = Report::volunteerQueueFor($user);
        $report = $queue->first();

        $nearby = $report
            ? Report::query()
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
                ->all()
            : [];

        $reviewedToday = $user->volunteerReviews()->where('created_at', '>=', today())->count();

        return view('warga.nilai', [
            'report' => $report,
            'remaining' => $queue->count(),
            'reviewedToday' => $reviewedToday,
            'reviewedTotal' => $user->volunteerReviews()->count(),
            'accuracy' => $user->volunteer_accuracy,
            'nearby' => $nearby,
            'categories' => ReportAnalysisController::CATEGORIES,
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
}

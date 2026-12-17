<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReportStatusRequest;
use App\Models\PointTransaction;
use App\Models\Report;
use App\Models\ReportLog;
use App\Models\RewardClaim;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Halaman petugas: Ringkasan, Daftar laporan, Detail & verifikasi (PRD bagian 11, halaman 15-17).
 *
 * Alur kerja petugas:
 * 1. Menunggu dicek (menunggu) → Valid (jadi Diverifikasi) atau Tolak (wajib alasan)
 * 2. Siap diproses (diverifikasi) → Mulai proses (jadi Diproses)
 * 3. Sedang diproses (diproses) → Wajib unggah foto bukti + keterangan baru bisa Tuntas (Selesai)
 *
 * Setiap perubahan dicatat di riwayat status, dan poin pelapor serta pendukung langsung masuk.
 */
class PetugasReportController extends Controller
{
    /** Alasan penolakan dari daftar tetap (PRD bagian 7). */
    public const REJECT_REASONS = [
        'duplikat' => 'Duplikat laporan lain',
        'bukan_publik' => 'Bukan di ruang publik',
        'foto_tidak_jelas' => 'Foto tidak jelas atau bukan masalah sampah',
        'lokasi_tidak_ditemukan' => 'Lokasi tidak ditemukan',
        'lainnya' => 'Alasan lain',
    ];

    /** Keterangan penyelesaian saat Tuntas (PRD bagian 7). */
    public const COMPLETION_TYPES = [
        'ditangani_petugas' => 'Ditangani petugas',
        'sudah_bersih' => 'Sudah bersih saat dicek',
    ];

    public function dashboard(Request $request): View
    {
        $unitReports = $this->unitQuery();
        $monthStart = now()->startOfMonth();
        $responseHours = (clone $unitReports)->whereNotNull('verified_at')->where('verified_at', '>=', now()->subDays(30))
            ->get(['created_at', 'verified_at'])
            ->avg(fn (Report $report): float => $report->created_at->diffInMinutes($report->verified_at) / 60);

        return view('petugas.ringkasan', [
            'unit' => config('demo.unit.name'),
            'reports' => $this->reports(),
            'stats' => [
                ['label' => 'Baru hari ini', 'value' => (clone $unitReports)->where('created_at', '>=', today())->count()],
                ['label' => 'Tuntas bulan ini', 'value' => (clone $unitReports)->where('status', 'tuntas')->where('completed_at', '>=', $monthStart)->count()],
                ['label' => 'Ditolak bulan ini', 'value' => (clone $unitReports)->where('status', 'ditolak')->where('updated_at', '>=', $monthStart)->count()],
                ['label' => 'Rata-rata respons', 'value' => $responseHours === null ? '-' : max(1, (int) round($responseHours)).' jam'],
            ],
        ]);
    }

    /** Sesi: tahap tertinggi yang sudah terbuka di Daftar laporan (1 sampai 4). Mulai dari 1 setiap kali masuk. */
    private const STAGE_KEY = 'petugas_stage';

    /** Sesi: satu laporan baru saja diselesaikan, kunci tahap direset saat petugas kembali ke Cek laporan. */
    private const DONE_KEY = 'petugas_stage_done';

    public function index(Request $request): View
    {
        $opensStageOne = in_array($request->query('status'), [null, '', 'menunggu'], true);
        if ($opensStageOne && $request->session()->pull(self::DONE_KEY)) {
            $request->session()->put(self::STAGE_KEY, 1);
        }

        return view('petugas.laporan', [
            'unit' => config('demo.unit.name'),
            'reports' => $this->reports(),
            'unlockedStage' => (int) $request->session()->get(self::STAGE_KEY, 1),
            'categories' => ReportAnalysisController::CATEGORIES,
        ]);
    }

    public function show(Request $request, string $code): View
    {
        $reports = $this->reports();
        abort_unless(isset($reports[$code]), 404);

        $report = $reports[$code];
        if ($report['duplicate_of'] && ! isset($reports[$report['duplicate_of']])) {
            $original = Report::query()->where('code', $report['duplicate_of'])->with(['user', 'logs.user', 'handler'])->first();
            if ($original) {
                $reports[$original->code] = $this->toArray($original);
            }
        }

        return view('petugas.laporan-detail', [
            'unit' => config('demo.unit.name'),
            'report' => $report,
            'reports' => $reports,
            'categories' => ReportAnalysisController::CATEGORIES,
            'rejectReasons' => self::REJECT_REASONS,
            'completionTypes' => self::COMPLETION_TYPES,
        ]);
    }

    /**
     * Akun petugas: identitas, unit, dan jumlah laporan yang ia tangani per status.
     */
    public function account(Request $request): View
    {
        return view('petugas.akun', [
            'handledCounts' => Report::query()
                ->where('handled_by', $request->user()->id)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all(),
            'todo' => [
                ['label' => 'Laporan perlu dicek', 'count' => $this->unitQuery()->where('status', 'menunggu')->count(), 'icon' => 'ph-tray', 'url' => route('petugas.laporan')],
                ['label' => 'Sedang diproses', 'count' => $this->unitQuery()->where('status', 'diproses')->count(), 'icon' => 'ph-truck', 'url' => route('petugas.laporan')],
                ['label' => 'Pengajuan relawan', 'count' => VolunteerApplication::query()->where('status', 'menunggu')->count(), 'icon' => 'ph-identification-card', 'url' => route('petugas.relawan')],
                ['label' => 'Hadiah perlu disiapkan', 'count' => RewardClaim::query()->whereIn('status', RewardClaim::OPEN_STATUSES)->count(), 'icon' => 'ph-gift', 'url' => route('petugas.hadiah')],
            ],
        ]);
    }

    public function update(UpdateReportStatusRequest $request, string $code): RedirectResponse
    {
        $report = $this->unitQuery()->where('code', $code)->firstOrFail();
        $action = $request->validated('action');

        // Alur petugas: 1. cek (Valid/Tolak) → 2. mulai proses → 3. selesai proses wajib kirim bukti
        $allowedFrom = [
            'verify' => ['menunggu'],
            'reject' => ['menunggu'],
            'process' => ['diverifikasi'],
            'complete' => ['diproses'],
        ];
        if (! in_array($report->status, $allowedFrom[$action], true)) {
            throw ValidationException::withMessages(['action' => 'Status laporan sudah berubah. Muat ulang halaman ini.']);
        }

        $officer = $request->user();

        [$status, $message] = DB::transaction(fn (): array => match ($action) {
            'verify' => $this->verify($report, $officer),
            'reject' => $this->reject($request, $report, $officer),
            'process' => $this->startProcess($report, $officer),
            'complete' => $this->complete($request, $report, $officer),
        });

        // Tahap di Daftar laporan terbuka berurutan: Valid membuka tahap 2, Mulai proses tahap 3, Kirim bukti tahap 4
        $opens = ['verify' => 2, 'process' => 3, 'complete' => 4][$action] ?? null;
        if ($opens !== null) {
            $request->session()->put(self::STAGE_KEY, max($opens, (int) $request->session()->get(self::STAGE_KEY, 1)));
        }
        // Satu laporan selesai: tahap Selesai tetap bisa dilihat, tapi begitu kembali ke Cek laporan
        // untuk tugas berikutnya, tahap 2 sampai 4 terkunci lagi
        if ($action === 'complete') {
            $request->session()->put(self::DONE_KEY, true);
        }

        // Dari Ringkasan: tetap di Ringkasan dengan laporan yang sama tetap terpilih agar bisa langsung lanjut
        if ($request->input('from') === 'ringkasan') {
            return redirect()->route('petugas.ringkasan')->with([
                'status' => $code.': '.$message,
                'selected_code' => $code,
            ]);
        }

        // Dari Daftar laporan:
        // - Tolak tetap di tab saat ini (tidak usah lanjut ke tahap 2)
        // - Valid / Mulai proses / Kirim bukti langsung geser ke tahap berikutnya
        if ($request->input('from') === 'list') {
            if ($action === 'reject') {
                return redirect()->back()->with('status', $code.': '.$message);
            }

            $prevQuery = [];
            $queryString = parse_url(url()->previous(), PHP_URL_QUERY);
            if (is_string($queryString)) {
                parse_str($queryString, $prevQuery);
            }
            $prevQuery['status'] = $status;

            return redirect()->route('petugas.laporan', $prevQuery)->with('status', $code.': '.$message);
        }

        return redirect()->route('petugas.laporan.show', $code)->with('status', $message);
    }

    /**
     * Valid: pelapor +10 poin, pendukung +1 poin (maks 5 per hari), penilaian relawan dicatat benar/salah.
     *
     * @return array{0: string, 1: string}
     */
    private function verify(Report $report, User $officer): array
    {
        $report->update(['status' => 'diverifikasi', 'verified_at' => now(), 'handled_by' => $officer->id]);
        $this->log($report, $officer, 'diverifikasi', 'Laporan valid.');

        $report->user->awardPoints('report_verified', PointTransaction::REPORT_VERIFIED, 'Laporan diverifikasi petugas', $report);
        $report->supporters->each(fn (User $supporter) => ReportController::awardSupportPoint($supporter, $report));
        $this->settleVolunteerReviews($report, 'layak');

        return ['diverifikasi', 'Laporan diverifikasi, pelapor mendapat +10 poin. Tekan Mulai proses saat petugas menuju lokasi.'];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function startProcess(Report $report, User $officer): array
    {
        $report->update(['status' => 'diproses', 'handled_by' => $officer->id]);
        $this->log($report, $officer, 'diproses', 'Petugas sedang menuju dan menangani lokasi.');

        return ['diproses', 'Status diubah ke Diproses. Setelah selesai menangani, unggah foto bukti untuk menandai Tuntas.'];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function reject(UpdateReportStatusRequest $request, Report $report, User $officer): array
    {
        $reason = $request->validated('reason');
        $original = null;

        // Duplikat wajib menautkan laporan asli yang ada, kategorinya sama, dan lokasinya berdekatan
        if ($reason === 'duplikat') {
            $originalCode = strtoupper(trim($request->validated('original_code')));
            $original = Report::query()->where('code', $originalCode)->first();

            $error = match (true) {
                $original === null => 'Laporan '.$originalCode.' tidak ditemukan.',
                $original->is($report) => 'Tidak bisa menautkan laporan ini sendiri.',
                $original->category !== $report->category => 'Kategori '.$originalCode.' berbeda, jadi bukan duplikat.',
                $report->distanceTo($original->lat, $original->lng) > 100 => 'Lokasi '.$originalCode.' terlalu jauh dari laporan ini.',
                default => null,
            };
            if ($error) {
                throw ValidationException::withMessages(['original_code' => $error]);
            }
        }

        $report->update([
            'status' => 'ditolak',
            'reject_reason' => $reason,
            'reject_note' => $request->validated('note'),
            'duplicate_of_id' => $original?->id ?? $report->duplicate_of_id,
            'handled_by' => $officer->id,
        ]);
        $this->log($report, $officer, 'ditolak', self::REJECT_REASONS[$reason].($original ? ' ('.$original->code.')' : '').'.');
        $this->settleVolunteerReviews($report, 'tidak_layak');

        return ['ditolak', 'Laporan ditolak. Pelapor bisa melihat alasannya.'];
    }

    /**
     * Tuntas wajib foto bukti. Pelapor mendapat +5 poin.
     *
     * @return array{0: string, 1: string}
     */
    private function complete(UpdateReportStatusRequest $request, Report $report, User $officer): array
    {
        $type = $request->validated('completion_type');
        $extension = UpdateReportStatusRequest::ALLOWED_PROOF_TYPES[$request->proofMime() ?? 'image/jpeg'] ?? 'jpg';
        $filename = $report->code.'-bukti-'.Str::lower(Str::random(6)).'.'.$extension;
        $request->file('proof')->move(ReportController::photoDirectory(), $filename);

        $report->update([
            'status' => 'tuntas',
            'completed_at' => now(),
            'completion_type' => $type,
            'completion_note' => $request->validated('note'),
            'proof_path' => 'reports/'.$filename,
            'handled_by' => $officer->id,
        ]);
        $this->log($report, $officer, 'tuntas', trim(self::COMPLETION_TYPES[$type].'. '.$request->validated('note')));

        $report->user->awardPoints('report_completed', PointTransaction::REPORT_COMPLETED, 'Laporan tuntas ditangani', $report);

        return ['tuntas', 'Bukti terkirim, laporan selesai! Pelapor mendapat +5 poin.'];
    }

    private function log(Report $report, User $officer, string $status, string $note): void
    {
        $report->logs()->create(['user_id' => $officer->id, 'status' => $status, 'note' => $note]);
    }

    /**
     * Tandai penilaian relawan sesuai atau tidak dengan keputusan petugas, lalu hitung ulang akurasinya.
     */
    private function settleVolunteerReviews(Report $report, string $verdict): void
    {
        $report->volunteerReviews()->with('user')->get()->each(function (VolunteerReview $review) use ($verdict): void {
            $review->update(['agreed_by_officer' => $review->verdict === $verdict]);

            $settled = $review->user->volunteerReviews()->whereNotNull('agreed_by_officer');
            $total = (clone $settled)->count();
            $agreed = (clone $settled)->where('agreed_by_officer', true)->count();
            $review->user->update(['volunteer_accuracy' => $total ? round($agreed / $total * 100, 2) : null]);
        });
    }

    /**
     * Laporan di wilayah unit petugas (data demo: satu kecamatan).
     *
     * @return Builder<Report>
     */
    private function unitQuery()
    {
        // Akun petugas demo menerima laporan dari semua kecamatan, supaya setiap laporan (termasuk yang dinilai
        // relawan dan laporan baru juri dari kecamatan mana pun) pasti sampai ke tahap Cek laporan.
        return Report::query();
    }

    /**
     * Semua laporan unit dalam bentuk array yang dipakai tampilan petugas.
     *
     * @return array<string, array<string, mixed>>
     */
    private function reports(): array
    {
        return $this->unitQuery()
            ->with(['user', 'handler', 'duplicateOf:id,code', 'logs.user', 'volunteerReviews.user'])
            ->latest()
            ->get()
            ->mapWithKeys(fn (Report $report): array => [$report->code => $this->toArray($report)])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Report $report): array
    {
        $unit = 'Petugas '.config('demo.unit.name');

        return [
            'code' => $report->code,
            'category' => $report->category,
            'kelurahan' => $report->kelurahan ?? $report->district,
            'district' => $report->district,
            'address' => $report->address,
            'landmark' => $report->landmark,
            'description' => $report->description ?? '',
            'reported_at' => $report->created_at->toDateTimeString(),
            'completed_at' => $report->completed_at?->toDateTimeString(),
            'deadline' => $report->deadlineLabel(),
            'overdue' => $report->isOverdue(),
            'reported_label' => $report->created_at->locale('id')->translatedFormat('j M, H.i'),
            'supports' => $report->supports_count,
            'status' => $report->status,
            'duplicate_of' => $report->duplicateOf?->code,
            'reporter' => [
                'name' => $report->user->name,
                'username' => $report->user->username ?? $report->user->name,
                'title' => $report->user->tierTitle(),
            ],
            'lat' => $report->lat,
            'lng' => $report->lng,
            'photo' => $report->photoUrl(),
            'proof' => $report->photoUrl('proof'),
            'handler' => $report->handler?->name,
            'reject' => $report->status === 'ditolak'
                ? ['reason' => $report->reject_reason ?? 'lainnya', 'note' => $report->reject_note, 'original' => $report->duplicateOf?->code]
                : null,
            'completion' => $report->status === 'tuntas'
                ? ['type' => $report->completion_type ?? 'ditangani_petugas', 'note' => $report->completion_note]
                : null,
            'volunteer_reviews' => $report->volunteerReviews->map(fn (VolunteerReview $review): array => [
                'verdict' => $review->verdict,
                'reason' => $review->reason ? (self::REJECT_REASONS[$review->reason] ?? $review->reason) : null,
                'suggested_category' => $review->suggested_category,
                'duplicate_code' => $review->duplicate_code,
                'note' => $review->note,
            ])->all(),
            'history' => $report->logs->map(fn (ReportLog $log): array => [
                'status' => $log->status,
                'time' => $log->created_at->toDateTimeString(),
                'unit' => $log->status === 'menunggu' ? null : $unit,
                'officer' => $log->user?->isPetugas() ? $log->user->name : null,
                'note' => $log->note ?? '',
            ])->all(),
        ];
    }
}

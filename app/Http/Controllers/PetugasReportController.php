<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReportStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Halaman petugas: Ringkasan, Daftar laporan, Detail & verifikasi (PRD bagian 11, halaman 15-17).
 *
 * Alur kerja petugas:
 * 1. Menunggu dicek (menunggu) → Valid (jadi Diverifikasi) atau Tolak (wajib alasan)
 * 2. Siap diproses (diverifikasi) → Mulai proses (jadi Diproses)
 * 3. Sedang diproses (diproses) → Wajib unggah foto bukti + keterangan baru bisa Tuntas (Selesai)
 *
 * Perubahan status disimpan di session agar alur demo bisa dicoba juri sebelum tabel reports dibuat.
 */
class PetugasReportController extends Controller
{
    private const SESSION_KEY = 'petugas_demo';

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
        return view('petugas.ringkasan', [
            'unit' => config('demo.unit.name'),
            'reports' => $this->reports($request),
        ]);
    }

    public function index(Request $request): View
    {
        return view('petugas.laporan', [
            'unit' => config('demo.unit.name'),
            'reports' => $this->reports($request),
            'categories' => ReportAnalysisController::CATEGORIES,
        ]);
    }

    public function show(Request $request, string $code): View
    {
        $reports = $this->reports($request);
        abort_unless(isset($reports[$code]), 404);

        return view('petugas.laporan-detail', [
            'unit' => config('demo.unit.name'),
            'report' => $reports[$code],
            'reports' => $reports,
            'categories' => ReportAnalysisController::CATEGORIES,
            'rejectReasons' => self::REJECT_REASONS,
            'completionTypes' => self::COMPLETION_TYPES,
        ]);
    }

    public function update(UpdateReportStatusRequest $request, string $code): RedirectResponse
    {
        $reports = $this->reports($request);
        abort_unless(isset($reports[$code]), 404);

        $report = $reports[$code];
        $action = $request->validated('action');

        // Alur petugas: 1. cek (Valid/Tolak) → 2. mulai proses → 3. selesai proses wajib kirim bukti
        $allowedFrom = [
            'verify' => ['menunggu'],
            'reject' => ['menunggu'],
            'process' => ['diverifikasi'],
            'complete' => ['diproses'],
        ];
        if (! in_array($report['status'], $allowedFrom[$action], true)) {
            throw ValidationException::withMessages(['action' => 'Status laporan sudah berubah. Muat ulang halaman ini.']);
        }

        $officer = $request->user()->name;
        $override = ['handler' => $report['handler'] ?? $officer, 'history' => $report['session_history']];

        [$status, $note, $message] = match ($action) {
            'verify' => ['diverifikasi', 'Laporan valid.', 'Laporan diverifikasi, pelapor mendapat +10 poin. Tekan Mulai proses saat petugas menuju lokasi.'],
            'reject' => $this->reject($request, $report, $reports, $override),
            'process' => $this->startProcess($officer, $override),
            'complete' => $this->complete($request, $code, $override),
        };

        $override['status'] = $status;
        if (in_array($action, ['process', 'complete'], true)) {
            $override['handler'] = $officer;
        }
        $override['history'][] = [
            'status' => $status,
            'time' => now()->toDateTimeString(),
            'unit' => 'Petugas '.config('demo.unit.name'),
            'officer' => $officer,
            'note' => $note,
        ];

        $request->session()->put(self::SESSION_KEY.'.'.$code, $override);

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

    /** Tampilkan foto bukti penyelesaian yang diunggah petugas pada sesi demo. */
    public function proofPhoto(Request $request, string $code): BinaryFileResponse
    {
        $reports = $this->reports($request);
        abort_unless(isset($reports[$code]), 404);

        $filename = $reports[$code]['completion']['proof_file'] ?? null;
        $path = $filename ? self::proofDirectory().'/'.basename($filename) : null;
        abort_unless($path && is_file($path), 404);

        $mime = array_search(pathinfo($path, PATHINFO_EXTENSION), UpdateReportStatusRequest::ALLOWED_PROOF_TYPES, true) ?: 'image/jpeg';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Mengembalikan semua laporan ke data contoh awal. */
    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('petugas.laporan')->with('status', 'Data contoh dikembalikan seperti semula.');
    }

    /** Folder penyimpanan foto bukti petugas sementara di luar public. */
    public static function proofDirectory(): string
    {
        return storage_path('app/private/proofs');
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array{0: string, 1: string, 2: string}
     */
    private function startProcess(string $officer, array &$override): array
    {
        $override['handler'] = $officer;

        return [
            'diproses',
            'Petugas sedang menuju dan menangani lokasi.',
            'Status diubah ke Diproses. Setelah selesai menangani, unggah foto bukti untuk menandai Tuntas.',
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, array<string, mixed>>  $reports
     * @param  array<string, mixed>  $override
     * @return array{0: string, 1: string, 2: string}
     */
    private function reject(UpdateReportStatusRequest $request, array $report, array $reports, array &$override): array
    {
        $reason = $request->validated('reason');
        $original = null;

        // Duplikat wajib menautkan laporan asli yang ada, kategorinya sama, dan lokasinya berdekatan
        if ($reason === 'duplikat') {
            $original = strtoupper(trim($request->validated('original_code')));
            $target = $reports[$original] ?? null;

            $error = match (true) {
                $target === null => 'Laporan '.$original.' tidak ditemukan.',
                $original === $report['code'] => 'Tidak bisa menautkan laporan ini sendiri.',
                $target['category'] !== $report['category'] => 'Kategori '.$original.' berbeda, jadi bukan duplikat.',
                $this->distanceInMeters($report, $target) > 100 => 'Lokasi '.$original.' terlalu jauh dari laporan ini.',
                default => null,
            };
            if ($error) {
                throw ValidationException::withMessages(['original_code' => $error]);
            }
        }

        $override['reject'] = ['reason' => $reason, 'note' => $request->validated('note'), 'original' => $original];
        $note = self::REJECT_REASONS[$reason].($original ? ' ('.$original.')' : '').'.';

        return ['ditolak', $note, 'Laporan ditolak. Pelapor bisa melihat alasannya.'];
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array{0: string, 1: string, 2: string}
     */
    private function complete(UpdateReportStatusRequest $request, string $code, array &$override): array
    {
        $type = $request->validated('completion_type');
        $proofFile = $request->file('proof');
        $ext = UpdateReportStatusRequest::ALLOWED_PROOF_TYPES[$request->proofMime() ?? 'image/jpeg'] ?? 'jpg';
        $filename = $code.'-'.Str::random(8).'.'.$ext;

        $dir = self::proofDirectory();
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $proofFile->move($dir, $filename);

        $override['completion'] = [
            'type' => $type,
            'note' => $request->validated('note'),
            'proof_file' => $filename,
        ];

        return ['tuntas', trim(self::COMPLETION_TYPES[$type].'. '.$request->validated('note')), 'Bukti terkirim, laporan selesai! Pelapor mendapat +5 poin.'];
    }

    /**
     * Semua laporan di wilayah unit, sudah digabung dengan perubahan dari session.
     *
     * @return array<string, array<string, mixed>>
     */
    private function reports(Request $request): array
    {
        $overrides = $request->session()->get(self::SESSION_KEY, []);
        $reports = [];

        foreach (config('demo.unit.reports') as $report) {
            $override = $overrides[$report['code']] ?? [];
            $base = $this->baseHistory($report);

            $report = array_merge($report, array_diff_key($override, ['history' => true]));
            $report['session_history'] = $override['history'] ?? [];
            $report['history'] = array_merge($base, $report['session_history']);
            $report['reported_label'] = Carbon::parse($report['reported_at'])->locale('id')->translatedFormat('j M, H.i');
            $reports[$report['code']] = $report;
        }

        return $reports;
    }

    /**
     * Riwayat status awal sesuai status data contoh, urut dari yang paling lama.
     *
     * @param  array<string, mixed>  $report
     * @return list<array{status: string, time: string, unit: ?string, officer: ?string, note: string}>
     */
    private function baseHistory(array $report): array
    {
        $at = Carbon::parse($report['reported_at']);
        $unit = 'Petugas '.config('demo.unit.name');
        $officer = $report['handler'] ?? null;

        $history = [['status' => 'menunggu', 'time' => $at->toDateTimeString(), 'unit' => null, 'officer' => null, 'note' => 'Laporan terkirim.']];

        if ($report['status'] === 'ditolak') {
            $reject = $report['reject'];
            $note = self::REJECT_REASONS[$reject['reason']].($reject['original'] ? ' ('.$reject['original'].')' : '').'.';
            $history[] = ['status' => 'ditolak', 'time' => $at->copy()->addHours(3)->toDateTimeString(), 'unit' => $unit, 'officer' => $officer, 'note' => $note];

            return $history;
        }

        $steps = [
            'diverifikasi' => [2, 'Laporan valid.'],
            'diproses' => [4, 'Petugas sedang menangani lokasi.'],
            'tuntas' => [24, isset($report['completion']) ? self::COMPLETION_TYPES[$report['completion']['type']].'. '.$report['completion']['note'] : ''],
        ];
        $order = array_keys($steps);
        $reached = array_search($report['status'], $order, true);

        if ($reached === false) {
            return $history;
        }

        foreach (array_slice($order, 0, $reached + 1) as $status) {
            [$hours, $note] = $steps[$status];
            $history[] = ['status' => $status, 'time' => $at->copy()->addHours($hours)->toDateTimeString(), 'unit' => $unit, 'officer' => $officer, 'note' => $note];
        }

        return $history;
    }

    /**
     * Jarak dua titik dalam meter (rumus haversine).
     *
     * @param  array{lat: float, lng: float}  $from
     * @param  array{lat: float, lng: float}  $to
     */
    private function distanceInMeters(array $from, array $to): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($to['lat'] - $from['lat']);
        $dLng = deg2rad($to['lng'] - $from['lng']);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($from['lat'])) * cos(deg2rad($to['lat'])) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

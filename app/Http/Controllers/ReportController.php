<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\PointTransaction;
use App\Models\Report;
use App\Models\User;
use App\Rules\RealImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Laporan warga: kirim, cek laporan ganda, dukung, hapus, dan foto.
 */
class ReportController extends Controller
{
    /** Ekstensi simpan foto berdasarkan isi gambarnya. */
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Jenis isi saat menyajikan foto, termasuk format tambahan foto bukti petugas. */
    private const CONTENT_TYPES = self::EXTENSIONS + ['image/gif' => 'gif', 'image/bmp' => 'bmp', 'image/avif' => 'avif'];

    /**
     * Form lapor. Setelah terkirim, halaman yang sama menampilkan layar sukses.
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $createdReport = session('report_created')
            ? $user->reports()->where('code', session('report_created'))->first()
            : null;

        $otherNearbyUpvotes = Report::query()
            ->whereIn('status', Report::SUPPORTABLE_STATUSES)
            ->where('user_id', '!=', $user->id)
            ->whereDoesntHave('supporters', fn ($query) => $query->whereKey($user->id))
            ->orderByDesc('supports_count')
            ->latest()
            ->take(3)
            ->get()
            ->map(fn (Report $report): array => [
                'code' => $report->code,
                'category' => $report->categoryName(),
                'address' => $report->address,
                'landmark' => $report->landmark,
                'description' => $report->description,
                'district' => $report->district,
                'photo' => $report->photoUrl(),
                'time' => $report->created_at->locale('id')->diffForHumans(),
                'supports' => $report->supports_count,
                'status' => $report->status,
                'support_url' => route('warga.laporan.support', $report->code),
            ]);

        return view('warga.lapor', compact('createdReport', 'otherNearbyUpvotes'));
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $user = $request->user();
        $lat = (float) $request->validated('latitude');
        $lng = (float) $request->validated('longitude');
        $category = $request->validated('category');

        $photoHash = sha1_file($request->file('photo')->getRealPath()) ?: null;

        $report = DB::transaction(function () use ($request, $user, $lat, $lng, $category, $photoHash): Report {
            $code = Report::nextCode();
            $duplicate = Report::nearbyDuplicates($lat, $lng, $category, $photoHash)->first();

            $report = Report::create([
                'code' => $code,
                'user_id' => $user->id,
                'category' => $category,
                'ai_category' => $request->validated('ai_category'),
                'ai_confidence' => $request->validated('ai_confidence'),
                'description' => $request->validated('description'),
                'address' => $request->validated('address') ?: 'Titik di peta',
                'landmark' => $request->validated('landmark'),
                'district' => $request->validated('district'),
                'lat' => $lat,
                'lng' => $lng,
                'photo_path' => $this->storePhoto($request->file('photo'), $code, 'foto'),
                'photo_hash' => $photoHash,
                'context_photo_path' => $request->hasFile('context_photo') ? $this->storePhoto($request->file('context_photo'), $code, 'sekitar') : null,
                'duplicate_of_id' => $duplicate?->id,
            ]);

            $report->logs()->create(['user_id' => $user->id, 'status' => 'menunggu', 'note' => 'Laporan terkirim.']);

            return $report;
        });

        return redirect()->route('warga.lapor')->with('report_created', $report->code);
    }

    /**
     * Laporan aktif yang kemungkinan sama: foto sama persis, titik hampir berimpit, atau kategori sama dalam ±50 m.
     */
    public function duplicates(Request $request): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'category' => ['required', 'string'],
            'photo_hash' => ['nullable', 'string', 'regex:/^[a-f0-9]{40}$/'],
        ]);

        $user = $request->user();
        // Laporan warga lain yang belum diverifikasi petugas tidak ditampilkan: belum bisa dibuka atau didukung,
        // jadi warga cukup mengirim laporannya (petugas tetap melihat tanda kemungkinan duplikat).
        $reports = Report::nearbyDuplicates((float) $data['latitude'], (float) $data['longitude'], $data['category'], $data['photo_hash'] ?? null)
            ->reject(fn (Report $report): bool => $report->status === 'menunggu' && $report->user_id !== $user->id)
            ->load('supporters:id')
            ->take(3);

        return response()->json([
            'reports' => $reports->map(fn (Report $report): array => $this->duplicateItem($report, $user))->values(),
        ]);
    }

    /**
     * Satu kandidat laporan ganda untuk modal di halaman Lapor.
     *
     * Isinya hanya laporan sendiri atau yang sudah publik, jadi detailnya selalu bisa dibuka.
     *
     * @return array<string, mixed>
     */
    private function duplicateItem(Report $report, User $user): array
    {
        $mine = $report->user_id === $user->id;

        return [
            'code' => $report->code,
            'category' => $report->categoryName(),
            'status' => $report->status,
            'address' => $report->address,
            'landmark' => $report->landmark,
            'description' => $report->description,
            'photo' => $report->photoUrl(),
            'distance' => $report->distance,
            'match' => $report->match,
            'time' => $report->created_at->locale('id')->diffForHumans(),
            'supports' => $report->supports_count,
            'mine' => $mine,
            'supported' => $report->supporters->contains('id', $user->id),
            'can_support' => $report->canBeSupportedBy($user),
            'url' => route('warga.laporan.show', $report->code),
            'support_url' => route('warga.laporan.support', $report->code),
        ];
    }

    /**
     * Dukung laporan warga lain. Satu akun sekali per laporan, tidak untuk laporan sendiri.
     */
    public function support(Request $request, Report $report): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $report->canBeSupportedBy($user)) {
            return $this->supportResponse($request, $report, false, $report->user_id === $user->id
                ? 'Laporan milik sendiri tidak dapat didukung.'
                : 'Laporan ini sudah tidak bisa didukung.');
        }

        $alreadySupported = $report->supporters()->whereKey($user->id)->exists();

        if (! $alreadySupported) {
            $report->supporters()->attach($user->id, ['created_at' => now()]);
            $report->increment('supports_count');

            if ($report->verified_at) {
                self::awardSupportPoint($user, $report);
            }
        }

        return $this->supportResponse($request, $report->fresh(), true, $alreadySupported
            ? 'Anda sudah mendukung laporan ini.'
            : 'Dukungan Anda tercatat. Terima kasih!');
    }

    /**
     * +1 poin untuk pendukung saat laporan diverifikasi, maksimal 5 per hari (PRD bagian 5).
     */
    public static function awardSupportPoint(User $user, Report $report): void
    {
        $todayCount = $user->pointTransactions()
            ->where('type', 'support_verified')
            ->where('created_at', '>=', today())
            ->count();

        if ($todayCount < PointTransaction::SUPPORT_DAILY_LIMIT) {
            $user->awardPoints('support_verified', PointTransaction::SUPPORT_VERIFIED, 'Laporan yang Anda dukung diverifikasi', $report);
        }
    }

    /**
     * Hapus laporan sendiri yang belum dicek petugas, misalnya salah kirim.
     */
    public function destroy(Request $request, Report $report): RedirectResponse
    {
        abort_unless($report->canBeDeletedBy($request->user()), 403);

        foreach (['photo_path', 'context_photo_path'] as $column) {
            $path = self::photoPath($report->{$column});
            if ($path && is_file($path)) {
                @unlink($path);
            }
        }

        $report->update(['photo_path' => null, 'context_photo_path' => null]);
        $report->delete();

        return redirect()->route('warga.laporanku')
            ->with('status', 'Laporan '.$report->code.' sudah dihapus. Anda dapat mengirim ulang laporan yang benar.');
    }

    /**
     * Foto laporan. Publik hanya untuk status yang boleh tampil; pemilik, petugas, dan relawan selalu boleh.
     */
    public function photo(Request $request, Report $report, string $kind): BinaryFileResponse
    {
        $user = $request->user();
        $allowed = in_array($report->status, Report::PUBLIC_STATUSES, true)
            || $report->user_id === $user->id
            || $user->isPetugas()
            || $user->isVolunteer();

        abort_unless($allowed, 403);

        $stored = match ($kind) {
            'context' => $report->context_photo_path,
            'proof' => $report->proof_path,
            default => $report->photo_path,
        };
        $path = self::photoPath($stored);

        abort_unless($path && is_file($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type = array_search($extension, self::CONTENT_TYPES, true) ?: 'image/jpeg';

        // Alamat foto memuat ?v= dari nama file (Report::photoUrl), jadi foto baru selalu punya alamat baru
        // dan cache browser tidak lagi menampilkan foto lama
        return response()->file($path, ['Content-Type' => $type, 'Cache-Control' => 'private, max-age=86400']);
    }

    public static function photoDirectory(): string
    {
        return storage_path('app/private/reports');
    }

    /**
     * Lokasi file di disk dari nilai kolom, null untuk foto contoh atau kosong.
     */
    public static function photoPath(?string $stored): ?string
    {
        if (! $stored || ! str_starts_with($stored, 'reports/')) {
            return null;
        }

        return self::photoDirectory().DIRECTORY_SEPARATOR.basename($stored);
    }

    /**
     * Simpan foto tanpa Storage facade (fileinfo diblokir di komputer pengembang).
     */
    private function storePhoto(UploadedFile $file, string $code, string $suffix): string
    {
        $extension = self::EXTENSIONS[RealImage::mimeOf($file)] ?? 'jpg';
        $name = $code.'-'.$suffix.'-'.Str::lower(Str::random(6)).'.'.$extension;
        $file->move(self::photoDirectory(), $name);

        return 'reports/'.$name;
    }

    private function supportResponse(Request $request, Report $report, bool $ok, string $message): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'code' => $report->code, 'supports' => $report->supports_count], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'status' : 'error', $message);
    }
}

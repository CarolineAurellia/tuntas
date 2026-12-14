<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Petugas memeriksa pengajuan relawan: mencocokkan foto KTP dan swafoto dengan data akun, lalu menyetujui atau menolak.
 */
class PetugasVolunteerController extends Controller
{
    /** @var array<string, string> */
    public const TABS = [
        'menunggu' => 'Perlu dicek',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'aktif' => 'Relawan aktif',
    ];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('status'), self::TABS) ? $request->query('status') : 'menunggu';

        $volunteers = User::query()
            ->where(fn ($query) => $query->where('role', 'relawan')->orWhere('is_volunteer', true))
            ->withCount([
                'volunteerReviews as reviews_total',
                'volunteerReviews as reviews_settled' => fn ($query) => $query->whereNotNull('agreed_by_officer'),
                'volunteerReviews as reviews_agreed' => fn ($query) => $query->where('agreed_by_officer', true),
                'volunteerReviews as reviews_waiting' => fn ($query) => $query->whereNull('agreed_by_officer')->whereHas('report', fn ($report) => $report->where('status', 'menunggu')),
            ])
            ->orderByDesc('reviews_total')
            ->get();

        return view('petugas.relawan', [
            'tabs' => self::TABS,
            'tab' => $tab,
            'counts' => VolunteerApplication::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
                ->put('aktif', $volunteers->count()),
            'volunteers' => $volunteers,
            'applications' => $tab === 'aktif' ? collect() : VolunteerApplication::query()
                ->with('user:id,name,username')
                ->where('status', $tab)
                ->when($tab === 'menunggu', fn ($query) => $query->oldest(), fn ($query) => $query->latest('reviewed_at'))
                ->limit(50)
                ->get(),
        ]);
    }

    public function show(VolunteerApplication $application): View
    {
        $application->load(['user', 'reviewer:id,name']);

        return view('petugas.relawan-detail', [
            'application' => $application,
            'applicant' => $application->user,
            'eligibility' => $application->user->volunteerEligibility(),
            'reasons' => VolunteerApplication::REJECT_REASONS,
        ]);
    }

    /**
     * Foto KTP / swafoto. Hanya petugas (rute ini di grup petugas), tidak pernah publik.
     */
    public function photo(VolunteerApplication $application, string $kind): BinaryFileResponse
    {
        $path = $application->photoPath($kind === 'swafoto' ? 'swafoto' : 'ktp');
        abort_unless($path && is_file($path), 404);

        $type = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return response()->file($path, ['Content-Type' => $type, 'Cache-Control' => 'private, no-store']);
    }

    public function update(Request $request, VolunteerApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['setujui', 'tolak', 'batalkan'])],
            'reject_reason' => ['nullable', 'required_if:action,tolak', Rule::in(array_keys(VolunteerApplication::REJECT_REASONS))],
            'reject_note' => ['nullable', 'required_if:reject_reason,lainnya', 'string', 'max:280'],
        ], [
            'reject_reason.required_if' => 'Pilih alasan penolakan.',
            'reject_note.required_if' => 'Tulis alasannya agar warga tahu yang perlu diperbaiki.',
        ]);

        if ($data['action'] === 'batalkan') {
            return $this->undoDecision($application);
        }

        if ($application->status !== 'menunggu') {
            return back()->with('error', 'Pengajuan ini sudah diputuskan.');
        }

        $petugas = $request->user();

        DB::transaction(function () use ($application, $data, $petugas): void {
            $approved = $data['action'] === 'setujui';

            $application->update([
                'status' => $approved ? 'disetujui' : 'ditolak',
                'reviewed_by' => $petugas->id,
                'reviewed_at' => now(),
                'reject_reason' => $approved ? null : $data['reject_reason'],
                'reject_note' => $approved ? null : ($data['reject_note'] ?? null),
            ]);

            if ($approved) {
                $application->user->update(['is_volunteer' => true, 'verification_level' => 'lanjutan']);
            }
        });

        $name = $application->user->username;

        return redirect()->route('petugas.relawan')->with('status', $data['action'] === 'setujui'
            ? $name.' sekarang menjadi relawan.'
            : 'Pengajuan '.$name.' ditolak. Warga dapat mengajukan ulang setelah memperbaiki fotonya.');
    }

    /**
     * Batalkan keputusan: pengajuan kembali ke "Perlu dicek". Jika sebelumnya disetujui, status relawan dicabut.
     */
    private function undoDecision(VolunteerApplication $application): RedirectResponse
    {
        if ($application->status === 'menunggu') {
            return back()->with('error', 'Pengajuan ini belum diputuskan.');
        }

        DB::transaction(function () use ($application): void {
            if ($application->status === 'disetujui') {
                $application->user->update(['is_volunteer' => false, 'verification_level' => 'dasar']);
            }

            $application->update([
                'status' => 'menunggu',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'reject_reason' => null,
                'reject_note' => null,
            ]);
        });

        return redirect()->route('petugas.relawan.show', $application)
            ->with('status', 'Keputusan dibatalkan. Pengajuan '.$application->user->username.' kembali ke daftar perlu dicek.');
    }
}

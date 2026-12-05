<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\RewardClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Petugas mengurus klaim hadiah: menyiapkan barang, mengirim pulsa, dan menyerahkan hadiah
 * setelah mencocokkan kode klaim yang ditunjukkan warga.
 */
class PetugasRewardController extends Controller
{
    /** @var array<string, string> */
    public const TABS = [
        'disiapkan' => 'Perlu disiapkan',
        'siap_diambil' => 'Menunggu diambil',
        'selesai' => 'Selesai',
    ];

    public function index(Request $request): View
    {
        RewardClaim::expireOverdue();

        $tab = array_key_exists($request->query('status'), self::TABS) ? $request->query('status') : 'disiapkan';
        $district = in_array($request->query('kecamatan'), Report::DISTRICTS, true) ? $request->query('kecamatan') : '';

        $found = null;
        $searched = trim((string) $request->query('kode', ''));
        if ($searched !== '') {
            $found = RewardClaim::query()->with('user:id,name,username')->where('code', RewardClaim::normalizeCode($searched))->first();
        }

        $counts = RewardClaim::query()
            ->when($district, fn ($query) => $query->where('pickup_district', $district))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $claims = RewardClaim::query()
            ->with('user:id,name,username')
            ->where('status', $tab)
            ->when($district, fn ($query) => $query->where('pickup_district', $district))
            ->when($tab === 'selesai', fn ($query) => $query->latest('completed_at'), fn ($query) => $query->oldest())
            ->limit(50)
            ->get();

        return view('petugas.hadiah', [
            'tabs' => self::TABS,
            'tab' => $tab,
            'district' => $district,
            'districts' => Report::DISTRICTS,
            'counts' => $counts,
            'claims' => $claims,
            'searched' => $searched,
            'found' => $found,
        ]);
    }

    /**
     * siap     : barang sudah tersedia di kantor kecamatan (batas ambil 14 hari)
     * kirim    : pulsa sudah dikirim ke nomor warga
     * serahkan : barang diserahkan, wajib kode klaim yang cocok
     * batal    : klaim dibatalkan petugas (misalnya stok rusak), poin kembali
     */
    public function update(Request $request, RewardClaim $claim): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['siap', 'kirim', 'serahkan', 'batal'])],
            'code' => ['nullable', 'string', 'max:20'],
        ]);
        $petugas = $request->user();

        $error = match ($data['action']) {
            'siap' => $claim->status !== 'disiapkan' || ! $claim->isPickup() ? 'Hadiah ini tidak sedang disiapkan.' : null,
            'kirim' => $claim->status !== 'disiapkan' || $claim->isPickup() ? 'Klaim ini bukan pulsa yang menunggu dikirim.' : null,
            'serahkan' => match (true) {
                $claim->status !== 'siap_diambil' => 'Hadiah ini belum siap diambil.',
                RewardClaim::normalizeCode((string) ($data['code'] ?? '')) !== $claim->code => 'Kode klaim tidak cocok. Minta warga menunjukkan kode di halaman Hadiah Saya.',
                default => null,
            },
            'batal' => ! $claim->isOpen() ? 'Klaim ini sudah selesai atau dibatalkan.' : null,
        };

        if ($error) {
            return back()->with('error', $error);
        }

        $message = match ($data['action']) {
            'siap' => function () use ($claim, $petugas): string {
                $claim->update(['status' => 'siap_diambil', 'handled_by' => $petugas->id, 'ready_at' => now(), 'expires_at' => now()->addDays(RewardClaim::PICKUP_DAYS)]);

                return $claim->reward_name.' siap diambil. Warga melihat statusnya di halaman Hadiah Saya.';
            },
            'kirim' => function () use ($claim, $petugas): string {
                $claim->update(['status' => 'selesai', 'handled_by' => $petugas->id, 'completed_at' => now()]);

                return 'Pulsa untuk '.$claim->code.' ditandai terkirim.';
            },
            'serahkan' => function () use ($claim, $petugas): string {
                $claim->update(['status' => 'selesai', 'handled_by' => $petugas->id, 'completed_at' => now()]);

                return $claim->reward_name.' sudah diserahkan ke '.$claim->user->username.'.';
            },
            'batal' => function () use ($claim): string {
                $claim->cancel('Dibatalkan petugas');

                return 'Klaim '.$claim->code.' dibatalkan. Poin warga sudah dikembalikan.';
            },
        };

        return back()->with('status', $message());
    }
}

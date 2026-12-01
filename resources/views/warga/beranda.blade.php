@extends('layouts.warga', ['title' => 'Beranda - Tuntas'])

@php
    $user = auth()->user();
    $nextTier = $user->nextTier();
    $progress = $nextTier ? min(100, round(($user->lifetime_points ?? 0) / $nextTier['points'] * 100)) : 100;

    // Data contoh. Nanti diganti dengan laporan milik user dari database.
    // "Perlu perhatian" = laporan yang statusnya baru berubah dan belum dilihat.
    $needsAttention = [
        ['code' => 'TN-20261130-0011', 'title' => 'Tempat sampah umum rusak', 'status' => 'tuntas', 'message' => 'Sudah beres. Cek foto buktinya, +5 poin masuk.'],
        ['code' => 'TN-20261129-0004', 'title' => 'Sampah di saluran air', 'status' => 'ditolak', 'message' => 'Ditolak: foto kurang jelas. Lihat alasannya.'],
    ];

    $latestReports = [
        ['code' => 'TN-20261201-0018', 'title' => 'Sampah di saluran air', 'location' => 'Jl. Pandanaran, Semarang Tengah', 'time' => '2 jam lalu', 'status' => 'menunggu'],
        ['code' => 'TN-20261130-0013', 'title' => 'Tumpukan sampah liar', 'location' => 'Jl. Prof. Soedarto, Tembalang', 'time' => 'Kemarin', 'status' => 'diproses'],
        ['code' => 'TN-20261130-0011', 'title' => 'Tempat sampah umum rusak', 'location' => 'Taman Indonesia Kaya, Candisari', 'time' => '3 hari lalu', 'status' => 'tuntas'],
    ];

    $monthlyRank = 12;
@endphp

@section('content')
    <div class="container py-4" style="max-width: 760px;">
        {{-- 1. Sapaan + strip poin ringkas --}}
        <section class="mb-3">
            <h1 class="mb-2">Halo, {{ $user->username ?? $user->name }}</h1>
            <a href="/poin" class="card rounded-4 text-decoration-none">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="badge-status badge-butter"><i class="ph-bold ph-medal"></i>{{ $user->tierTitle() }}</span>
                        <span class="fw-semibold" style="color: var(--tn-ink);">
                            {{ number_format($user->points ?? 0, 0, ',', '.') }} poin
                        </span>
                    </div>
                    @if ($nextTier)
                        <div class="progress mb-1" role="progressbar" aria-label="Progres tier" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" style="height: .375rem;">
                            <div class="progress-bar" style="width: {{ $progress }}%"></div>
                        </div>
                        <div class="text-caption text-secondary">
                            {{ $nextTier['points'] - ($user->lifetime_points ?? 0) }} poin lagi menuju {{ $nextTier['title'] }}
                        </div>
                    @endif
                </div>
            </a>
        </section>

        {{-- 2. Aksi utama: lapor --}}
        <section class="mb-4">
            <a href="{{ route('warga.lapor') }}" class="btn btn-accent w-100 py-3" style="font-size: 1.125rem;">
                <i class="ph-bold ph-camera"></i>Lapor sekarang
            </a>
        </section>

        {{-- 3. Perlu perhatianmu: status laporan yang baru berubah --}}
        @if (count($needsAttention) > 0)
            <section class="mb-4">
                <h2 class="mb-2">Perlu perhatianmu</h2>
                <div class="card rounded-4">
                    <ul class="list-group list-group-flush">
                        @foreach ($needsAttention as $item)
                            <li class="list-group-item p-0">
                                <a href="{{ route('warga.laporan.show', $item['code']) }}" class="d-flex align-items-center gap-3 p-3 text-decoration-none" style="color: var(--tn-ink);">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <x-status-badge :status="$item['status']" />
                                            <span class="fw-semibold small">{{ $item['title'] }}</span>
                                        </div>
                                        <div class="small text-secondary">{{ $item['message'] }}</div>
                                    </div>
                                    <i class="ph ph-caret-right text-secondary"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- 4. Laporan terakhir --}}
        <section class="mb-4">
            <div class="d-flex justify-content-between align-items-baseline mb-2">
                <h2 class="mb-0">Laporan terakhir</h2>
                <a href="/laporanku" class="small">Lihat semua</a>
            </div>
            <div class="d-flex flex-column gap-2">
                @foreach ($latestReports as $report)
                    <a href="{{ route('warga.laporan.show', $report['code']) }}" class="text-decoration-none">
                        <x-report-card
                            :title="$report['title']"
                            :location="$report['location']"
                            :time="$report['time']"
                            :status="$report['status']"
                        />
                    </a>
                @endforeach
            </div>
        </section>

        {{-- 5. Posisi peringkat bulan ini --}}
        <section>
            <a href="/peringkat" class="card rounded-4 text-decoration-none">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <i class="ph ph-trophy text-primary" style="font-size: 1.75rem;"></i>
                    <div class="flex-grow-1">
                        <div class="fw-semibold" style="color: var(--tn-ink);">Kamu di peringkat #{{ $monthlyRank }} bulan ini</div>
                        <div class="small text-secondary">Dihitung dari laporan yang tuntas.</div>
                    </div>
                    <i class="ph ph-caret-right text-secondary"></i>
                </div>
            </a>
        </section>
    </div>
@endsection

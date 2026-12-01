@extends('layouts.warga', ['title' => 'Beranda - Tuntas'])

@php
    $user = auth()->user();
    $nextTier = $user->nextTier();
    $progress = $nextTier ? min(100, round(($user->lifetime_points ?? 0) / $nextTier['points'] * 100)) : 100;

    // Data contoh. Nanti diganti dengan laporan milik user dari database.
    // "Perlu perhatian" = laporan yang statusnya baru berubah dan belum dilihat.
    $needsAttention = [
        ['code' => 'TN-20261130-0011', 'title' => 'Tempat sampah umum rusak', 'status' => 'tuntas', 'message' => 'Sudah beres. Cek foto buktinya, +5 poin masuk.'],
        ['code' => 'TN-20261129-0004', 'title' => 'Sampah di saluran air', 'status' => 'ditolak', 'message' => 'Foto kurang jelas. Lihat alasannya.'],
    ];

    $latestReports = [
        ['code' => 'TN-20261201-0018', 'title' => 'Sampah di saluran air', 'location' => 'Jl. Pandanaran, Semarang Tengah', 'time' => '2 jam lalu', 'status' => 'menunggu'],
        ['code' => 'TN-20261130-0013', 'title' => 'Tumpukan sampah liar', 'location' => 'Jl. Prof. Soedarto, Tembalang', 'time' => 'Kemarin', 'status' => 'diproses'],
        ['code' => 'TN-20261130-0011', 'title' => 'Tempat sampah umum rusak', 'location' => 'Taman Indonesia Kaya, Candisari', 'time' => '3 hari lalu', 'status' => 'tuntas'],
    ];

    $leaderboard = [
        ['username' => 'sitirahma', 'title' => 'Penjaga Lingkungan', 'done' => 14],
        ['username' => 'dewi_relawan', 'title' => 'Relawan Tuntas', 'done' => 11],
        ['username' => 'arif.tmb', 'title' => 'Pelapor Aktif', 'done' => 9],
    ];

    $statusIcons = ['tuntas' => 'ph-check-circle', 'ditolak' => 'ph-x-circle', 'diproses' => 'ph-truck', 'diverifikasi' => 'ph-shield-check', 'menunggu' => 'ph-clock'];
@endphp

@section('content')
    <div class="app-content">
        {{-- Sapaan --}}
        <div class="mb-4">
            <p class="text-secondary mb-1">{{ now()->locale('id')->translatedFormat('l, j F') }}</p>
            <h1 class="mb-0">Halo, {{ $user->username ?? $user->name }}</h1>
        </div>

        <div class="row g-4">
            {{-- Kolom utama --}}
            <div class="col-lg-8 d-flex flex-column gap-4">
                {{-- HP: strip poin + tombol lapor. Desktop: poin ada di kolom samping, lapor di sidebar --}}
                <div class="d-lg-none d-flex flex-column gap-3">
                    <a href="/poin" class="card rounded-4 bg-primary border-0 text-decoration-none">
                        <div class="card-body p-3 d-flex align-items-center gap-3">
                            <div class="flex-grow-1">
                                <div class="small text-mint mb-1"><i class="ph-fill ph-medal"></i> {{ $user->tierTitle() }}</div>
                                @if ($nextTier)
                                    <div class="progress" role="progressbar" aria-label="Progres tier" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" style="height: .375rem; --bs-progress-bg: rgba(255,255,255,.2); --bs-progress-bar-bg: var(--tn-accent);">
                                        <div class="progress-bar" style="width: {{ $progress }}%"></div>
                                    </div>
                                @endif
                            </div>
                            <div class="text-end">
                                <div class="display-num text-accent" style="font-size: 1.5rem;">{{ number_format($user->points ?? 0, 0, ',', '.') }}</div>
                                <div class="text-caption text-mint">poin</div>
                            </div>
                        </div>
                    </a>
                    <a href="{{ route('warga.lapor') }}" class="btn btn-accent w-100 py-3" style="font-size: 1.125rem;">
                        <i class="ph-bold ph-camera"></i>Lapor sekarang
                    </a>
                </div>

                {{-- Perlu perhatianmu --}}
                @if (count($needsAttention) > 0)
                    <section>
                        <h2 class="mb-3">Perlu perhatianmu</h2>
                        <div class="card rounded-4 overflow-hidden">
                            <div class="row-list">
                                @foreach ($needsAttention as $item)
                                    <a href="{{ route('warga.laporan.show', $item['code']) }}" class="row-link">
                                        <span class="badge-status status-{{ $item['status'] }} rounded-circle p-0 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 2.5rem; height: 2.5rem;">
                                            <i class="ph-bold {{ $statusIcons[$item['status']] }}" style="font-size: 1.25rem;"></i>
                                        </span>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <div class="fw-semibold text-truncate">{{ $item['title'] }}</div>
                                            <div class="small text-secondary">{{ $item['message'] }}</div>
                                        </div>
                                        <i class="ph ph-caret-right text-secondary"></i>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

                {{-- Laporan terakhir --}}
                <section>
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <h2 class="mb-0">Laporan terakhir</h2>
                        <a href="/laporanku" class="small fw-semibold">Lihat semua</a>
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
            </div>

            {{-- Kolom samping --}}
            <aside class="col-lg-4 d-flex flex-column gap-4">
                <x-points-card
                    class="d-none d-lg-block"
                    :points="$user->points ?? 0"
                    :lifetime-points="$user->lifetime_points ?? 0"
                    :tier="$user->tierTitle()"
                    :next-tier="$nextTier"
                />

                <section>
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <h2 class="mb-0">Peringkat bulan ini</h2>
                        <a href="/peringkat" class="small fw-semibold">Semua</a>
                    </div>
                    <x-leaderboard :reporters="$leaderboard" :highlight="$user->username" />
                    <p class="small text-secondary mt-2 mb-0">Posisimu: <strong style="color: var(--tn-ink);">#12</strong> dari 248 pelapor</p>
                </section>
            </aside>
        </div>
    </div>
@endsection

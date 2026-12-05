@extends('layouts.warga', ['title' => 'Beranda - Tuntas'])

@php
    $user = auth()->user();
    $nextTier = $user->nextTier();
    $lifetime = $user->lifetime_points ?? 0;
    $progress = $nextTier ? min(100, round($lifetime / $nextTier['points'] * 100)) : 100;
    $firstName = explode(' ', trim($user->name))[0];
    $isVolunteer = $user->role === 'relawan' || $user->is_volunteer;

    // ===== Data contoh. Nanti diganti dengan data dari database. =====
    $district = 'Semarang Tengah';

    $summary = ['tuntas' => 14, 'diproses' => 1, 'diverifikasi' => 1, 'menunggu' => 2];
    $totalReports = array_sum($summary);
    $donePercent = round($summary['tuntas'] / $totalReports * 100);

    $latestReports = [
        ['code' => 'TN-20261201-0018', 'title' => 'Taman Indonesia Kaya', 'meta' => 'Jl. Menteri Supeno · Hari ini, 08.15', 'status' => 'diproses'],
        ['code' => 'TN-20261130-0013', 'title' => 'Saluran air Jl. Pemuda', 'meta' => 'Balai Kota · Kemarin, 16.40', 'status' => 'diverifikasi'],
        ['code' => 'TN-20261128-0042', 'title' => 'Sampah Simpang Lima', 'meta' => 'Sisi timur · 28 Nov, 09.20', 'status' => 'tuntas'],
    ];

    $needsAttention = [
        ['code' => 'TN-20261128-0042', 'status' => 'tuntas', 'label' => 'Baru tuntas', 'time' => '1 jam lalu', 'title' => 'Sampah Simpang Lima', 'text' => 'Sudah dibersihkan petugas. Cek foto hasilnya, +5 poin masuk.', 'action' => 'Cek foto hasil'],
        ['code' => 'TN-20261129-0004', 'status' => 'ditolak', 'label' => 'Ditolak', 'time' => 'Kemarin', 'title' => 'Saluran Jl. Gajahmada', 'text' => 'Foto kurang jelas, petugas belum bisa memastikan titiknya.', 'action' => 'Lihat alasannya'],
    ];

    // Laporan aktif di sekitar pengguna (untuk daftar + peta)
    $nearby = [
        ['code' => 'TN-20261201-0011', 'title' => 'Tumpukan kardus Jl. Pandanaran', 'distance' => '180 m', 'supports' => 6, 'status' => 'diverifikasi', 'lat' => -6.9867, 'lng' => 110.4096],
        ['code' => 'TN-20261130-0021', 'title' => 'Sampah plastik Taman Menteri Supeno', 'distance' => '320 m', 'supports' => 12, 'status' => 'diproses', 'lat' => -6.9930, 'lng' => 110.4170],
        ['code' => 'TN-20261130-0030', 'title' => 'Saluran tersumbat Jl. Pahlawan', 'distance' => '450 m', 'supports' => 3, 'status' => 'diverifikasi', 'lat' => -6.9935, 'lng' => 110.4215],
    ];
    $nearbyPoints = array_map(fn (array $item): array => [
        'id' => $item['code'], 'lat' => $item['lat'], 'lng' => $item['lng'], 'status' => $item['status'],
        'title' => $item['title'], 'meta' => $item['distance'].' darimu · '.$item['supports'].' dukungan',
        'url' => route('warga.laporan.show', $item['code']),
    ], $nearby);

    // Peringkat bulan ini dari data yang sama dengan halaman Peringkat (config/demo.php)
    $me = $user->username ?? $user->name;
    $board = config('demo.leaderboard');
    if (! in_array($me, array_column($board, 'username'), true)) {
        $board[] = ['username' => $me, 'points' => $user->lifetime_points ?? 0, 'done' => config('demo.new_resident_done')];
    }
    usort($board, fn (array $a, array $b): int => [$b['done']['bulan'], $b['points']] <=> [$a['done']['bulan'], $a['points']]);
    $leaders = array_map(fn (array $l): array => ['username' => $l['username'], 'done' => $l['done']['bulan']], array_slice($board, 0, 3));
    $myRank = array_search($me, array_column($board, 'username'), true) + 1;
    $myDone = $board[$myRank - 1]['done']['bulan'];
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content d-flex flex-column gap-3 gap-lg-4">
        @if (session('status'))
            <div class="d-flex align-items-center gap-2 rounded-4 px-3 py-2 status-tuntas fw-semibold order-0" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif


        {{-- 1. Sapaan: judul halaman biasa + kartu profil ringkas --}}
        <header class="page-head d-flex flex-wrap align-items-end justify-content-between gap-3 order-0">
            <div>
                <div class="small text-secondary mb-1">{{ now()->locale('id')->translatedFormat('l, j F') }} · <i class="ph ph-map-pin"></i> {{ $district }}</div>
                <h1 class="page-title mb-0">Halo, {{ $firstName }}</h1>
            </div>
            <a href="{{ route('warga.profil') }}" class="profile-chip text-decoration-none">
                <x-user-avatar :user="$user" class="greet-avatar" />
                <span class="d-flex flex-column lh-sm">
                    <span class="fw-bold" style="color: var(--tn-ink);">{{ $user->username ?? $user->name }}</span>
                    <span class="text-caption" style="color: var(--tn-butter-ink);"><i class="ph-fill ph-medal"></i> {{ $user->tierTitle() }}</span>
                </span>
            </a>
        </header>

        {{-- 2. Poin + ajakan lapor --}}
        <section class="row g-3 g-lg-4 order-1">
            <div class="col-lg-5">
                <a href="/poin" class="points-panel d-flex flex-column justify-content-between gap-3 h-100 text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between gap-3 pb-3" style="border-bottom: 1px solid rgba(255,255,255,.15);">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="small text-mint">Saldo poin</span>
                                <span class="chip-dark">+5</span>
                            </div>
                            <div class="display-num text-white" style="font-size: 2.25rem; line-height: 1;">{{ number_format($user->points ?? 0, 0, ',', '.') }}</div>
                        </div>
                        <span class="points-coin"><i class="ph-bold ph-coins"></i></span>
                    </div>
                    <div>
                        @if ($nextTier)
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-mint">Progres gelar · {{ $progress }}%</span>
                                <span class="text-accent fw-semibold">{{ $nextTier['points'] - $lifetime }} poin lagi</span>
                            </div>
                            <div class="progress mb-2" role="progressbar" aria-label="Progres gelar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" style="height: .5rem; --bs-progress-bg: rgba(255,255,255,.15); --bs-progress-bar-bg: var(--tn-accent);">
                                <div class="progress-bar" style="width: {{ $progress }}%"></div>
                            </div>
                            <div class="small text-mint">Menuju <strong class="text-white">{{ $nextTier['title'] }}</strong></div>
                        @else
                            <div class="small text-mint">Kamu sudah di gelar tertinggi.</div>
                        @endif
                    </div>
                </a>
            </div>
            <div class="col-lg-7">
                <div class="scan-hook d-flex flex-column justify-content-between gap-3 h-100">
                    <div class="d-flex align-items-center gap-3">
                        <span class="scan-thumb" aria-hidden="true"></span>
                        <div>
                            <h2 class="dash-title mb-1">Lihat sampah menumpuk?</h2>
                            <p class="small text-secondary mb-0">Foto saja. Jenis sampah dan titik lokasinya terisi otomatis, petugas yang membereskan.</p>
                        </div>
                    </div>
                    <a href="{{ route('warga.lapor') }}" class="btn btn-accent w-100"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
                </div>
            </div>
        </section>

        {{-- Khusus relawan: tugas menyaring laporan --}}
        @if ($isVolunteer)
            <section class="task-card d-flex flex-wrap align-items-center gap-3 order-2">
                <span class="icon-circle"><i class="ph ph-funnel"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-bold" style="color: var(--tn-ink);">5 laporan menunggu penilaianmu</div>
                    <div class="small text-secondary">Akurasimu {{ number_format($user->volunteer_accuracy ?? 0, 0) }}% · keputusan akhir tetap di petugas</div>
                </div>
                <a href="/saring" class="btn btn-primary px-4">Mulai menilai<i class="ph-bold ph-arrow-right"></i></a>
            </section>
        @endif

        {{-- 3. Ringkasan + laporan terakhirku (HP: setelah "Perlu perhatianmu") --}}
        <section class="dash-card order-4 order-lg-3">
            <div class="row g-4">
                <div class="col-lg-5 ringkasan-left">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="dash-title">Ringkasan laporanmu</h2>
                        <span class="chip-white bg-mint">{{ $totalReports }} total</span>
                    </div>
                    <div class="d-flex flex-column align-items-center mb-3">
                        @php $circumference = 2 * M_PI * 46; @endphp
                        <div class="donut" role="img" aria-label="{{ $donePercent }}% laporanmu tuntas">
                            <svg viewBox="0 0 120 120" aria-hidden="true">
                                <circle cx="60" cy="60" r="46" fill="none" stroke="var(--tn-mint)" stroke-width="14"/>
                                <circle cx="60" cy="60" r="46" fill="none" stroke="var(--tn-primary)" stroke-width="14" stroke-linecap="round"
                                        stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $circumference * (1 - $donePercent / 100) }}"/>
                            </svg>
                            <span class="donut-value">{{ $donePercent }}%</span>
                        </div>
                        <span class="fw-semibold mt-2" style="color: var(--tn-primary);">laporanmu tuntas</span>
                    </div>
                    <div class="row g-2">
                        @foreach (['tuntas' => ['Tuntas', 'ph-check-circle'], 'diproses' => ['Diproses', 'ph-truck'], 'diverifikasi' => ['Diverifikasi', 'ph-shield-check'], 'menunggu' => ['Menunggu', 'ph-clock']] as $status => [$label, $icon])
                            <div class="col-6">
                                <a href="/laporanku?status={{ $status }}" class="status-tile status-{{ $status }} text-decoration-none">
                                    <span class="d-inline-flex align-items-center gap-1"><i class="ph-bold {{ $icon }}"></i>{{ $label }}</span>
                                    <b>{{ $summary[$status] }}</b>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="dash-title">Laporan terakhirku</h2>
                        <a href="/laporanku" class="dash-link">Lihat semua ({{ $totalReports }})</a>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($latestReports as $report)
                            <a href="{{ route('warga.laporan.show', $report['code']) }}" class="report-row">
                                <div class="min-w-0">
                                    <div class="report-row-title text-truncate">{{ $report['title'] }}</div>
                                    <div class="small text-secondary text-truncate">{{ $report['meta'] }}</div>
                                </div>
                                <x-status-badge :status="$report['status']" class="flex-shrink-0" />
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. Perlu perhatianmu (HP: dinaikkan ke atas ringkasan) --}}
        @if (count($needsAttention) > 0)
            <section class="attention-band order-3 order-lg-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="dash-title">Perlu perhatianmu</h2>
                        <span class="chip-brand">{{ count($needsAttention) }} perlu dicek</span>
                    </div>
                </div>
                <div class="row g-3">
                    @foreach ($needsAttention as $item)
                        <div class="col-md-6">
                            <a href="{{ route('warga.laporan.show', $item['code']) }}" class="attention-card text-decoration-none {{ $item['status'] === 'ditolak' ? 'is-rejected' : '' }}">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="badge-status status-{{ $item['status'] }}"><i class="ph-bold {{ $item['status'] === 'ditolak' ? 'ph-x-circle' : 'ph-check-circle' }}"></i>{{ $item['label'] }}</span>
                                    <span class="text-caption text-secondary">{{ $item['time'] }}</span>
                                </div>
                                <div class="report-row-title">{{ $item['title'] }}</div>
                                <p class="small mb-0 flex-grow-1" style="color: {{ $item['status'] === 'ditolak' ? 'var(--tn-danger)' : 'var(--tn-ink-secondary)' }};">{{ $item['text'] }}</p>
                                <span class="small fw-semibold" style="color: {{ $item['status'] === 'ditolak' ? 'var(--tn-danger)' : 'var(--tn-primary)' }};">{{ $item['action'] }} <i class="ph-bold ph-arrow-right"></i></span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 5. Di sekitarmu + peringkat --}}
        <section class="row g-3 g-lg-4 order-5">
            <div class="col-lg-7">
                <div class="dash-card h-100 d-flex flex-column gap-3">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <h2 class="dash-title">Di sekitarmu</h2>
                            <p class="small text-secondary mb-0">Dukung laporan warga sekitar supaya cepat ditangani, tanpa laporan ganda.</p>
                        </div>
                        <a href="/peta" class="dash-link">Buka peta</a>
                    </div>
                    <div class="dash-map dash-map-lg">
                        <div id="nearbyMap" class="w-100 h-100" role="region" aria-label="Peta laporan aktif di sekitarmu"></div>
                        <span class="map-chip chip-brand"><i class="ph-bold ph-map-pin"></i>{{ count($nearby) }} laporan aktif dalam 500 m</span>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($nearby as $item)
                            <div class="report-row" data-map="nearbyMap" data-pin="{{ $item['code'] }}" title="Tampilkan di peta">
                                <a href="{{ route('warga.laporan.show', $item['code']) }}" class="min-w-0 text-decoration-none">
                                    <div class="report-row-title text-truncate">{{ $item['title'] }}</div>
                                    <div class="small text-secondary">{{ $item['distance'] }} darimu · {{ $item['supports'] }} dukungan</div>
                                </a>
                                {{-- Penyimpanan dukungan (POST) dibuat menyusul --}}
                                <button type="button" class="btn btn-support flex-shrink-0"><i class="ph-bold ph-hand-heart"></i>Dukung</button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="leader-panel">
                    <div class="d-flex align-items-center justify-content-between">
                        <h2 class="dash-title text-white"><i class="ph-bold ph-trophy text-accent"></i> Peringkat bulan ini</h2>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($leaders as $leader)
                            <div class="leader-row">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="leader-no {{ $loop->first ? 'is-first' : '' }}">{{ $loop->iteration }}</span>
                                    <span class="fw-bold text-truncate">{{ $leader['username'] }}</span>
                                </div>
                                <span class="small text-accent fw-semibold text-nowrap">{{ $leader['done'] }} tuntas</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="leader-me">
                        <span class="leader-me-rank">#{{ $myRank }}</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">Posisimu saat ini</div>
                            <div class="small text-accent">
                                @if ($myRank <= 3)
                                    Kamu di 3 besar bulan ini!
                                @else
                                    {{ max(1, $leaders[2]['done'] - $myDone + 1) }} laporan tuntas lagi ke 3 besar
                                @endif
                            </div>
                        </div>
                        <span class="display-num text-white" style="font-size: 1.5rem;">{{ $myDone }}</span>
                    </div>
                    <a href="/peringkat" class="dash-link text-accent text-center mt-auto">Lihat peringkat lengkap</a>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/tuntas-map.js') }}?v={{ filemtime(public_path('js/tuntas-map.js')) }}"></script>
    <script>
        TuntasMap.create('nearbyMap', { points: @json($nearbyPoints), center: [-6.9905, 110.4150], zoom: 15 });
    </script>
@endpush

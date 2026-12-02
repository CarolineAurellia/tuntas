@extends('layouts.petugas', ['title' => 'Ringkasan - Tuntas'])

@php
    // ===== Data contoh. Nanti diganti dengan query laporan di wilayah unit petugas. =====
    $unit = 'UPT Kebersihan Tembalang';

    // Antrean kerja unit, urut sesuai alur status
    $todo = [
        ['status' => 'menunggu', 'count' => 14, 'action' => 'Perlu dicek'],
        ['status' => 'diverifikasi', 'count' => 6, 'action' => 'Siap diproses'],
        ['status' => 'diproses', 'count' => 9, 'action' => 'Perlu foto bukti'],
    ];

    // Laporan yang sedang ditangani petugas ini
    $myTasks = [
        ['code' => 'TN-20261130-0011', 'title' => 'Sampah berserakan di halte', 'place' => 'Jl. Ngesrep Timur', 'status' => 'diproses'],
        ['code' => 'TN-20261130-0015', 'title' => 'Tempat sampah umum rusak', 'place' => 'Taman Undip', 'status' => 'diverifikasi'],
    ];

    $latestReports = [
        ['code' => 'TN-20261201-0018', 'category' => 'Sampah di saluran air', 'place' => 'Tembalang', 'date' => '1 Des, 08.14', 'supports' => 7, 'status' => 'menunggu', 'duplicate' => null],
        ['code' => 'TN-20261201-0017', 'category' => 'Tumpukan sampah liar', 'place' => 'Bulusan', 'date' => '1 Des, 07.52', 'supports' => 3, 'status' => 'menunggu', 'duplicate' => 'TN-20261130-0009'],
        ['code' => 'TN-20261130-0015', 'category' => 'Tempat sampah umum rusak', 'place' => 'Tembalang', 'date' => '30 Nov, 16.20', 'supports' => 1, 'status' => 'diverifikasi', 'duplicate' => null],
        ['code' => 'TN-20261130-0011', 'category' => 'Sampah berserakan di fasilitas umum', 'place' => 'Sumurboto', 'date' => '30 Nov, 10.03', 'supports' => 12, 'status' => 'diproses', 'duplicate' => null],
        ['code' => 'TN-20261129-0007', 'category' => 'Tumpukan sampah liar', 'place' => 'Kramas', 'date' => '29 Nov, 14.45', 'supports' => 4, 'status' => 'tuntas', 'duplicate' => null],
    ];

    // Koordinat laporan aktif di wilayah unit (untuk peta sebaran)
    $coordinates = [
        'TN-20261201-0018' => [-7.0516, 110.4381], 'TN-20261201-0017' => [-7.0470, 110.4420],
        'TN-20261130-0015' => [-7.0560, 110.4330], 'TN-20261130-0011' => [-7.0440, 110.4300],
    ];
    $mapPoints = [];
    foreach ($latestReports as $report) {
        if (isset($coordinates[$report['code']])) {
            $mapPoints[] = [
                'id' => $report['code'], 'lat' => $coordinates[$report['code']][0], 'lng' => $coordinates[$report['code']][1],
                'status' => $report['status'], 'title' => $report['category'],
                'meta' => $report['code'].' · '.$report['place'].' · '.$report['supports'].' dukungan',
                'url' => '/petugas/laporan/'.$report['code'],
            ];
        }
    }

    $stats = [
        ['label' => 'Baru hari ini', 'value' => 6],
        ['label' => 'Tuntas bulan ini', 'value' => 47],
        ['label' => 'Ditolak bulan ini', 'value' => 8],
        ['label' => 'Rata-rata respons', 'value' => '5 jam'],
    ];

    $categories = [
        ['name' => 'Tumpukan sampah liar', 'count' => 38],
        ['name' => 'Sampah di saluran air/sungai', 'count' => 27],
        ['name' => 'Sampah berserakan di fasilitas umum', 'count' => 19],
        ['name' => 'Tempat sampah umum rusak', 'count' => 11],
        ['name' => 'Lainnya', 'count' => 5],
    ];
    $maxCategory = max(array_column($categories, 'count'));
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content">
        {{-- Judul + cakupan unit --}}
        <header class="page-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
            <div>
                <div class="small text-secondary mb-1">{{ now()->locale('id')->translatedFormat('l, j F') }}</div>
                <h1 class="page-title mb-0">Ringkasan</h1>
            </div>
            <div class="profile-chip">
                <span class="greet-avatar">{{ substr(auth()->user()->name, 0, 1) }}</span>
                <span class="d-flex flex-column lh-sm">
                    <span class="fw-bold" style="color: var(--tn-ink);">{{ auth()->user()->name }}</span>
                    <span class="text-caption text-secondary"><i class="ph ph-buildings"></i> {{ $unit }}</span>
                </span>
            </div>
        </header>

        <div class="row g-3 g-lg-4">
            {{-- 1. Perlu tindakan (paling menonjol) --}}
            <section class="col-12 order-1">
                <div class="dash-card" style="border-color: var(--tn-primary);">
                    <h2 class="dash-title mb-3">Perlu tindakan</h2>
                    <div class="row g-2">
                        @foreach ($todo as $item)
                            <div class="col-md-4">
                                <a href="/petugas/laporan?status={{ $item['status'] }}" class="report-row h-100">
                                    <span class="stat-number">{{ $item['count'] }}</span>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold">{{ $item['action'] }}</div>
                                        <x-status-badge :status="$item['status']" />
                                    </div>
                                    <i class="ph ph-caret-right text-secondary"></i>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 3. Peta sebaran (HP: setelah laporan terbaru) --}}
            <section class="col-lg-8 order-4 order-lg-2">
                <div class="dash-card h-100 d-flex flex-column gap-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <h2 class="dash-title">Peta sebaran</h2>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach (['menunggu', 'diverifikasi', 'diproses'] as $status)
                                <x-status-badge :status="$status" />
                            @endforeach
                        </div>
                    </div>
                    <div class="dash-map" style="height: 16rem;">
                        <div id="unitMap" class="w-100 h-100" role="region" aria-label="Peta laporan aktif di wilayah {{ $unit }}"></div>
                        <span class="map-chip chip-brand"><i class="ph-bold ph-map-pin"></i>{{ count($mapPoints) }} laporan aktif di wilayahmu</span>
                    </div>
                </div>
            </section>

            {{-- 2. Tugasmu --}}
            <section class="col-lg-4 order-2 order-lg-3">
                <div class="dash-card h-100 d-flex flex-column gap-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <h2 class="dash-title">Tugasmu</h2>
                        <span class="chip-white bg-mint">{{ count($myTasks) }} aktif</span>
                    </div>
                    @foreach ($myTasks as $task)
                        <div class="report-row flex-column align-items-stretch gap-2" data-map="unitMap" data-pin="{{ $task['code'] }}">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="text-caption text-secondary">{{ $task['code'] }}</span>
                                <x-status-badge :status="$task['status']" />
                            </div>
                            <div>
                                <div class="report-row-title">{{ $task['title'] }}</div>
                                <div class="small text-secondary"><i class="ph ph-map-pin"></i> {{ $task['place'] }}</div>
                            </div>
                            <a href="/petugas/laporan/{{ $task['code'] }}" class="btn btn-outline-primary w-100">Lanjutkan<i class="ph-bold ph-arrow-right"></i></a>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- 4. Laporan terbaru --}}
            <section class="col-lg-8 order-3 order-lg-4">
                <div class="dash-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="dash-title">Laporan terbaru</h2>
                        <a href="/petugas/laporan" class="dash-link">Lihat semua</a>
                    </div>

                    {{-- Desktop: tabel --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="table align-middle mb-0 small">
                            <thead>
                                <tr class="text-secondary">
                                    <th class="fw-semibold">Nomor</th>
                                    <th class="fw-semibold">Kategori</th>
                                    <th class="fw-semibold">Kelurahan</th>
                                    <th class="fw-semibold text-center">Dukungan</th>
                                    <th class="fw-semibold">Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($latestReports as $report)
                                    <tr data-map="unitMap" data-pin="{{ $report['code'] }}">
                                        <td>
                                            <div class="fw-semibold text-nowrap">{{ $report['code'] }}</div>
                                            <div class="text-caption text-secondary">{{ $report['date'] }}</div>
                                        </td>
                                        <td>
                                            {{ $report['category'] }}
                                            @if ($report['duplicate'])
                                                <div class="text-caption" style="color: var(--tn-danger);"><i class="ph-bold ph-copy"></i> Kemungkinan duplikat dari {{ $report['duplicate'] }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $report['place'] }}</td>
                                        <td class="text-center">{{ $report['supports'] }}</td>
                                        <td class="text-nowrap"><x-status-badge :status="$report['status']" /></td>
                                        <td class="text-end"><a href="/petugas/laporan/{{ $report['code'] }}" class="fw-semibold">Detail</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- HP: kartu --}}
                    <div class="d-md-none d-flex flex-column gap-2">
                        @foreach ($latestReports as $report)
                            <a href="/petugas/laporan/{{ $report['code'] }}" class="report-row flex-column align-items-stretch gap-1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-caption text-secondary">{{ $report['code'] }}</span>
                                    <x-status-badge :status="$report['status']" />
                                </div>
                                <div class="report-row-title">{{ $report['category'] }}</div>
                                <div class="small text-secondary">{{ $report['place'] }} · {{ $report['date'] }} · {{ $report['supports'] }} dukungan</div>
                                @if ($report['duplicate'])
                                    <div class="text-caption" style="color: var(--tn-danger);"><i class="ph-bold ph-copy"></i> Kemungkinan duplikat dari {{ $report['duplicate'] }}</div>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 5. Bulan ini --}}
            <section class="col-lg-4 order-5">
                <div class="dash-card h-100">
                    <h2 class="dash-title mb-3">Bulan ini</h2>
                    <div class="row g-2 mb-4">
                        @foreach ($stats as $stat)
                            <div class="col-6">
                                <div class="rounded-4 p-3 h-100" style="background: var(--tn-page);">
                                    <div class="stat-number" style="font-size: 1.5rem;">{{ $stat['value'] }}</div>
                                    <div class="text-caption text-secondary">{{ $stat['label'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="small fw-semibold mb-2" style="color: var(--tn-ink);">Per kategori</div>
                    @foreach ($categories as $category)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-truncate me-2">{{ $category['name'] }}</span>
                                <span class="fw-semibold">{{ $category['count'] }}</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="{{ $category['name'] }}" aria-valuenow="{{ $category['count'] }}" aria-valuemin="0" aria-valuemax="{{ $maxCategory }}" style="height: .5rem;">
                                <div class="progress-bar" style="width: {{ round($category['count'] / $maxCategory * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/tuntas-map.js') }}?v={{ filemtime(public_path('js/tuntas-map.js')) }}"></script>
    <script>
        TuntasMap.create('unitMap', { points: @json($mapPoints) });
    </script>
@endpush

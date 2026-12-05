@extends('layouts.warga', ['title' => 'Laporanku - Tuntas'])

@php
    // ===== Data contoh. Nanti diganti dengan laporan milik user dari database. =====
    $reports = [
        ['code' => 'TN-20261202-0004', 'category' => 'Sampah di saluran air/sungai', 'address' => 'Jl. Pandanaran, Semarang Tengah', 'date' => '2 Des 2026', 'status' => 'menunggu', 'supports' => 0, 'photo' => true],
        ['code' => 'TN-20261201-0018', 'category' => 'Sampah berserakan di fasilitas umum', 'address' => 'Taman Indonesia Kaya, Candisari', 'date' => '1 Des 2026', 'status' => 'diproses', 'supports' => 5, 'photo' => false],
        ['code' => 'TN-20261130-0013', 'category' => 'Sampah di saluran air/sungai', 'address' => 'Jl. Pemuda, Semarang Tengah', 'date' => '30 Nov 2026', 'status' => 'diverifikasi', 'supports' => 3, 'photo' => true],
        ['code' => 'TN-20261128-0042', 'category' => 'Tumpukan sampah liar', 'address' => 'Simpang Lima, Semarang Tengah', 'date' => '28 Nov 2026', 'status' => 'tuntas', 'supports' => 12, 'photo' => false],
        ['code' => 'TN-20261125-0031', 'category' => 'Tempat sampah umum rusak atau kurang', 'address' => 'Jl. Menteri Supeno, Semarang Selatan', 'date' => '25 Nov 2026', 'status' => 'tuntas', 'supports' => 4, 'photo' => true],
        ['code' => 'TN-20261129-0004', 'category' => 'Sampah di saluran air/sungai', 'address' => 'Jl. Gajahmada, Semarang Tengah', 'date' => '29 Nov 2026', 'status' => 'ditolak', 'supports' => 0, 'photo' => false, 'reason' => 'Foto kurang jelas'],
        ['code' => 'TN-20261120-0009', 'category' => 'Tumpukan sampah liar', 'address' => 'Jl. Prof. Soedarto, Tembalang', 'date' => '20 Nov 2026', 'status' => 'tuntas', 'supports' => 8, 'photo' => true],
    ];

    $tabs = [
        'semua' => 'Semua',
        'menunggu' => 'Menunggu dicek',
        'diverifikasi' => 'Diverifikasi',
        'diproses' => 'Diproses',
        'tuntas' => 'Tuntas',
        'ditolak' => 'Ditolak',
    ];

    $active = array_key_exists(request('status'), $tabs) ? request('status') : 'semua';
    $counts = array_count_values(array_column($reports, 'status'));
    $counts['semua'] = count($reports);
    $shown = $active === 'semua' ? $reports : array_values(array_filter($reports, fn (array $r): bool => $r['status'] === $active));
@endphp

@section('content')
    <div class="app-content">
        <header class="page-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
            <div>
                <h1 class="page-title mb-1">Laporanku</h1>
                <p class="text-secondary mb-0">{{ $counts['semua'] }} laporan, {{ $counts['tuntas'] ?? 0 }} sudah tuntas.</p>
            </div>
            <a href="{{ route('warga.lapor') }}" class="btn btn-accent px-4 d-none d-md-inline-flex"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
        </header>

        {{-- Tab status (bisa digeser di HP) --}}
        <nav class="status-tabs mb-3 mb-lg-4" aria-label="Saring berdasarkan status">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('warga.laporanku', $key === 'semua' ? [] : ['status' => $key]) }}"
                   class="status-tab {{ $active === $key ? 'is-active' : '' }}" @if ($active === $key) aria-current="page" @endif>
                    {{ $label }} <span class="count">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        @if (count($shown) === 0)
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-clipboard-text"></i></span>
                <h2 class="dash-title mb-1">Belum ada laporan {{ strtolower($tabs[$active]) }}</h2>
                <p class="text-secondary mb-3">Laporan dengan status ini akan muncul di sini.</p>
                <a href="{{ route('warga.laporanku') }}" class="btn btn-outline-primary px-4">Lihat semua laporan</a>
            </div>
        @else
            <div class="row g-2 g-lg-3">
                @foreach ($shown as $report)
                    <div class="col-xl-6">
                        <a href="{{ route('warga.laporan.show', $report['code']) }}" class="my-report h-100">
                            <span class="my-report-thumb" @if ($report['photo']) style="background-image: url('{{ asset('images/hero.jpg') }}');" @endif>
                                @unless ($report['photo'])<i class="ph ph-image"></i>@endunless
                            </span>
                            <div class="flex-grow-1 min-w-0 d-flex flex-column gap-1">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <x-status-badge :status="$report['status']" class="flex-shrink-0" />
                                    <span class="text-caption text-secondary text-nowrap">{{ $report['date'] }}</span>
                                </div>
                                <div class="report-row-title">{{ $report['category'] }}</div>
                                <div class="small text-secondary text-truncate"><i class="ph ph-map-pin"></i> {{ $report['address'] }}</div>
                                <div class="d-flex flex-wrap justify-content-between gap-1 text-caption mt-auto">
                                    <span class="text-secondary">{{ $report['code'] }}</span>
                                    @if ($report['status'] === 'ditolak')
                                        <span style="color: var(--tn-danger);"><i class="ph-bold ph-info"></i> {{ $report['reason'] }}</span>
                                    @else
                                        <span class="text-secondary"><i class="ph ph-hand-heart"></i> {{ $report['supports'] }} dukungan</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection

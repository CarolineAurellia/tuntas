@extends('layouts.petugas', ['title' => 'Ringkasan - Tuntas'])

@php
    // Data contoh. Nanti diganti dengan query laporan dari database.
    // Pekerjaan yang menunggu petugas, urut sesuai alur status
    $todo = [
        ['status' => 'menunggu', 'count' => 14, 'action' => 'Perlu dicek'],
        ['status' => 'diverifikasi', 'count' => 6, 'action' => 'Siap diproses'],
        ['status' => 'diproses', 'count' => 9, 'action' => 'Perlu foto bukti'],
    ];

    $stats = [
        ['label' => 'Laporan baru hari ini', 'value' => 6, 'icon' => 'ph-tray'],
        ['label' => 'Tuntas bulan ini', 'value' => 47, 'icon' => 'ph-check-circle'],
        ['label' => 'Ditolak bulan ini', 'value' => 8, 'icon' => 'ph-x-circle'],
        ['label' => 'Rata-rata respons', 'value' => '5 jam', 'icon' => 'ph-timer'],
    ];

    $latestReports = [
        ['code' => 'TN-20261201-0018', 'category' => 'Sampah di saluran air', 'district' => 'Semarang Tengah', 'date' => '1 Des, 08.14', 'supports' => 7, 'status' => 'menunggu', 'duplicate' => null],
        ['code' => 'TN-20261201-0017', 'category' => 'Tumpukan sampah liar', 'district' => 'Tembalang', 'date' => '1 Des, 07.52', 'supports' => 3, 'status' => 'menunggu', 'duplicate' => 'TN-20261130-0009'],
        ['code' => 'TN-20261130-0015', 'category' => 'Tempat sampah umum rusak', 'district' => 'Candisari', 'date' => '30 Nov, 16.20', 'supports' => 1, 'status' => 'diverifikasi', 'duplicate' => null],
        ['code' => 'TN-20261130-0011', 'category' => 'Sampah berserakan di fasilitas umum', 'district' => 'Banyumanik', 'date' => '30 Nov, 10.03', 'supports' => 12, 'status' => 'diproses', 'duplicate' => null],
        ['code' => 'TN-20261129-0007', 'category' => 'Tumpukan sampah liar', 'district' => 'Pedurungan', 'date' => '29 Nov, 14.45', 'supports' => 4, 'status' => 'tuntas', 'duplicate' => null],
    ];

    $categories = [
        ['name' => 'Tumpukan sampah liar', 'count' => 38],
        ['name' => 'Sampah di saluran air/sungai', 'count' => 27],
        ['name' => 'Sampah berserakan di fasilitas umum', 'count' => 19],
        ['name' => 'Tempat sampah umum rusak atau kurang', 'count' => 11],
        ['name' => 'Lainnya', 'count' => 5],
    ];
    $maxCategory = max(array_column($categories, 'count'));
@endphp

@section('content')
    <div class="container py-4" style="max-width: 1140px;">
        {{-- Judul --}}
        <div class="mb-4">
            <h1 class="mb-1">Ringkasan</h1>
            <p class="text-secondary mb-0">Halo, {{ auth()->user()->name }}. Ini kondisi laporan hari ini.</p>
        </div>

        {{-- Perlu tindakan: tiap baris langsung membuka daftar laporan yang sudah difilter --}}
        <section class="card rounded-4 mb-4" style="border-color: var(--tn-primary);">
            <div class="card-body p-3 p-md-4">
                <h2 class="mb-3">Perlu tindakan</h2>
                <div class="row g-2">
                    @foreach ($todo as $item)
                        <div class="col-md-4">
                            <a href="/petugas/laporan?status={{ $item['status'] }}" class="d-flex align-items-center gap-3 border rounded-4 p-3 text-decoration-none h-100" style="color: var(--tn-ink);">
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

        {{-- Angka bulan ini --}}
        <div class="row g-2 g-md-3 mb-4">
            @foreach ($stats as $stat)
                <div class="col-6 col-lg-3">
                    <div class="card rounded-4 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="stat-number">{{ $stat['value'] }}</div>
                                <i class="ph {{ $stat['icon'] }} text-secondary" style="font-size: 1.25rem;"></i>
                            </div>
                            <div class="small text-secondary">{{ $stat['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3">
            {{-- Laporan terbaru --}}
            <section class="col-lg-8">
                <div class="card rounded-4 h-100">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex justify-content-between align-items-baseline mb-3">
                            <h2 class="mb-0">Laporan terbaru</h2>
                            <a href="/petugas/laporan" class="small">Lihat semua</a>
                        </div>

                        {{-- Desktop: tabel --}}
                        <div class="table-responsive d-none d-md-block">
                            <table class="table align-middle mb-0 small">
                                <thead>
                                    <tr class="text-secondary">
                                        <th class="fw-semibold">Nomor</th>
                                        <th class="fw-semibold">Kategori</th>
                                        <th class="fw-semibold">Kecamatan</th>
                                        <th class="fw-semibold text-center">Dukungan</th>
                                        <th class="fw-semibold">Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($latestReports as $report)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-nowrap">{{ $report['code'] }}</div>
                                                <div class="text-caption text-secondary">{{ $report['date'] }}</div>
                                            </td>
                                            <td>
                                                {{ $report['category'] }}
                                                @if ($report['duplicate'])
                                                    <div class="text-caption" style="color: var(--tn-danger);">
                                                        <i class="ph-bold ph-copy"></i> Kemungkinan duplikat dari {{ $report['duplicate'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td>{{ $report['district'] }}</td>
                                            <td class="text-center">{{ $report['supports'] }}</td>
                                            <td class="text-nowrap"><x-status-badge :status="$report['status']" /></td>
                                            <td class="text-end">
                                                <a href="/petugas/laporan/{{ $report['code'] }}" class="fw-semibold">Detail</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- HP: daftar kartu --}}
                        <div class="d-md-none d-flex flex-column gap-2">
                            @foreach ($latestReports as $report)
                                <a href="/petugas/laporan/{{ $report['code'] }}" class="border rounded-4 p-3 text-decoration-none" style="color: var(--tn-ink);">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-caption text-secondary">{{ $report['code'] }}</span>
                                        <x-status-badge :status="$report['status']" />
                                    </div>
                                    <div class="fw-semibold">{{ $report['category'] }}</div>
                                    <div class="small text-secondary">
                                        {{ $report['district'] }} · {{ $report['date'] }} · {{ $report['supports'] }} dukungan
                                    </div>
                                    @if ($report['duplicate'])
                                        <div class="text-caption mt-1" style="color: var(--tn-danger);">
                                            <i class="ph-bold ph-copy"></i> Kemungkinan duplikat dari {{ $report['duplicate'] }}
                                        </div>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- Laporan per kategori, pakai progress bar Bootstrap (tanpa library grafik) --}}
            <section class="col-lg-4">
                <div class="card rounded-4 h-100">
                    <div class="card-body p-3 p-md-4">
                        <h2 class="mb-1">Per kategori</h2>
                        <p class="small text-secondary mb-3">Laporan aktif bulan ini</p>

                        @foreach ($categories as $category)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>{{ $category['name'] }}</span>
                                    <span class="fw-semibold">{{ $category['count'] }}</span>
                                </div>
                                <div class="progress" role="progressbar" aria-label="{{ $category['name'] }}" aria-valuenow="{{ $category['count'] }}" aria-valuemin="0" aria-valuemax="{{ $maxCategory }}" style="height: .5rem;">
                                    <div class="progress-bar" style="width: {{ round($category['count'] / $maxCategory * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection

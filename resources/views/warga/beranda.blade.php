@extends('layouts.warga', ['title' => 'Beranda - Tuntas'])

@php
    $user = auth()->user();

    // Data contoh. Nanti diganti dengan laporan milik user dari database.
    $reportSummary = [
        'menunggu' => 1,
        'diproses' => 2,
        'tuntas' => 5,
        'ditolak' => 1,
    ];

    $latestReports = [
        ['title' => 'Sampah di saluran air', 'location' => 'Jl. Pandanaran, Semarang Tengah', 'time' => '2 jam lalu', 'status' => 'menunggu'],
        ['title' => 'Tumpukan sampah liar', 'location' => 'Jl. Prof. Soedarto, Tembalang', 'time' => 'Kemarin', 'status' => 'diproses'],
        ['title' => 'Tempat sampah umum rusak', 'location' => 'Taman Indonesia Kaya, Candisari', 'time' => '3 hari lalu', 'status' => 'tuntas'],
    ];

    $monthlyRank = 12;
@endphp

@section('content')
    {{-- Sapaan + kartu poin, latar mint --}}
    <section class="bg-mint">
        <div class="container py-4" style="max-width: 960px;">
            <p class="text-secondary mb-1">Halo,</p>
            <h1 class="mb-3">{{ $user->username ?? $user->name }}</h1>

            <div class="row g-3 align-items-stretch">
                <div class="col-md-7">
                    <x-points-card
                        :points="$user->points ?? 0"
                        :lifetime-points="$user->lifetime_points ?? 0"
                        :tier="$user->tierTitle()"
                        :next-tier="$user->nextTier()"
                        class="h-100"
                    />
                </div>

                {{-- Aksi utama: lapor --}}
                <div class="col-md-5">
                    <div class="card rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column justify-content-center">
                            <h2 class="mb-1">Lihat sampah menumpuk?</h2>
                            <p class="small text-secondary mb-3">Jepret, kirim, beres. Laporan valid dapat +10 poin.</p>
                            <a href="/lapor" class="btn btn-accent w-100">
                                <i class="ph-bold ph-camera"></i>Lapor sekarang
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container py-4" style="max-width: 960px;">
        {{-- Ringkasan laporan per status --}}
        <section class="mb-4">
            <h2 class="mb-3">Laporanmu</h2>
            <div class="row g-2">
                @foreach ($reportSummary as $status => $count)
                    <div class="col-6 col-md-3">
                        <a href="/laporanku?status={{ $status }}" class="card rounded-4 text-decoration-none h-100">
                            <div class="card-body p-3">
                                <div class="stat-number mb-1">{{ $count }}</div>
                                <x-status-badge :status="$status" />
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 3 laporan terakhir --}}
        <section class="mb-4">
            <div class="d-flex justify-content-between align-items-baseline mb-3">
                <h2 class="mb-0">Laporan terakhir</h2>
                <a href="/laporanku" class="small">Lihat semua</a>
            </div>
            <div class="d-flex flex-column gap-2">
                @foreach ($latestReports as $report)
                    <x-report-card
                        :title="$report['title']"
                        :location="$report['location']"
                        :time="$report['time']"
                        :status="$report['status']"
                    />
                @endforeach
            </div>
        </section>

        {{-- Posisi peringkat bulan ini --}}
        <section>
            <a href="/peringkat" class="card rounded-4 text-decoration-none">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <i class="ph ph-trophy text-primary" style="font-size: 2rem;"></i>
                    <div class="flex-grow-1">
                        <div class="fw-semibold" style="color: var(--tn-ink);">Kamu di peringkat #{{ $monthlyRank }} bulan ini</div>
                        <div class="small text-secondary">Peringkat dihitung dari laporan yang tuntas.</div>
                    </div>
                    <i class="ph ph-caret-right text-secondary"></i>
                </div>
            </a>
        </section>
    </div>
@endsection

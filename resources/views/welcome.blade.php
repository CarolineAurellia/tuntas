@extends('layouts.guest', ['title' => 'Tuntas - Lapor sampah, pantau sampai tuntas'])

@php
    // Data contoh. Nanti diganti dengan data dari database (lihat PRD bagian 16).
    $stats = [
        ['value' => '1.284', 'label' => 'laporan masuk'],
        ['value' => '78%', 'label' => 'sudah tuntas'],
        ['value' => '2,4 hari', 'label' => 'rata-rata beres'],
    ];

    $steps = [
        ['icon' => 'ph-camera', 'title' => 'Jepret', 'text' => 'Foto sampahnya, lokasi terisi otomatis.'],
        ['icon' => 'ph-sparkle', 'title' => 'AI kenali', 'text' => 'Jenis sampah terdeteksi dari foto.'],
        ['icon' => 'ph-truck', 'title' => 'Petugas tangani', 'text' => 'Kamu bisa pantau statusnya kapan saja.'],
        ['icon' => 'ph-coins', 'title' => 'Dapat poin', 'text' => 'Laporan valid dapat poin dan gelar.'],
    ];

    $pillars = [
        ['icon' => 'ph-identification-card', 'title' => 'Akun terverifikasi', 'text' => 'Satu NIK satu akun, laporan iseng tersaring.'],
        ['icon' => 'ph-hand-heart', 'title' => 'Dukung laporan', 'text' => 'Masalah sama? Dukung, nggak perlu lapor ulang.'],
        ['icon' => 'ph-trophy', 'title' => 'Poin dan peringkat', 'text' => 'Laporan yang tepat dihargai poin dan gelar.'],
        ['icon' => 'ph-map-trifold', 'title' => 'Peta dan timeline', 'text' => 'Tiap laporan punya titik dan riwayat status.'],
        ['icon' => 'ph-chart-bar', 'title' => 'Statistik terbuka', 'text' => 'Termasuk jumlah dan alasan laporan ditolak.'],
        ['icon' => 'ph-sparkle', 'title' => 'Bantuan AI', 'text' => 'Saran kategori dan cek laporan ganda.'],
    ];

    $topReporters = [
        ['username' => 'sitirahma', 'title' => 'Penjaga Lingkungan', 'done' => 14],
        ['username' => 'dewi_relawan', 'title' => 'Relawan Tuntas', 'done' => 11],
        ['username' => 'arif.tmb', 'title' => 'Pelapor Aktif', 'done' => 9],
    ];
@endphp

@section('content')
    {{-- 1. Hero: hijau tua + CTA lime --}}
    <section class="bg-brand">
        <div class="container section">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <p class="text-accent fw-semibold mb-3"><i class="ph-bold ph-map-pin"></i> Kota Semarang</p>
                    <h1 class="display-num mb-3" style="font-size: clamp(2.25rem, 6vw, 3.5rem);">Laporkan sampah, pantau sampai tuntas</h1>
                    <p class="text-mint mb-4" style="font-size: 1.125rem;">Satu foto cukup. Petugas yang membereskan.</p>

                    <div class="d-flex flex-column flex-sm-row gap-2 mb-4">
                        <a href="{{ route('login') }}" class="btn btn-accent px-4">
                            <i class="ph-bold ph-camera"></i>Lapor sekarang
                        </a>
                        <a href="/peta" class="btn btn-outline-light text-white px-4">Lihat peta laporan</a>
                    </div>

                    <ul class="list-unstyled d-flex flex-wrap gap-3 mb-0 text-mint small">
                        <li><i class="ph-bold ph-check text-accent"></i> Gratis</li>
                        <li><i class="ph-bold ph-check text-accent"></i> Status bisa dilacak</li>
                        <li><i class="ph-bold ph-check text-accent"></i> Dapat poin</li>
                    </ul>
                </div>

                {{-- Visual: satu laporan bergerak dari dikirim sampai tuntas --}}
                <div class="col-lg-5 offset-lg-1">
                    <div class="card rounded-5 border-0 p-4">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <span class="icon-circle"><i class="ph ph-trash"></i></span>
                            <div class="flex-grow-1">
                                <div class="fw-bold" style="color: var(--tn-ink);">Tumpukan sampah liar</div>
                                <div class="small text-secondary">Tembalang</div>
                            </div>
                            <x-status-badge status="tuntas" />
                        </div>

                        {{-- Pelacak status 4 titik --}}
                        <div class="position-relative mb-4">
                            <div class="position-absolute start-0 end-0 bg-primary" style="top: .6875rem; height: 3px; margin: 0 .75rem;"></div>
                            <div class="d-flex justify-content-between position-relative">
                                @foreach (['Dikirim', 'Dicek', 'Diproses', 'Tuntas'] as $label)
                                    <div class="text-center" style="width: 4.5rem;">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-accent" style="width: 1.5rem; height: 1.5rem;">
                                            <i class="ph-bold ph-check" style="font-size: .875rem;"></i>
                                        </span>
                                        <div class="text-caption text-secondary mt-1">{{ $label }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center rounded-4 bg-mint px-3 py-2">
                            <span class="small" style="color: var(--tn-primary);">Beres dalam <strong>1 hari</strong></span>
                            <span class="badge-status badge-butter">+15 poin</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Angka bukti --}}
    <section class="bg-white border-bottom">
        <div class="container py-4">
            <div class="row text-center g-0">
                @foreach ($stats as $stat)
                    <div class="col-4 {{ $loop->last ? '' : 'border-end' }}">
                        <div class="stat-number" style="font-size: clamp(1.375rem, 4vw, 2rem);">{{ $stat['value'] }}</div>
                        <div class="small text-secondary">{{ $stat['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. Cara kerja: 4 langkah --}}
    <section class="section">
        <div class="container">
            <div class="text-center mb-5" style="max-width: 36rem; margin-inline: auto;">
                <h2 class="section-title mb-2">Cara kerjanya</h2>
                <p class="text-secondary mb-0">Dari foto sampai beres, cuma empat langkah.</p>
            </div>

            <div class="row g-3 g-lg-4">
                @foreach ($steps as $step)
                    <div class="col-6 col-lg-3">
                        <div class="card rounded-4 h-100 border-0 p-3 p-lg-4 text-center">
                            <span class="icon-circle mx-auto mb-3"><i class="ph {{ $step['icon'] }}"></i></span>
                            <div class="text-caption text-secondary mb-1">Langkah {{ $loop->iteration }}</div>
                            <h3 class="mb-2">{{ $step['title'] }}</h3>
                            <p class="small text-secondary mb-0">{{ $step['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Kenapa Tuntas: enam pilar --}}
    <section class="section bg-white">
        <div class="container">
            <div class="text-center mb-5" style="max-width: 36rem; margin-inline: auto;">
                <h2 class="section-title mb-2">Bukan sekadar kotak aduan</h2>
                <p class="text-secondary mb-0">Setiap laporan bisa dilacak dan dipertanggungjawabkan.</p>
            </div>

            <div class="row g-4">
                @foreach ($pillars as $pillar)
                    <div class="col-md-6 col-lg-4">
                        <div class="d-flex gap-3">
                            <span class="icon-circle"><i class="ph {{ $pillar['icon'] }}"></i></span>
                            <div>
                                <h3 class="mb-1">{{ $pillar['title'] }}</h3>
                                <p class="small text-secondary mb-0">{{ $pillar['text'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Peringkat bulan ini --}}
    <section class="section">
        <div class="container" style="max-width: 720px;">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <h2 class="section-title mb-1">Peringkat bulan ini</h2>
                    <p class="text-secondary mb-0">Dihitung dari laporan yang tuntas.</p>
                </div>
                <a href="/peringkat" class="small fw-semibold text-nowrap">Lihat semua</a>
            </div>
            <x-leaderboard :reporters="$topReporters" />
        </div>
    </section>

    {{-- 6. Ajakan penutup --}}
    <section class="bg-brand">
        <div class="container section text-center" style="max-width: 40rem;">
            <h2 class="section-title mb-2">Mulai dari satu foto</h2>
            <p class="text-mint mb-4">Daftar pakai NIK dan email, cuma dua menit.</p>
            <a href="/register" class="btn btn-accent px-4">
                <i class="ph-bold ph-user-plus"></i>Daftar sekarang
            </a>
        </div>
    </section>
@endsection

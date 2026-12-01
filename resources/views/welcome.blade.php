@extends('layouts.guest', ['title' => 'Tuntas - Lapor sampah, pantau sampai tuntas'])

@php
    // Data contoh. Nanti diganti dengan data dari database (lihat PRD bagian 16).
    $stats = [
        ['label' => 'Laporan masuk', 'value' => '1.284'],
        ['label' => 'Sudah tuntas', 'value' => '78%'],
        ['label' => 'Rata-rata penanganan', 'value' => '2,4 hari'],
    ];

    $steps = [
        ['title' => 'Jepret', 'text' => 'Foto tumpukan sampah, saluran mampet, atau tong sampah rusak di ruang publik.'],
        ['title' => 'AI kenali jenisnya', 'text' => 'Kategori terisi otomatis. Kalau kurang pas, tinggal kamu ganti.'],
        ['title' => 'Petugas tangani', 'text' => 'Petugas mengecek laporanmu, lalu mengunggah foto bukti setelah beres.'],
        ['title' => 'Dapat poin', 'text' => 'Laporan valid dapat poin. Kumpulkan untuk naik tier dan tukar hadiah.'],
    ];

    $features = [
        ['icon' => 'ph-identification-card', 'title' => 'Akun terverifikasi', 'text' => 'Daftar pakai NIK. Satu NIK satu akun, jadi laporan iseng bisa disaring.'],
        ['icon' => 'ph-hand-heart', 'title' => 'Dukung laporan', 'text' => 'Lihat masalah yang sama? Dukung laporan yang sudah ada, nggak perlu lapor ulang.'],
        ['icon' => 'ph-trophy', 'title' => 'Poin dan peringkat', 'text' => 'Laporan yang tepat dihargai poin, gelar, dan posisi di peringkat bulanan.'],
        ['icon' => 'ph-map-trifold', 'title' => 'Peta dan timeline', 'text' => 'Setiap laporan punya titik di peta dan riwayat status yang bisa dilacak.'],
        ['icon' => 'ph-chart-bar', 'title' => 'Statistik terbuka', 'text' => 'Siapa pun bisa melihat jumlah laporan, yang tuntas, dan alasan penolakan.'],
        ['icon' => 'ph-sparkle', 'title' => 'Bantuan AI', 'text' => 'AI menyarankan kategori dari foto dan memberi tahu kalau ada laporan serupa di dekatmu.'],
    ];

    $topReporters = [
        ['username' => 'sitirahma', 'title' => 'Penjaga Lingkungan', 'done' => 14],
        ['username' => 'dewi_relawan', 'title' => 'Relawan Tuntas', 'done' => 11],
        ['username' => 'arif.tmb', 'title' => 'Pelapor Aktif', 'done' => 9],
    ];
@endphp

@section('content')
    {{-- 1. Hero --}}
    <section class="bg-mint">
        <div class="container py-5">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <h1 class="display-num mb-3" style="font-size: clamp(2rem, 5vw, 3rem);">Laporkan sampah, pantau sampai tuntas</h1>
                    <p class="mb-4 text-secondary" style="font-size: 1.125rem; max-width: 32rem;">
                        Lihat sampah menumpuk di jalan, sungai, atau taman di Semarang? Jepret dan kirim. Kamu bisa ikuti laporannya sampai beres.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <a href="{{ route('login') }}" class="btn btn-primary">
                            <i class="ph-bold ph-camera"></i>Lapor sekarang
                        </a>
                        <a href="/peta" class="btn btn-outline-primary">
                            <i class="ph-bold ph-map-trifold"></i>Lihat peta
                        </a>
                    </div>
                </div>

                {{-- Contoh laporan, supaya pengunjung langsung paham hasilnya --}}
                <div class="col-lg-5 offset-lg-1">
                    <div class="card rounded-4 shadow-sm">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-caption text-secondary">Contoh laporan · TN-20261128-0042</span>
                                <x-status-badge status="tuntas" />
                            </div>
                            <h2 class="h3 mb-1">Tumpukan sampah liar</h2>
                            <p class="small text-secondary mb-3">
                                <i class="ph ph-map-pin"></i> Jl. Prof. Soedarto, Tembalang · patokan: depan halte
                            </p>

                            {{-- Timeline status singkat --}}
                            <ol class="list-unstyled mb-0 small">
                                <li class="d-flex gap-2 mb-2">
                                    <i class="ph-fill ph-check-circle text-primary"></i>
                                    <span><strong>Dikirim warga</strong> <span class="text-secondary">· 28 Nov, 07.12</span></span>
                                </li>
                                <li class="d-flex gap-2 mb-2">
                                    <i class="ph-fill ph-check-circle text-primary"></i>
                                    <span><strong>Diverifikasi petugas</strong> <span class="text-secondary">· 28 Nov, 09.40</span></span>
                                </li>
                                <li class="d-flex gap-2 mb-2">
                                    <i class="ph-fill ph-check-circle text-primary"></i>
                                    <span><strong>Diproses</strong> <span class="text-secondary">· 29 Nov, 08.05</span></span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="ph-fill ph-check-circle text-primary"></i>
                                    <span><strong>Tuntas, ada foto bukti</strong> <span class="text-secondary">· 29 Nov, 11.30</span></span>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Angka ringkas --}}
    <section class="container py-4">
        <div class="row g-3">
            @foreach ($stats as $stat)
                <div class="col-4">
                    <div class="stat-number">{{ $stat['value'] }}</div>
                    <div class="small text-secondary">{{ $stat['label'] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 3. Cara kerja --}}
    <section class="container py-4 py-lg-5">
        <h2 class="mb-4">Cara kerjanya</h2>
        <div class="row g-4">
            @foreach ($steps as $step)
                <div class="col-sm-6 col-lg-3">
                    <div class="d-flex gap-3">
                        <span class="step-number">{{ $loop->iteration }}</span>
                        <div>
                            <h3 class="mb-1">{{ $step['title'] }}</h3>
                            <p class="small text-secondary mb-0">{{ $step['text'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 4. Fitur --}}
    <section class="bg-white border-top border-bottom">
        <div class="container py-4 py-lg-5">
            <h2 class="mb-1">Kenapa Tuntas</h2>
            <p class="text-secondary mb-4">Bukan sekadar kotak aduan. Setiap laporan bisa dilacak dan dipertanggungjawabkan.</p>
            <div class="row g-3">
                @foreach ($features as $feature)
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 rounded-4">
                            <div class="card-body p-3">
                                <i class="ph {{ $feature['icon'] }} text-primary mb-2 d-block" style="font-size: 1.75rem;"></i>
                                <h3 class="mb-1">{{ $feature['title'] }}</h3>
                                <p class="small text-secondary mb-0">{{ $feature['text'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Peringkat bulan ini + ajakan daftar --}}
    <section class="container py-4 py-lg-5">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <h2 class="mb-0">Peringkat bulan ini</h2>
                    <a href="/peringkat" class="small">Lihat semua</a>
                </div>
                <div class="card rounded-4">
                    <ul class="list-group list-group-flush">
                        @foreach ($topReporters as $reporter)
                            <li class="list-group-item d-flex align-items-center gap-3 py-3">
                                <span class="fw-semibold text-secondary" style="width: 1.5rem;">{{ $loop->iteration }}</span>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">{{ $reporter['username'] }}</div>
                                    <span class="badge-status badge-butter">{{ $reporter['title'] }}</span>
                                </div>
                                <div class="text-end">
                                    <div class="fw-semibold">{{ $reporter['done'] }}</div>
                                    <div class="text-caption text-secondary">laporan tuntas</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="col-lg-5 offset-lg-1">
                <div class="card rounded-5 border-0 bg-primary text-white">
                    <div class="card-body p-4">
                        <h2 class="text-white mb-2">Mulai dari satu foto</h2>
                        <p class="mb-4" style="color: var(--tn-mint);">Daftar pakai NIK dan email, cuma butuh dua menit.</p>
                        <a href="/register" class="btn btn-accent">
                            <i class="ph-bold ph-user-plus"></i>Daftar sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@extends('layouts.guest', ['title' => 'Tuntas - Lapor sampah, pantau sampai tuntas'])

@php
    // Data contoh. Nanti diganti dengan data dari database (lihat PRD bagian 16).
    $steps = [
        ['icon' => 'ph-camera', 'title' => 'Foto', 'text' => 'Jepret sampah yang kamu temui di ruang publik.'],
        ['icon' => 'ph-sparkle', 'title' => 'AI mengenali', 'text' => 'Jenis sampah dan titik lokasi terbaca otomatis.'],
        ['icon' => 'ph-truck', 'title' => 'Petugas menangani', 'text' => 'Petugas datang dan mengirim foto setelah beres.'],
        ['icon' => 'ph-medal', 'title' => 'Dapat poin', 'text' => 'Kumpulkan poin tiap laporanmu tuntas ditangani.'],
    ];

    // Titik contoh di peta. Laporan Menunggu dicek dan Ditolak tidak tampil di peta publik (PRD).
    $mapPoints = [
        ['name' => 'Simpang Lima', 'lat' => -6.9904, 'lng' => 110.4229, 'status' => 'tuntas'],
        ['name' => 'Kota Lama', 'lat' => -6.9686, 'lng' => 110.4278, 'status' => 'diproses'],
        ['name' => 'Jl. Pandanaran', 'lat' => -6.9867, 'lng' => 110.4096, 'status' => 'diverifikasi'],
        ['name' => 'Tembalang', 'lat' => -7.0516, 'lng' => 110.4381, 'status' => 'diproses'],
    ];

    $stats = [
        ['icon' => 'ph-clipboard-text', 'value' => '1.284', 'label' => 'Laporan warga'],
        ['icon' => 'ph-check-circle', 'value' => '78%', 'label' => 'Sudah tuntas'],
        ['icon' => 'ph-lightning', 'value' => '2,4 hari', 'label' => 'Rata-rata beres'],
        ['icon' => 'ph-buildings', 'value' => '16', 'label' => 'Kecamatan terjangkau'],
    ];

    $topReporters = [
        ['username' => 'sitirahma', 'title' => 'Penjaga Lingkungan', 'done' => 14],
        ['username' => 'dewi_relawan', 'title' => 'Relawan Tuntas', 'done' => 11],
        ['username' => 'arif.tmb', 'title' => 'Pelapor Aktif', 'done' => 9],
    ];
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    {{-- 1. Hero --}}
    <section class="bg-brand">
        <div class="container section">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="pill-on-dark mb-4"><i class="ph-bold ph-map-pin"></i>Ruang publik Kota Semarang</span>
                    <h1 class="display-num mb-3" style="font-size: clamp(2.25rem, 5.5vw, 3.5rem); line-height: 1.08;">Laporkan sampah, pantau penanganannya</h1>
                    <p class="text-mint mb-4" style="font-size: 1.125rem; max-width: 34rem;">
                        Ketemu tumpukan sampah di jalan atau taman? Foto, kirim, lalu pantau petugas membersihkannya sampai beres.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <a href="{{ route('login') }}" class="btn btn-accent px-4"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
                        <a href="#peta" class="btn btn-outline-light text-white px-4"><i class="ph-bold ph-map-trifold"></i>Lihat peta</a>
                    </div>
                </div>

                {{-- Mockup HP dari HTML --}}
                <div class="col-lg-5">
                    <div class="phone-mockup" aria-hidden="true">
                        <div class="notch"></div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold small">Laporanku</span>
                            <span class="badge-status badge-butter">+15 poin</span>
                        </div>
                        <div class="bg-white rounded-4 border p-3 mb-2">
                            <div class="rounded-3 bg-mint d-flex align-items-center justify-content-center mb-2" style="height: 6.5rem;">
                                <i class="ph ph-trash text-primary" style="font-size: 2.5rem;"></i>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold small">Tumpukan sampah liar</span>
                            </div>
                            <div class="text-caption text-secondary mb-2">Tembalang · 2 jam lalu</div>
                            <x-status-badge status="tuntas" />
                        </div>
                        <div class="bg-white rounded-4 border p-3 d-flex align-items-center gap-2">
                            <x-status-badge status="diproses" />
                            <span class="text-caption text-secondary text-truncate">Saluran air, Pandanaran</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4 small text-mint">
                        <span><i class="ph-bold ph-check-circle text-accent"></i> Foto cepat</span>
                        <span><i class="ph-bold ph-check-circle text-accent"></i> Deteksi AI</span>
                        <span><i class="ph-bold ph-check-circle text-accent"></i> Pantau sampai tuntas</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Cara kerja --}}
    <section id="cara-kerja" class="section" style="scroll-margin-top: 5rem;">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 36rem;">
                <div class="eyebrow mb-2">Cara kerja</div>
                <h2 class="section-title mb-0">Empat langkah dari foto sampai tuntas</h2>
            </div>

            <div class="steps">
                <svg class="steps-connector d-none d-lg-block" viewBox="0 0 1200 100" fill="none" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M 150 50 Q 300 0, 450 50 T 750 50 T 1050 50" stroke="currentColor" stroke-width="2" stroke-dasharray="6 6"/>
                </svg>
                <ol class="row g-5 list-unstyled mb-0 position-relative">
                    @foreach ($steps as $step)
                        {{-- Di desktop, langkah 2 dan 4 dibalik (ikon di bawah) supaya mengikuti gelombang --}}
                        <li class="col-md-6 col-lg-3 d-flex flex-column {{ $loop->even ? 'flex-lg-column-reverse' : '' }} align-items-center text-center gap-3">
                            <span class="step-icon {{ $loop->last ? 'is-final' : '' }}"><i class="ph {{ $step['icon'] }}"></i></span>
                            <div>
                                <div class="step-index mb-1">0{{ $loop->iteration }}.</div>
                                <h3 class="h3 mb-1" style="font-size: 1.25rem;">{{ $step['title'] }}</h3>
                                <p class="text-secondary mb-0">{{ $step['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 3. Cuplikan peta --}}
    <section id="peta" class="section bg-white" style="scroll-margin-top: 5rem;">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 order-lg-1">
                    <div id="landingMap" class="map-preview" role="region" aria-label="Peta titik laporan di Kota Semarang"></div>
                </div>
                <div class="col-lg-6 order-lg-2">
                    <div class="eyebrow mb-2">Peta laporan</div>
                    <h2 class="section-title mb-3">Pantau titik laporan di sekitar kamu</h2>
                    <p class="text-secondary mb-4">Laporan yang sudah dicek petugas tampil terbuka di peta, lengkap dengan status penanganannya.</p>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach (['diverifikasi', 'diproses', 'tuntas'] as $status)
                            <x-status-badge :status="$status" />
                        @endforeach
                    </div>

                    {{-- Versi daftar dari isi peta (aksesibel untuk pembaca layar) --}}
                    <div class="d-flex flex-column gap-3 mb-4">
                        <div class="d-flex gap-3">
                            <span class="icon-circle rounded-3"><i class="ph ph-check-circle"></i></span>
                            <div>
                                <div class="fw-bold">Simpang Lima, tuntas</div>
                                <div class="small text-secondary">Sampah plastik dibersihkan petugas dalam 2 jam.</div>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <span class="icon-circle rounded-3"><i class="ph ph-truck"></i></span>
                            <div>
                                <div class="fw-bold">Kota Lama, diproses</div>
                                <div class="small text-secondary">Petugas menuju tumpukan kardus di area parkir.</div>
                            </div>
                        </div>
                    </div>

                    <a href="/peta" class="btn btn-primary px-4">Lihat peta lengkap<i class="ph-bold ph-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Angka --}}
    <section class="bg-brand">
        <div class="container py-5">
            <div class="row g-4 text-center">
                @foreach ($stats as $stat)
                    <div class="col-6 col-lg-3 {{ $loop->last ? '' : 'border-lg-end' }}">
                        <i class="ph {{ $stat['icon'] }} text-accent" style="font-size: 2rem;"></i>
                        <div class="display-num text-accent" style="font-size: clamp(1.75rem, 4vw, 2.5rem);">{{ $stat['value'] }}</div>
                        <div class="text-mint">{{ $stat['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Fitur --}}
    <section id="fitur" class="section" style="scroll-margin-top: 5rem;">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 36rem;">
                <div class="eyebrow mb-2">Fitur unggulan</div>
                <h2 class="section-title mb-0">Semua yang kamu butuh buat lapor cepat</h2>
            </div>

            <div class="row g-4 g-lg-3 pt-3">
                <div class="col-md-6 col-lg-3">
                    <article class="feature-card">
                        <div class="feature-media"><i class="ph ph-scan"></i></div>
                        <h3 class="mb-2" style="font-size: 1.25rem;">Scan dan lapor</h3>
                        <p class="text-secondary flex-grow-1">Arahkan kamera ke sampah, AI mengenali jenisnya dan mengisi detail laporan.</p>
                        <a href="{{ route('login') }}" class="btn btn-primary">Coba lapor<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>
                <div class="col-md-6 col-lg-3">
                    <article class="feature-card">
                        <div class="feature-media"><i class="ph ph-path"></i></div>
                        <h3 class="mb-2" style="font-size: 1.25rem;">Lacak status</h3>
                        <p class="text-secondary flex-grow-1">Pantau tiap tahap dari Menunggu dicek sampai Tuntas, lengkap dengan foto hasilnya.</p>
                        <a href="{{ route('login') }}" class="btn btn-outline-primary">Cek status<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>
                <div class="col-md-6 col-lg-3">
                    <article class="feature-card">
                        <div class="feature-media"><i class="ph ph-map-trifold"></i></div>
                        <h3 class="mb-2" style="font-size: 1.25rem;">Peta terbuka</h3>
                        <p class="text-secondary flex-grow-1">Lihat titik laporan aktif di sekitar tempat tinggalmu dan dukung yang sudah ada.</p>
                        <a href="/peta" class="btn btn-outline-primary">Buka peta<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>
                <div class="col-md-6 col-lg-3">
                    <article class="feature-card">
                        {{-- Panel berisi 3 teratas peringkat bulan ini --}}
                        <div class="feature-media is-dark flex-column align-items-stretch justify-content-center gap-1 px-3" style="font-size: 1rem;">
                            @foreach ($topReporters as $reporter)
                                <div class="d-flex align-items-center gap-2 text-start">
                                    <span class="fw-bold" style="width: 1rem;">{{ $loop->iteration }}</span>
                                    <span class="fw-bold text-white flex-grow-1 text-truncate">{{ $reporter['username'] }}</span>
                                    <span class="small">{{ $reporter['done'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        <h3 class="mb-2" style="font-size: 1.25rem;">Poin dan peringkat</h3>
                        <p class="text-secondary flex-grow-1">Kumpulkan poin dari laporan yang tuntas dan naik gelar sampai Relawan Tuntas.</p>
                        <a href="/peringkat" class="btn btn-outline-primary">Lihat peringkat<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. Ajakan daftar --}}
    <section class="pb-5">
        <div class="container">
            <div class="bg-brand rounded-5 p-4 p-lg-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                <div style="max-width: 36rem;">
                    <h2 class="section-title mb-2">Yuk, bikin Semarang lebih bersih</h2>
                    <p class="text-mint mb-0">Buat akun gratis dalam dua menit, lalu kirim laporan pertamamu kapan saja.</p>
                </div>
                <a href="/register" class="btn btn-accent px-5 flex-shrink-0">Daftar sekarang</a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Peta cuplikan: hanya untuk dilihat, tidak bisa di-zoom dengan scroll supaya halaman tetap enak di-scroll
        const map = L.map('landingMap', { scrollWheelZoom: false, dragging: !L.Browser.mobile, zoomControl: false })
            .setView([-7.005, 110.425], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        const points = @json($mapPoints);
        const icons = { tuntas: 'ph-check-circle', diproses: 'ph-truck', diverifikasi: 'ph-shield-check' };

        points.forEach(function (point) {
            const icon = L.divIcon({
                className: '',
                html: '<span class="badge-status map-pin status-' + point.status + '"><i class="ph-bold ' + icons[point.status] + '"></i>' + point.name + '</span>',
                iconAnchor: [12, 12],
            });
            L.marker([point.lat, point.lng], { icon: icon }).addTo(map);
        });
    </script>
@endpush

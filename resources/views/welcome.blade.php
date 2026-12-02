@extends('layouts.guest', ['title' => 'Tuntas - Lapor sampah, pantau sampai tuntas'])

@php
    // Data contoh. Nanti diganti dengan data dari database (lihat PRD bagian 16).
    $steps = [
        ['icon' => 'ph-camera', 'title' => 'Foto', 'text' => 'Jepret sampah yang kamu temui di ruang publik.', 'example' => '<i class="ph-bold ph-map-pin"></i> Lokasi GPS terisi otomatis'],
        ['icon' => 'ph-sparkle', 'title' => 'AI mengenali', 'text' => 'Jenis sampah dan titik lokasi terbaca otomatis.', 'example' => '<i class="ph-bold ph-sparkle"></i> Tumpukan sampah liar · 92%'],
        ['icon' => 'ph-truck', 'title' => 'Petugas menangani', 'text' => 'Petugas datang dan mengirim foto setelah beres.', 'example' => '<i class="ph-bold ph-truck"></i> Diproses petugas'],
        ['icon' => 'ph-medal', 'title' => 'Dapat poin', 'text' => 'Kumpulkan poin tiap laporanmu tuntas ditangani.', 'example' => '<i class="ph-bold ph-coins"></i> +15 poin masuk'],
    ];

    // Titik contoh di peta. Laporan Menunggu dicek dan Ditolak tidak tampil di peta publik (PRD).
    $mapPoints = [
        ['name' => 'Simpang Lima', 'lat' => -6.9904, 'lng' => 110.4229, 'status' => 'tuntas'],
        ['name' => 'Kota Lama', 'lat' => -6.9686, 'lng' => 110.4278, 'status' => 'diproses'],
        ['name' => 'Ngaliyan', 'lat' => -6.9930, 'lng' => 110.3500, 'status' => 'diverifikasi'],
        ['name' => 'Tembalang', 'lat' => -7.0516, 'lng' => 110.4381, 'status' => 'diproses'],
    ];

    $mapHighlights = [
        ['status' => 'tuntas', 'icon' => 'ph-check-circle', 'title' => 'Simpang Lima, tuntas', 'text' => 'Sampah plastik dibersihkan petugas dalam 2 jam.'],
        ['status' => 'diproses', 'icon' => 'ph-truck', 'title' => 'Kota Lama, diproses', 'text' => 'Petugas menuju tumpukan kardus di area parkir.'],
    ];

    $stats = [
        ['icon' => 'ph-clipboard-text', 'value' => '1.284', 'label' => 'Laporan warga'],
        ['icon' => 'ph-check-circle', 'value' => '78%', 'label' => 'Sudah tuntas'],
        ['icon' => 'ph-lightning', 'value' => '2,4 hari', 'label' => 'Rata-rata beres'],
        ['icon' => 'ph-buildings', 'value' => '16', 'label' => 'Kecamatan'],
    ];

    // Foto latar hero: taruh file di public/images/hero.jpg. Kalau belum ada, hero tampil hijau polos.
    $heroImage = file_exists(public_path('images/hero.jpg')) ? asset('images/hero.jpg') : null;
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    {{-- 1. Hero: foto kota penuh + gradasi hijau dari kiri --}}
    <section class="hero-photo" @if ($heroImage) style="--hero-image: url('{{ $heroImage }}');" @endif>
        <div class="container hero-photo-inner">
            <div class="col-lg-7 px-0">
                <span class="pill-on-dark mb-4"><i class="ph-bold ph-map-pin"></i>Ruang publik Kota Semarang</span>
                <h1 class="display-num mb-3" style="font-size: clamp(2.25rem, 5.5vw, 3.75rem); line-height: 1.08;">Laporkan sampah, pantau penanganannya</h1>
                <p class="text-mint mb-4" style="font-size: 1.125rem; max-width: 34rem;">
                    Ketemu tumpukan sampah di jalan atau taman? Foto, kirim, lalu pantau petugas membersihkannya sampai beres.
                </p>
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <a href="{{ route('login') }}" class="btn btn-accent px-4"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
                    <a href="#peta" class="btn btn-outline-light text-white px-4"><i class="ph-bold ph-map-trifold"></i>Lihat peta</a>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Kartu angka menumpuk di batas bawah hero --}}
    <div class="container position-relative" style="margin-top: -3.5rem; z-index: 2;">
        <div class="row g-2 g-md-3">
            @foreach ($stats as $stat)
                <div class="col-6 col-lg-3">
                    <div class="card rounded-4 border-0 shadow-sm h-100">
                        <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                            <span class="icon-circle d-none d-sm-inline-flex"><i class="ph {{ $stat['icon'] }}"></i></span>
                            <div>
                                <div class="stat-number" style="font-size: clamp(1.375rem, 3vw, 1.75rem);">{{ $stat['value'] }}</div>
                                <div class="small text-secondary">{{ $stat['label'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 3. Cara kerja: 4 ikon sejajar, dihubungkan garis putus-putus --}}
    <section id="cara-kerja" class="section" style="scroll-margin-top: 5rem;">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 36rem;">
                <div class="eyebrow mb-2">Cara kerja</div>
                <h2 class="section-title mb-0">Empat langkah dari foto sampai tuntas</h2>
            </div>

            <div class="position-relative">
                <ol class="row g-3 g-lg-5 list-unstyled mb-0 position-relative">
                    {{-- Garis bergelombang yang melewati tengah setiap ikon (desktop). Teks ada di bawah ikon, jadi tidak tertabrak. --}}
                    <svg class="steps-wave d-none d-lg-block" viewBox="0 0 300 60" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M 0 30 C 25 -10, 75 -10, 100 30 S 175 70, 200 30 S 275 -10, 300 30" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="6 6" vector-effect="non-scaling-stroke"/>
                    </svg>
                    @foreach ($steps as $step)
                        {{-- HP: kartu mendatar (ikon kiri). Desktop: terbuka, ikon di atas, dilewati garis bergelombang. --}}
                        <li class="col-12 col-md-6 col-lg-3">
                            <div class="step-item">
                                <span class="step-icon {{ $loop->last ? 'is-final' : '' }}"><i class="ph {{ $step['icon'] }}"></i></span>
                                <div>
                                    <div class="step-index mb-1">0{{ $loop->iteration }}.</div>
                                    <h3 class="mb-1" style="font-size: 1.25rem;">{{ $step['title'] }}</h3>
                                    <p class="text-secondary mb-2">{{ $step['text'] }}</p>
                                    <span class="step-example">{!! $step['example'] !!}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 4. Cuplikan peta --}}
    <section id="peta" class="section bg-white" style="scroll-margin-top: 5rem;">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div id="landingMap" class="map-preview" role="region" aria-label="Peta titik laporan di Kota Semarang"></div>
                </div>
                <div class="col-lg-6">
                    <div class="eyebrow mb-2">Peta laporan</div>
                    <h2 class="section-title mb-3">Pantau titik laporan di sekitar kamu</h2>
                    <p class="text-secondary mb-4">Laporan yang sudah dicek petugas tampil terbuka di peta, lengkap dengan status penanganannya.</p>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach (['diverifikasi', 'diproses', 'tuntas'] as $status)
                            <x-status-badge :status="$status" />
                        @endforeach
                    </div>

                    {{-- Versi daftar dari isi peta. Warna ikon mengikuti warna status. --}}
                    <div class="d-flex flex-column gap-3 mb-4">
                        @foreach ($mapHighlights as $item)
                            <div class="d-flex gap-3">
                                <span class="icon-circle rounded-3 status-{{ $item['status'] }}"><i class="ph {{ $item['icon'] }}"></i></span>
                                <div>
                                    <div class="fw-bold">{{ $item['title'] }}</div>
                                    <div class="small text-secondary">{{ $item['text'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <a href="/peta" class="btn btn-primary px-4">Lihat peta lengkap<i class="ph-bold ph-arrow-right"></i></a>
                </div>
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

            <div class="row g-3">
                {{-- 1. Scan dan lapor: bingkai kamera + hasil AI --}}
                <div class="col-md-6 col-xl-3">
                    <article class="feature-card">
                        <div class="feature-media scan-photo" aria-hidden="true">
                            <div class="viewfinder"><span class="scan-line"></span></div>
                            <span class="feature-chip"><i class="ph-bold ph-sparkle"></i>Tumpukan sampah liar · 92%</span>
                        </div>
                        <h3 class="mb-2" style="font-size: 1.25rem;">Scan dan lapor</h3>
                        <p class="text-secondary flex-grow-1">Arahkan kamera ke sampah, AI mengenali jenisnya dan mengisi detail laporan.</p>
                        <a href="{{ route('login') }}" class="btn btn-primary">Coba lapor<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>

                {{-- 2. Lacak status: rangkaian badge --}}
                <div class="col-md-6 col-xl-3">
                    <article class="feature-card">
                        <div class="feature-media track-media" aria-hidden="true">
                            <ol class="track-list">
                                <li class="is-done"><span class="track-dot status-menunggu"><i class="ph-bold ph-clock"></i></span><span class="track-label">Menunggu dicek</span><span class="track-time">07.12</span></li>
                                <li class="is-done"><span class="track-dot status-diverifikasi"><i class="ph-bold ph-shield-check"></i></span><span class="track-label">Diverifikasi</span><span class="track-time">09.40</span></li>
                                <li class="is-done"><span class="track-dot status-diproses"><i class="ph-bold ph-truck"></i></span><span class="track-label">Diproses</span><span class="track-time">10.05</span></li>
                                <li><span class="track-dot status-tuntas"><i class="ph-bold ph-check-circle"></i></span><span class="track-label">Tuntas, ada foto</span><span class="track-time">11.30</span></li>
                            </ol>
                        </div>
                        <h3 class="mb-2" style="font-size: 1.25rem;">Lacak status</h3>
                        <p class="text-secondary flex-grow-1">Pantau tiap tahap dari Menunggu dicek sampai Tuntas, lengkap dengan foto hasilnya.</p>
                        <a href="{{ route('login') }}" class="btn btn-outline-primary">Cek status<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>

                {{-- 3. Peta terbuka: peta mini dengan pin --}}
                <div class="col-md-6 col-xl-3">
                    <article class="feature-card">
                        <div class="feature-media p-0" aria-hidden="true">
                            <div id="featureMap" class="w-100 h-100"></div>
                            <span class="feature-chip" style="z-index: 1000;">3 laporan di sekitarmu</span>
                        </div>
                        <h3 class="mb-2" style="font-size: 1.25rem;">Peta terbuka</h3>
                        <p class="text-secondary flex-grow-1">Lihat titik laporan aktif di sekitar tempat tinggalmu dan dukung yang sudah ada.</p>
                        <a href="/peta" class="btn btn-outline-primary">Buka peta<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>

                {{-- 4. Poin dan peringkat: poin + gelar --}}
                <div class="col-md-6 col-xl-3">
                    <article class="feature-card">
                        <div class="feature-media rank-media" aria-hidden="true">
                            <div class="d-flex justify-content-between align-items-center w-100 mb-2">
                                <span class="small fw-semibold text-white">Peringkat bulan ini</span>
                                <span class="reward-gain">+15 poin</span>
                            </div>
                            @foreach ([['sitirahma', 14, 100], ['dewi_relawan', 11, 79], ['arif.tmb', 9, 64]] as $row)
                                <div class="rank-row">
                                    <span class="rank-no {{ $loop->first ? 'is-first' : '' }}">{{ $loop->iteration }}</span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span class="fw-bold text-truncate text-white">{{ $row[0] }}</span>
                                            <span class="text-mint">{{ $row[1] }}</span>
                                        </div>
                                        <div class="rank-bar"><span style="width: {{ $row[2] }}%;"></span></div>
                                    </div>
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
            <div class="cta-gradient rounded-5 p-4 p-lg-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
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
        // Peta cuplikan: scroll halaman tidak ikut men-zoom peta
        const map = L.map('landingMap', { scrollWheelZoom: false, dragging: !L.Browser.mobile, zoomControl: false })
            .setView([-7.005, 110.405], 12);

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

        // Peta mini di kartu fitur: tile yang sama, pin bulat berwarna status, tidak bisa digeser
        const featureMap = L.map('featureMap', {
            dragging: false, scrollWheelZoom: false, doubleClickZoom: false, boxZoom: false,
            keyboard: false, touchZoom: false, zoomControl: false,
        }).setView([-6.985, 110.42], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(featureMap);
        [[-6.9904, 110.4229, 'tuntas'], [-6.9760, 110.4278, 'diproses'], [-6.9800, 110.4050, 'diverifikasi']].forEach(function (pin) {
            L.marker([pin[0], pin[1]], { icon: L.divIcon({
                className: '', iconSize: [36, 36], iconAnchor: [18, 18],
                html: '<span class="mini-pin status-' + pin[2] + '"><i class="ph-fill ph-map-pin"></i></span>',
            }) }).addTo(featureMap);
        });
    </script>
@endpush

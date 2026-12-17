@extends('layouts.guest', ['title' => 'Tuntas - Lapor sampah, pantau sampai tuntas'])

@php
    // Langkah, titik peta, dan sorotan peta masih konten tetap untuk halaman depan.
    $steps = [
        ['icon' => 'ph-camera', 'title' => 'Foto', 'text' => 'Foto sampah yang Anda temukan di tempat umum.', 'example' => '<i class="ph-bold ph-map-pin"></i> Lokasi GPS terisi otomatis'],
        ['icon' => 'ph-scan', 'title' => 'AI mengenali', 'text' => 'Jenis sampah dan lokasinya terisi otomatis.', 'example' => '<i class="ph-bold ph-tag"></i> Tumpukan sampah liar · 92%'],
        ['icon' => 'ph-truck', 'title' => 'Petugas datang', 'text' => 'Sampah dibersihkan dan dilengkapi foto bukti.', 'example' => '<i class="ph-bold ph-truck"></i> Diproses petugas'],
        ['icon' => 'ph-coins', 'title' => 'Dapat poin', 'text' => 'Setiap laporan yang tuntas menambah poin Anda.', 'example' => '<i class="ph-bold ph-coins"></i> +15 poin masuk'],
    ];

    // Titik peta, statistik kecamatan & bulanan dari ResidentController::home.
    // $stats (angka ringkasan) dari ResidentController::home.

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
                <span class="hero-theme-chip mb-3"><i class="ph-bold ph-bank"></i>Layanan publik · Kebersihan Kota Semarang</span>
                {{-- Judul bergerak: kata muncul bergantian, lokasi diketik ulang, kata "tuntas" digaris bawah --}}
                <h1 class="display-num hero-headline mb-3" aria-label="Laporkan sampah di sekitar Anda, pantau hingga tuntas">
                    <span aria-hidden="true">
                        <span class="hw" style="--i: 0;">Laporkan</span>
                        <span class="hw" style="--i: 1;">sampah</span>
                        <br>
                        <span class="hw hero-rotator" style="--i: 2;"><span class="hero-rotator-text" data-hero-rotator='["di jalan","di taman","di sungai","di pasar","di halte"]'>di jalan</span><span class="hero-caret"></span>,</span>
                        <br>
                        <span class="hw" style="--i: 3;">pantau</span>
                        <span class="hw" style="--i: 4;">hingga</span>
                        <span class="hw hero-mark" style="--i: 5;">tuntas</span>
                    </span>
                </h1>
                <p class="text-mint mb-4" style="font-size: 1.125rem; max-width: 34rem;">
                    Layanan pengaduan kebersihan Kota Semarang yang bisa diawasi warga: setiap laporan tercatat, dipantau tahap demi tahap, dan baru selesai setelah ada foto bukti.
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
                        <div class="card-body p-3 p-lg-4">
                            <div>
                                <div class="stat-number" style="font-size: clamp(1.375rem, 3vw, 1.75rem);"><x-count-up :value="$stat['value']" :decimals="$stat['decimals']" :suffix="$stat['suffix']" /></div>
                                <div class="small text-secondary">{{ $stat['label'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 3. Cara kerja: 4 ikon sejajar, dihubungkan garis putus-putus --}}
    <section id="cara-kerja" class="section anchor-section section-page">
        <div class="container">
            <div class="section-head">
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
                                    <div class="step-index mb-1">Langkah {{ $loop->iteration }}</div>
                                    <h3 class="step-title mb-1">{{ $step['title'] }}</h3>
                                    <p class="step-text mb-2">{{ $step['text'] }}</p>
                                    <span class="step-example">{!! $step['example'] !!}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 3b. Tata kelola: Sub-Tema 1 Smart Governance & Public Service (SDG 16.6 dan 16.7) --}}
    <section id="tata-kelola" class="section anchor-section section-white">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow mb-2">Layanan publik yang bisa diawasi</div>
                <h2 class="section-title mb-2">Transparan, akuntabel, efisien</h2>
                <p class="section-lead mb-0">Warga melapor, petugas menindaklanjuti, dan semua orang bisa memantau prosesnya.</p>
            </div>
            <div class="row g-3">
                @foreach ([
                    ['ph-eye', 'Transparan', 'Pelapor memantau statusnya tahap demi tahap. Peta, waktu penanganan, dan alasan laporan ditolak terbuka untuk umum.', route('statistik'), 'Lihat data terbuka'],
                    ['ph-seal-check', 'Akuntabel', 'Laporan baru bisa ditutup dengan foto bukti. Setiap perubahan status mencatat nama petugas dan waktunya.', '#cara-kerja', 'Lihat alurnya'],
                    ['ph-lightning', 'Efisien', 'Relawan menyaring laporan baru, laporan ganda cukup didukung, dan yang paling banyak didukung didahulukan.', route('peta'), 'Lihat peta laporan'],
                    ['ph-users-three', 'Partisipatif', 'Warga melapor, mendukung, dan bisa menjadi relawan. Laporan yang valid mendapat poin.', route('register'), 'Daftar sebagai warga'],
                ] as [$icon, $title, $text, $url, $cta])
                    <div class="col-md-6 col-xl-3">
                        <article class="dash-card h-100 d-flex flex-column gap-2">
                            <span class="icon-circle"><i class="ph {{ $icon }}"></i></span>
                            <h3 class="card-heading mb-0">{{ $title }}</h3>
                            <p class="small text-secondary mb-0 flex-grow-1">{{ $text }}</p>
                            <a href="{{ $url }}" class="feature-link">{{ $cta }}<i class="ph-bold ph-arrow-right"></i></a>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Peta laporan: pin asli dari laporan yang sudah dicek, bisa disaring dan diklik --}}
    <section id="peta" class="section anchor-section section-white">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow mb-2">Peta laporan</div>
                <h2 class="section-title mb-0">Pantau sampah di sekitar Anda</h2>
            </div>

            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="landing-map-wrap">
                        <div id="landingMap" class="map-preview" role="region" aria-label="Peta titik laporan di Kota Semarang"></div>
                        <div class="landing-map-hint" id="landingMapHint"><i class="ph-bold ph-hand-pointing"></i>Tekan pin untuk melihat laporan</div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <p class="section-lead mb-3">Semua laporan yang telah diperiksa petugas tampil di sini. Pilih status untuk menyaring titik.</p>

                    {{-- Saring pin per status --}}
                    <div class="landing-filter mb-3" role="group" aria-label="Saring status di peta">
                        <button type="button" class="landing-chip is-active" data-filter="semua">Semua <b>{{ count($landingReports) }}</b></button>
                        @foreach (['diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'tuntas' => 'Tuntas'] as $key => $label)
                            <button type="button" class="landing-chip status-{{ $key }}" data-filter="{{ $key }}">{{ $label }} <b>{{ collect($landingReports)->where('status', $key)->count() }}</b></button>
                        @endforeach
                    </div>

                    {{-- Laporan terbaru: tekan untuk terbang ke pinnya --}}
                    <div class="d-flex flex-column gap-2 mb-4" id="landingLatest">
                        @foreach (array_slice($landingReports, 0, 3) as $item)
                            <button type="button" class="landing-report" data-code="{{ $item['code'] }}">
                                <span class="icon-circle rounded-3 status-{{ $item['status'] }}"><i class="ph {{ ['tuntas' => 'ph-check-circle', 'diproses' => 'ph-truck', 'diverifikasi' => 'ph-shield-check'][$item['status']] ?? 'ph-map-pin' }}"></i></span>
                                <span class="min-w-0 text-start">
                                    <span class="d-block fw-bold text-truncate">{{ $item['category'] }}</span>
                                    <span class="d-block small text-secondary text-truncate">{{ $item['address'] }} · {{ $item['date'] }}</span>
                                </span>
                                <i class="ph-bold ph-crosshair ms-auto text-secondary"></i>
                            </button>
                        @endforeach
                    </div>

                    <a href="/peta" class="btn btn-primary px-4">Buka peta lengkap<i class="ph-bold ph-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Fitur --}}
    <section id="fitur" class="section anchor-section section-page">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow mb-2">Fitur unggulan</div>
                <h2 class="section-title mb-0">Lapor cepat, pantau hingga tuntas</h2>
            </div>

            <div class="row g-3">
                {{-- 1. Scan dan lapor: bingkai kamera + hasil AI --}}
                <div class="col-md-6 col-xl-3">
                    <article class="feature-card">
                        <div class="feature-media scan-photo" aria-hidden="true">
                            <div class="viewfinder"><span class="scan-line"></span></div>
                            <span class="feature-chip"><i class="ph-bold ph-tag"></i>Tumpukan sampah liar · 92%</span>
                        </div>
                        <h3 class="feature-title">Foto dan lapor</h3>
                        <p class="feature-text">Arahkan kamera ke sampah, AI akan mengenali jenisnya.</p>
                        <a href="{{ route('login') }}" class="feature-link">Coba lapor<i class="ph-bold ph-arrow-right"></i></a>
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
                        <h3 class="feature-title">Pantau status</h3>
                        <p class="feature-text">Ikuti setiap tahap laporan Anda hingga tuntas, lengkap dengan foto bukti.</p>
                        <a href="{{ route('login') }}" class="feature-link">Cek status<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>

                {{-- 3. Peta terbuka: peta mini dengan pin --}}
                <div class="col-md-6 col-xl-3">
                    <article class="feature-card">
                        <div class="feature-media p-0" aria-hidden="true">
                            <div id="featureMap" class="w-100 h-100"></div>
                            <span class="feature-chip" style="z-index: 1000;">3 laporan di sekitar Anda</span>
                        </div>
                        <h3 class="feature-title">Peta terbuka</h3>
                        <p class="feature-text">Lihat laporan di sekitar rumah dan dukung yang sudah ada.</p>
                        <a href="/peta" class="feature-link">Buka peta<i class="ph-bold ph-arrow-right"></i></a>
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
                            @foreach ([['sitirahma', 5, 100], ['dewi_relawan', 4, 80], ['arif.tmb', 4, 80]] as $row)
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
                        <h3 class="feature-title">Poin dan gelar</h3>
                        <p class="feature-text">Setiap laporan yang tuntas memberi poin. Kumpulkan dan naikkan gelar Anda.</p>
                        <a href="/peringkat" class="feature-link">Lihat peringkat<i class="ph-bold ph-arrow-right"></i></a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. Statistik singkat, ajak buka halaman statistik lengkap --}}
    @php $maxMonthly = max(1, collect($monthly)->max('total')); @endphp
    <section id="statistik" class="section anchor-section section-white">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow mb-2">Statistik</div>
                <h2 class="section-title mb-2">Kinerja layanan yang bisa diawasi warga</h2>
                <p class="section-lead mb-0">Data terbuka, langsung dari laporan warga yang sudah dicek petugas.</p>
            </div>

            <div class="row g-3 g-lg-4">
                <div class="col-lg-7">
                    <div class="dash-card h-100">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h3 class="card-heading mb-0">Laporan masuk per bulan</h3>
                            <span class="text-caption text-secondary">6 bulan terakhir</span>
                        </div>
                        <p class="small text-secondary mb-3">Tekan batang untuk melihat jumlahnya.</p>
                        <div class="landing-bars" role="img" aria-label="Laporan masuk per bulan: {{ collect($monthly)->map(fn ($m) => $m['label'].' '.$m['total'])->join(', ') }}">
                            @foreach ($monthly as $month)
                                <div class="landing-bar" tabindex="0">
                                    <span class="landing-bar-value">{{ $month['total'] }}</span>
                                    <span class="landing-bar-fill" style="--h: {{ round($month['total'] / $maxMonthly * 100) }}%;"></span>
                                    <span class="landing-bar-label">{{ $month['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="dash-card h-100">
                        <h3 class="card-heading mb-1">Kecamatan paling aktif</h3>
                        <p class="small text-secondary mb-3">Jumlah laporan dan persentase yang sudah tuntas.</p>
                        <div class="d-flex flex-column gap-3">
                            @foreach ($districtStats as $district)
                                <a href="{{ route('statistik', ['kecamatan' => $district['name']]) }}" class="landing-district">
                                    <span class="d-flex justify-content-between small mb-1">
                                        <span class="fw-semibold">{{ $district['name'] }}</span>
                                        <span class="text-secondary">{{ $district['total'] }} laporan · <b style="color: var(--tn-primary);">{{ $district['done'] }}% tuntas</b></span>
                                    </span>
                                    <span class="progress" role="progressbar" aria-label="Persen tuntas {{ $district['name'] }}" aria-valuenow="{{ $district['done'] }}" aria-valuemin="0" aria-valuemax="100" style="height: .5rem;">
                                        <span class="progress-bar" style="width: {{ $district['done'] }}%;"></span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center section-foot">
                <a href="{{ route('statistik') }}" class="btn btn-outline-primary px-4"><i class="ph-bold ph-chart-bar"></i>Buka statistik lengkap</a>
            </div>
        </div>
    </section>

    {{-- 7. Ajakan daftar --}}
    <section class="section section-page">
        <div class="container">
            <div class="cta-gradient rounded-5 p-4 p-lg-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                <div style="max-width: 36rem;">
                    <h2 class="section-title mb-2">Mari jaga Semarang tetap bersih</h2>
                    <p class="text-mint mb-0">Pendaftaran gratis. Setelah itu, Anda bisa langsung melapor.</p>
                </div>
                <a href="/register" class="btn btn-accent px-5 flex-shrink-0">Daftar sekarang</a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // Judul hero: lokasi diketik ulang bergantian ("di jalan", "di taman", ...)
        (function () {
            const target = document.querySelector('[data-hero-rotator]');
            if (!target) { return; }
            const words = JSON.parse(target.getAttribute('data-hero-rotator'));
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let index = 0;

            function wait(ms) { return new Promise(function (resolve) { setTimeout(resolve, ms); }); }

            async function loop() {
                await wait(2600);
                while (true) {
                    const current = words[index];
                    index = (index + 1) % words.length;
                    const next = words[index];
                    if (reduced) {
                        target.textContent = next;
                    } else {
                        for (let i = current.length; i >= 3; i--) { target.textContent = current.slice(0, i); await wait(45); }
                        for (let i = 3; i <= next.length; i++) { target.textContent = next.slice(0, i); await wait(85); }
                    }
                    await wait(2200);
                }
            }

            if (document.documentElement.classList.contains('tn-splash-active')) {
                document.addEventListener('tn:splash-done', loop, { once: true });
            } else {
                loop();
            }
        })();
    </script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Peta laporan: pin asli, bisa disaring per status dan diklik.
        // Scroll halaman tidak ikut men-zoom peta sampai petanya ditekan dulu.
        const map = L.map('landingMap', { scrollWheelZoom: false, dragging: !L.Browser.mobile, tap: true })
            .setView([-7.005, 110.405], 12);
        map.zoomControl.setPosition('bottomright');
        map.on('click focus', function () { map.scrollWheelZoom.enable(); });
        map.on('mouseout', function () { map.scrollWheelZoom.disable(); });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        const reports = @json($landingReports);
        const statusInfo = {
            diverifikasi: ['Diverifikasi', 'ph-shield-check'],
            diproses: ['Diproses', 'ph-truck'],
            tuntas: ['Tuntas', 'ph-check-circle'],
        };
        const escapeHtml = function (text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        };

        const markers = {};
        reports.forEach(function (report) {
            const info = statusInfo[report.status];
            const marker = L.marker([report.lat, report.lng], {
                icon: L.divIcon({
                    className: '', iconSize: [32, 32], iconAnchor: [16, 16],
                    html: '<span class="mini-pin landing-pin status-' + report.status + '"><i class="ph-fill ' + info[1] + '"></i></span>',
                }),
                title: report.category,
            });
            marker.bindPopup(
                '<div class="map-popup">'
                + '<span class="badge-status status-' + report.status + '"><i class="ph-bold ' + info[1] + '"></i>' + info[0] + '</span>'
                + '<div class="map-popup-title">' + escapeHtml(report.category) + '</div>'
                + '<div class="map-popup-meta"><i class="ph ph-map-pin"></i> ' + escapeHtml(report.address) + '</div>'
                + '<div class="map-popup-meta"><i class="ph ph-hand-heart"></i> ' + report.supports + ' dukungan · ' + escapeHtml(report.date) + '</div>'
                + '<a class="map-popup-link" href="/peta">Lihat di peta lengkap <i class="ph-bold ph-arrow-right"></i></a>'
                + '</div>',
                { closeButton: true, autoPanPadding: [24, 24] }
            );
            marker.on('popupopen', function () { document.getElementById('landingMapHint').classList.add('is-hidden'); });
            marker.addTo(map);
            markers[report.code] = { marker: marker, status: report.status };
        });

        // Saring pin per status
        document.querySelectorAll('[data-filter]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                const filter = chip.dataset.filter;
                document.querySelectorAll('[data-filter]').forEach(function (other) { other.classList.toggle('is-active', other === chip); });
                const shown = [];
                Object.keys(markers).forEach(function (code) {
                    const item = markers[code];
                    const visible = filter === 'semua' || item.status === filter;
                    if (visible) { item.marker.addTo(map); shown.push(item.marker.getLatLng()); } else { item.marker.remove(); }
                });
                map.closePopup();
                if (shown.length) { map.flyToBounds(L.latLngBounds(shown), { padding: [30, 30], maxZoom: 14, duration: 0.6 }); }
            });
        });

        // Laporan terbaru: terbang ke pinnya lalu buka popup
        document.querySelectorAll('.landing-report').forEach(function (row) {
            row.addEventListener('click', function () {
                const item = markers[row.dataset.code];
                if (!item) { return; }
                if (!map.hasLayer(item.marker)) { item.marker.addTo(map); }
                map.flyTo(item.marker.getLatLng(), 15, { duration: 0.7 });
                map.once('moveend', function () { item.marker.openPopup(); });
                document.getElementById('landingMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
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

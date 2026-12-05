{{--
    Peta laporan & fasilitas (PRD halaman 3 dan 12).
    $mode: 'public' (pengunjung) atau 'warga' (login: ada filter "Laporan saya" + aksi Dukung langsung).
    Peta publik tidak menampilkan laporan Menunggu dicek dan Ditolak (PRD bagian 8).
--}}
@php
    $isWarga = ($mode ?? 'public') === 'warga';

    // ===== Data contoh. Nanti diganti dengan query laporan & tabel facilities. =====
    $reports = [
        ['id' => 'TN-20261202-0004', 'lat' => -6.9867, 'lng' => 110.4096, 'status' => 'menunggu', 'category' => 'saluran_air', 'address' => 'Jl. Pandanaran, Semarang Tengah', 'landmark' => 'Selokan depan ruko dekat lampu merah', 'date' => '2 Des 2026', 'supports' => 0, 'mine' => true],
        ['id' => 'TN-20261201-0018', 'lat' => -6.9930, 'lng' => 110.4170, 'status' => 'diproses', 'category' => 'fasilitas_umum', 'address' => 'Taman Indonesia Kaya, Candisari', 'landmark' => 'Dekat bangku sisi timur panggung', 'date' => '1 Des 2026', 'supports' => 5, 'mine' => true],
        ['id' => 'TN-20261201-0011', 'lat' => -6.9890, 'lng' => 110.4135, 'status' => 'diverifikasi', 'category' => 'tumpukan_liar', 'address' => 'Jl. Pandanaran II, Semarang Tengah', 'landmark' => 'Sebelah halte BRT Pandanaran', 'date' => '1 Des 2026', 'supports' => 6, 'mine' => false],
        ['id' => 'TN-20261130-0013', 'lat' => -6.9790, 'lng' => 110.4140, 'status' => 'diverifikasi', 'category' => 'saluran_air', 'address' => 'Jl. Pemuda, Semarang Tengah', 'landmark' => 'Seberang halte Balai Kota', 'date' => '30 Nov 2026', 'supports' => 3, 'mine' => true],
        ['id' => 'TN-20261128-0042', 'lat' => -6.9904, 'lng' => 110.4229, 'status' => 'tuntas', 'category' => 'tumpukan_liar', 'address' => 'Simpang Lima, Semarang Selatan', 'landmark' => 'Pos penyeberangan sisi timur', 'date' => '28 Nov 2026', 'supports' => 12, 'mine' => true],
        ['id' => 'TN-20261130-0021', 'lat' => -6.9686, 'lng' => 110.4278, 'status' => 'diproses', 'category' => 'fasilitas_umum', 'address' => 'Kawasan Kota Lama, Semarang Utara', 'landmark' => 'Samping taman Srigunting', 'date' => '30 Nov 2026', 'supports' => 9, 'mine' => false],
        ['id' => 'TN-20261127-0016', 'lat' => -7.0516, 'lng' => 110.4381, 'status' => 'tuntas', 'category' => 'tumpukan_liar', 'address' => 'Jl. Prof. Soedarto, Tembalang', 'landmark' => 'Dekat bundaran kampus Undip', 'date' => '27 Nov 2026', 'supports' => 8, 'mine' => false],
        ['id' => 'TN-20261129-0030', 'lat' => -7.0560, 'lng' => 110.4330, 'status' => 'diverifikasi', 'category' => 'tempat_sampah_rusak', 'address' => 'Taman Undip, Tembalang', 'landmark' => 'Pintu masuk sisi selatan taman', 'date' => '29 Nov 2026', 'supports' => 2, 'mine' => false],
        ['id' => 'TN-20261126-0008', 'lat' => -6.9930, 'lng' => 110.3500, 'status' => 'diproses', 'category' => 'saluran_air', 'address' => 'Jl. Prof. Hamka, Ngaliyan', 'landmark' => 'Depan ruko Ngaliyan Square', 'date' => '26 Nov 2026', 'supports' => 4, 'mine' => false],
        ['id' => 'TN-20261125-0031', 'lat' => -6.9960, 'lng' => 110.4110, 'status' => 'tuntas', 'category' => 'tempat_sampah_rusak', 'address' => 'Jl. Menteri Supeno, Semarang Selatan', 'landmark' => 'Trotoar depan SMA Negeri 1', 'date' => '25 Nov 2026', 'supports' => 4, 'mine' => true],
        ['id' => 'TN-20261124-0019', 'lat' => -6.9620, 'lng' => 110.4010, 'status' => 'diverifikasi', 'category' => 'tumpukan_liar', 'address' => 'Jl. Arteri Yos Sudarso, Semarang Utara', 'landmark' => 'Bahu jalan dekat jembatan layang', 'date' => '24 Nov 2026', 'supports' => 1, 'mine' => false],
        ['id' => 'TN-20261129-0004', 'lat' => -6.9775, 'lng' => 110.4210, 'status' => 'ditolak', 'category' => 'saluran_air', 'address' => 'Jl. Gajahmada, Semarang Tengah', 'landmark' => 'Pertigaan lampu merah Gajahmada', 'date' => '29 Nov 2026', 'supports' => 0, 'mine' => true],
    ];

    $facilities = [
        ['id' => 'F-01', 'lat' => -6.9725, 'lng' => 110.4300, 'type' => 'tps', 'name' => 'TPS Pasar Johar', 'address' => 'Kauman, Semarang Tengah'],
        ['id' => 'F-02', 'lat' => -6.9990, 'lng' => 110.4260, 'type' => 'bank_sampah', 'name' => 'Bank Sampah Resik Becik', 'address' => 'Pleburan, Semarang Selatan'],
        ['id' => 'F-03', 'lat' => -7.0450, 'lng' => 110.4410, 'type' => 'daur_ulang', 'name' => 'Rumah Daur Ulang Tembalang', 'address' => 'Bulusan, Tembalang'],
        ['id' => 'F-04', 'lat' => -6.9850, 'lng' => 110.4060, 'type' => 'tempat_sampah', 'name' => 'Tempat sampah terpilah Pandanaran', 'address' => 'Randusari, Semarang Selatan'],
        ['id' => 'F-05', 'lat' => -6.9640, 'lng' => 110.4180, 'type' => 'tps', 'name' => 'TPS Bandarharjo', 'address' => 'Bandarharjo, Semarang Utara'],
        ['id' => 'F-06', 'lat' => -7.0050, 'lng' => 110.3600, 'type' => 'bank_sampah', 'name' => 'Bank Sampah Ngaliyan Asri', 'address' => 'Tambakaji, Ngaliyan'],
    ];

    // Peta publik: laporan Menunggu dicek dan Ditolak disembunyikan
    if (! $isWarga) {
        $reports = array_values(array_filter($reports, fn (array $r): bool => ! in_array($r['status'], ['menunggu', 'ditolak'], true)));
    }

    $categories = [
        'tumpukan_liar' => 'Tumpukan sampah liar',
        'saluran_air' => 'Sampah di saluran air/sungai',
        'fasilitas_umum' => 'Sampah berserakan di fasilitas umum',
        'tempat_sampah_rusak' => 'Tempat sampah umum rusak atau kurang',
    ];
    $statuses = $isWarga
        ? ['menunggu' => 'Menunggu dicek', 'diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'tuntas' => 'Tuntas', 'ditolak' => 'Ditolak']
        : ['diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'tuntas' => 'Tuntas'];
    $facilityTypes = [
        'tps' => ['TPS', 'ph-warehouse'],
        'bank_sampah' => ['Bank sampah', 'ph-bank'],
        'daur_ulang' => ['Daur ulang', 'ph-recycle'],
        'tempat_sampah' => ['Tempat sampah umum', 'ph-trash-simple'],
    ];
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

<div class="map-explorer">
    {{-- ===== Panel kiri: header ringkas + tab Upvote/Laporan/Fasilitas + daftar lega ===== --}}
    <aside class="map-panel">
        <div class="map-panel-head">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                <h1 class="page-title mb-0" style="font-size: 1.375rem;">Peta laporan</h1>
                @if ($isWarga)
                    <div>
                        <input type="checkbox" class="btn-check" id="mineOnly">
                        <label class="btn btn-outline-primary btn-sm py-1 px-3" for="mineOnly" style="min-height: 36px; font-size: .8125rem;">
                            <i class="ph-bold ph-user"></i>Laporan saya
                        </label>
                    </div>
                @endif
            </div>
            <p class="text-caption text-secondary mb-2">
                @if ($isWarga)
                    Cek titik sampah di sekitarmu dan bantu dukung supaya lebih cepat ditangani.
                @else
                    Pantau laporan warga dan dukung titik yang perlu diprioritaskan.
                @endif
            </p>

            {{-- Tab utama: menonjolkan fitur kolaborasi Upvote menggantikan tombol "Semua" --}}
            <div class="seg-toggle map-mode-tabs mb-2" role="group" aria-label="Mode tampilan peta">
                <button type="button" class="is-active" data-show="upvote">
                    <i class="ph-bold ph-hand-heart"></i>Bantu dukung
                </button>
                <button type="button" data-show="reports">
                    <i class="ph-bold ph-map-pin"></i>Laporan
                </button>
                <button type="button" data-show="facilities">
                    <i class="ph-bold ph-recycle"></i>Fasilitas
                </button>
            </div>

            {{-- Filter ringkas 1 baris (tidak makan ruang seperti deretan titik warna sebelumnya) --}}
            <div class="row g-2" id="reportFilterRow">
                <div class="col-6" id="statusSelectWrap">
                    <label for="statusFilter" class="visually-hidden">Status laporan</label>
                    <select id="statusFilter" class="form-select form-select-sm map-compact-select">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6" id="categorySelectWrap">
                    <label for="categoryFilter" class="visually-hidden">Kategori</label>
                    <select id="categoryFilter" class="form-select form-select-sm map-compact-select">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Daftar titik yang jauh lebih lega & menonjolkan detail + jumlah dukungan --}}
        <div class="map-panel-list">
            <div class="d-flex justify-content-between align-items-center gap-2 px-1 mb-2">
                <div>
                    <span class="small fw-bold" style="color: var(--tn-ink);" id="resultCount" aria-live="polite"></span>
                    <span class="text-caption text-secondary d-block" id="modeHint">Urut dari dukungan terbanyak</span>
                </div>
                <button type="button" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none" id="resetFilters" style="min-height: auto;">Atur ulang</button>
            </div>
            <ul class="list-unstyled d-flex flex-column gap-2 mb-0" id="placeList"></ul>
            <div class="empty-state py-4 d-none" id="emptyList">
                <span class="icon-circle mb-2"><i class="ph ph-map-pin-line"></i></span>
                <div class="fw-semibold">Tidak ada titik yang cocok</div>
                <div class="small text-secondary">Coba ubah pilihan tab atau filternya.</div>
            </div>
        </div>
    </aside>

    {{-- ===== Peta (Ukuran proporsional & tidak kejauhan) ===== --}}
    <section class="map-stage">
        <div id="exploreMap" class="w-100 h-100" role="region" aria-label="Peta laporan dan fasilitas Kota Semarang"></div>

        <div class="map-stage-top">
            <div class="seg-toggle seg-toggle-light" role="group" aria-label="Tampilan peta">
                <button type="button" class="is-active" data-layer="map">Peta</button>
                <button type="button" data-layer="satellite">Satelit</button>
            </div>
        </div>

        {{-- Legenda: bawaan tertutup supaya peta bersih & tidak makan ruang --}}
        <div class="map-legend" aria-label="Legenda warna pin">
            <button type="button" class="map-legend-toggle" id="legendToggle" aria-expanded="false">
                <i class="ph-bold ph-palette"></i>Info warna pin
            </button>
            <div class="map-legend-body d-none" id="legendBody">
                @foreach ($statuses as $key => $label)
                    <div class="legend-row"><span class="mini-pin status-{{ $key }} legend-pin"><i class="ph-fill ph-map-pin"></i></span>{{ $label }}</div>
                @endforeach
                @foreach ($facilityTypes as $key => [$label, $icon])
                    <div class="legend-row"><span class="fac-pin legend-pin"><i class="ph-bold {{ $icon }}"></i></span>{{ $label }}</div>
                @endforeach
            </div>
        </div>

        {{-- Panel detail titik saat pin atau baris diklik --}}
        <div class="place-detail d-none" id="placeDetail" role="dialog" aria-labelledby="detailTitle">
            <button type="button" class="place-detail-close" id="closeDetail" aria-label="Tutup"><i class="ph-bold ph-x"></i></button>
            <div class="place-detail-photo" id="detailPhoto"></div>
            <div class="p-3">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <span id="detailBadge"></span>
                    <span class="text-caption text-secondary" id="detailDate"></span>
                </div>
                <h2 class="report-row-title mb-1" id="detailTitle" style="font-size: 1.0625rem;"></h2>
                <div class="small text-secondary mb-1" id="detailAddress"></div>
                <div class="text-caption mb-2" style="color: #4A3A00;" id="detailLandmark"></div>
                <div class="upvote-inline-bar mb-3" id="detailSupportBox"></div>
                <div class="d-flex gap-2" id="detailActions"></div>
            </div>
        </div>
    </section>
</div>

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const isWarga = @json($isWarga);
            const reports = @json($reports);
            const facilities = @json($facilities);
            const categories = @json($categories);
            const facilityTypes = @json($facilityTypes);
            const STATUS = {
                menunggu: ['Menunggu dicek', 'ph-clock'], diverifikasi: ['Diverifikasi', 'ph-shield-check'],
                diproses: ['Diproses', 'ph-truck'], tuntas: ['Tuntas', 'ph-check-circle'], ditolak: ['Ditolak', 'ph-x-circle'],
            };
            const detailUrl = @json($isWarga ? url('/laporan') : null);
            const loginUrl = @json(route('login'));
            const photoUrl = @json(asset('images/hero.jpg'));

            const state = { show: 'upvote', status: '', category: '', mine: false, selected: null };

            // ---------- Peta ----------
            const map = L.map('exploreMap', { zoomControl: false, scrollWheelZoom: true }).setView([-6.992, 110.415], 13);
            L.control.zoom({ position: 'bottomright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(map);
            const layers = {
                map: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap', maxZoom: 19 }),
                satellite: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: 'Citra &copy; Esri', maxZoom: 19 }),
            };
            layers.map.addTo(map);
            document.querySelectorAll('[data-layer]').forEach(function (button) {
                button.addEventListener('click', function () {
                    Object.values(layers).forEach(function (layer) { map.removeLayer(layer); });
                    layers[button.dataset.layer].addTo(map);
                    document.querySelectorAll('[data-layer]').forEach(function (b) { b.classList.toggle('is-active', b === button); });
                });
            });

            // Lokasiku
            const Locate = L.Control.extend({
                options: { position: 'bottomright' },
                onAdd: function () {
                    const button = L.DomUtil.create('button', 'map-locate');
                    button.type = 'button';
                    button.title = 'Pusatkan ke lokasiku';
                    button.setAttribute('aria-label', 'Pusatkan ke lokasiku');
                    button.innerHTML = '<i class="ph-bold ph-crosshair"></i>';
                    L.DomEvent.disableClickPropagation(button);
                    L.DomEvent.on(button, 'click', function () {
                        if (!navigator.geolocation) { return; }
                        navigator.geolocation.getCurrentPosition(function (p) {
                            const here = [p.coords.latitude, p.coords.longitude];
                            map.flyTo(here, 15);
                            L.circleMarker(here, { radius: 8, color: '#FFFFFF', weight: 3, fillColor: '#064E44', fillOpacity: 1 }).addTo(map);
                        });
                    });
                    return button;
                },
            });
            new Locate().addTo(map);

            // ---------- Titik ----------
            const items = [];
            reports.forEach(function (r) {
                const icon = L.divIcon({ className: '', iconSize: [36, 36], iconAnchor: [18, 18],
                    html: '<span class="mini-pin status-' + r.status + (r.mine ? ' is-mine' : '') + '"><i class="ph-fill ph-map-pin"></i></span>' });
                items.push({ kind: 'report', data: r, marker: L.marker([r.lat, r.lng], { icon: icon, title: categories[r.category] }) });
            });
            facilities.forEach(function (f) {
                const icon = L.divIcon({ className: '', iconSize: [34, 34], iconAnchor: [17, 17],
                    html: '<span class="fac-pin"><i class="ph-bold ' + facilityTypes[f.type][1] + '"></i></span>' });
                items.push({ kind: 'facility', data: f, marker: L.marker([f.lat, f.lng], { icon: icon, title: f.name }) });
            });
            items.forEach(function (item) {
                item.marker.on('click', function () { select(item, false); });
            });

            function canUpvoteReport(r) {
                return !r.mine && ['diverifikasi', 'diproses'].includes(r.status);
            }

            function visible(item) {
                if (state.show === 'facilities') {
                    return item.kind === 'facility';
                }
                if (item.kind !== 'report') {
                    return false;
                }
                const r = item.data;
                if (state.show === 'upvote') {
                    // Tab Bantu dukung: fokus ke laporan aktif warga lain yang bisa didukung
                    if (!canUpvoteReport(r)) { return false; }
                    if (state.status && r.status !== state.status) { return false; }
                    if (state.category && r.category !== state.category) { return false; }
                    return true;
                }
                // Tab Laporan: semua laporan sesuai filter status / kategori / milik sendiri
                if (state.status && r.status !== state.status) { return false; }
                if (state.category && r.category !== state.category) { return false; }
                if (state.mine && !r.mine) { return false; }
                return true;
            }

            function upvoteReport(r) {
                if (r.supported) { return; }
                r.supported = true;
                r.supports++;
                if (state.selected && state.selected.data === r) {
                    select(state.selected, false);
                } else {
                    render();
                }
            }

            // ---------- Sinkronisasi Filter Bar & Petunjuk ----------
            function syncControls() {
                const filterRow = document.getElementById('reportFilterRow');
                const statusSelect = document.getElementById('statusFilter');
                const hint = document.getElementById('modeHint');

                filterRow.classList.toggle('d-none', state.show === 'facilities');

                // Pada tab Bantu dukung, batasi opsi status hanya yang aktif bisa didukung
                Array.from(statusSelect.options).forEach(function (opt) {
                    if (!opt.value) { return; }
                    opt.hidden = state.show === 'upvote' && !['diverifikasi', 'diproses'].includes(opt.value);
                });
                if (state.show === 'upvote' && state.status && !['diverifikasi', 'diproses'].includes(state.status)) {
                    state.status = '';
                    statusSelect.value = '';
                }

                statusSelect.classList.toggle('is-filtered', state.status !== '');
                document.getElementById('categoryFilter').classList.toggle('is-filtered', state.category !== '');

                if (state.show === 'upvote') {
                    hint.textContent = 'Urut dari dukungan warga terbanyak · klik titik untuk cek & dukung';
                } else if (state.show === 'reports') {
                    hint.textContent = state.mine ? 'Menampilkan laporan pribadimu' : 'Semua laporan warga di peta';
                } else {
                    hint.textContent = 'TPS, bank sampah, daur ulang, & tempat sampah umum';
                }
            }

            // ---------- Daftar ----------
            const list = document.getElementById('placeList');
            function render() {
                syncControls();
                list.innerHTML = '';

                const shownItems = [];
                items.forEach(function (item) {
                    const show = visible(item);
                    if (show && !map.hasLayer(item.marker)) { item.marker.addTo(map); }
                    if (!show && map.hasLayer(item.marker)) { map.removeLayer(item.marker); }
                    if (show) { shownItems.push(item); }
                });

                // Di tab Bantu dukung, urutkan berdasarkan dukungan terbanyak agar kolaborasi menonjol
                if (state.show === 'upvote') {
                    shownItems.sort(function (a, b) { return b.data.supports - a.data.supports; });
                }

                shownItems.forEach(function (item) {
                    const li = document.createElement('li');
                    const row = document.createElement('div');
                    row.className = 'place-card' + (state.selected === item ? ' is-selected' : '');

                    if (item.kind === 'report') {
                        const r = item.data;
                        const s = STATUS[r.status];
                        const supportable = canUpvoteReport(r);

                        row.innerHTML = '<div class="place-card-main" role="button" tabindex="0">'
                            + '<span class="mini-pin status-' + r.status + ' place-row-pin"><i class="ph-fill ph-map-pin"></i></span>'
                            + '<div class="flex-grow-1 min-w-0">'
                            +   '<div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">'
                            +     '<span class="badge-status status-' + r.status + '"><i class="ph-bold ' + s[1] + '"></i>' + s[0] + '</span>'
                            +     '<span class="place-upvote-badge ' + (r.supports >= 5 ? 'is-hot' : '') + '"><i class="ph-bold ph-hand-heart"></i>' + r.supports + ' dukungan</span>'
                            +   '</div>'
                            +   '<div class="place-card-title"></div>'
                            +   '<div class="place-card-address"></div>'
                            + '</div>'
                            + '</div>';

                        row.querySelector('.place-card-title').textContent = categories[r.category] + (r.mine ? ' · Laporanmu' : '');
                        row.querySelector('.place-card-address').textContent = r.address + (r.landmark ? ' (' + r.landmark + ')' : '');

                        const mainTrigger = row.querySelector('.place-card-main');
                        mainTrigger.addEventListener('click', function () { select(item, true); });
                        mainTrigger.addEventListener('keydown', function (e) {
                            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(item, true); }
                        });

                        // Tombol aksi kolaborasi langsung di kartu daftar bila di tab Bantu dukung / bisa didukung
                        if (supportable) {
                            const foot = document.createElement('div');
                            foot.className = 'place-card-foot';
                            if (isWarga) {
                                const upBtn = document.createElement('button');
                                upBtn.type = 'button';
                                upBtn.className = 'btn btn-sm ' + (r.supported ? 'btn-outline-primary is-supported' : 'btn-support') + ' py-1 px-3';
                                upBtn.style.minHeight = '34px';
                                upBtn.disabled = !!r.supported;
                                upBtn.innerHTML = r.supported
                                    ? '<i class="ph-bold ph-check-circle"></i>Didukung'
                                    : '<i class="ph-bold ph-hand-heart"></i>Bantu dukung';
                                upBtn.addEventListener('click', function (e) {
                                    e.stopPropagation();
                                    upvoteReport(r);
                                });
                                foot.appendChild(upBtn);

                                const previewBtn = document.createElement('button');
                                previewBtn.type = 'button';
                                previewBtn.className = 'btn btn-link btn-sm p-0 text-decoration-none fw-semibold';
                                previewBtn.style.minHeight = 'auto';
                                previewBtn.innerHTML = 'Preview titik <i class="ph-bold ph-arrow-right"></i>';
                                previewBtn.addEventListener('click', function () { select(item, true); });
                                foot.appendChild(previewBtn);
                            } else {
                                const loginLink = document.createElement('a');
                                loginLink.href = loginUrl;
                                loginLink.className = 'small fw-semibold text-decoration-none';
                                loginLink.innerHTML = '<i class="ph-bold ph-hand-heart"></i> Masuk untuk bantu dukung';
                                foot.appendChild(loginLink);
                            }
                            row.appendChild(foot);
                        }
                    } else {
                        row.innerHTML = '<div class="place-card-main" role="button" tabindex="0">'
                            + '<span class="fac-pin place-row-pin"><i class="ph-bold ' + facilityTypes[item.data.type][1] + '"></i></span>'
                            + '<div class="flex-grow-1 min-w-0">'
                            +   '<span class="text-caption fw-bold text-uppercase" style="color: var(--tn-primary);">' + facilityTypes[item.data.type][0] + '</span>'
                            +   '<div class="place-card-title"></div>'
                            +   '<div class="place-card-address"></div>'
                            + '</div>'
                            + '</div>';
                        row.querySelector('.place-card-title').textContent = item.data.name;
                        row.querySelector('.place-card-address').textContent = item.data.address;
                        row.querySelector('.place-card-main').addEventListener('click', function () { select(item, true); });
                    }

                    row.addEventListener('mouseenter', function () { highlight(item, true); });
                    row.addEventListener('mouseleave', function () { highlight(item, false); });
                    li.appendChild(row);
                    list.appendChild(li);
                });

                const unitWord = state.show === 'facilities' ? 'fasilitas' : (state.show === 'upvote' ? 'laporan perlu dukungan' : 'laporan');
                document.getElementById('resultCount').textContent = shownItems.length + ' ' + unitWord + ' ditampilkan';
                document.getElementById('emptyList').classList.toggle('d-none', shownItems.length > 0);
                if (state.selected && !visible(state.selected)) { closeDetail(); }
            }

            function highlight(item, on) {
                const el = item.marker.getElement();
                if (el) { el.classList.toggle('is-active', on); }
            }

            // ---------- Panel detail titik di atas peta ----------
            const detail = document.getElementById('placeDetail');
            function select(item, fly) {
                state.selected = item;
                if (fly) { map.flyTo(item.marker.getLatLng(), Math.max(map.getZoom(), 15), { duration: 0.5 }); }
                const d = item.data;
                const photo = document.getElementById('detailPhoto');
                const landmarkEl = document.getElementById('detailLandmark');
                const supportBox = document.getElementById('detailSupportBox');
                const actions = document.getElementById('detailActions');
                actions.innerHTML = '';

                if (item.kind === 'report') {
                    const s = STATUS[d.status];
                    photo.style.backgroundImage = 'url(' + photoUrl + ')';
                    photo.classList.remove('is-facility');
                    photo.innerHTML = '<span class="evidence-tag">' + d.id + '</span>';
                    document.getElementById('detailBadge').innerHTML = '<span class="badge-status status-' + d.status + '"><i class="ph-bold ' + s[1] + '"></i>' + s[0] + '</span>';
                    document.getElementById('detailDate').textContent = d.date;
                    document.getElementById('detailTitle').textContent = categories[d.category] + (d.mine ? ' (Laporanmu)' : '');
                    document.getElementById('detailAddress').textContent = d.address;
                    landmarkEl.textContent = d.landmark ? 'Patokan: ' + d.landmark : '';
                    landmarkEl.classList.toggle('d-none', !d.landmark);

                    supportBox.classList.remove('d-none');
                    supportBox.innerHTML = '<i class="ph-bold ph-hand-heart"></i> <strong>' + d.supports + ' warga</strong> mendukung laporan ini';

                    if (isWarga) {
                        if (canUpvoteReport(d)) {
                            const support = document.createElement('button');
                            support.type = 'button';
                            support.className = 'btn btn-sm ' + (d.supported ? 'btn-outline-primary' : 'btn-primary') + ' flex-grow-1';
                            support.disabled = !!d.supported;
                            support.innerHTML = d.supported
                                ? '<i class="ph-bold ph-check-circle"></i>Didukung'
                                : '<i class="ph-bold ph-hand-heart"></i>Dukung';
                            support.addEventListener('click', function () { upvoteReport(d); });
                            actions.appendChild(support);
                        }
                        const link = document.createElement('a');
                        link.href = detailUrl + '/' + d.id;
                        link.className = 'btn btn-sm btn-outline-primary flex-grow-1';
                        link.textContent = 'Detail lengkap';
                        actions.appendChild(link);
                    } else {
                        const login = document.createElement('a');
                        login.href = loginUrl;
                        login.className = 'btn btn-sm btn-primary flex-grow-1';
                        login.innerHTML = '<i class="ph-bold ph-hand-heart"></i>Masuk untuk mendukung';
                        actions.appendChild(login);
                    }
                } else {
                    photo.style.backgroundImage = '';
                    photo.classList.add('is-facility');
                    photo.innerHTML = '<i class="ph ' + facilityTypes[d.type][1] + '"></i>';
                    document.getElementById('detailBadge').innerHTML = '<span class="badge-status status-tuntas"><i class="ph-bold ' + facilityTypes[d.type][1] + '"></i>' + facilityTypes[d.type][0] + '</span>';
                    document.getElementById('detailDate').textContent = '';
                    document.getElementById('detailTitle').textContent = d.name;
                    document.getElementById('detailAddress').textContent = d.address;
                    landmarkEl.classList.add('d-none');
                    supportBox.classList.add('d-none');

                    const route = document.createElement('a');
                    route.href = 'https://www.google.com/maps/dir/?api=1&destination=' + d.lat + ',' + d.lng;
                    route.target = '_blank';
                    route.rel = 'noopener';
                    route.className = 'btn btn-sm btn-outline-primary flex-grow-1';
                    route.innerHTML = '<i class="ph-bold ph-navigation-arrow"></i>Rute ke sini';
                    actions.appendChild(route);
                }
                detail.classList.remove('d-none');
                render();
            }
            function closeDetail() {
                state.selected = null;
                detail.classList.add('d-none');
                render();
            }
            document.getElementById('closeDetail').addEventListener('click', closeDetail);
            map.on('click', function () { if (state.selected) { closeDetail(); } });

            // ---------- Event Filter ----------
            const mineOnly = document.getElementById('mineOnly');
            document.querySelectorAll('[data-show]').forEach(function (button) {
                button.addEventListener('click', function () {
                    state.show = button.dataset.show;
                    if (state.show !== 'reports' && mineOnly && mineOnly.checked) {
                        mineOnly.checked = false;
                        state.mine = false;
                    }
                    document.querySelectorAll('[data-show]').forEach(function (b) { b.classList.toggle('is-active', b === button); });
                    render();
                });
            });
            document.getElementById('statusFilter').addEventListener('change', function (event) {
                state.status = event.target.value;
                render();
            });
            document.getElementById('categoryFilter').addEventListener('change', function (event) {
                state.category = event.target.value;
                render();
            });
            if (mineOnly) {
                mineOnly.addEventListener('change', function () {
                    state.mine = mineOnly.checked;
                    if (state.mine) {
                        // Otomatis buka tab Laporan saat melihat Laporan saya
                        state.show = 'reports';
                        document.querySelectorAll('[data-show]').forEach(function (b) { b.classList.toggle('is-active', b.dataset.show === 'reports'); });
                    }
                    render();
                });
            }
            document.getElementById('resetFilters').addEventListener('click', function () {
                state.show = 'upvote';
                state.status = '';
                state.category = '';
                state.mine = false;
                document.querySelectorAll('[data-show]').forEach(function (b) { b.classList.toggle('is-active', b.dataset.show === 'upvote'); });
                document.getElementById('statusFilter').value = '';
                document.getElementById('categoryFilter').value = '';
                if (mineOnly) { mineOnly.checked = false; }
                render();
            });

            // Legenda warna pin tertutup secara bawaan agar tidak menutupi peta
            const legendToggle = document.getElementById('legendToggle');
            const legendBody = document.getElementById('legendBody');
            legendToggle.addEventListener('click', function () {
                const open = legendBody.classList.contains('d-none');
                legendBody.classList.toggle('d-none', !open);
                legendToggle.setAttribute('aria-expanded', String(open));
            });

            render();
            setTimeout(function () { map.invalidateSize(); }, 200);
        })();
    </script>
@endpush

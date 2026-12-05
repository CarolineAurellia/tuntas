{{--
    Peta laporan & fasilitas (PRD halaman 3 dan 12).
    $mode: 'public' (pengunjung) atau 'warga' (login: ada filter "Laporan saya" + tombol Dukung).
    Peta publik tidak menampilkan laporan Menunggu dicek dan Ditolak (PRD bagian 8).
--}}
@php
    $isWarga = ($mode ?? 'public') === 'warga';

    // ===== Data contoh. Nanti diganti dengan query laporan & tabel facilities. =====
    $reports = [
        ['id' => 'TN-20261202-0004', 'lat' => -6.9867, 'lng' => 110.4096, 'status' => 'menunggu', 'category' => 'saluran_air', 'address' => 'Jl. Pandanaran, Semarang Tengah', 'date' => '2 Des 2026', 'supports' => 0, 'mine' => true],
        ['id' => 'TN-20261201-0018', 'lat' => -6.9930, 'lng' => 110.4170, 'status' => 'diproses', 'category' => 'fasilitas_umum', 'address' => 'Taman Indonesia Kaya, Candisari', 'date' => '1 Des 2026', 'supports' => 5, 'mine' => true],
        ['id' => 'TN-20261201-0011', 'lat' => -6.9890, 'lng' => 110.4135, 'status' => 'diverifikasi', 'category' => 'tumpukan_liar', 'address' => 'Jl. Pandanaran II, Semarang Tengah', 'date' => '1 Des 2026', 'supports' => 6, 'mine' => false],
        ['id' => 'TN-20261130-0013', 'lat' => -6.9790, 'lng' => 110.4140, 'status' => 'diverifikasi', 'category' => 'saluran_air', 'address' => 'Jl. Pemuda, Semarang Tengah', 'date' => '30 Nov 2026', 'supports' => 3, 'mine' => true],
        ['id' => 'TN-20261128-0042', 'lat' => -6.9904, 'lng' => 110.4229, 'status' => 'tuntas', 'category' => 'tumpukan_liar', 'address' => 'Simpang Lima, Semarang Selatan', 'date' => '28 Nov 2026', 'supports' => 12, 'mine' => true],
        ['id' => 'TN-20261130-0021', 'lat' => -6.9686, 'lng' => 110.4278, 'status' => 'diproses', 'category' => 'fasilitas_umum', 'address' => 'Kawasan Kota Lama, Semarang Utara', 'date' => '30 Nov 2026', 'supports' => 9, 'mine' => false],
        ['id' => 'TN-20261127-0016', 'lat' => -7.0516, 'lng' => 110.4381, 'status' => 'tuntas', 'category' => 'tumpukan_liar', 'address' => 'Jl. Prof. Soedarto, Tembalang', 'date' => '27 Nov 2026', 'supports' => 8, 'mine' => false],
        ['id' => 'TN-20261129-0030', 'lat' => -7.0560, 'lng' => 110.4330, 'status' => 'diverifikasi', 'category' => 'tempat_sampah_rusak', 'address' => 'Taman Undip, Tembalang', 'date' => '29 Nov 2026', 'supports' => 2, 'mine' => false],
        ['id' => 'TN-20261126-0008', 'lat' => -6.9930, 'lng' => 110.3500, 'status' => 'diproses', 'category' => 'saluran_air', 'address' => 'Jl. Prof. Hamka, Ngaliyan', 'date' => '26 Nov 2026', 'supports' => 4, 'mine' => false],
        ['id' => 'TN-20261125-0031', 'lat' => -6.9960, 'lng' => 110.4110, 'status' => 'tuntas', 'category' => 'tempat_sampah_rusak', 'address' => 'Jl. Menteri Supeno, Semarang Selatan', 'date' => '25 Nov 2026', 'supports' => 4, 'mine' => true],
        ['id' => 'TN-20261124-0019', 'lat' => -6.9620, 'lng' => 110.4010, 'status' => 'diverifikasi', 'category' => 'tumpukan_liar', 'address' => 'Jl. Arteri Yos Sudarso, Semarang Utara', 'date' => '24 Nov 2026', 'supports' => 1, 'mine' => false],
        ['id' => 'TN-20261129-0004', 'lat' => -6.9775, 'lng' => 110.4210, 'status' => 'ditolak', 'category' => 'saluran_air', 'address' => 'Jl. Gajahmada, Semarang Tengah', 'date' => '29 Nov 2026', 'supports' => 0, 'mine' => true],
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
    {{-- ===== Panel kiri: filter + daftar ===== --}}
    <aside class="map-panel">
        <div class="map-panel-head">
            <h1 class="page-title mb-1" style="font-size: 1.75rem;">Peta laporan</h1>
            <p class="small text-secondary mb-3">
                @if ($isWarga)
                    Lihat laporan di sekitarmu dan dukung yang sudah ada.
                @else
                    Laporan yang sudah dicek petugas di seluruh Kota Semarang.
                @endif
            </p>

            {{-- Jenis titik --}}
            <div class="seg-toggle mb-3" role="group" aria-label="Jenis titik">
                <button type="button" class="is-active" data-show="all">Semua</button>
                <button type="button" data-show="reports">Laporan</button>
                <button type="button" data-show="facilities">Fasilitas</button>
            </div>

            {{-- Status --}}
            <div class="small fw-semibold mb-2" style="color: var(--tn-ink);">Status laporan</div>
            <div class="d-flex flex-wrap gap-2 mb-3" id="statusFilters">
                @foreach ($statuses as $key => $label)
                    <button type="button" class="filter-chip status-{{ $key }} is-on" data-status="{{ $key }}" aria-pressed="true">
                        <span class="filter-dot"></span>{{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="row g-2 mb-2">
                <div class="col">
                    <label for="categoryFilter" class="visually-hidden">Kategori</label>
                    <select id="categoryFilter" class="form-select form-select-sm">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($isWarga)
                    <div class="col-auto">
                        <input type="checkbox" class="btn-check" id="mineOnly">
                        <label class="btn btn-outline-primary btn-sm px-3" for="mineOnly" style="min-height: 44px;"><i class="ph-bold ph-user"></i>Laporan saya</label>
                    </div>
                @endif
            </div>
        </div>

        {{-- Daftar (versi teks dari isi peta, juga untuk pembaca layar) --}}
        <div class="map-panel-list">
            <div class="d-flex justify-content-between align-items-center px-1 mb-2">
                <span class="small fw-semibold" style="color: var(--tn-ink);" id="resultCount" aria-live="polite"></span>
                <button type="button" class="btn btn-link btn-sm p-0 fw-semibold" id="resetFilters" style="min-height: auto;">Atur ulang</button>
            </div>
            <ul class="list-unstyled d-flex flex-column gap-2 mb-0" id="placeList"></ul>
            <div class="empty-state d-none" id="emptyList">
                <span class="icon-circle mb-2"><i class="ph ph-map-pin-line"></i></span>
                <div class="fw-semibold">Tidak ada titik yang cocok</div>
                <div class="small text-secondary">Coba ubah filternya.</div>
            </div>
        </div>
    </aside>

    {{-- ===== Peta ===== --}}
    <section class="map-stage">
        <div id="exploreMap" class="w-100 h-100" role="region" aria-label="Peta laporan dan fasilitas Kota Semarang"></div>

        <div class="map-stage-top">
            <div class="seg-toggle seg-toggle-light" role="group" aria-label="Tampilan peta">
                <button type="button" class="is-active" data-layer="map">Peta</button>
                <button type="button" data-layer="satellite">Satelit</button>
            </div>
        </div>

        {{-- Legenda --}}
        <div class="map-legend" aria-label="Legenda">
            <button type="button" class="map-legend-toggle" id="legendToggle" aria-expanded="false"><i class="ph-bold ph-info"></i>Legenda</button>
            <div class="map-legend-body" id="legendBody">
                @foreach ($statuses as $key => $label)
                    <div class="legend-row"><span class="mini-pin status-{{ $key }} legend-pin"><i class="ph-fill ph-map-pin"></i></span>{{ $label }}</div>
                @endforeach
                @foreach ($facilityTypes as $key => [$label, $icon])
                    <div class="legend-row"><span class="fac-pin legend-pin"><i class="ph-bold {{ $icon }}"></i></span>{{ $label }}</div>
                @endforeach
            </div>
        </div>

        {{-- Panel detail titik --}}
        <div class="place-detail d-none" id="placeDetail" role="dialog" aria-labelledby="detailTitle">
            <button type="button" class="place-detail-close" id="closeDetail" aria-label="Tutup"><i class="ph-bold ph-x"></i></button>
            <div class="place-detail-photo" id="detailPhoto"></div>
            <div class="p-3">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <span id="detailBadge"></span>
                    <span class="text-caption text-secondary" id="detailDate"></span>
                </div>
                <h2 class="report-row-title mb-1" id="detailTitle" style="font-size: 1.125rem;"></h2>
                <div class="small text-secondary mb-1" id="detailAddress"></div>
                <div class="small text-secondary mb-3" id="detailMeta"></div>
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

            const state = { show: 'all', statuses: new Set(Object.keys(@json($statuses))), category: '', mine: false, selected: null };

            // ---------- Peta ----------
            const map = L.map('exploreMap', { zoomControl: false, scrollWheelZoom: true }).setView([-6.995, 110.41], 13);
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

            function visible(item) {
                if (item.kind === 'report') {
                    if (state.show === 'facilities') { return false; }
                    if (!state.statuses.has(item.data.status)) { return false; }
                    if (state.category && item.data.category !== state.category) { return false; }
                    if (state.mine && !item.data.mine) { return false; }
                    return true;
                }
                return state.show !== 'reports' && !state.mine && !state.category;
            }

            // ---------- Daftar ----------
            const list = document.getElementById('placeList');
            function render() {
                list.innerHTML = '';
                let count = 0;
                items.forEach(function (item) {
                    const show = visible(item);
                    if (show && !map.hasLayer(item.marker)) { item.marker.addTo(map); }
                    if (!show && map.hasLayer(item.marker)) { map.removeLayer(item.marker); }
                    if (!show) { return; }
                    count++;
                    const li = document.createElement('li');
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'place-row' + (state.selected === item ? ' is-selected' : '');
                    if (item.kind === 'report') {
                        const s = STATUS[item.data.status];
                        button.innerHTML = '<span class="mini-pin status-' + item.data.status + ' place-row-pin"><i class="ph-fill ph-map-pin"></i></span>'
                            + '<span class="flex-grow-1 min-w-0"><span class="place-row-title"></span><span class="place-row-meta"></span></span>'
                            + '<span class="badge-status status-' + item.data.status + ' flex-shrink-0"><i class="ph-bold ' + s[1] + '"></i>' + s[0] + '</span>';
                        button.querySelector('.place-row-title').textContent = categories[item.data.category] + (item.data.mine ? ' · milikmu' : '');
                        button.querySelector('.place-row-meta').textContent = item.data.address + ' · ' + item.data.supports + ' dukungan';
                    } else {
                        button.innerHTML = '<span class="fac-pin place-row-pin"><i class="ph-bold ' + facilityTypes[item.data.type][1] + '"></i></span>'
                            + '<span class="flex-grow-1 min-w-0"><span class="place-row-title"></span><span class="place-row-meta"></span></span>';
                        button.querySelector('.place-row-title').textContent = item.data.name;
                        button.querySelector('.place-row-meta').textContent = facilityTypes[item.data.type][0] + ' · ' + item.data.address;
                    }
                    button.addEventListener('click', function () { select(item, true); });
                    button.addEventListener('mouseenter', function () { highlight(item, true); });
                    button.addEventListener('mouseleave', function () { highlight(item, false); });
                    li.appendChild(button);
                    list.appendChild(li);
                });
                document.getElementById('resultCount').textContent = count + ' titik ditampilkan';
                document.getElementById('emptyList').classList.toggle('d-none', count > 0);
                if (state.selected && !visible(state.selected)) { closeDetail(); }
            }

            function highlight(item, on) {
                const el = item.marker.getElement();
                if (el) { el.classList.toggle('is-active', on); }
            }

            // ---------- Panel detail ----------
            const detail = document.getElementById('placeDetail');
            function select(item, fly) {
                state.selected = item;
                if (fly) { map.flyTo(item.marker.getLatLng(), Math.max(map.getZoom(), 15), { duration: 0.6 }); }
                const d = item.data;
                const photo = document.getElementById('detailPhoto');
                const actions = document.getElementById('detailActions');
                actions.innerHTML = '';
                if (item.kind === 'report') {
                    const s = STATUS[d.status];
                    photo.style.backgroundImage = 'url(' + photoUrl + ')';
                    photo.classList.remove('is-facility');
                    photo.innerHTML = '';
                    document.getElementById('detailBadge').innerHTML = '<span class="badge-status status-' + d.status + '"><i class="ph-bold ' + s[1] + '"></i>' + s[0] + '</span>';
                    document.getElementById('detailDate').textContent = d.date;
                    document.getElementById('detailTitle').textContent = categories[d.category];
                    document.getElementById('detailAddress').textContent = d.address;
                    document.getElementById('detailMeta').textContent = d.id + ' · ' + d.supports + ' warga mendukung';
                    if (isWarga) {
                        if (!d.mine && ['menunggu', 'diverifikasi', 'diproses'].includes(d.status)) {
                            const support = document.createElement('button');
                            support.type = 'button';
                            support.className = 'btn btn-primary flex-grow-1';
                            support.innerHTML = '<i class="ph-bold ph-hand-heart"></i>Dukung';
                            // Penyimpanan dukungan (POST) dibuat menyusul
                            support.addEventListener('click', function () {
                                d.supports++;
                                support.disabled = true;
                                support.innerHTML = '<i class="ph-bold ph-check"></i>Didukung';
                                document.getElementById('detailMeta').textContent = d.id + ' · ' + d.supports + ' warga mendukung';
                                render();
                            });
                            actions.appendChild(support);
                        }
                        const link = document.createElement('a');
                        link.href = detailUrl + '/' + d.id;
                        link.className = 'btn btn-outline-primary flex-grow-1';
                        link.textContent = 'Lihat detail';
                        actions.appendChild(link);
                    } else {
                        const login = document.createElement('a');
                        login.href = loginUrl;
                        login.className = 'btn btn-primary flex-grow-1';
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
                    document.getElementById('detailMeta').textContent = 'Fasilitas pengelolaan sampah';
                    const route = document.createElement('a');
                    route.href = 'https://www.google.com/maps/dir/?api=1&destination=' + d.lat + ',' + d.lng;
                    route.target = '_blank';
                    route.rel = 'noopener';
                    route.className = 'btn btn-outline-primary flex-grow-1';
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

            // ---------- Filter ----------
            document.querySelectorAll('[data-show]').forEach(function (button) {
                button.addEventListener('click', function () {
                    state.show = button.dataset.show;
                    document.querySelectorAll('[data-show]').forEach(function (b) { b.classList.toggle('is-active', b === button); });
                    render();
                });
            });
            document.querySelectorAll('[data-status]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const key = chip.dataset.status;
                    if (state.statuses.has(key)) { state.statuses.delete(key); } else { state.statuses.add(key); }
                    chip.classList.toggle('is-on', state.statuses.has(key));
                    chip.setAttribute('aria-pressed', String(state.statuses.has(key)));
                    render();
                });
            });
            document.getElementById('categoryFilter').addEventListener('change', function (event) {
                state.category = event.target.value;
                render();
            });
            const mineOnly = document.getElementById('mineOnly');
            if (mineOnly) {
                mineOnly.addEventListener('change', function () { state.mine = mineOnly.checked; render(); });
            }
            document.getElementById('resetFilters').addEventListener('click', function () {
                state.show = 'all';
                state.category = '';
                state.mine = false;
                state.statuses = new Set(Object.keys(@json($statuses)));
                document.querySelectorAll('[data-show]').forEach(function (b) { b.classList.toggle('is-active', b.dataset.show === 'all'); });
                document.querySelectorAll('[data-status]').forEach(function (c) { c.classList.add('is-on'); c.setAttribute('aria-pressed', 'true'); });
                document.getElementById('categoryFilter').value = '';
                if (mineOnly) { mineOnly.checked = false; }
                render();
            });

            // Legenda bisa dilipat (di HP awalnya tertutup)
            const legendToggle = document.getElementById('legendToggle');
            const legendBody = document.getElementById('legendBody');
            function setLegend(open) {
                legendBody.classList.toggle('d-none', !open);
                legendToggle.setAttribute('aria-expanded', String(open));
            }
            setLegend(window.matchMedia('(min-width: 992px)').matches);
            legendToggle.addEventListener('click', function () { setLegend(legendBody.classList.contains('d-none')); });

            render();
            // Peta menyesuaikan ukuran setelah tata letak selesai
            setTimeout(function () { map.invalidateSize(); }, 200);
        })();
    </script>
@endpush

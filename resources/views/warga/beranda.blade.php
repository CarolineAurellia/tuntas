@extends('layouts.warga', ['title' => 'Beranda - Tuntas'])

@php
    $user = auth()->user();
    $nextTier = $user->nextTier();
    $lifetime = $user->lifetime_points ?? 0;
    $progress = $nextTier ? min(100, round($lifetime / $nextTier['points'] * 100)) : 100;
    $firstName = explode(' ', trim($user->name))[0];
    $hour = now()->hour;
    [$greeting, $greetingNote] = match (true) {
        $hour < 11 => ['Selamat pagi', 'Semoga hari Anda dimulai dengan lingkungan yang bersih.'],
        $hour < 15 => ['Selamat siang', 'Sedang di jalan? Sampah yang Anda lihat bisa langsung dilaporkan.'],
        $hour < 18 => ['Selamat sore', 'Sambil pulang, bantu kami melihat sudut kota yang perlu dibersihkan.'],
        default => ['Selamat malam', 'Terima kasih sudah ikut menjaga Semarang hari ini.'],
    };
    $isVolunteer = $user->role === 'relawan' || $user->is_volunteer;

    // Data laporan, sekitar, dan peringkat disiapkan ResidentController::beranda.
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content d-flex flex-column gap-3 gap-lg-4">
        @if (session('status'))
            <div class="d-flex align-items-center gap-2 rounded-4 px-3 py-2 status-tuntas fw-semibold order-0" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif


        {{-- 1. Sapaan + ajakan lapor (kartu hijau tua) dan saldo poin --}}
        <section class="row g-3 g-lg-4 order-0">
            <div class="col-lg-7 order-lg-1">
                <header class="greet-hero h-100">
                    <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                        <span class="greet-kicker">Mulai aksi Anda</span>
                        <a href="{{ route('warga.profil') }}" class="greet-profile" title="Buka profil">
                            <x-user-avatar :user="$user" class="greet-avatar" />
                            <span class="d-none d-sm-flex flex-column lh-sm">
                                <span class="fw-bold text-white">{{ $user->username ?? $user->name }}</span>
                                <span class="text-caption text-accent"><i class="ph-fill ph-medal"></i> {{ $user->tierTitle() }}</span>
                            </span>
                        </a>
                    </div>
                    <h1 class="greet-title mb-2">{{ $greeting }}, {{ $firstName }}</h1>
                    <p class="greet-text mb-1">{{ $greetingNote }} Cukup foto, detail laporan terisi otomatis, dan petugas yang menangani.</p>
                    <div class="greet-meta mb-3">{{ now()->locale('id')->translatedFormat('l, j F') }} · <i class="ph ph-map-pin"></i> {{ $district }}</div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('warga.lapor') }}" class="btn btn-accent px-4"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
                        <a href="{{ route('warga.dukung') }}" class="btn greet-btn-ghost px-3"><i class="ph-bold ph-hand-heart"></i>Bantu dukung</a>
                    </div>
                </header>
            </div>
            <div class="col-lg-5 order-lg-2">
                <a href="/poin" class="points-panel d-flex flex-column justify-content-between gap-3 h-100 text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between gap-3 pb-3" style="border-bottom: 1px solid rgba(255,255,255,.15);">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="small text-mint">Saldo poin</span>
                                @if ($weeklyPoints > 0)
                                    <span class="chip-dark">+{{ $weeklyPoints }} minggu ini</span>
                                @endif
                            </div>
                            <div class="display-num text-white" style="font-size: 2.25rem; line-height: 1;"><x-count-up :value="$user->points ?? 0" data-count-once="saldo-{{ $user->id }}" /></div>
                        </div>
                        <span class="points-coin"><i class="ph-bold ph-coins"></i></span>
                    </div>
                    <div class="points-stats">
                        <div>
                            <strong>#{{ $myRank }}</strong>
                            <span>peringkat bulan ini</span>
                        </div>
                        <div>
                            <strong>{{ $summary['tuntas'] }}</strong>
                            <span>laporan tuntas</span>
                        </div>
                        <div>
                            <strong>{{ $affordableRewards }}</strong>
                            <span>hadiah bisa ditukar</span>
                        </div>
                    </div>
                    @if ($nextReward)
                        <div class="points-next">
                            <span class="points-next-icon"><i class="ph {{ $nextReward['icon'] }}"></i></span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-block small text-mint">Hadiah berikutnya</span>
                                <span class="d-block fw-semibold text-white text-truncate">{{ $nextReward['name'] }}</span>
                            </span>
                            <span class="small fw-bold text-accent text-nowrap">{{ $nextReward['cost'] - $user->points }} poin lagi</span>
                        </div>
                    @endif
                    <div>
                        @if ($nextTier)
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-mint">Progres gelar · {{ $progress }}%</span>
                                <span class="text-accent fw-semibold">{{ $nextTier['points'] - $lifetime }} poin lagi</span>
                            </div>
                            <div class="progress mb-2" role="progressbar" aria-label="Progres gelar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" style="height: .5rem; --bs-progress-bg: rgba(255,255,255,.15); --bs-progress-bar-bg: var(--tn-accent);">
                                <div class="progress-bar" style="width: {{ $progress }}%"></div>
                            </div>
                            <div class="small text-mint">Menuju <strong class="text-white">{{ $nextTier['title'] }}</strong></div>
                        @else
                            <div class="small text-mint">Anda sudah mencapai gelar tertinggi.</div>
                        @endif
                    </div>
                </a>
            </div>
        </section>

        {{-- Khusus relawan: tugas menyaring laporan --}}
        @if ($isVolunteer)
            <section class="task-card d-flex flex-wrap align-items-center gap-3 order-2">
                <span class="icon-circle"><i class="ph ph-funnel"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-bold" style="color: var(--tn-ink);">{{ $volunteerQueueCount > 0 ? $volunteerQueueCount.' laporan menunggu penilaian Anda' : 'Belum ada laporan yang perlu dinilai' }}</div>
                    <div class="small text-secondary">@if ($user->volunteer_accuracy !== null)Akurasi Anda {{ number_format((float) $user->volunteer_accuracy, 0) }}% · @endif keputusan akhir ada di petugas</div>
                </div>
                <a href="{{ route('relawan.nilai') }}" class="btn btn-primary px-4">Mulai menilai<i class="ph-bold ph-arrow-right"></i></a>
            </section>
        @endif

        {{-- 3. Ringkasan + laporan terakhirku (HP: setelah "Perlu perhatianmu") --}}
        <section class="dash-card order-4 order-lg-3">
            <div class="row g-4">
                <div class="col-lg-5 ringkasan-left">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="dash-title">Ringkasan laporan Anda</h2>
                        <span class="chip-white bg-mint"><x-count-up :value="$totalReports" /> total</span>
                    </div>
                    <div class="d-flex flex-column align-items-center mb-3">
                        @php $circumference = 2 * M_PI * 46; @endphp
                        <div class="donut" role="img" aria-label="{{ $donePercent }}% laporan Anda tuntas">
                            <svg viewBox="0 0 120 120" aria-hidden="true">
                                <circle cx="60" cy="60" r="46" fill="none" stroke="var(--tn-mint)" stroke-width="14"/>
                                <circle cx="60" cy="60" r="46" fill="none" stroke="var(--tn-primary)" stroke-width="14" stroke-linecap="round"
                                        stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $circumference * (1 - $donePercent / 100) }}"
                                        data-ring-to="{{ $circumference * (1 - $donePercent / 100) }}" data-ring-from="{{ $circumference }}"/>
                            </svg>
                            <span class="donut-value"><x-count-up :value="$donePercent" suffix="%" /></span>
                        </div>
                        <span class="fw-semibold mt-2" style="color: var(--tn-primary);">laporan Anda tuntas</span>
                    </div>
                    <div class="row g-2">
                        @foreach (['tuntas' => ['Tuntas', 'ph-check-circle'], 'diproses' => ['Diproses', 'ph-truck'], 'diverifikasi' => ['Diverifikasi', 'ph-shield-check'], 'menunggu' => ['Menunggu', 'ph-clock']] as $status => [$label, $icon])
                            <div class="col-6">
                                <a href="/laporanku?status={{ $status }}" class="status-tile status-{{ $status }} text-decoration-none">
                                    <span class="d-inline-flex align-items-center gap-1"><i class="ph-bold {{ $icon }}"></i>{{ $label }}</span>
                                    <b><x-count-up :value="$summary[$status]" /></b>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="dash-title">Laporan terakhir Anda</h2>
                        <a href="/laporanku" class="dash-link">Lihat semua ({{ $totalReports }})</a>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($latestReports as $report)
                            <a href="{{ route('warga.laporan.show', $report['code']) }}" class="report-row">
                                <div class="min-w-0">
                                    <div class="report-row-title text-truncate">{{ $report['title'] }}</div>
                                    <div class="small text-secondary text-truncate">{{ $report['meta'] }}</div>
                                </div>
                                <x-status-badge :status="$report['status']" class="flex-shrink-0" />
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. Kabar terbaru dari laporan pribadi pengguna --}}
        @if (count($myReportUpdates) > 0)
            <section class="attention-band order-3 order-lg-4">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h2 class="dash-title mb-0">Kabar terbaru laporan Anda</h2>
                            <span class="chip-brand">{{ count($myReportUpdates) }} update pribadi</span>
                        </div>
                        <p class="small text-secondary mb-0 mt-1">Perkembangan terbaru dari laporan yang Anda kirim.</p>
                    </div>
                    <a href="{{ route('warga.laporanku') }}" class="dash-link">Semua laporan saya</a>
                </div>
                <div class="row g-3">
                    @foreach ($myReportUpdates as $item)
                        <div class="col-md-6">
                            <a href="{{ route('warga.laporan.show', $item['code']) }}" class="attention-card text-decoration-none {{ $item['status'] === 'ditolak' ? 'is-rejected' : '' }}">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="badge-status status-{{ $item['status'] }}">
                                        <i class="ph-bold {{ $item['status'] === 'ditolak' ? 'ph-x-circle' : 'ph-check-circle' }}"></i>{{ $item['label'] }}
                                    </span>
                                    <span class="text-caption text-secondary">{{ $item['code'] }} · {{ $item['time'] }}</span>
                                </div>
                                <div class="report-row-title">{{ $item['title'] }}</div>
                                <p class="small mb-0 flex-grow-1" style="color: {{ $item['status'] === 'ditolak' ? 'var(--tn-danger)' : 'var(--tn-ink-secondary)' }};">{{ $item['text'] }}</p>
                                <span class="small fw-semibold" style="color: {{ $item['status'] === 'ditolak' ? 'var(--tn-danger)' : 'var(--tn-primary)' }};">{{ $item['action'] }} <i class="ph-bold ph-arrow-right"></i></span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 5. Di sekitarmu + peringkat --}}
        <section class="row g-3 g-lg-4 order-5">
            <div class="col-lg-7">
                <div class="dash-card h-100 d-flex flex-column gap-3">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <h2 class="dash-title">Di sekitar Anda</h2>
                            <p class="small text-secondary mb-0">Melihat sampah yang sama? Cukup dukung laporannya, tidak perlu melapor ulang.</p>
                        </div>
                        <a href="{{ route('warga.dukung') }}" class="dash-link">Lihat semua</a>
                    </div>
                    <div class="dash-map dash-map-lg">
                        <div id="nearbyMap" class="w-100 h-100" role="region" aria-label="Peta laporan aktif di sekitar Anda"></div>
                        <span class="map-chip chip-brand"><i class="ph-bold ph-map-pin"></i>{{ count($nearby) }} laporan terdekat</span>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($nearby as $item)
                            <div class="report-row" data-map="nearbyMap" data-pin="{{ $item['code'] }}" data-beranda-nearby title="Tampilkan di peta">
                                <a href="{{ route('warga.laporan.show', $item['code']) }}" class="min-w-0 text-decoration-none">
                                    <div class="report-row-title text-truncate">{{ $item['title'] }}</div>
                                    <div class="small text-secondary">{{ $item['distance'] }} dari Anda · <span data-beranda-supports="{{ $item['supports'] }}">{{ $item['supports'] }} dukungan</span></div>
                                </a>
                                {{-- Klik Dukung membuka modal pratinjau dulu agar warga bisa memastikan kebenaran datanya --}}
                                <button type="button" class="btn btn-support flex-shrink-0" data-open-support='@json($item)'>
                                    <i class="ph-bold ph-hand-heart"></i><span>Dukung</span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="leader-panel">
                    <div class="d-flex align-items-center justify-content-between">
                        <h2 class="dash-title text-white"><i class="ph-bold ph-trophy text-accent"></i> Peringkat bulan ini</h2>
                    </div>
                    @php $leaderTop = max(1, $leaders[0]['done'] ?? 1); @endphp
                    <div class="d-flex flex-column gap-2" data-rank-board>
                        @foreach ($leaders as $leader)
                            <div class="leader-row has-share" style="--share: {{ round($leader['done'] / $leaderTop * 100) }}%;">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="leader-no {{ $loop->first ? 'is-first' : '' }}">{{ $loop->iteration }}</span>
                                    <span class="fw-bold text-truncate">{{ $leader['username'] }}</span>
                                </div>
                                <span class="small text-accent fw-semibold text-nowrap">{{ $leader['done'] }} tuntas</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="leader-me">
                        <span class="leader-me-rank">#{{ $myRank }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold">Posisi Anda saat ini</div>
                            <div class="small text-mint text-truncate">
                                @if ($myRank <= 3)
                                    Anda masuk 3 besar bulan ini!
                                @else
                                    Dari {{ $boardCount }} pelapor bulan ini
                                @endif
                            </div>
                        </div>
                        <span class="small text-accent fw-semibold text-nowrap">{{ $myDone }} tuntas</span>
                    </div>
                    <a href="/peringkat" class="dash-link text-accent text-center mt-auto">Lihat peringkat lengkap</a>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal Preview Laporan Sekitar Sebelum Mendukung --}}
    <div class="modal fade" id="berandaSupportModal" tabindex="-1" aria-labelledby="berandaSupportTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-5 border-0 p-2">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <div class="text-caption text-secondary" id="bsCode">-</div>
                        <h2 class="dash-title mb-0" id="berandaSupportTitle">Periksa sebelum mendukung</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="dup-preview-card mb-3">
                        <div class="dup-preview-photo" id="bsPhoto">
                            <span class="evidence-tag" id="bsDistance">-</span>
                        </div>
                        <div class="p-3 d-flex flex-column gap-2">
                            <h3 class="dash-title mb-0" id="bsCategory">-</h3>
                            <div class="dup-detail-box">
                                <div class="small fw-semibold" style="color: var(--tn-ink);"><i class="ph-bold ph-map-pin" style="color: var(--tn-primary);"></i> <span id="bsAddress">-</span></div>
                                <div class="small mt-1" style="color: var(--tn-butter-ink);"><i class="ph-bold ph-signpost"></i> <strong>Patokan:</strong> <span id="bsLandmark">-</span></div>
                            </div>
                            <p class="small text-secondary mb-0" id="bsDesc">-</p>
                            <div class="pt-2 border-top d-flex align-items-center justify-content-between" style="border-color: var(--tn-line) !important;">
                                <span class="officer-supports is-high"><i class="ph-bold ph-hand-heart"></i> <span id="bsSupports">0</span> warga mendukung</span>
                                <a href="#" id="bsDetailLink" class="small fw-semibold text-decoration-none">Lihat detail <i class="ph-bold ph-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary flex-grow-1" id="bsConfirmBtn"><i class="ph-bold ph-hand-heart"></i>Ya, dukung laporan ini</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/tuntas-map.js') }}?v={{ filemtime(public_path('js/tuntas-map.js')) }}"></script>
    <script>
        TuntasMap.create('nearbyMap', { points: @json($nearbyPoints), center: @json($mapCenter), zoom: 14 });

        (function () {
            const modalEl = document.getElementById('berandaSupportModal');
            if (!modalEl) { return; }
            const modal = new bootstrap.Modal(modalEl);
            let activeRow = null;

            document.querySelectorAll('[data-open-support]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const item = JSON.parse(btn.dataset.openSupport);
                    activeRow = btn.closest('[data-beranda-nearby]');
                    const already = activeRow.dataset.supported === '1';
                    const countSpan = activeRow.querySelector('[data-beranda-supports]');

                    document.getElementById('bsCode').textContent = item.code;
                    document.getElementById('bsDistance').textContent = item.distance + ' dari Anda';
                    document.getElementById('bsCategory').textContent = item.category;
                    document.getElementById('bsAddress').textContent = item.address;
                    document.getElementById('bsLandmark').textContent = item.landmark;
                    document.getElementById('bsDesc').textContent = item.description ? '“' + item.description + '”' : '';
                    document.getElementById('bsPhoto').style.backgroundImage = item.photo ? 'url("' + item.photo + '")' : '';
                    document.getElementById('bsSupports').textContent = countSpan.dataset.berandaSupports;
                    document.getElementById('bsDetailLink').href = '/laporan/' + item.code;

                    const confirmBtn = document.getElementById('bsConfirmBtn');
                    confirmBtn.disabled = already;
                    confirmBtn.innerHTML = already
                        ? '<i class="ph-bold ph-check-circle"></i>Dukungan Anda sudah tercatat'
                        : '<i class="ph-bold ph-hand-heart"></i>Ya, dukung laporan ini';

                    modal.show();
                });
            });

            document.getElementById('bsConfirmBtn').addEventListener('click', function () {
                if (!activeRow || activeRow.dataset.supported === '1') { return; }
                const row = activeRow;
                const btn = row.querySelector('[data-open-support]');
                const confirmBtn = this;
                confirmBtn.disabled = true;

                fetch(JSON.parse(btn.dataset.openSupport).support_url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                })
                    .then(function (response) { return response.json(); })
                    .then(function (result) {
                        if (!result.ok) { throw new Error(result.message); }
                        row.dataset.supported = '1';
                        const countSpan = row.querySelector('[data-beranda-supports]');
                        countSpan.dataset.berandaSupports = String(result.supports);
                        countSpan.textContent = result.supports + ' dukungan';
                        btn.classList.add('is-supported');
                        btn.innerHTML = '<i class="ph-bold ph-check-circle"></i><span>Didukung</span>';
                        modal.hide();
                    })
                    .catch(function () {
                        confirmBtn.disabled = false;
                        confirmBtn.textContent = 'Gagal, silakan coba lagi';
                    });
            });
        })();
    </script>
@endpush

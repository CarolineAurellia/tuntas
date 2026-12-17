@extends('layouts.petugas', ['title' => 'Ringkasan - Tuntas'])

{{--
    Ringkasan petugas, mengikuti referensi Stitch "Dashboard Petugas":
    angka beban kerja di atas, lalu antrean (kiri) + panel aksi cepat (kanan, layar lebar saja).
    Di HP baris antrean langsung membuka halaman detail, jadi tidak ada panel kosong.
--}}

@php
    // $reports dan $stats dari PetugasReportController::dashboard.
    $categoryNames = \App\Http\Controllers\ReportAnalysisController::CATEGORIES;
    $statuses = array_column($reports, 'status');
    $countOf = fn (string $status): int => count(array_keys($statuses, $status, true));

    // Antrean: yang masih perlu dikerjakan, dukungan warga terbanyak di atas
    $queue = array_values(array_filter($reports, fn (array $r): bool => in_array($r['status'], ['menunggu', 'diverifikasi', 'diproses'], true)));
    usort($queue, fn (array $a, array $b): int => [$b['supports'], $b['reported_at']] <=> [$a['supports'], $a['reported_at']]);
    $queueCodes = array_column($queue, 'code');
    $selected = in_array(session('selected_code'), $queueCodes, true) ? session('selected_code') : ($queue[0]['code'] ?? null);

    $kpis = [
        ['status' => 'menunggu', 'label' => 'Perlu dicek', 'hint' => 'Langkah 1 · Valid atau tolak', 'icon' => 'ph-bell-ringing', 'dark' => true, 'count' => $countOf('menunggu')],
        ['status' => 'diproses', 'label' => 'Perlu kirim bukti', 'hint' => 'Langkah 2 · Tangani & foto bukti', 'icon' => 'ph-broom', 'dark' => false, 'count' => $countOf('diverifikasi') + $countOf('diproses')],
        ['status' => 'tuntas', 'label' => 'Sudah selesai', 'hint' => 'Langkah 3 · Ada foto bukti', 'icon' => 'ph-check-fat', 'dark' => false, 'count' => $countOf('tuntas')],
    ];

    $filters = [
        'semua' => ['label' => 'Semua', 'count' => count($queue)],
        'menunggu' => ['label' => 'Perlu dicek', 'count' => $countOf('menunggu')],
        'penanganan' => ['label' => 'Perlu bukti', 'count' => $countOf('diverifikasi') + $countOf('diproses')],
    ];

    // Titik laporan aktif untuk peta sebaran
    $mapPoints = array_map(fn (array $r): array => [
        'id' => $r['code'], 'lat' => $r['lat'], 'lng' => $r['lng'],
        'status' => $r['status'], 'title' => $categoryNames[$r['category']],
        'meta' => $r['code'].' · '.$r['kelurahan'].' · '.$r['supports'].' dukungan',
        'url' => route('petugas.laporan.show', $r['code']),
    ], $queue);

@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content">
        {{-- Judul + cakupan unit --}}
        <header class="mb-3 mb-lg-4">
            <h1 class="page-title mb-1">Antrean tugas</h1>
            <p class="small text-secondary mb-0">
                <i class="ph ph-buildings"></i> {{ $unit }} · Semua kecamatan (akun demo) · {{ now()->locale('id')->translatedFormat('l, j F') }}
            </p>
        </header>

        @if (session('status'))
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif
        @error('action')
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 fw-semibold" style="background: #FDE7E5; color: #7E1912;" role="alert">
                <i class="ph-bold ph-warning-circle"></i>{{ $message }}
            </div>
        @enderror

        {{-- 1. Perlu tindakan: tiga angka beban kerja, masing-masing bisa diklik --}}
        <section aria-labelledby="todoTitle" class="mb-3 mb-lg-4">
            <h2 id="todoTitle" class="visually-hidden">Perlu tindakan</h2>
            <div class="row g-2 g-md-3">
                @foreach ($kpis as $kpi)
                    <div class="col-md-4 {{ $loop->first ? 'col-12' : 'col-6' }}">
                        <a href="{{ route('petugas.laporan', ['status' => $kpi['status']]) }}" class="kpi-tile {{ $kpi['dark'] ? 'is-dark' : '' }}">
                            <span class="d-flex flex-column min-w-0">
                                <span class="kpi-label">{{ $kpi['label'] }}</span>
                                <span class="kpi-value">{{ $kpi['count'] }}</span>
                                <span class="kpi-hint">{{ $kpi['hint'] }}</span>
                            </span>
                            <span class="kpi-icon"><i class="ph-bold {{ $kpi['icon'] }}"></i></span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="row g-3 g-lg-4 align-items-start">
            {{-- 2. Antrean: dukungan terbanyak di atas --}}
            <section class="col-lg-7" aria-labelledby="queueTitle">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div>
                        <h2 id="queueTitle" class="dash-title">Perlu tindakan</h2>
                        <div class="text-caption text-secondary">Urut dari dukungan warga terbanyak</div>
                    </div>
                    <div class="d-flex flex-wrap gap-1" role="group" aria-label="Saring antrean">
                        @foreach ($filters as $value => $filter)
                            <button type="button" class="queue-filter {{ $value === 'semua' ? 'is-active' : '' }}" data-filter="{{ $value }}" aria-pressed="{{ $value === 'semua' ? 'true' : 'false' }}">
                                {{ $filter['label'] }} <span class="tabular-nums">{{ $filter['count'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <ol class="queue-list list-unstyled mb-2" id="queueList">
                    @forelse ($queue as $report)
                        <li data-status="{{ $report['status'] }}">
                            <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="queue-row {{ $report['code'] === $selected ? 'is-selected' : '' }}" data-select="{{ $report['code'] }}" aria-current="{{ $report['code'] === $selected ? 'true' : 'false' }}">
                                <span class="queue-thumb" @if ($report['photo']) style="background-image: url('{{ $report['photo'] }}');" @endif>
                                    @unless ($report['photo'])<i class="ph ph-image"></i>@endunless
                                </span>
                                <span class="min-w-0 flex-grow-1 d-flex flex-column gap-1">
                                    <span class="d-flex align-items-center justify-content-between gap-2">
                                        <span class="text-caption text-secondary text-truncate">{{ $report['code'] }}<span class="d-none d-sm-inline"> · {{ $report['reported_label'] }}</span></span>
                                        <x-status-badge :status="$report['status']" />
                                    </span>
                                    <span class="queue-title">{{ $categoryNames[$report['category']] }}</span>
                                    @if ($report['volunteer_reviews'] || $report['status'] === 'menunggu')
                                        <span><x-volunteer-verdict :report="$report" /></span>
                                    @endif
                                    <span class="d-flex align-items-center gap-3 text-caption text-secondary min-w-0">
                                        <span class="officer-supports {{ $report['supports'] >= 5 ? 'is-high' : '' }} flex-shrink-0"><i class="ph-bold ph-hand-heart"></i>{{ $report['supports'] }} dukungan</span>
                                        @if ($report['duplicate_of'] && $report['status'] === 'menunggu')
                                            <span class="text-truncate" style="color: var(--tn-danger);"><i class="ph-bold ph-copy"></i> Mungkin duplikat</span>
                                        @else
                                            <span class="text-truncate"><i class="ph ph-map-pin"></i> {{ $report['kelurahan'] }}</span>
                                        @endif
                                    </span>
                                </span>
                                <i class="ph ph-caret-right text-secondary queue-caret"></i>
                            </a>
                        </li>
                    @empty
                        <li class="dash-card text-center small text-secondary">Antrean kosong. Semua laporan di wilayah Anda sudah ditangani.</li>
                    @endforelse
                </ol>
                <a href="{{ route('petugas.laporan', ['status' => 'semua']) }}" class="dash-link small text-wrap">Lihat semua laporan, termasuk yang selesai dan ditolak <i class="ph-bold ph-arrow-right"></i></a>
            </section>

            {{-- 3. Panel aksi cepat (layar lebar). Satu panel per laporan, yang tampil mengikuti baris terpilih. --}}
            <div class="col-lg-5 d-flex flex-column gap-3">
                <aside class="d-none d-lg-block" aria-label="Aksi cepat laporan terpilih">
                    @foreach ($queue as $report)
                        @php($isWaiting = $report['status'] === 'menunggu')
                        <div class="triage-panel" data-panel="{{ $report['code'] }}" @if ($report['code'] !== $selected) hidden @endif>
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-caption fw-semibold" style="color: var(--tn-primary);">{{ $report['code'] }}</div>
                                    <h3 class="dash-title text-truncate">{{ $categoryNames[$report['category']] }}</h3>
                                </div>
                                <x-status-badge :status="$report['status']" />
                            </div>

                            <div class="evidence-photo triage-photo" @if ($report['photo']) style="background-image: url('{{ $report['photo'] }}');" @endif>
                                @unless ($report['photo'])
                                    <span class="small fw-semibold d-flex align-items-center gap-2"><i class="ph ph-image fs-4"></i>Pelapor tidak melampirkan foto</span>
                                @endunless
                                <span class="evidence-tag">Foto warga · {{ $report['reported_label'] }}</span>
                            </div>

                            <div class="triage-info">
                                <div class="fw-semibold" style="color: var(--tn-ink);"><i class="ph ph-map-pin"></i> {{ $report['address'] }}</div>
                                <div class="small text-secondary">Patokan: {{ $report['landmark'] }}</div>
                                <div class="small mt-1" style="color: var(--tn-ink);">“{{ $report['description'] }}”</div>
                                <div class="text-caption fw-semibold mt-1" style="color: var(--tn-primary);">{{ $report['supports'] }} dukungan · dilaporkan {{ '@'.$report['reporter']['username'] }}</div>
                            </div>

                            @if ($report['volunteer_reviews'] || $isWaiting)
                                <div><x-volunteer-verdict :report="$report" /></div>
                            @endif

                            @if ($report['duplicate_of'] && $isWaiting)
                                <div class="dup-flag small">
                                    <i class="ph-bold ph-copy"></i>
                                    <span>Lokasi dan kategori mirip <strong>{{ $report['duplicate_of'] }}</strong>. Periksa sebelum memutuskan.</span>
                                </div>
                            @endif

                            <div>
                                @if ($isWaiting)
                                    <div class="step-eyebrow">Tahap 1 · Cek laporan</div>
                                    <div class="d-flex gap-2">
                                        <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}" class="flex-grow-1">
                                            @csrf
                                            <input type="hidden" name="action" value="verify">
                                            <input type="hidden" name="from" value="ringkasan">
                                            <button type="submit" class="btn btn-primary w-100"><i class="ph-bold ph-check-circle"></i>Valid</button>
                                        </form>
                                        <a href="{{ route('petugas.laporan.show', ['code' => $report['code'], 'aksi' => 'tolak']) }}#actionTitle" class="btn btn-outline-danger flex-grow-1"><i class="ph-bold ph-x-circle"></i>Tolak…</a>
                                    </div>
                                    <p class="text-caption text-secondary mb-0 mt-2">Valid memberi pelapor +10 poin. Tolak membuka pilihan alasan.</p>
                                @elseif ($report['status'] === 'diverifikasi')
                                    <div class="step-eyebrow">Tahap 2 · Siap diproses</div>
                                    <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="process">
                                        <input type="hidden" name="from" value="ringkasan">
                                        <button type="submit" class="btn btn-step-process w-100"><i class="ph-bold ph-truck"></i>Mulai proses</button>
                                    </form>
                                    <p class="text-caption text-secondary mb-0 mt-2">Ubah ke Diproses saat berangkat, lalu kirim foto bukti setelah selesai.</p>
                                @else
                                    <div class="step-eyebrow">Tahap 3 · Wajib kirim bukti</div>
                                    <a href="{{ route('petugas.laporan.show', $report['code']) }}#actionTitle" class="btn btn-primary w-100"><i class="ph-bold ph-camera"></i>Kirim bukti selesai</a>
                                    <p class="text-caption text-secondary mb-0 mt-2">
                                        {{ $report['handler'] ? 'Ditangani '.$report['handler'].'. ' : '' }}Setelah dibersihkan, unggah foto bukti. Pelapor mendapat +5 poin.
                                    </p>
                                @endif
                            </div>

                            <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="dash-link small text-wrap align-self-start">Lihat detail & riwayat <i class="ph-bold ph-arrow-right"></i></a>
                        </div>
                    @endforeach
                </aside>

                {{-- 5. Bulan ini --}}
                <section aria-labelledby="monthTitle">
                    <div class="dash-card">
                        <h2 id="monthTitle" class="dash-title mb-3">Bulan ini</h2>
                        <div class="row g-2">
                            @foreach ($stats as $stat)
                                <div class="col-6">
                                    <div class="rounded-4 p-3 h-100" style="background: var(--tn-page);">
                                        <div class="stat-number" style="font-size: 1.5rem;">{{ $stat['value'] }}</div>
                                        <div class="text-caption text-secondary">{{ $stat['label'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>

            {{-- 4. Peta sebaran --}}
            <section class="col-12">
                <div class="dash-card d-flex flex-column gap-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <h2 class="dash-title">Peta sebaran</h2>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach (['menunggu', 'diverifikasi'] as $status)
                                <x-status-badge :status="$status" />
                            @endforeach
                        </div>
                    </div>
                    <div class="dash-map flex-grow-1" style="height: 20rem;">
                        <div id="unitMap" class="w-100 h-100" role="region" aria-label="Peta laporan aktif di wilayah {{ $unit }}"></div>
                        <span class="map-chip chip-brand"><i class="ph-bold ph-map-pin"></i>{{ count($mapPoints) }} laporan aktif di wilayah Anda</span>
                    </div>
                </div>
            </section>

        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/tuntas-map.js') }}?v={{ filemtime(public_path('js/tuntas-map.js')) }}"></script>
    <script>
        TuntasMap.create('unitMap', { points: @json($mapPoints) });

        (function () {
            const wide = window.matchMedia('(min-width: 992px)');
            const rows = document.querySelectorAll('[data-select]');

            function select(code) {
                rows.forEach(function (row) {
                    const on = row.dataset.select === code;
                    row.classList.toggle('is-selected', on);
                    row.setAttribute('aria-current', on ? 'true' : 'false');
                });
                document.querySelectorAll('[data-panel]').forEach(function (panel) {
                    panel.hidden = panel.dataset.panel !== code;
                });
            }

            // Layar lebar: klik baris memilih laporan di panel kanan. HP: tetap membuka halaman detail.
            rows.forEach(function (row) {
                row.addEventListener('click', function (event) {
                    if (!wide.matches) {
                        return;
                    }
                    event.preventDefault();
                    select(row.dataset.select);
                });
            });

            // Saring antrean; panel ikut pindah ke baris pertama yang masih tampil
            document.querySelectorAll('[data-filter]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const filter = button.dataset.filter;
                    document.querySelectorAll('[data-filter]').forEach(function (other) {
                        other.classList.toggle('is-active', other === button);
                        other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
                    });
                    let first = null;
                    document.querySelectorAll('#queueList > li[data-status]').forEach(function (item) {
                        const status = item.dataset.status;
                        const show = filter === 'semua'
                            || (filter === 'penanganan' && (status === 'diverifikasi' || status === 'diproses'))
                            || status === filter;
                        item.hidden = !show;
                        if (show && !first) {
                            first = item.querySelector('[data-select]').dataset.select;
                        }
                    });
                    if (first) {
                        select(first);
                    }
                });
            });
        })();
    </script>
@endpush

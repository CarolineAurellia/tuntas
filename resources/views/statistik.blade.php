{{-- Statistik publik (PRD halaman 4, definisi metrik PRD bagian 16). Bisa dibuka tanpa login. --}}
@extends($isResident ? 'layouts.warga' : 'layouts.guest', ['title' => 'Statistik - Tuntas'])

@php
    // ===== Data contoh. Nanti dihitung dari tabel reports & report_logs. =====
    // Per kecamatan: diverifikasi, diproses, tuntas, ditolak, alasan tolak, rincian tuntas, rata-rata hari/jam.
    $reasonLabels = [
        'duplikat' => 'Duplikat',
        'bukan_ruang_publik' => 'Bukan di ruang publik',
        'foto_tidak_jelas' => 'Foto tidak jelas',
        'lokasi_tidak_ditemukan' => 'Lokasi tidak ditemukan',
        'lainnya' => 'Alasan lain',
    ];
    $categoryLabels = [
        'tumpukan_liar' => 'Tumpukan sampah liar',
        'saluran_air' => 'Sampah di saluran air/sungai',
        'fasilitas_umum' => 'Sampah berserakan di fasilitas umum',
        'tempat_sampah_rusak' => 'Tempat sampah umum rusak atau kurang',
    ];
    $districtNames = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];

    $districtData = [];
    foreach ($districtNames as $name) {
        $seed = crc32($name);
        $done = 18 + $seed % 70;
        $processing = 3 + intdiv($seed, 7) % 14;
        $verified = 2 + intdiv($seed, 11) % 9;
        $rejected = 2 + intdiv($seed, 13) % 12;
        $reasons = ['duplikat' => 0, 'bukan_ruang_publik' => 0, 'foto_tidak_jelas' => 0, 'lokasi_tidak_ditemukan' => 0, 'lainnya' => 0];
        $keys = array_keys($reasons);
        for ($i = 0; $i < $rejected; $i++) {
            $reasons[$keys[($seed + $i * 3) % 5]]++;
        }
        $cleanOnArrival = intdiv($done, 7);
        $categories = [
            'tumpukan_liar' => intdiv(($done + $processing + $verified) * 4, 10),
            'saluran_air' => intdiv(($done + $processing + $verified) * 3, 10),
            'fasilitas_umum' => intdiv(($done + $processing + $verified) * 2, 10),
        ];
        $categories['tempat_sampah_rusak'] = $done + $processing + $verified - array_sum($categories);
        $districtData[$name] = [
            'verified' => $verified, 'processing' => $processing, 'done' => $done, 'rejected' => $rejected,
            'reasons' => $reasons, 'by_officer' => $done - $cleanOnArrival, 'clean_on_arrival' => $cleanOnArrival,
            'categories' => $categories,
            'avg_days' => 1.4 + ($seed % 25) / 10, 'avg_hours' => 2 + ($seed % 9),
        ];
    }

    // Laporan per bulan (seluruh kota): masuk & tuntas
    $months = [
        '2026-07' => ['label' => 'Jul', 'in' => 142, 'done' => 98],
        '2026-08' => ['label' => 'Agu', 'in' => 168, 'done' => 121],
        '2026-09' => ['label' => 'Sep', 'in' => 189, 'done' => 140],
        '2026-10' => ['label' => 'Okt', 'in' => 211, 'done' => 166],
        '2026-11' => ['label' => 'Nov', 'in' => 236, 'done' => 191],
        '2026-12' => ['label' => 'Des', 'in' => 74, 'done' => 52],
    ];
    $monthNames = ['2026-07' => 'Juli 2026', '2026-08' => 'Agustus 2026', '2026-09' => 'September 2026', '2026-10' => 'Oktober 2026', '2026-11' => 'November 2026', '2026-12' => 'Desember 2026 (berjalan)'];

    // ===== Filter =====
    $district = array_key_exists(request('kecamatan'), $districtData) ? request('kecamatan') : '';
    $month = array_key_exists(request('bulan'), $months) ? request('bulan') : '';
    $monthShare = $month ? $months[$month]['in'] / array_sum(array_column($months, 'in')) : 1;
    $scale = fn (int $value): int => (int) round($value * $monthShare);

    $selected = $district ? [$district => $districtData[$district]] : $districtData;
    $sum = fn (string $key): int => $scale(array_sum(array_column($selected, $key)));

    $verified = $sum('verified');
    $processing = $sum('processing');
    $done = $sum('done');
    $rejected = $sum('rejected');
    $total = $verified + $processing + $done + $rejected;            // Menunggu dicek tidak dihitung
    $donePercent = ($verified + $processing + $done) > 0 ? round($done / ($verified + $processing + $done) * 100) : 0;
    $avgDays = round(array_sum(array_column($selected, 'avg_days')) / count($selected), 1);
    $avgHours = round(array_sum(array_column($selected, 'avg_hours')) / count($selected));

    $reasons = [];
    foreach (array_keys($reasonLabels) as $key) {
        $reasons[$key] = $scale(array_sum(array_map(fn (array $d): int => $d['reasons'][$key], $selected)));
    }
    arsort($reasons);
    $categories = [];
    foreach (array_keys($categoryLabels) as $key) {
        $categories[$key] = $scale(array_sum(array_map(fn (array $d): int => $d['categories'][$key], $selected)));
    }
    arsort($categories);
    $byOfficer = $sum('by_officer');
    $cleanOnArrival = $sum('clean_on_arrival');

    // Grafik bulanan dibagi dari total yang sama dengan kotak angka, supaya jumlahnya selalu cocok
    $baseTotal = array_sum(array_map(fn (array $d): int => $d['verified'] + $d['processing'] + $d['done'] + $d['rejected'], $selected));
    $baseDone = array_sum(array_column($selected, 'done'));
    $sumIn = array_sum(array_column($months, 'in'));
    $sumDone = array_sum(array_column($months, 'done'));
    $chartMonths = array_map(fn (array $m): array => [
        'label' => $m['label'],
        'in' => (int) round($m['in'] / $sumIn * $baseTotal),
        'done' => (int) round($m['done'] / $sumDone * $baseDone),
    ], $months);
    $chartMax = max(array_column($chartMonths, 'in')) ?: 1;
    $chartTop = (int) (ceil($chartMax / 50) * 50) ?: 10;
    $maxCategory = max($categories) ?: 1;
    $maxReason = max($reasons) ?: 1;

    $scopeLabel = ($district ?: 'Kota Semarang').($month ? ' · '.$monthNames[$month] : ' · 6 bulan terakhir');
@endphp

@section('content')
    <div class="{{ $isResident ? 'app-content' : 'container py-4 py-lg-5' }}">
        <header class="mb-3 mb-lg-4">
            <div class="eyebrow mb-2">Statistik terbuka</div>
            <h1 class="page-title mb-1">Statistik penanganan</h1>
            <p class="text-secondary mb-0" style="max-width: 44rem;">Semua angka terbuka untuk publik, termasuk laporan yang ditolak beserta alasannya. Laporan yang belum dicek petugas tidak dihitung.</p>
        </header>

        {{-- Filter: satu baris di atas semua grafik --}}
        <form method="GET" action="{{ route('statistik') }}" class="stat-filters mb-3 mb-lg-4">
            <div>
                <label for="kecamatan" class="form-label small mb-1">Kecamatan</label>
                <select id="kecamatan" name="kecamatan" class="form-select" onchange="this.form.submit()">
                    <option value="">Seluruh Kota Semarang</option>
                    @foreach ($districtNames as $name)
                        <option value="{{ $name }}" @selected($district === $name)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bulan" class="form-label small mb-1">Bulan</label>
                <select id="bulan" name="bulan" class="form-select" onchange="this.form.submit()">
                    <option value="">6 bulan terakhir</option>
                    @foreach ($monthNames as $key => $label)
                        <option value="{{ $key }}" @selected($month === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if ($district || $month)
                <a href="{{ route('statistik') }}" class="btn btn-link fw-semibold align-self-end px-0">Atur ulang</a>
            @endif
            <noscript><button type="submit" class="btn btn-primary align-self-end">Terapkan</button></noscript>
        </form>
        <p class="small fw-semibold mb-2" style="color: var(--tn-ink);"><i class="ph ph-map-pin"></i> {{ $scopeLabel }}</p>

        {{-- Angka utama --}}
        <div class="row g-2 g-lg-3 mb-3 mb-lg-4">
            @foreach ([
                ['Total laporan', number_format($total, 0, ',', '.'), 'Sudah dicek petugas', 'ph-clipboard-text'],
                ['Sudah tuntas', $donePercent.'%', number_format($done, 0, ',', '.').' laporan', 'ph-check-circle'],
                ['Rata-rata beres', str_replace('.', ',', $avgDays).' hari', 'Dari laporan masuk sampai tuntas', 'ph-timer'],
                ['Rata-rata respons', $avgHours.' jam', 'Sampai dicek petugas', 'ph-lightning'],
                ['Ditolak', number_format($rejected, 0, ',', '.'), 'Alasannya dibuka di bawah', 'ph-x-circle'],
            ] as [$label, $value, $hint, $icon])
                <div class="col-6 {{ $loop->last ? 'col-12' : '' }} col-lg">
                    <div class="stat-tile h-100">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="small text-secondary">{{ $label }}</span>
                            <i class="ph {{ $icon }} text-secondary" aria-hidden="true"></i>
                        </div>
                        <div class="stat-number mt-1">{{ $value }}</div>
                        <div class="text-caption text-secondary">{{ $hint }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 g-lg-4 mb-3 mb-lg-4">
            {{-- Laporan per bulan --}}
            <div class="col-lg-8">
                <section class="dash-card h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="dash-title">Laporan per bulan</h2>
                            <p class="small text-secondary mb-0">{{ $district ?: 'Kota Semarang' }}</p>
                        </div>
                        <div class="chart-legend" aria-hidden="true">
                            <span><i class="legend-swatch is-in"></i>Masuk</span>
                            <span><i class="legend-swatch is-done"></i>Tuntas</span>
                        </div>
                    </div>
                    <div class="column-chart" role="img" aria-label="Grafik laporan masuk dan tuntas per bulan. Lihat tabel di bawah grafik untuk angkanya.">
                        <div class="column-grid">
                            @foreach ([1, 0.5, 0] as $step)
                                <div class="column-gridline" style="bottom: {{ $step * 100 }}%;"><span>{{ (int) ($chartTop * $step) }}</span></div>
                            @endforeach
                        </div>
                        <div class="column-groups">
                            @foreach ($chartMonths as $key => $m)
                                <div class="column-group {{ $month && $month !== $key ? 'is-dim' : '' }}">
                                    <div class="column-bars">
                                        <span class="column-bar is-in" style="height: {{ $m['in'] / $chartTop * 100 }}%;" data-tip="{{ $monthNames[$key] }}: {{ $m['in'] }} laporan masuk"></span>
                                        <span class="column-bar is-done" style="height: {{ $m['done'] / $chartTop * 100 }}%;" data-tip="{{ $monthNames[$key] }}: {{ $m['done'] }} laporan tuntas"></span>
                                    </div>
                                    <span class="column-label">{{ $m['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <details class="chart-table mt-3">
                        <summary class="small fw-semibold">Lihat sebagai tabel</summary>
                        <table class="table table-sm small mt-2 mb-0">
                            <thead><tr><th>Bulan</th><th class="text-end">Masuk</th><th class="text-end">Tuntas</th></tr></thead>
                            <tbody>
                                @foreach ($chartMonths as $key => $m)
                                    <tr><td>{{ $monthNames[$key] }}</td><td class="text-end">{{ $m['in'] }}</td><td class="text-end">{{ $m['done'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                </section>
            </div>

            {{-- Tuntas per keterangan --}}
            <div class="col-lg-4">
                <section class="dash-card h-100 d-flex flex-column">
                    <h2 class="dash-title mb-1">Cara laporan tuntas</h2>
                    <p class="small text-secondary mb-3">Dipisah supaya kinerja petugas terbaca jujur.</p>
                    <div class="stat-number mb-1">{{ number_format($done, 0, ',', '.') }} <span class="small fw-normal text-secondary">tuntas</span></div>
                    @php $officerPct = $done > 0 ? round($byOfficer / $done * 100) : 0; @endphp
                    <div class="split-bar mb-3" role="img" aria-label="{{ $byOfficer }} ditangani petugas, {{ $cleanOnArrival }} sudah bersih saat dicek">
                        <span class="split-seg is-officer" style="width: {{ $officerPct }}%;" data-tip="{{ $byOfficer }} ditangani petugas ({{ $officerPct }}%)"></span>
                        <span class="split-seg is-clean" style="width: {{ 100 - $officerPct }}%;" data-tip="{{ $cleanOnArrival }} sudah bersih saat dicek ({{ 100 - $officerPct }}%)"></span>
                    </div>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li class="d-flex align-items-center gap-2"><i class="legend-swatch is-done"></i><span class="flex-grow-1">Ditangani petugas</span><strong>{{ number_format($byOfficer, 0, ',', '.') }}</strong></li>
                        <li class="d-flex align-items-center gap-2"><i class="legend-swatch is-in"></i><span class="flex-grow-1">Sudah bersih saat dicek</span><strong>{{ number_format($cleanOnArrival, 0, ',', '.') }}</strong></li>
                    </ul>
                    <p class="text-caption text-secondary mt-auto pt-3 mb-0">"Sudah bersih saat dicek" artinya lokasi sudah bersih ketika petugas datang, misalnya dibersihkan warga. Foto kondisinya tetap wajib.</p>
                </section>
            </div>
        </div>

        <div class="row g-3 g-lg-4 mb-3 mb-lg-4">
            {{-- Per kategori --}}
            <div class="col-lg-6">
                <section class="dash-card h-100">
                    <h2 class="dash-title mb-3">Laporan per kategori</h2>
                    <div class="hbar-list">
                        @foreach ($categories as $key => $value)
                            <div class="hbar-row">
                                <div class="d-flex justify-content-between small mb-1"><span>{{ $categoryLabels[$key] }}</span><strong>{{ number_format($value, 0, ',', '.') }}</strong></div>
                                <div class="hbar-track"><span class="hbar-fill" style="width: {{ $value / $maxCategory * 100 }}%;" data-tip="{{ $categoryLabels[$key] }}: {{ $value }} laporan"></span></div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Ditolak per alasan --}}
            <div class="col-lg-6">
                <section class="dash-card h-100">
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <h2 class="dash-title">Alasan laporan ditolak</h2>
                        <span class="small text-secondary">{{ number_format($rejected, 0, ',', '.') }} ditolak</span>
                    </div>
                    <div class="hbar-list">
                        @foreach ($reasons as $key => $value)
                            <div class="hbar-row">
                                <div class="d-flex justify-content-between small mb-1"><span>{{ $reasonLabels[$key] }}</span><strong>{{ number_format($value, 0, ',', '.') }}</strong></div>
                                <div class="hbar-track"><span class="hbar-fill is-neutral" style="width: {{ $value / $maxReason * 100 }}%;" data-tip="{{ $reasonLabels[$key] }}: {{ $value }} laporan"></span></div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-caption text-secondary mt-3 mb-0">Isi laporan yang ditolak hanya bisa dilihat pelapor dan petugas. Publik melihat jumlah dan alasannya.</p>
                </section>
            </div>
        </div>

        {{-- Tabel kecamatan --}}
        <section class="dash-card p-0 overflow-hidden">
            <div class="p-3 p-lg-4 pb-lg-3">
                <h2 class="dash-title mb-1">Per kecamatan</h2>
                <p class="small text-secondary mb-0">{{ $month ? $monthNames[$month] : '6 bulan terakhir' }}. Persentase tuntas tidak menghitung laporan yang ditolak.</p>
            </div>
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle mb-0 small stat-table">
                    <thead>
                        <tr>
                            <th>Kecamatan</th>
                            <th class="text-end">Laporan</th>
                            <th style="width: 30%;">Tuntas</th>
                            <th class="text-end">Ditolak</th>
                            <th>Alasan terbanyak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($districtData as $name => $d)
                            @php
                                $rowTotal = $scale($d['verified'] + $d['processing'] + $d['done'] + $d['rejected']);
                                $rowActive = $d['verified'] + $d['processing'] + $d['done'];
                                $rowPct = $rowActive ? round($d['done'] / $rowActive * 100) : 0;
                                $topReason = array_search(max($d['reasons']), $d['reasons'], true);
                            @endphp
                            <tr class="{{ $district === $name ? 'is-selected' : '' }}">
                                <td class="fw-semibold">{{ $name }}</td>
                                <td class="text-end">{{ $rowTotal }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="hbar-track flex-grow-1"><span class="hbar-fill" style="width: {{ $rowPct }}%;"></span></div>
                                        <span class="fw-semibold" style="width: 2.5rem;">{{ $rowPct }}%</span>
                                    </div>
                                </td>
                                <td class="text-end">{{ $scale($d['rejected']) }}</td>
                                <td class="text-secondary">{{ $reasonLabels[$topReason] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- HP: kartu --}}
            <ul class="list-unstyled mb-0 d-md-none row-list">
                @foreach ($districtData as $name => $d)
                    @php
                        $rowActive = $d['verified'] + $d['processing'] + $d['done'];
                        $rowPct = $rowActive ? round($d['done'] / $rowActive * 100) : 0;
                        $topReason = array_search(max($d['reasons']), $d['reasons'], true);
                    @endphp
                    <li class="px-3 py-3 {{ $district === $name ? 'bg-mint' : '' }}">
                        <div class="d-flex justify-content-between mb-1"><strong>{{ $name }}</strong><span class="small">{{ $scale($d['verified'] + $d['processing'] + $d['done'] + $d['rejected']) }} laporan</span></div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <div class="hbar-track flex-grow-1"><span class="hbar-fill" style="width: {{ $rowPct }}%;"></span></div>
                            <span class="small fw-semibold">{{ $rowPct }}% tuntas</span>
                        </div>
                        <div class="text-caption text-secondary">{{ $scale($d['rejected']) }} ditolak · terbanyak: {{ strtolower($reasonLabels[$topReason]) }}</div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- Tooltip grafik --}}
    <div class="chart-tooltip" id="chartTooltip" role="status" aria-live="polite"></div>
@endsection

@push('scripts')
    <script>
        (function () {
            // Tooltip untuk semua batang grafik (hover di desktop, sentuh di HP)
            const tooltip = document.getElementById('chartTooltip');
            function show(target, x, y) {
                tooltip.textContent = target.dataset.tip;
                tooltip.style.left = x + 'px';
                tooltip.style.top = y + 'px';
                tooltip.classList.add('is-visible');
            }
            document.querySelectorAll('[data-tip]').forEach(function (bar) {
                bar.addEventListener('mousemove', function (event) { show(bar, event.clientX, event.clientY); });
                bar.addEventListener('mouseleave', function () { tooltip.classList.remove('is-visible'); });
                bar.addEventListener('click', function (event) { show(bar, event.clientX, event.clientY); });
            });
            window.addEventListener('scroll', function () { tooltip.classList.remove('is-visible'); }, { passive: true });
        })();
    </script>
@endpush

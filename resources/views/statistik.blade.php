{{-- Statistik publik (PRD halaman 4, definisi metrik PRD bagian 16). Bisa dibuka tanpa login. --}}
@extends($isResident ? 'layouts.warga' : 'layouts.guest', ['title' => 'Statistik - Tuntas'])

@php
    // Angka dihitung ResidentController::statistik dari tabel laporan ($districtData, $months, $monthNames, $month).
    $reasonLabels = [
        'duplikat' => 'Duplikat',
        'bukan_publik' => 'Bukan di ruang publik',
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
    $districtNames = array_keys($districtData);

    // ===== Filter =====
    $district = array_key_exists(request('kecamatan'), $districtData) ? request('kecamatan') : '';
    $scale = fn (int $value): int => $value; // angka sudah sesuai filter bulan

    $selected = $district ? [$district => $districtData[$district]] : $districtData;
    $sum = fn (string $key): int => $scale(array_sum(array_column($selected, $key)));

    $verified = $sum('verified');
    $processing = $sum('processing');
    $done = $sum('done');
    $rejected = $sum('rejected');
    $total = $verified + $processing + $done + $rejected;            // Menunggu dicek tidak dihitung
    $donePercent = ($verified + $processing + $done) > 0 ? round($done / ($verified + $processing + $done) * 100) : 0;
    $withDays = array_filter(array_column($selected, 'avg_days'));
    $withHours = array_filter(array_column($selected, 'avg_hours'));
    $avgDays = $withDays ? round(array_sum($withDays) / count($withDays), 1) : 0;
    $avgHours = $withHours ? round(array_sum($withHours) / count($withHours)) : 0;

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
    $onTime = $sum('on_time');
    $onTimePercent = $done > 0 ? round($onTime / $done * 100) : 0;
    $overdue = $sum('overdue');
    $byOfficer = $sum('by_officer');
    $cleanOnArrival = $sum('clean_on_arrival');

    // Grafik bulanan: laporan masuk & tuntas per bulan (seluruh kota)
    $chartMonths = $months;
    $chartMax = max(array_column($chartMonths, 'in')) ?: 1;
    $chartTop = (int) (ceil($chartMax / 10) * 10) ?: 10;
    $maxCategory = max($categories) ?: 1;
    $maxReason = max($reasons) ?: 1;

    $scopeLabel = ($district ?: 'Kota Semarang').($month ? ' · '.$monthNames[$month] : ' · 6 bulan terakhir');
@endphp

@section('content')
    <div class="{{ $isResident ? 'app-content' : 'container py-4 py-lg-5' }}">
        <header class="mb-3 mb-lg-4">
            <div class="eyebrow mb-2">Statistik terbuka · SDG 16.6 transparansi layanan publik</div>
            <h1 class="page-title mb-1">Statistik penanganan</h1>
            <p class="text-secondary mb-0" style="max-width: 44rem;">Data ini terbuka untuk umum, termasuk laporan yang ditolak beserta alasannya. Laporan yang belum diperiksa tidak dihitung.</p>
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
                ['Rata-rata penanganan', str_replace('.', ',', $avgDays).' hari', 'Dari laporan masuk hingga tuntas', 'ph-timer'],
                ['Rata-rata respons', $avgHours.' jam', 'Sampai dicek petugas', 'ph-lightning'],
                ['Tuntas tepat waktu', $onTimePercent.'%', 'Dalam batas 3 hari sejak dilaporkan', 'ph-calendar-check'],
                ['Lewat batas waktu', number_format($overdue, 0, ',', '.'), 'Belum dicek lewat 24 jam atau belum tuntas lewat 3 hari', 'ph-warning-circle'],
                ['Ditolak', number_format($rejected, 0, ',', '.'), 'Alasannya tercantum di bawah', 'ph-x-circle'],
            ] as [$label, $value, $hint, $icon])
                <div class="col-6 {{ $loop->last ? 'col-12' : '' }} {{ $loop->index < 4 ? 'col-lg-3' : 'col-lg-4' }}">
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
                    <p class="small text-secondary mb-3">Dipisahkan agar kinerja petugas terlihat apa adanya.</p>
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
                    <p class="text-caption text-secondary mt-auto pt-3 mb-0">"Sudah bersih saat dicek" berarti lokasi sudah bersih ketika petugas tiba. Foto tetap wajib dilampirkan.</p>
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
                    <p class="text-caption text-secondary mt-3 mb-0">Isi laporan yang ditolak hanya dapat dilihat oleh pelapor dan petugas.</p>
                </section>
            </div>
        </div>

        {{-- Tabel kecamatan --}}
        <section class="dash-card p-0 overflow-hidden">
            <div class="p-3 p-lg-4 pb-lg-3">
                <h2 class="dash-title mb-1">Rapor kinerja per kecamatan</h2>
                <p class="small text-secondary mb-0">{{ $month ? $monthNames[$month] : '6 bulan terakhir' }}. Batas layanan: laporan dicek dalam 24 jam dan tuntas dalam 3 hari. Laporan yang ditolak tidak ikut dihitung di persentase tuntas.</p>
            </div>
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle mb-0 small stat-table">
                    <thead>
                        <tr>
                            <th>Kecamatan</th>
                            <th class="text-end">Laporan</th>
                            <th style="width: 30%;">Tuntas</th>
                            <th class="text-end">Tepat waktu</th>
                            <th class="text-end">Lewat batas</th>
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
                                <td class="text-end">{{ $d['done'] ? round($d['on_time'] / $d['done'] * 100).'%' : '-' }}</td>
                                <td class="text-end {{ $d['overdue'] > 0 ? 'text-danger fw-semibold' : '' }}">{{ $d['overdue'] }}</td>
                                <td class="text-end">{{ $scale($d['rejected']) }}</td>
                                <td class="text-secondary">{{ $d['rejected'] > 0 ? $reasonLabels[$topReason] : '-' }}</td>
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
                        <div class="text-caption text-secondary">{{ $d['done'] ? round($d['on_time'] / $d['done'] * 100).'% tepat waktu · ' : '' }}{{ $d['overdue'] }} lewat batas · {{ $scale($d['rejected']) }} ditolak{{ $d['rejected'] > 0 ? ' · terbanyak: '.strtolower($reasonLabels[$topReason]) : '' }}</div>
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

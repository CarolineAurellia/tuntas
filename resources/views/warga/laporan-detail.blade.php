{{-- Detail laporan warga (PRD halaman 11). Menampilkan status akurat & menyembunyikan tombol Dukung pada laporan pribadi atau yang sudah selesai. --}}
@extends('layouts.warga', ['title' => $code.' - Tuntas'])

@php
    $catalog = config('demo.warga_reports', []);
    $item = $catalog[$code] ?? null;

    // Fallback bila membuka kode dari data peta lain yang belum ada di warga_reports
    if (! $item) {
        $item = [
            'mine' => false,
            'status' => 'diverifikasi',
            'category' => 'Tumpukan sampah liar',
            'title' => 'Laporan warga sekitar',
            'address' => 'Kota Semarang',
            'district' => 'Semarang Tengah',
            'landmark' => 'Di tepi jalan umum',
            'description' => 'Tumpukan sampah di ruang publik yang dilaporkan warga.',
            'reported_at' => 'Baru-baru ini',
            'supports' => 2,
            'lat' => -6.9904,
            'lng' => 110.4229,
            'photo' => true,
            'timeline' => [
                ['status' => 'diverifikasi', 'time' => 'Baru-baru ini', 'unit' => 'Petugas Kebersihan', 'note' => 'Laporan sudah diverifikasi petugas.'],
                ['status' => 'menunggu', 'time' => 'Sebelumnya', 'unit' => null, 'note' => 'Laporan terkirim.'],
            ],
        ];
    }

    $status = $item['status'];
    $isOwnReport = (bool) ($item['mine'] ?? false);
    // Aturan PRD: tombol Dukung HANYA untuk laporan orang lain yang masih aktif ditangani (diverifikasi / diproses)
    $canSupport = ! $isOwnReport && in_array($status, ['diverifikasi', 'diproses'], true);
    $stepIndex = ['menunggu' => 0, 'diverifikasi' => 1, 'diproses' => 2, 'tuntas' => 3][$status] ?? null;
    $photoUrl = ($item['photo'] ?? false) ? asset('images/hero.jpg') : null;

    $mapOptions = [
        'points' => [[
            'id' => $code,
            'lat' => $item['lat'],
            'lng' => $item['lng'],
            'status' => $status,
            'title' => $item['category'],
            'meta' => $item['landmark'],
        ]],
        'center' => [$item['lat'], $item['lng']],
        'zoom' => 16,
    ];
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content">
        {{-- Header & Kepemilikan Laporan --}}
        <div class="d-flex align-items-start gap-2 mb-3 mb-lg-4">
            <a href="{{ $isOwnReport ? route('warga.laporanku') : route('peta') }}" class="btn btn-link p-0 text-secondary flex-shrink-0" style="min-height: 44px; min-width: 44px;" aria-label="Kembali">
                <i class="ph ph-arrow-left" style="font-size: 1.5rem;"></i>
            </a>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="text-caption fw-semibold text-secondary">{{ $code }}</span>
                    <x-status-badge :status="$status" />
                    @if ($isOwnReport)
                        <span class="badge-status badge-butter"><i class="ph-bold ph-user"></i>Laporan pribadimu</span>
                    @else
                        <span class="badge-status status-menunggu"><i class="ph-bold ph-users"></i>Laporan warga sekitar</span>
                    @endif
                </div>
                <h1 class="page-title mb-0">{{ $item['category'] }}</h1>
                <div class="small text-secondary mt-1">
                    <i class="ph ph-map-pin"></i> {{ $item['district'] }} · dilaporkan {{ $item['reported_at'] }}
                </div>
            </div>
        </div>

        {{-- Progres 4 tahap (tampil bila tidak ditolak) --}}
        @if ($stepIndex !== null)
            <ol class="flow-steps mb-3 mb-lg-4" aria-label="Tahap penanganan laporan">
                @foreach (['Terkirim', 'Diverifikasi', 'Diproses', 'Tuntas'] as $i => $label)
                    <li class="{{ $i < $stepIndex ? 'is-done' : ($i === $stepIndex ? 'is-current' : '') }}" @if ($i === $stepIndex) aria-current="step" @endif>
                        <span class="flow-dot">@if ($i < $stepIndex)<i class="ph-bold ph-check"></i>@else{{ $i + 1 }}@endif</span>
                        <span class="flow-label">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        {{-- Kotak Alasan Penolakan (Menonjol di Atas jika Ditolak) --}}
        @if ($status === 'ditolak' && isset($item['reject']))
            <section class="dash-card mb-3 mb-lg-4" style="border-color: #E8B4AF; background: #FFF9F8;">
                <div class="d-flex flex-wrap align-items-start gap-3">
                    <span class="icon-circle status-ditolak flex-shrink-0"><i class="ph-bold ph-x-circle"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="text-caption fw-bold text-uppercase" style="color: var(--tn-danger); letter-spacing: .04em;">Laporan belum dapat ditangani</div>
                        <h2 class="dash-title mb-1" style="color: var(--tn-danger);">{{ $item['reject']['reason'] }}</h2>
                        <p class="small mb-3" style="color: var(--tn-ink);">{{ $item['reject']['note'] }}</p>
                        @if ($isOwnReport)
                            <a href="{{ route('warga.lapor') }}" class="btn btn-primary btn-sm px-4">
                                <i class="ph-bold ph-camera"></i>Foto ulang &amp; buat laporan baru
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- Kotak Hasil Selesai & Poin (Menonjol di Atas jika Tuntas) --}}
        @if ($status === 'tuntas' && isset($item['completion']))
            <section class="reward-strip mb-3 mb-lg-4">
                <span class="icon-circle status-tuntas flex-shrink-0"><i class="ph-bold ph-check-circle"></i></span>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold" style="color: var(--tn-primary);">{{ $item['completion']['type'] }} · Selesai {{ strtolower($item['completion']['completed_at']) }}</div>
                    <div class="small text-secondary">{{ $item['completion']['note'] }}</div>
                </div>
                @if ($isOwnReport)
                    <span class="badge-status status-tuntas py-1 px-3">
                        <i class="ph-bold ph-coins"></i>+15 poin masuk ke akunmu
                    </span>
                @endif
            </section>
        @endif

        <div class="row g-3 g-lg-4 align-items-start">
            {{-- ===== Kiri: Foto Sebelum/Sesudah + Data Laporan + Peta ===== --}}
            <div class="col-lg-7 d-flex flex-column gap-3">
                @if ($status === 'tuntas')
                    {{-- Perbandingan Foto Sebelum & Sesudah --}}
                    <section class="dash-card">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="dash-title mb-0">Bukti penanganan</h2>
                            <span class="text-caption text-secondary">Foto sebelum &amp; sesudah dibersihkan</span>
                        </div>
                        <div class="row g-2 g-md-3">
                            <div class="col-12 col-sm-6">
                                <div class="evidence-photo" @if ($photoUrl) style="background-image: url('{{ $photoUrl }}');" @endif>
                                    @unless ($photoUrl)<i class="ph ph-image"></i>@endunless
                                    <span class="evidence-tag">Sebelum · foto laporan</span>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <div class="evidence-photo evidence-after">
                                    <div class="text-center px-3">
                                        <i class="ph-fill ph-check-circle d-block mb-1" style="font-size: 2.5rem; color: var(--tn-primary);"></i>
                                        <span class="small fw-bold d-block" style="color: var(--tn-primary);">Lokasi sudah bersih</span>
                                        <span class="text-caption text-secondary">Bukti terverifikasi petugas</span>
                                    </div>
                                    <span class="evidence-tag">Sesudah · bukti petugas</span>
                                </div>
                            </div>
                        </div>
                    </section>
                @else
                    <div class="evidence-photo evidence-main" @if ($photoUrl) style="background-image: url('{{ $photoUrl }}');" @endif>
                        @unless ($photoUrl)
                            <div class="text-center px-3">
                                <i class="ph ph-image d-block mb-1"></i>
                                <span class="small fw-semibold d-block" style="color: var(--tn-ink);">Foto kurang jelas / gelap</span>
                            </div>
                        @endunless
                        <span class="evidence-tag">{{ $isOwnReport ? 'Foto laporanmu' : 'Foto dari pelapor' }}</span>
                    </div>
                @endif

                <section class="dash-card">
                    <h2 class="dash-title mb-3">Rincian lokasi &amp; laporan</h2>
                    <div class="landmark-box mb-3">
                        <span class="text-caption fw-semibold text-uppercase" style="letter-spacing: .04em;">Patokan lokasi</span>
                        <div class="fw-semibold">{{ $item['landmark'] }}</div>
                    </div>
                    <dl class="detail-list mb-0">
                        <dt>Alamat</dt>
                        <dd>{{ $item['address'] }}</dd>
                        <dt>Kecamatan</dt>
                        <dd>{{ $item['district'] }}</dd>
                        <dt>Deskripsi</dt>
                        <dd>{{ $item['description'] }}</dd>
                        <dt>Dukungan</dt>
                        <dd class="mb-0">
                            <span class="fw-semibold" id="detailSupportCount" data-count="{{ $item['supports'] }}">{{ $item['supports'] }} warga</span> ikut mendukung
                        </dd>
                    </dl>
                </section>

                <section class="dash-card">
                    <h2 class="dash-title mb-3">Titik di peta</h2>
                    <div class="dash-map" style="height: 14rem;">
                        <div id="wargaReportMap" class="w-100 h-100" role="region" aria-label="Peta titik laporan {{ $code }}"></div>
                    </div>
                </section>
            </div>

            {{-- ===== Kanan: Panel Status Kepemilikan / Dukungan + Riwayat Status ===== --}}
            <div class="col-lg-5 d-flex flex-column gap-3">
                @if ($isOwnReport)
                    <section class="dash-card" style="background: #FAFCF9;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ph-bold ph-info" style="color: var(--tn-primary); font-size: 1.25rem;"></i>
                            <h2 class="dash-title mb-0">Ini laporan pribadimu</h2>
                        </div>
                        @if ($status === 'tuntas')
                            <p class="small text-secondary mb-0">Laporanmu sudah selesai ditangani petugas. Total <strong>+15 Eco Points</strong> (+10 saat diverifikasi dan +5 saat tuntas) sudah tercatat di akunmu.</p>
                        @elseif ($status === 'ditolak')
                            <p class="small text-secondary mb-0">Laporan yang ditolak tidak mengurangi poinmu. Kamu bisa memotret ulang dari jarak yang jelas lalu mengirim laporan baru.</p>
                        @elseif ($status === 'menunggu')
                            <p class="small text-secondary mb-0">Laporanmu sedang menunggu pemeriksaan petugas. Kamu akan mendapat <strong>+10 poin</strong> begitu dinyatakan valid.</p>
                        @else
                            <p class="small text-secondary mb-0">Laporanmu sudah valid (<strong>+10 poin</strong> tercatat) dan sedang dalam antrean penyelesaian lapangan untuk tambahan <strong>+5 poin</strong>. Laporan milik sendiri tidak memiliki tombol dukung.</p>
                        @endif
                    </section>
                @elseif ($canSupport)
                    <section class="action-panel">
                        <div class="step-eyebrow">Kolaborasi warga</div>
                        <h2 class="dash-title mb-1">Kamu melihat sampah ini juga?</h2>
                        <p class="small text-secondary mb-3">Bantu dukung supaya laporan ini naik prioritas di antrean petugas, tanpa perlu mengirim laporan ganda.</p>
                        <button type="button" class="btn btn-primary w-100" id="supportDetailBtn">
                            <i class="ph-bold ph-hand-heart"></i><span>Dukung laporan ini</span>
                        </button>
                        <p class="text-caption text-secondary mb-0 mt-2">Satu akun hanya bisa mendukung sekali per laporan.</p>
                    </section>
                @else
                    <section class="dash-card" style="background: #FAFCF9;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="ph-bold ph-check-circle" style="color: var(--tn-primary); font-size: 1.25rem;"></i>
                            <h2 class="dash-title mb-0">Sudah selesai ditangani</h2>
                        </div>
                        <p class="small text-secondary mb-0">Laporan warga ini sudah tuntas dibersihkan petugas sehingga tombol dukungan sudah ditutup.</p>
                    </section>
                @endif

                <section class="dash-card">
                    <h2 class="dash-title mb-3">Riwayat status</h2>
                    <ol class="audit-list list-unstyled mb-0">
                        @foreach ($item['timeline'] as $step)
                            <li class="{{ $loop->first ? 'is-latest' : '' }}">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <x-status-badge :status="$step['status']" />
                                    <span class="text-caption text-secondary">{{ $step['time'] }}</span>
                                </div>
                                <div class="small">{{ $step['note'] }}</div>
                                @if (! empty($step['unit']))
                                    <div class="text-caption text-secondary">{{ $step['unit'] }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/tuntas-map.js') }}?v={{ filemtime(public_path('js/tuntas-map.js')) }}"></script>
    <script>
        TuntasMap.create('wargaReportMap', @json($mapOptions));

        (function () {
            const btn = document.getElementById('supportDetailBtn');
            if (!btn) { return; }
            btn.addEventListener('click', function () {
                if (btn.dataset.supported === '1') { return; }
                btn.dataset.supported = '1';
                const counter = document.getElementById('detailSupportCount');
                const next = parseInt(counter.dataset.count, 10) + 1;
                counter.dataset.count = String(next);
                counter.textContent = next + ' warga';

                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-bold ph-check-circle"></i><span>Dukunganmu tercatat</span>';
            });
        })();
    </script>
@endpush

@extends('layouts.warga', ['title' => 'Lapor - Tuntas'])

@php
    // Daftar tetap dari PRD bagian 7 (juga label AI)
    $categories = [
        'tumpukan_liar' => 'Tumpukan sampah liar',
        'saluran_air' => 'Sampah di saluran air/sungai',
        'fasilitas_umum' => 'Sampah berserakan di fasilitas umum',
        'tempat_sampah_rusak' => 'Tempat sampah umum rusak atau kurang',
    ];

    // Ikon dan contoh supaya pengguna yakin memilih
    $categoryMeta = [
        'tumpukan_liar' => ['ph-trash', 'Plastik, karung, atau buangan di pinggir jalan'],
        'saluran_air' => ['ph-waves', 'Menyumbat selokan, parit, atau aliran sungai'],
        'fasilitas_umum' => ['ph-park', 'Taman kota, trotoar, halte BRT, atau alun-alun'],
        'tempat_sampah_rusak' => ['ph-warning-octagon', 'Tong penuh meluber, pecah, atau belum tersedia'],
    ];

    $districts = [
        'Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati',
        'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan',
        'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu',
    ];
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content">
        <header class="page-head mb-3 mb-lg-4">
            <a href="{{ route('warga.beranda') }}" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 mb-2"><i class="ph-bold ph-arrow-left"></i>Beranda</a>
            <h1 class="page-title mb-1">Lapor sampah</h1>
            <p class="text-secondary mb-0">Empat langkah singkat. Laporan Anda langsung diteruskan ke petugas.</p>
        </header>

        {{-- ===== Form laporan ===== --}}
        @if ($errors->any())
            <div class="alert alert-danger d-flex gap-2 align-items-start mb-3" role="alert">
                <i class="ph-bold ph-warning-circle mt-1"></i>
                <div>
                    <div class="fw-semibold">Laporan belum terkirim</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                    <div class="small mt-1">Pilih foto kembali, lalu kirim ulang.</div>
                </div>
            </div>
        @endif

        {{-- Muncul saat warga memilih "Ya, sama" untuk laporan yang belum bisa didukung --}}
        <div id="sameSpotNotice" class="alert rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold d-none" role="status">
            <i class="ph-bold ph-check-circle"></i>
            <span class="flex-grow-1" data-notice-text></span>
            <a href="{{ route('warga.beranda') }}" class="btn btn-sm btn-outline-primary flex-shrink-0">Ke beranda</a>
        </div>

        <form id="reportForm" action="{{ route('warga.lapor.store') }}" method="POST" enctype="multipart/form-data" data-validate @class(['d-none' => $createdReport])>
            @csrf
            <input type="hidden" name="ai_category" id="aiCategoryInput">
            <input type="hidden" name="ai_confidence" id="aiConfidenceInput">
            <div class="row g-3 g-lg-4 align-items-start">
                <div class="col-lg-8 d-flex flex-column gap-3">

                    {{-- 1. Foto: kosong -> kamera langsung di halaman -> pratinjau --}}
                    <section class="dash-card">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="step-head mb-0"><span class="step-number">1</span>Foto masalahnya</h2>
                            <span id="camLive" class="cam-live d-none"><span class="cam-live-dot"></span>Kamera aktif</span>
                        </div>

                        {{-- Keadaan kosong --}}
                        <div id="photoEmpty" class="photo-drop flex-column">
                            <span class="icon-circle mb-2"><i class="ph ph-camera"></i></span>
                            <span class="fw-semibold" style="color: var(--tn-ink);">Foto sampahnya dari dekat</span>
                            <span class="text-caption text-secondary mb-3">Dari kamera atau galeri HP</span>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="button" id="openCamera" class="btn btn-accent px-4"><i class="ph-bold ph-camera"></i>Buka kamera</button>
                                <label for="photo" class="btn btn-outline-primary px-4 mb-0"><i class="ph-bold ph-images"></i>Pilih dari galeri</label>
                            </div>
                        </div>

                        {{-- Kamera langsung --}}
                        <div id="cameraView" class="camera-view d-none">
                            <video id="cameraVideo" playsinline muted></video>
                            <div class="camera-hud-top">
                                <span class="camera-hint">Arahkan kamera ke tumpukan sampah</span>
                                <button type="button" id="torchBtn" class="camera-icon-btn d-none" aria-label="Lampu kilat" aria-pressed="false"><i class="ph-bold ph-lightning"></i></button>
                            </div>
                            <span class="camera-reticle" aria-hidden="true"></span>
                            <div class="camera-dock">
                                <button type="button" id="cancelCamera" class="camera-text-btn">Batal</button>
                                <button type="button" id="shutter" class="camera-shutter" aria-label="Ambil foto"><span></span></button>
                                <div class="d-flex gap-2">
                                    <label for="photo" class="camera-icon-btn mb-0" aria-label="Pilih dari galeri"><i class="ph-bold ph-images"></i></label>
                                    <button type="button" id="switchCamera" class="camera-icon-btn" aria-label="Ganti kamera"><i class="ph-bold ph-arrows-clockwise"></i></button>
                                </div>
                            </div>
                        </div>

                        {{-- Pratinjau --}}
                        <div id="photoPreviewWrap" class="photo-preview d-none">
                            <img id="photoPreview" alt="Pratinjau foto laporan">
                            <button type="button" id="retakePhoto" class="photo-retake"><i class="ph-bold ph-arrows-clockwise"></i>Ganti foto</button>
                        </div>

                        <input type="file" id="photo" name="photo" accept="image/*" class="visually-hidden" data-msg="Foto wajib dilampirkan." data-anchor="photoEmpty" required>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <span class="hint-chip"><i class="ph ph-user-circle-minus"></i>Hindari wajah orang</span>
                            <span class="hint-chip"><i class="ph ph-car-simple"></i>Hindari plat nomor</span>
                            <span class="hint-chip"><i class="ph ph-eye"></i>Pastikan sampahnya terlihat jelas</span>
                        </div>
                    </section>

                    {{-- 2. Kategori: saran AI + bisa diubah --}}
                    <section class="dash-card">
                        <h2 class="step-head"><span class="step-number">2</span>Kategori</h2>

                        <div id="aiWaiting" class="small text-secondary"><i class="ph ph-image"></i> Pilih foto terlebih dahulu, jenis sampah akan dikenali otomatis.</div>
                        <div id="aiLoading" class="ai-card d-none" aria-live="polite">
                            <span class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></span>
                            <span class="fw-semibold" style="color: var(--tn-primary);">Mengenali foto…</span>
                        </div>
                        <div id="aiResult" class="ai-card d-none" aria-live="polite">
                            <div class="flex-grow-1">
                                <div class="text-caption text-secondary mb-1"><i class="ph-bold ph-scan"></i> Saran dari AI</div>
                                <div class="fw-bold" id="aiCategory" style="color: var(--tn-primary);"></div>
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <div class="progress flex-grow-1" style="height: .375rem;" role="progressbar" aria-label="Tingkat keyakinan AI"><div class="progress-bar" id="aiBar"></div></div>
                                    <span class="small fw-semibold" id="aiConfidence"></span>
                                </div>
                                <div class="small text-secondary mt-1" id="aiMeta"></div>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm px-3 flex-shrink-0" id="changeCategory" style="min-height: 40px;">Ubah kategori</button>
                        </div>

                        <div id="aiFailed" class="ai-note d-none" role="status"><i class="ph-bold ph-warning"></i><span>Jenis sampah belum dikenali. Silakan pilih secara manual.</span></div>

                        {{-- Pilihan manual: terbuka jika "Ubah kategori" atau AI gagal --}}
                        <div id="categoryList" class="category-list d-none mt-3" data-field-group="Kategori">
                            @foreach ($categories as $value => $label)
                                <input type="radio" class="btn-check" name="category" id="category_{{ $value }}" value="{{ $value }}" required>
                                <label class="category-option" for="category_{{ $value }}">
                                    <span class="category-icon"><i class="ph {{ $categoryMeta[$value][0] }}"></i></span>
                                    <span class="flex-grow-1">
                                        <span class="d-block fw-semibold">{{ $label }}</span>
                                        <span class="d-block text-caption text-secondary">{{ $categoryMeta[$value][1] }}</span>
                                    </span>
                                    <span class="category-radio" aria-hidden="true"></span>
                                </label>
                            @endforeach
                            <p class="text-caption text-secondary mb-0 mt-1"><i class="ph ph-info"></i> Pilihan Anda yang digunakan. Saran AI hanya sebagai bantuan.</p>
                        </div>
                    </section>

                    {{-- 3. Lokasi --}}
                    <section class="dash-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="step-head mb-0"><span class="step-number">3</span>Lokasi</h2>
                            <div class="layer-toggle" role="group" aria-label="Tampilan peta">
                                <button type="button" class="is-active" data-layer="map">Peta</button>
                                <button type="button" data-layer="satellite">Satelit</button>
                            </div>
                        </div>

                        <div class="map-picker">
                            <div id="pickMap" class="w-100 h-100" role="region" aria-label="Peta lokasi laporan. Geser pin ke titik sampah."></div>
                            <button type="button" id="useGps" class="map-gps-btn"><i class="ph-bold ph-crosshair"></i>Gunakan lokasi saya</button>
                        </div>
                        <div id="gpsStatus" class="gps-status" aria-live="polite"><i class="ph ph-hand-pointing"></i>Geser pin ke titik sampah, atau gunakan lokasi Anda.</div>

                        <div class="row g-3 mt-1">
                            <div class="col-12">
                                <label for="address" class="form-label">Alamat <span class="fw-normal text-secondary">(terisi otomatis, bisa diubah)</span></label>
                                <input type="text" id="address" name="address" class="form-control" placeholder="Jl. Pandanaran No. 45">
                            </div>
                            <div class="col-md-6">
                                <label for="district" class="form-label">Kecamatan</label>
                                <select id="district" name="district" class="form-select" required>
                                    <option value="">Pilih kecamatan</option>
                                    @foreach ($districts as $district)
                                        <option value="{{ $district }}">{{ $district }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="landmark" class="form-label">Patokan</label>
                                <input type="text" id="landmark" name="landmark" class="form-control" placeholder="Depan halte BRT Simpang Lima" data-msg="Patokan wajib diisi supaya petugas mudah menemukan titiknya." required>
                            </div>
                            <div class="col-12">
                                <label for="context_photo" class="form-label">Foto suasana sekitar <span class="fw-normal text-secondary">(opsional)</span></label>
                                <input type="file" id="context_photo" name="context_photo" accept="image/*" class="form-control">
                                <div class="form-text">Membantu petugas menemukan lokasi.</div>
                            </div>
                        </div>
                        <input type="hidden" name="latitude" id="latitude">
                        <input type="hidden" name="longitude" id="longitude">
                    </section>

                    {{-- 4. Deskripsi --}}
                    <section class="dash-card">
                        <h2 class="step-head"><span class="step-number">4</span>Deskripsi <span class="small fw-normal text-secondary ms-1">(opsional)</span></h2>
                        <label for="description" class="visually-hidden">Deskripsi</label>
                        <textarea id="description" name="description" class="form-control" rows="3" maxlength="280" placeholder="Sampah plastik menumpuk sejak seminggu, mulai bau"></textarea>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <button type="button" id="useAiDescription" class="hint-chip border-0 d-none"><i class="ph-bold ph-scan"></i>Pakai saran AI</button>
                            <span class="form-text ms-auto"><span id="descCount">0</span>/280</span>
                        </div>
                    </section>
                </div>

                {{-- Ringkasan (desktop: menempel di kanan) --}}
                <aside class="col-lg-4">
                    <div class="summary-card">
                        <h2 class="dash-title mb-3">Ringkasan</h2>
                        <div class="summary-thumb mb-3" id="summaryThumb"><i class="ph ph-image"></i></div>
                        <ul class="summary-list">
                            <li data-check="photo"><i class="ph-bold ph-circle"></i><span>Foto</span><b id="sumPhoto">Belum ada</b></li>
                            <li data-check="category"><i class="ph-bold ph-circle"></i><span>Kategori</span><b id="sumCategory">Belum dipilih</b></li>
                            <li data-check="location"><i class="ph-bold ph-circle"></i><span>Lokasi</span><b id="sumLocation">Belum dipilih</b></li>
                            <li data-check="landmark"><i class="ph-bold ph-circle"></i><span>Patokan</span><b id="sumLandmark">Belum diisi</b></li>
                        </ul>
                        <button type="submit" class="btn btn-primary w-100 mt-3 d-none d-lg-inline-flex"><i class="ph-bold ph-paper-plane-tilt"></i>Kirim laporan</button>
                        <p class="text-caption text-secondary text-center mt-2 mb-0">Sistem akan memeriksa laporan serupa di sekitar lokasi sebelum dikirim.</p>
                    </div>
                </aside>
            </div>

            {{-- HP: tombol kirim menempel di bawah --}}
            <div class="action-bar d-lg-none mt-3">
                <button type="submit" class="btn btn-primary w-100"><i class="ph-bold ph-paper-plane-tilt"></i>Kirim laporan</button>
            </div>
        </form>

        {{-- ===== Layar sukses kirim laporan baru ===== --}}
        <div id="successScreen" @class(['d-none' => ! $createdReport]) aria-live="polite">
            <section class="success-hero mb-3">
                <span class="success-icon"><i class="ph-bold ph-check"></i></span>
                <h1 class="display-num text-white mb-2" id="successTitle" style="font-size: clamp(1.75rem, 4vw, 2.5rem);">Laporan terkirim</h1>
                <p class="text-mint mb-4" id="successText">Laporan sedang menunggu pemeriksaan petugas.</p>
                <div class="ticket-strip">
                    <div>
                        <div class="text-caption text-mint" id="successCodeLabel">Nomor laporan</div>
                        <div class="ticket-code" id="successCode">{{ $createdReport?->code }}</div>
                    </div>
                    <button type="button" id="copyCode" class="btn btn-accent btn-sm px-3" style="min-height: 40px;"><i class="ph-bold ph-copy"></i>Salin nomor</button>
                </div>
            </section>

            <section class="reward-strip mb-3">
                <span class="points-coin"><i class="ph-bold ph-coins"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-bold" style="color: var(--tn-primary);"><span id="rewardPoints">+15</span> poin menanti Anda</div>
                    <div class="small text-secondary" id="rewardText">+10 jika valid, dan +5 setelah sampah dibersihkan.</div>
                </div>
                <div class="text-end small fw-semibold text-nowrap" style="color: var(--tn-primary);">{{ auth()->user()->points ?? 0 }} → <span id="rewardAfter">{{ (auth()->user()->points ?? 0) + 15 }}</span> poin</div>
            </section>

            <div class="row g-3">
                <div class="col-lg-6">
                    <section class="dash-card h-100">
                        <div class="success-photo mb-3" id="successPhoto">
                            @if ($createdReport?->photoUrl())
                                <img src="{{ $createdReport->photoUrl() }}" alt="Foto laporan Anda">
                            @else
                                <i class="ph ph-image"></i>
                            @endif
                        </div>
                        <x-status-badge status="menunggu" class="mb-2" />
                        <div class="text-caption text-secondary">Kategori</div>
                        <h2 class="dash-title mb-2" id="successCategory">{{ $createdReport?->categoryName() }}</h2>
                        <div class="small" style="color: var(--tn-ink);"><i class="ph ph-map-pin"></i> <span id="successAddress">{{ $createdReport?->address }}</span></div>
                        <div class="small text-secondary" id="successPlace">{{ $createdReport ? $createdReport->district.' · Patokan: '.$createdReport->landmark : '' }}</div>
                    </section>
                </div>
                <div class="col-lg-6">
                    <section class="dash-card h-100 d-flex flex-column">
                        <h2 class="dash-title mb-3">Proses penanganan</h2>
                        <ol class="process-steps mb-4">
                            <li class="is-done"><span class="process-dot"></span><div><div class="fw-semibold">Laporan diterima</div><div class="small text-secondary">Diteruskan ke petugas · baru saja</div></div></li>
                            <li><span class="process-dot"></span><div><div class="fw-semibold">Dicek petugas</div><div class="small text-secondary">Biasanya dalam beberapa jam · +10 poin jika valid</div></div></li>
                            <li><span class="process-dot"></span><div><div class="fw-semibold">Dibersihkan dan difoto</div><div class="small text-secondary">Anda mendapat pemberitahuan dan +5 poin</div></div></li>
                        </ol>
                        <div class="d-flex flex-column flex-sm-row gap-2 mt-auto">
                            <a href="{{ route('warga.laporanku') }}" class="btn btn-primary flex-grow-1">Lihat laporanku</a>
                            <a href="{{ route('warga.lapor') }}" class="btn btn-outline-primary flex-grow-1">Lapor lagi</a>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- ===== Layar khusus setelah Dukung / Upvote (terpisah agar tidak rancu dengan laporan baru) ===== --}}
        <div id="supportSuccessScreen" class="d-none" aria-live="polite">
            <section class="success-hero mb-3">
                <span class="success-icon"><i class="ph-bold ph-hand-heart"></i></span>
                <h1 class="display-num text-white mb-2" style="font-size: clamp(1.75rem, 4vw, 2.5rem);">Dukungan Anda tercatat</h1>
                <p class="text-mint mb-4">Laporan tidak terkirim ganda. Dukungan Anda menaikkan prioritas penanganan titik ini.</p>
                <div class="ticket-strip">
                    <div>
                        <div class="text-caption text-mint">Laporan yang Anda dukung</div>
                        <div class="ticket-code" id="supportedCode">-</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" id="copySupportedCode" class="btn btn-accent btn-sm px-3" style="min-height: 40px;"><i class="ph-bold ph-copy"></i>Salin nomor</button>
                    </div>
                </div>
            </section>

            {{-- Hasil Upvote pada Laporan yang Didukung --}}
            <section class="dash-card mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <div class="text-caption fw-semibold" style="color: var(--tn-primary);">Hasil dukungan Anda</div>
                        <h2 class="dash-title mb-0">Data laporan yang Anda dukung</h2>
                    </div>
                    <span class="badge-status status-tuntas"><i class="ph-bold ph-check-circle"></i>+1 dukungan Anda tercatat</span>
                </div>

                <div class="row g-3 align-items-center">
                    <div class="col-md-5">
                        <div class="dup-preview-photo mb-0" id="supportedPhoto">
                            <span class="evidence-tag" id="supportedTag">-</span>
                        </div>
                    </div>
                    <div class="col-md-7 d-flex flex-column gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge-status badge-butter"><i class="ph-bold ph-fire"></i>Prioritas warga</span>
                        </div>
                        <h3 class="dash-title mb-0" id="supportedCategoryTitle">Tumpukan sampah liar</h3>
                        <div class="small" style="color: var(--tn-ink);"><i class="ph ph-map-pin"></i> <span id="supportedAddress">-</span></div>
                        <div class="small text-secondary"><i class="ph ph-signpost"></i> Patokan: <span id="supportedLandmark">-</span></div>

                        {{-- Kotak Angka Hasil Upvote --}}
                        <div class="upvote-result-box mt-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="upvote-count-pill"><i class="ph-bold ph-hand-heart"></i> <span id="supportedCount">0</span> dukungan</span>
                                <span class="small text-secondary" id="supportedMessage"></span>
                            </div>
                            <div class="text-caption text-secondary mt-1">
                                <i class="ph-bold ph-coins" style="color: var(--tn-primary);"></i> Anda mendapat <strong>+1 poin</strong> jika laporan ini valid (maksimal 5 per hari).
                            </div>
                        </div>

                        <div class="pt-1">
                            <a href="#" id="supportedLink" class="btn btn-outline-primary btn-sm px-3" style="min-height: 40px;">
                                Buka detail &amp; riwayat laporan <i class="ph-bold ph-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Data Upvote Laporan Lain di Sekitar --}}
            <section class="dash-card mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="dash-title mb-1">Laporan lain di sekitar Anda</h2>
                        <p class="small text-secondary mb-0">Periksa isinya, lalu dukung jika Anda juga melihat sampah tersebut.</p>
                    </div>
                    <a href="{{ route('peta') }}" class="dash-link">Lihat di peta <i class="ph-bold ph-arrow-right"></i></a>
                </div>

                <div class="d-flex flex-column gap-2">
                    @forelse ($otherNearbyUpvotes as $item)
                        <div class="nearby-upvote-card" data-nearby-card>
                            <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                                <span class="dup-thumb flex-shrink-0" aria-hidden="true" @if ($item['photo']) style="background-image: url('{{ $item['photo'] }}');" @endif></span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="text-caption fw-semibold text-secondary">{{ $item['code'] }} · {{ $item['district'] }}</span>
                                        <x-status-badge :status="$item['status']" />
                                    </div>
                                    <div class="report-row-title">{{ $item['category'] }}</div>
                                    <div class="small text-secondary"><i class="ph ph-map-pin"></i> {{ $item['address'] }}</div>
                                    <div class="text-caption text-secondary"><i class="ph ph-signpost"></i> Patokan: {{ $item['landmark'] }}</div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0 ms-auto">
                                <span class="officer-supports is-high me-1" data-support-count="{{ $item['supports'] }}">
                                    <i class="ph-bold ph-hand-heart"></i><span>{{ $item['supports'] }} dukungan</span>
                                </span>
                                <button type="button" class="btn btn-outline-primary btn-sm px-3" style="min-height: 40px;"
                                        data-preview-upvote='@json($item)'>
                                    <i class="ph ph-eye"></i>Lihat detail
                                </button>
                                <button type="button" class="btn btn-support" data-quick-upvote data-url="{{ $item['support_url'] }}">
                                    <i class="ph-bold ph-hand-heart"></i><span>Dukung</span>
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="small text-secondary mb-0">Belum ada laporan lain yang bisa didukung.</p>
                    @endforelse
                </div>
            </section>

            <div class="d-flex flex-column flex-sm-row gap-2">
                <a href="{{ route('warga.beranda') }}" class="btn btn-primary flex-grow-1">Kembali ke beranda</a>
                <a href="{{ route('warga.lapor') }}" class="btn btn-outline-primary flex-grow-1">Buat laporan di titik lain</a>
            </div>
        </div>
    </div>

    {{-- ===== Modal Peringatan Laporan Ganda dengan Preview Lengkap (radius ±50 m, PRD bagian 7) ===== --}}
    <div class="modal fade" id="duplicateModal" tabindex="-1" aria-labelledby="duplicateTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-5 border-0 p-2">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-2">
                        <span class="icon-circle status-diproses" style="width: 2.5rem; height: 2.5rem; font-size: 1.25rem;"><i class="ph-bold ph-copy"></i></span>
                        <div>
                            <div class="text-caption fw-semibold" style="color: #9A4508;" id="dupRadius">Laporan serupa di dekat Anda</div>
                            <h2 class="dash-title mb-0" id="duplicateTitle">Periksa dulu, apakah ini titik yang sama?</h2>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">Sudah ada laporan yang mirip dengan laporan Anda. Periksa foto dan patokannya:</p>

                    {{-- Kartu Preview Jelas Laporan yang Sudah Ada --}}
                    <div class="dup-preview-card mb-3">
                        <div class="dup-preview-photo" id="dupPhoto">
                            <span class="evidence-tag" id="dupTag">-</span>
                        </div>
                        <div class="p-3 d-flex flex-column gap-2">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span class="text-caption fw-bold" style="color: var(--tn-primary);" id="dupCode">-</span>
                            </div>

                            <h3 class="dash-title mb-0" id="duplicateCategory">Tumpukan sampah liar</h3>

                            <div class="dup-detail-box">
                                <div class="small fw-semibold" style="color: var(--tn-ink);">
                                    <i class="ph-bold ph-map-pin" style="color: var(--tn-primary);"></i> <span id="dupAddress">-</span>
                                </div>
                                <div class="small mt-1" style="color: var(--tn-butter-ink);">
                                    <i class="ph-bold ph-signpost"></i> <strong>Patokan:</strong> <span id="dupLandmark">-</span>
                                </div>
                            </div>

                            <p class="small text-secondary mb-0" id="dupDesc"></p>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top" style="border-color: var(--tn-line) !important;">
                                <span class="officer-supports is-high">
                                    <i class="ph-bold ph-hand-heart"></i> <span id="dupSupports">0</span> warga sudah mendukung
                                </span>
                                <a href="#" id="dupLink" target="_blank" rel="noopener" class="small fw-semibold text-decoration-none">
                                    Lihat detail <i class="ph-bold ph-arrow-square-out"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <button type="button" class="btn btn-primary" id="supportExisting"><i class="ph-bold ph-hand-heart"></i>Ya, sama. Dukung laporan ini</button>
                        <p class="text-caption text-secondary text-center mb-0" id="dupSameNote"></p>
                        <a href="#" class="btn btn-primary d-none" id="openMine"><i class="ph-bold ph-eye"></i>Lihat laporan saya</a>
                        <button type="button" class="btn btn-outline-primary" id="sendAnyway">Bukan titik yang sama, tetap kirim laporan saya</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Modal Preview Laporan Lain sebelum Upvote ===== --}}
    <div class="modal fade" id="nearbyPreviewModal" tabindex="-1" aria-labelledby="nearbyPreviewTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-5 border-0 p-2">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <div class="text-caption text-secondary" id="npCode">-</div>
                        <h2 class="dash-title mb-0" id="nearbyPreviewTitle">Detail laporan warga</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="dup-preview-card mb-3">
                        <div class="dup-preview-photo" id="npPhoto">
                            <span class="evidence-tag" id="npMeta">-</span>
                        </div>
                        <div class="p-3 d-flex flex-column gap-2">
                            <h3 class="dash-title mb-0" id="npCategory">-</h3>
                            <div class="dup-detail-box">
                                <div class="small fw-semibold" style="color: var(--tn-ink);"><i class="ph-bold ph-map-pin" style="color: var(--tn-primary);"></i> <span id="npAddress">-</span></div>
                                <div class="small mt-1" style="color: var(--tn-butter-ink);"><i class="ph-bold ph-signpost"></i> <strong>Patokan:</strong> <span id="npLandmark">-</span></div>
                            </div>
                            <p class="small text-secondary mb-0" id="npDesc">-</p>
                            <div class="pt-2 border-top d-flex align-items-center justify-content-between" style="border-color: var(--tn-line) !important;">
                                <span class="officer-supports is-high"><i class="ph-bold ph-hand-heart"></i> <span id="npSupports">0</span> warga mendukung</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-primary flex-grow-1" id="npSupportBtn"><i class="ph-bold ph-hand-heart"></i>Dukung laporan ini</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const form = document.getElementById('reportForm');
            const categories = @json($categories);
            const districts = @json($districts);

            // ---------- Ringkasan ----------
            function setCheck(key, done, text) {
                const item = document.querySelector('[data-check="' + key + '"]');
                item.classList.toggle('is-done', done);
                item.querySelector('i').className = done ? 'ph-fill ph-check-circle' : 'ph-bold ph-circle';
                if (text) {
                    item.querySelector('b').textContent = text;
                }
            }

            // ---------- 1. Foto + pratinjau ----------
            // Foto dari galeri bisa sangat besar atau berformat lain (misalnya HEIC dari iPhone).
            // Sebelum dipakai, foto diperkecil jadi JPG maks. 1600 px supaya AI dan server selalu bisa membacanya.
            const photo = document.getElementById('photo');
            const preview = document.getElementById('photoPreview');

            function shrinkImage(file) {
                return new Promise(function (resolve, reject) {
                    const url = URL.createObjectURL(file);
                    const image = new Image();
                    image.onload = function () {
                        const scale = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight));
                        const canvas = document.createElement('canvas');
                        canvas.width = Math.round(image.naturalWidth * scale);
                        canvas.height = Math.round(image.naturalHeight * scale);
                        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
                        URL.revokeObjectURL(url);
                        canvas.toBlob(function (blob) {
                            blob ? resolve(new File([blob], 'foto-laporan.jpg', { type: 'image/jpeg' })) : reject(new Error('gagal'));
                        }, 'image/jpeg', 0.85);
                    };
                    image.onerror = function () {
                        URL.revokeObjectURL(url);
                        reject(new Error('tidak terbaca'));
                    };
                    image.src = url;
                });
            }

            // Ganti isi input file dengan versi kecil. Mengembalikan file baru, atau null jika foto tidak terbaca.
            function prepareInput(input) {
                const file = input.files[0];
                if (!file || file.__prepared) {
                    return Promise.resolve(file || null);
                }
                return shrinkImage(file).then(function (small) {
                    small.__prepared = true;
                    const transfer = new DataTransfer();
                    transfer.items.add(small);
                    input.files = transfer.files;
                    input.files[0].__prepared = true;
                    return input.files[0];
                }).catch(function () {
                    input.value = '';
                    return null;
                });
            }

            photo.addEventListener('change', function () {
                if (!photo.files[0]) {
                    return;
                }
                clearPhotoError();
                prepareInput(photo).then(function (file) {
                    if (!file) {
                        showPhotoError('Foto ini tidak bisa dibuka. Pilih foto lain.');
                        return;
                    }
                    const url = URL.createObjectURL(file);
                    preview.src = url;
                    stopCamera();
                    showPhotoState('preview');
                    document.getElementById('summaryThumb').innerHTML = '<img src="' + url + '" alt="">';
                    setCheck('photo', true, 'Siap');
                    suggestCategory(file);
                });
            });

            document.getElementById('context_photo').addEventListener('change', function () {
                prepareInput(this);
            });

            function showPhotoState(state) {
                document.getElementById('photoEmpty').classList.toggle('d-none', state !== 'empty');
                document.getElementById('cameraView').classList.toggle('d-none', state !== 'camera');
                document.getElementById('photoPreviewWrap').classList.toggle('d-none', state !== 'preview');
                document.getElementById('camLive').classList.toggle('d-none', state !== 'camera');
            }

            function clearPhotoError() {
                const next = document.getElementById('photoEmpty').nextElementSibling;
                if (next && next.classList.contains('js-error')) {
                    next.remove();
                }
            }

            function showPhotoError(message) {
                clearPhotoError();
                const box = document.createElement('div');
                box.className = 'field-error js-error';
                box.innerHTML = '<i class="ph-bold ph-warning-circle"></i><span></span>';
                box.querySelector('span').textContent = message;
                document.getElementById('photoEmpty').insertAdjacentElement('afterend', box);
            }

            // ---------- Kamera langsung di halaman ----------
            // Butuh HTTPS (tuntas.test sudah HTTPS lewat Herd). Kalau kamera tidak bisa dibuka,
            // pengguna diarahkan ke pemilih file (di HP pemilih file juga menawarkan kamera).
            const video = document.getElementById('cameraVideo');
            const torchBtn = document.getElementById('torchBtn');
            let stream = null;
            let facing = 'environment';
            let torchOn = false;

            async function startCamera() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    photo.click();
                    return;
                }
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: facing, width: { ideal: 1920 } }, audio: false });
                    video.srcObject = stream;
                    await video.play();
                    clearPhotoError();
                    showPhotoState('camera');
                    const track = stream.getVideoTracks()[0];
                    const capabilities = track.getCapabilities ? track.getCapabilities() : {};
                    torchBtn.classList.toggle('d-none', !capabilities.torch);
                } catch (error) {
                    stopCamera();
                    showPhotoState(photo.files.length ? 'preview' : 'empty');
                    showPhotoError('Kamera tidak dapat dibuka. Izinkan akses kamera, atau pilih foto dari galeri.');
                }
            }

            function stopCamera() {
                if (stream) {
                    stream.getTracks().forEach(function (track) { track.stop(); });
                }
                stream = null;
                torchOn = false;
                torchBtn.setAttribute('aria-pressed', 'false');
            }

            document.getElementById('openCamera').addEventListener('click', startCamera);
            document.getElementById('retakePhoto').addEventListener('click', function () { showPhotoState('empty'); });
            document.getElementById('cancelCamera').addEventListener('click', function () {
                stopCamera();
                showPhotoState(photo.files.length ? 'preview' : 'empty');
            });
            document.getElementById('switchCamera').addEventListener('click', function () {
                facing = facing === 'environment' ? 'user' : 'environment';
                stopCamera();
                startCamera();
            });
            torchBtn.addEventListener('click', function () {
                const track = stream && stream.getVideoTracks()[0];
                if (!track) {
                    return;
                }
                torchOn = !torchOn;
                track.applyConstraints({ advanced: [{ torch: torchOn }] }).catch(function () {});
                torchBtn.setAttribute('aria-pressed', String(torchOn));
                torchBtn.classList.toggle('is-on', torchOn);
            });

            // Jepret: ambil gambar dari video, jadikan file, lalu masuk ke alur yang sama dengan pilih file
            document.getElementById('shutter').addEventListener('click', function () {
                if (!video.videoWidth) {
                    return;
                }
                const canvas = document.createElement('canvas');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                canvas.toBlob(function (blob) {
                    const transfer = new DataTransfer();
                    transfer.items.add(new File([blob], 'foto-laporan.jpg', { type: 'image/jpeg' }));
                    photo.files = transfer.files;
                    photo.dispatchEvent(new Event('change', { bubbles: true }));
                }, 'image/jpeg', 0.85);
            });

            window.addEventListener('pagehide', stopCamera);

            // ---------- 2. Saran kategori AI ----------
            // Foto dikirim ke server (ReportAnalysisController) yang bertanya ke Gemini.
            // Hasilnya hanya saran: pengguna tetap bisa mengganti lewat "Ubah kategori".
            const aiWaiting = document.getElementById('aiWaiting');
            const aiLoading = document.getElementById('aiLoading');
            const aiResult = document.getElementById('aiResult');
            const aiFailed = document.getElementById('aiFailed');
            const categoryList = document.getElementById('categoryList');
            const useAiDescription = document.getElementById('useAiDescription');
            let aiDescription = '';

            function suggestCategory(file) {
                aiWaiting.classList.add('d-none');
                aiResult.classList.add('d-none');
                aiFailed.classList.add('d-none');
                useAiDescription.classList.add('d-none');
                aiLoading.classList.remove('d-none');
                // Hasil AI dari foto sebelumnya tidak boleh ikut terkirim
                document.getElementById('aiCategoryInput').value = '';
                document.getElementById('aiConfidenceInput').value = '';
                aiDescription = '';

                const data = new FormData();
                data.append('photo', file);

                fetch(@json(route('warga.lapor.analyze')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                    body: data,
                })
                    .then(function (response) { return response.json(); })
                    .then(function (result) {
                        aiLoading.classList.add('d-none');
                        if (!result.ok) {
                            throw new Error(result.reason || 'gagal');
                        }
                        // Foto bukan sampah: jangan pilihkan kategori atau tawarkan deskripsi, minta foto ulang
                        if (!result.is_trash) {
                            aiFailed.querySelector('span').textContent = 'Foto tampaknya bukan sampah. Silakan foto ulang atau pilih jenis secara manual.';
                            aiFailed.classList.remove('d-none');
                            categoryList.classList.remove('d-none');
                            return;
                        }
                        aiResult.classList.remove('d-none');
                        document.getElementById('aiBar').style.width = result.confidence + '%';
                        document.getElementById('aiConfidence').textContent = result.confidence + '% yakin';
                        const meta = [];
                        if (result.severity) {
                            meta.push('Keparahan: ' + result.severity);
                        }
                        document.getElementById('aiMeta').textContent = meta.join(' · ');
                        const radio = document.getElementById('category_' + result.category);
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change', { bubbles: true }));
                        document.getElementById('aiCategoryInput').value = result.category;
                        document.getElementById('aiConfidenceInput').value = result.confidence;
                        aiDescription = result.description || '';
                        useAiDescription.classList.toggle('d-none', !aiDescription);
                    })
                    .catch(function () {
                        // PRD: AI gagal -> "Kategori belum terdeteksi, pilih manual", form tetap bisa dikirim
                        aiFailed.querySelector('span').textContent = 'Jenis sampah belum dikenali. Silakan pilih secara manual.';
                        aiLoading.classList.add('d-none');
                        aiFailed.classList.remove('d-none');
                        categoryList.classList.remove('d-none');
                    });
            }

            useAiDescription.addEventListener('click', function () {
                const description = document.getElementById('description');
                description.value = aiDescription;
                description.dispatchEvent(new Event('input', { bubbles: true }));
            });

            document.getElementById('changeCategory').addEventListener('click', function () {
                categoryList.classList.toggle('d-none');
            });

            document.querySelectorAll('input[name="category"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    document.getElementById('aiCategory').textContent = categories[radio.value];
                    document.getElementById('duplicateCategory').textContent = categories[radio.value];
                    setCheck('category', true, categories[radio.value]);
                });
            });

            // ---------- 3. Lokasi: peta, GPS, pin bisa digeser, satelit, alamat otomatis ----------
            const semarangCenter = [-6.9932, 110.4203];
            const map = L.map('pickMap', { zoomControl: false, scrollWheelZoom: false, doubleClickZoom: false }).setView(semarangCenter, 14);
            L.control.zoom({ position: 'topright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(map);
            map.on('click', function () { map.scrollWheelZoom.enable(); });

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

            const pin = L.marker(semarangCenter, {
                draggable: true,
                autoPan: true,
                icon: L.divIcon({ className: '', iconSize: [44, 56], iconAnchor: [22, 52], html: '<span class="pick-pin"><span class="pick-pin-head"><span class="pick-pin-dot"></span></span><span class="pick-pin-pulse"></span></span>' }),
            }).addTo(map);

            const gpsStatus = document.getElementById('gpsStatus');
            let accuracyCircle = null;

            function setStatus(type, icon, text) {
                gpsStatus.className = 'gps-status ' + (type ? 'is-' + type : '');
                gpsStatus.innerHTML = '<i class="ph-bold ' + icon + '"></i>' + text;
            }

            function placePin(latlng, fromUser) {
                pin.setLatLng(latlng);
                document.getElementById('latitude').value = latlng.lat.toFixed(6);
                document.getElementById('longitude').value = latlng.lng.toFixed(6);
                setCheck('location', true, 'Titik dipilih');
                reverseGeocode(latlng);
                if (fromUser) {
                    setStatus('ok', 'ph-check-circle', 'Titik sudah dipilih. Geser pin jika kurang tepat.');
                }
            }

            pin.on('dragend', function () {
                if (accuracyCircle) {
                    map.removeLayer(accuracyCircle);
                    accuracyCircle = null;
                }
                placePin(pin.getLatLng(), true);
            });
            map.on('dblclick', function (event) { placePin(event.latlng, true); });

            document.getElementById('useGps').addEventListener('click', function () {
                if (!navigator.geolocation) {
                    setStatus('warn', 'ph-warning', 'Browser tidak mendukung GPS. Silakan geser pin secara manual.');
                    return;
                }
                setStatus('', 'ph-spinner', 'Mencari lokasi Anda…');
                navigator.geolocation.getCurrentPosition(function (position) {
                    const latlng = L.latLng(position.coords.latitude, position.coords.longitude);
                    const accuracy = Math.round(position.coords.accuracy);
                    map.setView(latlng, 18);
                    if (accuracyCircle) {
                        map.removeLayer(accuracyCircle);
                    }
                    accuracyCircle = L.circle(latlng, { radius: accuracy, color: '#064E44', weight: 1, fillColor: '#B8E62E', fillOpacity: .15 }).addTo(map);
                    placePin(latlng, false);
                    // PRD: akurasi di atas ±30 m -> minta geser pin
                    if (accuracy > 30) {
                        setStatus('warn', 'ph-warning', 'Akurasi GPS ±' + accuracy + ' m. Geser pin ke titik yang tepat.');
                    } else {
                        setStatus('ok', 'ph-check-circle', 'Lokasi ditemukan (akurasi ±' + accuracy + ' m).');
                    }
                }, function () {
                    // PRD: izin ditolak -> peta tetap di pusat Semarang, pin manual
                    setStatus('warn', 'ph-warning', 'Izin lokasi ditolak. Silakan geser pin ke titik sampah secara manual.');
                }, { enableHighAccuracy: true, timeout: 10000 });
            });

            // Alamat & kecamatan otomatis dari titik (OpenStreetMap Nominatim). Tetap bisa diedit.
            let geocodeTimer = null;
            function reverseGeocode(latlng) {
                clearTimeout(geocodeTimer);
                geocodeTimer = setTimeout(function () {
                    fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=id&lat=' + latlng.lat + '&lon=' + latlng.lng)
                        .then(function (response) { return response.json(); })
                        .then(function (data) {
                            const a = data.address || {};
                            const street = [a.road, a.house_number].filter(Boolean).join(' ');
                            const area = a.suburb || a.village || a.neighbourhood || '';
                            document.getElementById('address').value = [street, area].filter(Boolean).join(', ') || data.display_name || '';
                            const candidate = (a.district || a.city_district || a.county || '').replace(/^Kecamatan\s+/i, '').trim().toLowerCase();
                            const match = districts.find(function (d) { return d.toLowerCase() === candidate; });
                            if (match) {
                                const select = document.getElementById('district');
                                select.value = match;
                                select.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                            setCheck('location', true, match || 'Titik dipilih');
                        })
                        .catch(function () { /* alamat diisi manual saja */ });
                }, 500);
            }

            document.getElementById('district').addEventListener('change', function (event) {
                if (event.target.value) {
                    setCheck('location', true, event.target.value);
                }
            });
            document.getElementById('landmark').addEventListener('input', function (event) {
                const value = event.target.value.trim();
                setCheck('landmark', value.length > 0, value || 'Belum diisi');
            });

            const description = document.getElementById('description');
            description.addEventListener('input', function () {
                document.getElementById('descCount').textContent = description.value.length;
            });

            // ---------- Kirim: cek laporan ganda (foto sama, titik ≤ 20 m, atau kategori sama ±50 m) -> kirim ke server ----------
            const duplicateModal = new bootstrap.Modal(document.getElementById('duplicateModal'));
            const csrfToken = @json(csrf_token());
            let readyToSend = false;
            let duplicateCandidate = null;

            function postJson(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: data || new FormData(),
                }).then(function (response) { return response.json(); });
            }

            function setSending(sending) {
                form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                    button.disabled = sending;
                    button.innerHTML = sending
                        ? '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Mengirim…'
                        : '<i class="ph-bold ph-paper-plane-tilt"></i>Kirim laporan';
                });
            }

            function sendReport() {
                readyToSend = true;
                setSending(true);
                form.submit();
            }

            function setBackground(element, url) {
                element.style.backgroundImage = url ? 'url("' + url + '")' : '';
            }

            // Sidik foto (SHA-1) supaya foto yang sama persis dikenali, di mana pun titiknya
            function photoHash() {
                const file = document.getElementById('photo').files[0];
                if (!file || !window.crypto || !crypto.subtle) {
                    return Promise.resolve('');
                }
                return file.arrayBuffer()
                    .then(function (buffer) { return crypto.subtle.digest('SHA-1', buffer); })
                    .then(function (digest) {
                        return Array.from(new Uint8Array(digest)).map(function (b) { return b.toString(16).padStart(2, '0'); }).join('');
                    })
                    .catch(function () { return ''; });
            }

            const matchLabels = {
                foto: 'Foto yang sama sudah pernah dilaporkan',
                titik: 'Sudah ada laporan di titik yang hampir sama',
                kategori: 'Laporan serupa di dekat Anda',
            };

            function showDuplicate(item) {
                duplicateCandidate = item;
                document.getElementById('dupRadius').textContent = (matchLabels[item.match] || matchLabels.kategori) + ' · ' + item.distance + ' m';
                document.getElementById('duplicateTitle').textContent = item.mine ? 'Anda sudah melaporkan titik ini' : 'Periksa dulu, apakah ini titik yang sama?';
                document.getElementById('sendAnyway').classList.toggle('d-none', item.mine);
                setBackground(document.getElementById('dupPhoto'), item.photo);
                document.getElementById('dupTag').textContent = 'Dilaporkan ' + item.time;
                document.getElementById('dupCode').textContent = item.code;
                document.getElementById('duplicateCategory').textContent = item.category;
                document.getElementById('dupAddress').textContent = item.address;
                document.getElementById('dupLandmark').textContent = item.landmark;
                document.getElementById('dupDesc').textContent = item.description ? '“' + item.description + '”' : '';
                document.getElementById('dupSupports').textContent = item.supports;
                document.getElementById('dupLink').href = item.url;

                // Tombol "Sama" selalu bisa ditekan:
                // - masih bisa didukung: dukung laporan itu
                // - sudah ditangani petugas atau sudah Anda dukung: laporan Anda tidak dikirim
                const supportButton = document.getElementById('supportExisting');
                supportButton.disabled = item.mine;
                supportButton.dataset.mode = item.can_support && !item.supported ? 'support' : 'skip';
                document.getElementById('openMine').classList.toggle('d-none', !item.mine);
                document.getElementById('openMine').href = item.url || '#';
                supportButton.classList.toggle('d-none', item.mine);
                supportButton.innerHTML = item.mine
                    ? '<i class="ph-bold ph-info"></i>Ini laporan Anda sendiri'
                    : (supportButton.dataset.mode === 'support'
                        ? '<i class="ph-bold ph-hand-heart"></i>Ya, sama. Dukung laporan ini'
                        : '<i class="ph-bold ph-check-circle"></i>Ya, sama. Tidak usah kirim laporan saya');
                document.getElementById('dupSameNote').textContent = item.mine || supportButton.dataset.mode === 'support'
                    ? ''
                    : (item.supported
                        ? 'Anda sudah mendukung laporan ini.'
                        : 'Laporan ini sudah ditangani petugas, jadi tidak perlu dilaporkan lagi.');
                duplicateModal.show();
            }

            // "Sama" untuk laporan yang tidak bisa didukung: laporan tidak dikirim, warga diberi tahu nomornya
            function skipSameSpot(item) {
                duplicateModal.hide();
                const notice = document.getElementById('sameSpotNotice');
                notice.querySelector('[data-notice-text]').textContent = 'Laporan Anda tidak dikirim karena titik ini sudah dilaporkan (' + item.code + ') dan sudah ditangani petugas.';
                notice.classList.remove('d-none');
                notice.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            form.addEventListener('submit', function (event) {
                if (readyToSend) {
                    return;
                }
                event.preventDefault();
                if (!form.checkValidity()) {
                    return; // pesan kesalahan ditampilkan oleh form-validation.js
                }
                if (!document.getElementById('latitude').value) {
                    const center = pin.getLatLng();
                    document.getElementById('latitude').value = center.lat.toFixed(6);
                    document.getElementById('longitude').value = center.lng.toFixed(6);
                }

                setSending(true);
                const data = new FormData();
                data.append('latitude', document.getElementById('latitude').value);
                data.append('longitude', document.getElementById('longitude').value);
                data.append('category', form.querySelector('input[name="category"]:checked').value);

                photoHash()
                    .then(function (hash) {
                        if (hash) { data.append('photo_hash', hash); }
                        return postJson(@json(route('warga.lapor.duplicates')), data);
                    })
                    .then(function (result) {
                        const reports = result.reports || [];
                        if (reports.length) {
                            setSending(false);
                            showDuplicate(reports[0]);
                        } else {
                            sendReport();
                        }
                    })
                    .catch(sendReport);
            });

            function showSupportSuccess(item, result) {
                duplicateModal.hide();
                form.classList.add('d-none');
                document.querySelector('.page-head').classList.add('d-none');

                document.getElementById('supportedCode').textContent = item.code;
                document.getElementById('supportedCategoryTitle').textContent = item.category;
                document.getElementById('supportedAddress').textContent = item.address;
                document.getElementById('supportedLandmark').textContent = item.landmark;
                document.getElementById('supportedTag').textContent = item.code + ' · ' + item.distance + ' m dari Anda';
                setBackground(document.getElementById('supportedPhoto'), item.photo);
                document.getElementById('supportedCount').textContent = result.supports;
                document.getElementById('supportedMessage').textContent = result.message;
                document.getElementById('supportedLink').href = item.url;
                document.getElementById('supportSuccessScreen').classList.remove('d-none');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function bindCopyButton(btnId, targetId) {
                const btn = document.getElementById(btnId);
                if (!btn) { return; }
                btn.addEventListener('click', function () {
                    const code = document.getElementById(targetId).textContent;
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(code).catch(function () {});
                    }
                    btn.innerHTML = '<i class="ph-bold ph-check"></i>Tersalin';
                });
            }
            bindCopyButton('copyCode', 'successCode');
            bindCopyButton('copySupportedCode', 'supportedCode');

            document.getElementById('supportExisting').addEventListener('click', function () {
                const button = this;
                if (button.dataset.mode === 'skip') {
                    skipSameSpot(duplicateCandidate);
                    return;
                }
                button.disabled = true;
                postJson(duplicateCandidate.support_url)
                    .then(function (result) {
                        if (!result.ok) {
                            throw new Error(result.message);
                        }
                        showSupportSuccess(duplicateCandidate, result);
                    })
                    .catch(function () {
                        button.disabled = false;
                        button.textContent = 'Gagal mendukung, silakan coba lagi';
                    });
            });
            document.getElementById('sendAnyway').addEventListener('click', function () {
                duplicateModal.hide();
                sendReport();
            });

            // Dukung & lihat isi untuk daftar "Laporan lain di sekitarmu"
            const nearbyModalEl = document.getElementById('nearbyPreviewModal');
            const nearbyModal = new bootstrap.Modal(nearbyModalEl);
            let activeNearbyCard = null;

            function supportCard(card) {
                if (!card || card.dataset.supported === '1') { return Promise.resolve(); }
                const btn = card.querySelector('[data-quick-upvote]');
                btn.disabled = true;

                return postJson(btn.dataset.url).then(function (result) {
                    if (!result.ok) {
                        btn.disabled = false;
                        return;
                    }
                    card.dataset.supported = '1';
                    const countBox = card.querySelector('[data-support-count]');
                    countBox.dataset.supportCount = String(result.supports);
                    countBox.querySelector('span').textContent = result.supports + ' dukungan';
                    btn.classList.add('is-supported');
                    btn.innerHTML = '<i class="ph-bold ph-check-circle"></i><span>Didukung</span>';
                }).catch(function () { btn.disabled = false; });
            }

            document.querySelectorAll('[data-quick-upvote]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    supportCard(btn.closest('[data-nearby-card]'));
                });
            });

            document.querySelectorAll('[data-preview-upvote]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const item = JSON.parse(btn.dataset.previewUpvote);
                    activeNearbyCard = btn.closest('[data-nearby-card]');
                    const already = activeNearbyCard.dataset.supported === '1';
                    const currentCount = activeNearbyCard.querySelector('[data-support-count]').dataset.supportCount;

                    document.getElementById('npCode').textContent = item.code;
                    document.getElementById('npMeta').textContent = item.time + ' · ' + item.district;
                    document.getElementById('npCategory').textContent = item.category;
                    document.getElementById('npAddress').textContent = item.address;
                    document.getElementById('npLandmark').textContent = item.landmark;
                    document.getElementById('npDesc').textContent = item.description ? '“' + item.description + '”' : '';
                    document.getElementById('npSupports').textContent = currentCount;
                    setBackground(document.getElementById('npPhoto'), item.photo);

                    const modalBtn = document.getElementById('npSupportBtn');
                    modalBtn.disabled = already;
                    modalBtn.innerHTML = already
                        ? '<i class="ph-bold ph-check-circle"></i>Sudah Anda dukung'
                        : '<i class="ph-bold ph-hand-heart"></i>Dukung laporan ini';

                    nearbyModal.show();
                });
            });

            document.getElementById('npSupportBtn').addEventListener('click', function () {
                supportCard(activeNearbyCard).then(function () { nearbyModal.hide(); });
            });
        })();
    </script>
@endpush

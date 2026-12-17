{{-- Detail & verifikasi laporan (PRD halaman 17). Alur 4 tahap: Cek -> Siap diproses -> Sedang diproses (wajib bukti) -> Tuntas. --}}
@extends('layouts.petugas', ['title' => $report['code'].' - Tuntas'])

@php
    $status = $report['status'];
    $categoryName = $categories[$report['category']];
    $original = $report['duplicate_of'] ? ($reports[$report['duplicate_of']] ?? null) : null;
    $navigateUrl = 'https://www.google.com/maps/dir/?api=1&destination='.$report['lat'].','.$report['lng'];
    $photo = $report['photo'];
    $proofUrl = $report['proof'];
    $history = array_reverse($report['history']);
    $stepIndex = ['menunggu' => 0, 'diverifikasi' => 1, 'diproses' => 2, 'tuntas' => 3][$status] ?? null;

    $mapPoint = [[
        'id' => $report['code'], 'lat' => $report['lat'], 'lng' => $report['lng'], 'status' => $status,
        'title' => $categoryName, 'meta' => $report['landmark'],
    ]];
    // Laporan asli (jika ditandai kemungkinan duplikat) ikut tampil di peta untuk dibandingkan
    if ($original) {
        $mapPoint[] = ['id' => $original['code'], 'lat' => $original['lat'], 'lng' => $original['lng'], 'status' => $original['status'], 'title' => 'Laporan asli '.$original['code'], 'meta' => $original['landmark'], 'url' => route('petugas.laporan.show', $original['code'])];
    }
    $mapOptions = count($mapPoint) > 1 ? ['points' => $mapPoint] : ['points' => $mapPoint, 'center' => [$report['lat'], $report['lng']], 'zoom' => 16];
    $rejectReason = old('reason');
    // Tolak dari Ringkasan membuka form alasan langsung (?aksi=tolak)
    $showReject = $rejectReason || $errors->hasAny(['reason', 'original_code', 'note']) || request()->query('aksi') === 'tolak';
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content">
        {{-- Judul --}}
        <div class="d-flex align-items-start gap-2 mb-3 mb-lg-4">
            <a href="{{ route('petugas.laporan', ['status' => $status === 'menunggu' ? null : $status]) }}" class="btn btn-link p-0 text-secondary flex-shrink-0" style="min-height: 44px; min-width: 44px;" aria-label="Kembali ke daftar laporan">
                <i class="ph ph-arrow-left" style="font-size: 1.5rem;"></i>
            </a>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="text-caption fw-semibold text-secondary">{{ $report['code'] }}</span>
                    <x-status-badge :status="$status" />
                    @if ($report['supports'] >= 5 && in_array($status, ['menunggu', 'diverifikasi', 'diproses'], true))
                        <span class="badge-status badge-butter"><i class="ph-bold ph-fire"></i>Prioritas · {{ $report['supports'] }} dukungan</span>
                    @endif
                </div>
                <h1 class="page-title mb-0">{{ $categoryName }}</h1>
                <div class="small text-secondary mt-1"><i class="ph ph-map-pin"></i> {{ $report['kelurahan'] }} · dilaporkan {{ $report['reported_label'] }}</div>
                @if ($report['deadline'])
                    <div class="sla-note {{ $report['overdue'] ? 'is-late' : '' }} mt-1"><i class="ph-bold {{ $report['overdue'] ? 'ph-warning-circle' : 'ph-timer' }}"></i>{{ $report['deadline'] }}<span class="text-secondary fw-normal">· batas layanan: dicek 24 jam, tuntas 3 hari</span></div>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif
        @error('action')
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 status-ditolak fw-semibold" role="alert"><i class="ph-bold ph-warning"></i>{{ $message }}</div>
        @enderror

        {{-- Progres status 4 tahap --}}
        @if ($stepIndex !== null)
            <ol class="flow-steps mb-3 mb-lg-4" aria-label="Tahap penanganan">
                @foreach (['Cek laporan', 'Siap diproses', 'Sedang diproses', 'Selesai'] as $i => $label)
                    <li class="{{ $i < $stepIndex ? 'is-done' : ($i === $stepIndex ? 'is-current' : '') }}" @if ($i === $stepIndex) aria-current="step" @endif>
                        <span class="flow-dot">@if ($i < $stepIndex)<i class="ph-bold ph-check"></i>@else{{ $i + 1 }}@endif</span>
                        <span class="flow-label">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="row g-3 g-lg-4 align-items-start">
            {{-- ===== Kiri: bukti dari pelapor ===== --}}
            <div class="col-lg-7 d-flex flex-column gap-3">
                @if ($status === 'tuntas')
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="evidence-photo" @if ($photo) style="background-image: url('{{ $photo }}');" @endif>
                                @unless ($photo)<i class="ph ph-image"></i>@endunless
                                <span class="evidence-tag">Sebelum · foto warga</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="evidence-photo evidence-after" @if ($proofUrl) style="background-image: url('{{ $proofUrl }}');" @endif>
                                @unless ($proofUrl)<i class="ph ph-check-circle"></i>@endunless
                                <span class="evidence-tag">Sesudah · foto bukti</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="evidence-photo evidence-main" @if ($photo) style="background-image: url('{{ $photo }}');" @endif>
                        @unless ($photo)
                            <span class="d-flex flex-column align-items-center gap-1"><i class="ph ph-image"></i><span class="small text-secondary">Foto belum termuat</span></span>
                        @endunless
                        <span class="evidence-tag">Foto dari pelapor</span>
                    </div>
                @endif

                {{-- Tanda kemungkinan duplikat --}}
                @if ($original && $status === 'menunggu')
                    <div class="dup-flag">
                        <i class="ph-bold ph-copy"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">Kemungkinan duplikat dari {{ $original['code'] }}</div>
                            <div class="small">Kategori sama, jaraknya kurang dari 50 m. Status laporan asli: {{ strtolower(['menunggu' => 'Menunggu dicek', 'diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'tuntas' => 'Tuntas', 'ditolak' => 'Ditolak'][$original['status']]) }}.</div>
                        </div>
                        <a href="{{ route('petugas.laporan.show', $original['code']) }}" class="btn btn-sm btn-outline-primary flex-shrink-0">Bandingkan</a>
                    </div>
                @endif

                <section class="dash-card">
                    <h2 class="dash-title mb-3">Data laporan</h2>
                    <div class="landmark-box mb-3">
                        <span class="text-caption fw-semibold">Patokan lokasi</span>
                        <div class="fw-semibold">{{ $report['landmark'] }}</div>
                    </div>
                    <dl class="detail-list mb-0">
                        <dt>Alamat</dt>
                        <dd>{{ $report['address'] }}</dd>
                        <dt>Kelurahan</dt>
                        <dd>{{ $report['kelurahan'] !== $report['district'] ? $report['kelurahan'].', ' : '' }}Kec. {{ $report['district'] }}</dd>
                        <dt>Deskripsi</dt>
                        <dd>{{ $report['description'] }}</dd>
                        <dt>Dukungan</dt>
                        <dd><span class="fw-semibold">{{ $report['supports'] }} warga</span>@if ($report['supports'] >= 5) <span class="text-caption text-secondary">· prioritaskan</span>@endif</dd>
                        <dt>Pelapor</dt>
                        <dd class="mb-0">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar">{{ substr($report['reporter']['name'], 0, 1) }}</span>
                                <div>
                                    <div class="fw-semibold">{{ $report['reporter']['name'] }}</div>
                                    <div class="text-caption text-secondary">{{ '@'.$report['reporter']['username'] }} · {{ $report['reporter']['title'] }}</div>
                                </div>
                            </div>
                            <div class="text-caption text-secondary mt-1"><i class="ph ph-eye-slash"></i> Nama asli hanya terlihat oleh petugas.</div>
                        </dd>
                    </dl>
                </section>

                @if (! empty($report['volunteer_reviews']))
                    <section class="dash-card">
                        <h2 class="dash-title mb-1">Saran relawan</h2>
                        <p class="text-caption text-secondary mb-3">Hanya sebagai bahan pertimbangan. Keputusan tetap di tangan Anda.</p>
                        <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                            @foreach ($report['volunteer_reviews'] as $review)
                                <li class="d-flex align-items-start gap-2 small">
                                    <i class="ph-bold {{ $review['verdict'] === 'layak' ? 'ph-thumbs-up' : 'ph-thumbs-down' }} mt-1" style="color: {{ $review['verdict'] === 'layak' ? 'var(--tn-primary)' : 'var(--tn-danger)' }};"></i>
                                    <div>
                                        <div class="fw-semibold">{{ $review['verdict'] === 'layak' ? 'Layak' : 'Tidak layak · '.$review['reason'] }}</div>
                                        @if ($review['duplicate_code'])
                                            <div class="text-secondary">Kemungkinan sama dengan {{ $review['duplicate_code'] }}</div>
                                        @endif
                                        @if ($review['suggested_category'])
                                            <div class="text-secondary">Saran kategori: {{ $categories[$review['suggested_category']] ?? $review['suggested_category'] }}</div>
                                        @endif
                                        @if ($review['note'])
                                            <div class="text-secondary">“{{ $review['note'] }}”</div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                {{-- Lokasi --}}
                <section class="dash-card">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="dash-title">Lokasi</h2>
                        <a href="{{ $navigateUrl }}" target="_blank" rel="noopener" class="dash-link"><i class="ph-bold ph-navigation-arrow"></i> Navigasi</a>
                    </div>
                    <div class="dash-map" style="height: 16rem;">
                        <div id="reportMap" class="w-100 h-100" role="region" aria-label="Lokasi laporan {{ $report['code'] }}"></div>
                    </div>
                    <div class="text-caption text-secondary mt-2">{{ number_format($report['lat'], 5) }}, {{ number_format($report['lng'], 5) }}@if ($original) · pin kedua = laporan asli @endif</div>
                </section>
            </div>

            {{-- ===== Kanan: panel aksi per langkah ===== --}}
            <div class="col-lg-5 d-flex flex-column gap-3">
                <section class="action-panel action-panel-{{ $status }}" aria-labelledby="actionTitle">
                    @if ($status === 'menunggu')
                        <div class="step-eyebrow">Tahap 1 dari 4 · Cek laporan</div>
                        <h2 id="actionTitle" class="dash-title mb-1">Periksa laporan ini</h2>
                        <p class="small text-secondary mb-3">Pastikan sebelum memutuskan:</p>
                        <ul class="check-list mb-3">
                            <li><i class="ph-bold ph-check"></i> Lokasi di ruang publik, bukan lahan pribadi</li>
                            <li><i class="ph-bold ph-check"></i> Foto jelas dan memang masalah sampah</li>
                            <li><i class="ph-bold ph-check"></i> Bukan laporan yang sama dengan laporan lain</li>
                        </ul>

                        <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}" id="verifyForm" class="{{ $showReject ? 'd-none' : '' }}">
                            @csrf
                            <input type="hidden" name="action" value="verify">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-grow-1"><i class="ph-bold ph-check-circle"></i>Valid</button>
                                <button type="button" class="btn btn-outline-danger flex-grow-1" id="openReject"><i class="ph-bold ph-x-circle"></i>Tolak</button>
                            </div>
                            <p class="text-caption text-secondary mb-0 mt-2">Valid mengubah status menjadi Diverifikasi dan memberi pelapor +10 poin.</p>
                        </form>

                        {{-- Form tolak: wajib alasan --}}
                        <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}" id="rejectForm" class="{{ $showReject ? '' : 'd-none' }}" data-validate novalidate>
                            @csrf
                            <input type="hidden" name="action" value="reject">
                            <div class="fw-semibold mb-2" style="color: var(--tn-ink);">Alasan penolakan</div>
                            <div class="category-list mb-2 {{ $errors->has('reason') ? 'is-invalid-group' : '' }}" data-field-group="Alasan penolakan">
                                @foreach ($rejectReasons as $value => $label)
                                    <input type="radio" class="btn-check" name="reason" id="reason_{{ $value }}" value="{{ $value }}" @checked($rejectReason === $value || (! $rejectReason && $original && $value === 'duplikat')) required>
                                    <label class="category-option py-2" for="reason_{{ $value }}">
                                        <span class="flex-grow-1">{{ $label }}</span>
                                        <span class="category-radio" aria-hidden="true"></span>
                                    </label>
                                @endforeach
                            </div>
                            @error('reason')<div class="field-error mb-2"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror

                            <div id="originalField" class="mb-3 d-none">
                                <label for="original_code" class="form-label">Nomor laporan asli</label>
                                <input type="text" id="original_code" name="original_code" class="form-control @error('original_code') is-invalid @enderror" value="{{ old('original_code', $original['code'] ?? '') }}" placeholder="TN-20261203-0011" data-msg="Tulis nomor laporan aslinya.">
                                @error('original_code')
                                    <div class="invalid-feedback d-flex align-items-center gap-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>
                                @else
                                    <div class="form-text">Laporan asli harus ada, kategorinya sama, dan lokasinya berdekatan.</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="rejectNote" class="form-label">Catatan untuk pelapor <span id="noteOptional" class="text-secondary fw-normal">(opsional)</span></label>
                                <textarea id="rejectNote" name="note" rows="2" class="form-control @error('note') is-invalid @enderror" maxlength="500" placeholder="Contoh: lokasi di halaman rumah warga" data-msg="Tulis catatan untuk alasan lain.">{{ old('note') }}</textarea>
                                @error('note')<div class="invalid-feedback d-flex align-items-center gap-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary" id="cancelReject">Batal</button>
                                <button type="submit" class="btn btn-danger flex-grow-1"><i class="ph-bold ph-x-circle"></i>Tolak laporan</button>
                            </div>
                        </form>

                    @elseif ($status === 'diverifikasi')
                        <div class="step-eyebrow is-verify">Tahap 2 dari 4 · Siap diproses</div>
                        <h2 id="actionTitle" class="dash-title mb-1">Mulai proses penanganan</h2>
                        <p class="small text-secondary mb-3">Laporan sudah valid. Tekan <strong>Mulai proses</strong> saat Anda berangkat ke lokasi.</p>
                        <a href="{{ $navigateUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary w-100 mb-2"><i class="ph-bold ph-navigation-arrow"></i>Buka navigasi ke lokasi</a>

                        <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}">
                            @csrf
                            <input type="hidden" name="action" value="process">
                            <button type="submit" class="btn btn-step-process w-100"><i class="ph-bold ph-truck"></i>Mulai proses</button>
                            <p class="text-caption text-secondary mb-0 mt-2">Setelah dibersihkan, kirim foto bukti agar laporan berstatus Tuntas.</p>
                        </form>

                    @elseif ($status === 'diproses')
                        <div class="step-eyebrow is-process">Tahap 3 dari 4 · Wajib bukti untuk selesai</div>
                        <h2 id="actionTitle" class="dash-title mb-1">Selesaikan penanganan</h2>
                        <p class="small text-secondary mb-3">Jika penanganan selesai, lengkapi bukti di bawah agar laporan ditandai <strong>Tuntas</strong>.</p>

                        <a href="{{ $navigateUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm w-100 mb-3"><i class="ph-bold ph-navigation-arrow"></i>Navigasi ke lokasi</a>

                        {{-- Ringkasan Syarat Wajib Sebelum Selesai (Interaktif) --}}
                        <div class="proof-checklist mb-3" id="detailChecklist">
                            <div class="text-caption fw-semibold mb-1">Syarat wajib sebelum selesai</div>
                            <div class="d-flex flex-column gap-1 small">
                                <div class="proof-check-item" id="detailCheckPhoto">
                                    <i class="ph-bold ph-circle"></i>
                                    <span>1. Unggah foto bukti kondisi terbaru</span>
                                </div>
                                <div class="proof-check-item" id="detailCheckType">
                                    <i class="ph-bold ph-circle"></i>
                                    <span>2. Pilih keterangan penyelesaian</span>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}" enctype="multipart/form-data" id="completeDetailForm" data-validate novalidate>
                            @csrf
                            <input type="hidden" name="action" value="complete">

                            <div class="mb-3">
                                <span class="form-label d-block">Foto bukti <span class="text-danger">*</span></span>
                                {{-- Dua pilihan seperti di halaman Lapor: kamera atau galeri. Foto diperkecil otomatis (public/js/proof-photo.js) --}}
                                <div id="proofDrop" class="photo-drop proof-drop {{ $errors->has('proof') ? 'is-invalid-group' : '' }}">
                                    <span class="photo-drop-empty">
                                        <span class="icon-circle mb-1"><i class="ph ph-camera"></i></span>
                                        <span class="fw-semibold" style="color: var(--tn-ink);">Ambil atau pilih foto bukti sekarang</span>
                                        <span class="text-caption text-secondary mb-2">Dari kamera atau galeri HP. Foto besar diperkecil otomatis.</span>
                                        <span class="d-flex flex-wrap justify-content-center gap-2">
                                            <label for="proofCamera" class="btn btn-accent px-3 mb-0"><i class="ph-bold ph-camera"></i>Buka kamera</label>
                                            <label for="proof" class="btn btn-outline-primary px-3 mb-0"><i class="ph-bold ph-images"></i>Pilih dari galeri</label>
                                        </span>
                                    </span>
                                    <span class="proof-busy d-none" id="proofBusy"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Menyiapkan foto...</span>
                                    <img id="proofPreview" alt="Pratinjau foto bukti" class="d-none">
                                    <label for="proof" class="photo-retake d-none mb-0" id="proofRetake"><i class="ph-bold ph-arrows-clockwise"></i>Ganti foto</label>
                                </div>
                                <input type="file" id="proofCamera" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1">
                                <input type="file" id="proof" name="proof" accept="image/*" class="visually-hidden" required data-msg="Foto bukti wajib dilampirkan sebelum menyelesaikan laporan.">
                                <div class="field-error mt-1 d-none" id="proofError"><i class="ph-bold ph-warning-circle"></i><span></span></div>
                                @error('proof')<div class="field-error mt-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <div class="form-label">Keterangan penyelesaian <span class="text-danger">*</span></div>
                                <div class="category-list {{ $errors->has('completion_type') ? 'is-invalid-group' : '' }}" data-field-group="Keterangan penyelesaian">
                                    @foreach ($completionTypes as $value => $label)
                                        <input type="radio" class="btn-check" name="completion_type" id="completion_{{ $value }}" value="{{ $value }}" @checked(old('completion_type') === $value) required>
                                        <label class="category-option py-2" for="completion_{{ $value }}">
                                            <span class="category-icon"><i class="ph {{ $value === 'ditangani_petugas' ? 'ph-broom' : 'ph-check-square' }}"></i></span>
                                            <span class="flex-grow-1">
                                                <span class="d-block fw-semibold">{{ $label }}</span>
                                                <span class="d-block text-caption text-secondary">{{ $value === 'ditangani_petugas' ? 'Petugas yang membersihkan' : 'Lokasi sudah bersih saat petugas datang' }}</span>
                                            </span>
                                            <span class="category-radio" aria-hidden="true"></span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('completion_type')<div class="field-error mt-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="completeNote" class="form-label">Catatan <span class="text-secondary fw-normal">(opsional)</span></label>
                                <textarea id="completeNote" name="note" rows="2" class="form-control" maxlength="500" placeholder="Contoh: sampah diangkut 1 truk">{{ old('note') }}</textarea>
                            </div>

                            <button type="submit" id="detailCompleteSubmit" class="btn btn-primary btn-proof-locked w-100">
                                <i class="ph-bold ph-lock" id="detailCompleteIcon"></i>
                                <span id="detailCompleteLabel">Lengkapi bukti terlebih dahulu</span>
                            </button>
                            <p class="text-caption text-secondary mb-0 mt-2">Pelapor mendapat +5 poin. Kedua keterangan dihitung terpisah di statistik publik.</p>
                        </form>

                    @elseif ($status === 'tuntas')
                        <div class="step-eyebrow">Tahap 4 dari 4 · Selesai</div>
                        <h2 id="actionTitle" class="dash-title mb-2">Laporan tuntas</h2>
                        <div class="result-box status-tuntas mb-2">
                            <i class="ph-bold ph-check-circle"></i>
                            <div>
                                <div class="fw-semibold">{{ $completionTypes[$report['completion']['type']] }}</div>
                                @if ($report['completion']['note'])<div class="small">{{ $report['completion']['note'] }}</div>@endif
                            </div>
                        </div>
                        <p class="text-caption text-secondary mb-0">Ditangani {{ $report['handler'] }}. Foto bukti sudah tersimpan dan laporan selesai.</p>

                    @elseif ($status === 'ditolak')
                        @php $reject = $report['reject']; @endphp
                        <h2 id="actionTitle" class="dash-title mb-2">Laporan ditolak</h2>
                        <div class="result-box status-ditolak mb-2">
                            <i class="ph-bold ph-x-circle"></i>
                            <div>
                                <div class="fw-semibold">{{ $rejectReasons[$reject['reason']] }}</div>
                                @if ($reject['note'])<div class="small">{{ $reject['note'] }}</div>@endif
                                @if ($reject['original'])
                                    <a href="{{ route('petugas.laporan.show', $reject['original']) }}" class="small fw-semibold" style="color: inherit;">Lihat laporan asli {{ $reject['original'] }}</a>
                                @endif
                            </div>
                        </div>
                        <p class="text-caption text-secondary mb-0">Pelapor dapat melihat alasan ini. Laporan yang ditolak tidak tampil di peta publik.</p>
                    @endif
                </section>

                {{-- Riwayat (audit trail) --}}
                <section class="dash-card">
                    <h2 class="dash-title mb-3">Riwayat</h2>
                    <ol class="audit-list list-unstyled mb-0">
                        @foreach ($history as $step)
                            <li class="{{ $loop->first ? 'is-latest' : '' }}">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <x-status-badge :status="$step['status']" />
                                    <span class="text-caption text-secondary">{{ \Illuminate\Support\Carbon::parse($step['time'])->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                                </div>
                                @if ($step['note'])<div class="small">{{ $step['note'] }}</div>@endif
                                <div class="text-caption text-secondary">
                                    {{ $step['officer'] ? $step['officer'].' · '.$step['unit'] : ($step['unit'] ?? '@'.$report['reporter']['username']) }}
                                </div>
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
    <script src="{{ asset('js/form-validation.js') }}?v={{ filemtime(public_path('js/form-validation.js')) }}"></script>
    <script src="{{ asset('js/proof-photo.js') }}?v={{ filemtime(public_path('js/proof-photo.js')) }}"></script>
    <script>
        TuntasMap.create('reportMap', @json($mapOptions));

        // Tolak: buka/tutup form, kolom tambahan sesuai alasan
        (function () {
            const verify = document.getElementById('verifyForm');
            const reject = document.getElementById('rejectForm');
            if (!reject) { return; }

            const originalField = document.getElementById('originalField');
            const originalInput = document.getElementById('original_code');
            const note = document.getElementById('rejectNote');
            const noteOptional = document.getElementById('noteOptional');

            function syncReason() {
                const checked = reject.querySelector('input[name="reason"]:checked');
                const reason = checked ? checked.value : '';
                originalField.classList.toggle('d-none', reason !== 'duplikat');
                originalInput.required = reason === 'duplikat';
                note.required = reason === 'lainnya';
                noteOptional.classList.toggle('d-none', reason === 'lainnya');
            }

            reject.querySelectorAll('input[name="reason"]').forEach(function (radio) { radio.addEventListener('change', syncReason); });
            syncReason();

            document.getElementById('openReject').addEventListener('click', function () {
                verify.classList.add('d-none');
                reject.classList.remove('d-none');
                reject.querySelector('input[name="reason"]').focus();
            });
            document.getElementById('cancelReject').addEventListener('click', function () {
                reject.classList.add('d-none');
                verify.classList.remove('d-none');
            });
        })();

        // Pratinjau foto bukti & sinkronisasi checklist syarat selesai
        (function () {
            const input = document.getElementById('proof');
            const form = document.getElementById('completeDetailForm');
            if (!input || !form) { return; }

            const drop = document.getElementById('proofDrop');
            const preview = document.getElementById('proofPreview');
            const retake = document.getElementById('proofRetake');
            const checkPhoto = document.getElementById('detailCheckPhoto');
            const checkType = document.getElementById('detailCheckType');
            const submitBtn = document.getElementById('detailCompleteSubmit');
            const submitIcon = document.getElementById('detailCompleteIcon');
            const submitLabel = document.getElementById('detailCompleteLabel');

            function syncChecklist() {
                const hasPhoto = input.files && input.files.length > 0;
                const hasType = form.querySelector('input[name="completion_type"]:checked') !== null;

                checkPhoto.classList.toggle('is-done', hasPhoto);
                checkPhoto.querySelector('i').className = hasPhoto ? 'ph-bold ph-check-circle' : 'ph-bold ph-circle';

                checkType.classList.toggle('is-done', hasType);
                checkType.querySelector('i').className = hasType ? 'ph-bold ph-check-circle' : 'ph-bold ph-circle';

                const ready = hasPhoto && hasType;
                submitBtn.classList.toggle('btn-proof-locked', !ready);
                submitIcon.className = ready ? 'ph-bold ph-check-circle' : 'ph-bold ph-lock';
                submitLabel.textContent = ready ? 'Kirim bukti & tandai selesai' : 'Lengkapi bukti terlebih dahulu';
            }

            const busyNote = document.getElementById('proofBusy');
            const errorNote = document.getElementById('proofError');

            // Foto bukti dari kamera atau galeri: diperkecil dulu, lalu pratinjau
            TuntasProof.attach({
                input: input,
                camera: document.getElementById('proofCamera'),
                onChange: function (file) {
                    if (preview.src) {
                        URL.revokeObjectURL(preview.src);
                    }
                    if (file) {
                        preview.src = URL.createObjectURL(file);
                    } else {
                        preview.removeAttribute('src');
                    }
                    preview.classList.toggle('d-none', !file);
                    retake.classList.toggle('d-none', !file);
                    drop.classList.toggle('has-photo', !!file);
                    if (file) {
                        drop.classList.remove('is-invalid-group');
                    }
                    syncChecklist();
                },
                onBusy: function (busy) {
                    busyNote.classList.toggle('d-none', !busy);
                    drop.classList.toggle('is-busy', busy);
                    submitBtn.disabled = busy;
                },
                onError: function (message) {
                    errorNote.classList.toggle('d-none', !message);
                    errorNote.querySelector('span').textContent = message;
                },
            });

            form.querySelectorAll('input[name="completion_type"]').forEach(function (radio) {
                radio.addEventListener('change', syncChecklist);
            });
            syncChecklist();
        })();
    </script>
@endpush

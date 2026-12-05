{{-- Relawan menilai laporan Menunggu dicek satu per satu (PRD bagian 6). Data dari VolunteerController::index. --}}
@extends('layouts.warga', ['title' => 'Nilai laporan - Tuntas'])

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="app-content">
        <header class="page-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
            <div>
                <h1 class="page-title mb-1">Nilai laporan</h1>
                <p class="text-secondary mb-0">Bantu petugas menyaring laporan baru. Penilaian Anda bersifat saran, keputusan akhir ada di petugas.</p>
            </div>
            <div class="d-flex gap-2">
                <span class="chip-white bg-mint">{{ $remaining }} menunggu</span>
                <span class="chip-white bg-mint">{{ $reviewedToday }} dinilai hari ini</span>
                @if ($accuracy !== null)
                    <span class="chip-white bg-mint">Akurasi {{ number_format((float) $accuracy, 0) }}%</span>
                @endif
            </div>
        </header>

        @if (session('status'))
            <div class="d-flex align-items-center gap-2 rounded-4 px-3 py-2 status-tuntas fw-semibold mb-3" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" role="alert">
                <i class="ph-bold ph-warning"></i>{{ session('error') }}
            </div>
        @endif

        @if (! $report)
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-check-circle"></i></span>
                <h2 class="dash-title mb-1">Semua laporan sudah Anda nilai</h2>
                <p class="text-secondary mb-3">Laporan baru akan muncul di sini. Total {{ $reviewedTotal }} laporan sudah Anda bantu saring.</p>
                <a href="{{ route('warga.beranda') }}" class="btn btn-outline-primary px-4">Kembali ke beranda</a>
            </div>
        @else
            <div class="row g-3 g-lg-4 align-items-start">
                {{-- Kiri: isi laporan (tanpa identitas pelapor) --}}
                <div class="col-lg-7 d-flex flex-column gap-3">
                    <section class="dash-card">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span class="text-caption fw-semibold text-secondary">{{ $report->code }}</span>
                            <x-status-badge status="menunggu" />
                            <span class="text-caption text-secondary ms-auto">Dikirim {{ $report->created_at->locale('id')->diffForHumans() }}</span>
                        </div>
                        <div class="evidence-photo evidence-main mb-3" @if ($report->photoUrl()) style="background-image: url('{{ $report->photoUrl() }}');" @endif>
                            @unless ($report->photoUrl())
                                <div class="text-center px-3"><i class="ph ph-image d-block mb-1"></i><span class="small">Tidak ada foto</span></div>
                            @endunless
                            <span class="evidence-tag">Foto dari pelapor</span>
                        </div>
                        @if ($report->context_photo_path)
                            <a href="{{ $report->photoUrl('context') }}" target="_blank" rel="noopener" class="small fw-semibold d-inline-flex align-items-center gap-1 mb-3">
                                <i class="ph ph-image"></i>Lihat foto sekitar lokasi
                            </a>
                        @endif
                        <h2 class="dash-title mb-1">{{ $report->categoryName() }}</h2>
                        @if ($report->ai_category)
                            <div class="text-caption text-secondary mb-2"><i class="ph-bold ph-sparkle"></i> AI menebak: {{ $categories[$report->ai_category] ?? $report->ai_category }} ({{ $report->ai_confidence }}% yakin)</div>
                        @endif
                        <div class="landmark-box mb-3">
                            <span class="text-caption fw-semibold text-uppercase" style="letter-spacing: .04em;">Patokan lokasi</span>
                            <div class="fw-semibold">{{ $report->landmark }}</div>
                        </div>
                        <dl class="detail-list mb-0">
                            <dt>Alamat</dt>
                            <dd>{{ $report->address }}</dd>
                            <dt>Kecamatan</dt>
                            <dd>{{ $report->district }}</dd>
                            <dt>Keterangan</dt>
                            <dd class="mb-0">{{ $report->description ?: 'Tidak ada keterangan.' }}</dd>
                        </dl>
                    </section>

                    <section class="dash-card">
                        <h2 class="dash-title mb-3">Titik di peta</h2>
                        <div class="dash-map" style="height: 14rem;">
                            <div id="reviewMap" class="w-100 h-100" role="region" aria-label="Peta titik laporan {{ $report->code }}"></div>
                        </div>
                        @if (count($nearby) > 0)
                            <h3 class="small fw-bold mt-3 mb-2" style="color: var(--tn-ink);">Laporan lain dalam 100 m</h3>
                            <div class="d-flex flex-column gap-2">
                                @foreach ($nearby as $other)
                                    <div class="report-row">
                                        <span class="dup-thumb" @if ($other['photo']) style="background-image: url('{{ $other['photo'] }}');" @endif aria-hidden="true"></span>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="report-row-title text-truncate">{{ $other['category'] }}</div>
                                            <div class="small text-secondary text-truncate">{{ $other['code'] }} · {{ $other['distance'] }} m · {{ $other['landmark'] }}</div>
                                        </div>
                                        @if ($other['same_category'])
                                            <span class="badge-status badge-butter flex-shrink-0">Kategori sama</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>

                {{-- Kanan: form penilaian langkah demi langkah --}}
                <div class="col-lg-5">
                    <form method="POST" action="{{ route('relawan.nilai.store', $report->code) }}" class="dash-card d-flex flex-column gap-3" id="reviewForm">
                        @csrf

                        @if ($errors->any())
                            <div class="alert alert-danger small mb-0" role="alert">
                                @foreach ($errors->all() as $message)
                                    <div>{{ $message }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div>
                            <h2 class="step-head"><span class="step-number">1</span>Laporan ini layak?</h2>
                            <div class="category-list">
                                <input type="radio" class="btn-check" name="verdict" id="verdict_layak" value="layak" @checked(old('verdict') === 'layak')>
                                <label class="category-option" for="verdict_layak">
                                    <span class="category-icon"><i class="ph ph-thumbs-up"></i></span>
                                    <span><span class="d-block">Layak</span><span class="d-block text-caption text-secondary">Foto jelas, sampah di tempat umum</span></span>
                                </label>
                                <input type="radio" class="btn-check" name="verdict" id="verdict_tidak" value="tidak_layak" @checked(old('verdict') === 'tidak_layak')>
                                <label class="category-option" for="verdict_tidak">
                                    <span class="category-icon"><i class="ph ph-thumbs-down"></i></span>
                                    <span><span class="d-block">Tidak layak</span><span class="d-block text-caption text-secondary">Ada yang salah, pilih alasannya</span></span>
                                </label>
                            </div>
                        </div>

                        <div id="reasonStep" @class(['d-none' => old('verdict') !== 'tidak_layak'])>
                            <h2 class="step-head"><span class="step-number">2</span>Kenapa tidak layak?</h2>
                            <div class="category-list">
                                @foreach ($rejectReasons as $key => $label)
                                    <input type="radio" class="btn-check" name="reason" id="reason_{{ $key }}" value="{{ $key }}" @checked(old('reason') === $key)>
                                    <label class="category-option" for="reason_{{ $key }}">{{ $label }}</label>
                                @endforeach
                            </div>
                            <div id="duplicateStep" class="mt-3 {{ old('reason') === 'duplikat' ? '' : 'd-none' }}">
                                <label for="duplicate_code" class="form-label small fw-semibold">Sama dengan laporan nomor</label>
                                @if (count($nearby) > 0)
                                    <select id="duplicate_code" name="duplicate_code" class="form-select">
                                        <option value="">Pilih laporan</option>
                                        @foreach ($nearby as $other)
                                            <option value="{{ $other['code'] }}" @selected(old('duplicate_code') === $other['code'])>{{ $other['code'] }} · {{ $other['distance'] }} m</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" id="duplicate_code" name="duplicate_code" class="form-control" placeholder="TN-20261203-0011" value="{{ old('duplicate_code') }}">
                                @endif
                            </div>
                        </div>

                        <div>
                            <h2 class="step-head"><span class="step-number" id="categoryStepNumber">{{ old('verdict') === 'tidak_layak' ? 3 : 2 }}</span>Kategorinya sudah benar?</h2>
                            <select name="suggested_category" class="form-select" aria-label="Kategori yang benar">
                                @foreach ($categories as $key => $label)
                                    <option value="{{ $key }}" @selected(old('suggested_category', $report->category) === $key)>{{ $label }}{{ $key === $report->category ? ' (pilihan pelapor)' : '' }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Ubah hanya jika pelapor salah memilih.</div>
                        </div>

                        <div>
                            <label for="note" class="form-label small fw-semibold">Catatan untuk petugas <span class="fw-normal text-secondary">(boleh kosong)</span></label>
                            <textarea id="note" name="note" class="form-control" rows="2" maxlength="280" placeholder="Contoh: tumpukan terlihat di belakang halte">{{ old('note') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" id="reviewSubmit" disabled>
                            <i class="ph-bold ph-paper-plane-tilt"></i>Kirim penilaian
                        </button>
                        <p class="text-caption text-secondary mb-0 text-center" id="reviewHint">Pilih Layak atau Tidak layak terlebih dahulu.</p>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection

@if ($report)
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script src="{{ asset('js/tuntas-map.js') }}?v={{ filemtime(public_path('js/tuntas-map.js')) }}"></script>
        <script>
            TuntasMap.create('reviewMap', {
                points: [{ id: @json($report->code), lat: {{ $report->lat }}, lng: {{ $report->lng }}, status: 'menunggu', title: @json($report->categoryName()), meta: @json($report->landmark) }],
                center: [{{ $report->lat }}, {{ $report->lng }}],
                zoom: 17,
            });

            (function () {
                const form = document.getElementById('reviewForm');
                const reasonStep = document.getElementById('reasonStep');
                const duplicateStep = document.getElementById('duplicateStep');
                const submit = document.getElementById('reviewSubmit');
                const hint = document.getElementById('reviewHint');

                // Tombol kirim baru aktif kalau pilihan wajib sudah lengkap
                function sync() {
                    const verdict = form.querySelector('input[name="verdict"]:checked');
                    const reason = form.querySelector('input[name="reason"]:checked');
                    const duplicate = document.getElementById('duplicate_code');
                    const rejected = verdict && verdict.value === 'tidak_layak';

                    reasonStep.classList.toggle('d-none', !rejected);
                    duplicateStep.classList.toggle('d-none', !(rejected && reason && reason.value === 'duplikat'));
                    document.getElementById('categoryStepNumber').textContent = rejected ? '3' : '2';

                    let message = '';
                    if (!verdict) {
                        message = 'Pilih Layak atau Tidak layak terlebih dahulu.';
                    } else if (rejected && !reason) {
                        message = 'Pilih alasan terlebih dahulu.';
                    } else if (rejected && reason.value === 'duplikat' && !duplicate.value.trim()) {
                        message = 'Pilih laporan yang sama.';
                    }
                    submit.disabled = message !== '';
                    hint.textContent = message || 'Penilaian Anda akan dikirim ke petugas.';
                }

                form.addEventListener('change', sync);
                form.addEventListener('input', sync);
                sync();
            })();
        </script>
    @endpush
@endif

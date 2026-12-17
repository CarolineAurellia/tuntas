{{-- Daftar laporan petugas (PRD halaman 16). Alur 4 tahap agar mudah dipahami dan bukti penyelesaian wajib dilampirkan. --}}
@extends('layouts.petugas', ['title' => 'Daftar laporan - Tuntas'])

@php
    // Alur kerja petugas dalam 4 tahap jelas (+ tab Ditolak dan Semua laporan)
    $steps = [
        'menunggu' => [
            'title' => 'Cek laporan',
            'hint' => 'Validasi atau tolak',
            'icon' => 'ph-clock',
            'todo' => 'Langkah 1: Periksa foto, patokan, dan lokasi. Tekan Valid jika sesuai, atau Tolak jika tidak.',
        ],
        'diverifikasi' => [
            'title' => 'Siap diproses',
            'hint' => 'Tekan Mulai proses',
            'icon' => 'ph-shield-check',
            'todo' => 'Langkah 2: Laporan sudah valid. Tekan Mulai proses saat berangkat ke lokasi.',
        ],
        'diproses' => [
            'title' => 'Sedang diproses',
            'hint' => 'Wajib bukti untuk selesai',
            'icon' => 'ph-truck',
            'todo' => 'Langkah 3: Sedang ditangani. Setelah selesai, tekan Kirim bukti & selesai lalu unggah foto bukti.',
        ],
        'tuntas' => [
            'title' => 'Selesai',
            'hint' => 'Sudah ada bukti',
            'icon' => 'ph-check-circle',
            'todo' => 'Langkah 4: Laporan yang sudah tuntas beserta foto bukti. Tekan Lihat bukti untuk memeriksa.',
        ],
    ];
    $tabs = [
        'menunggu' => 'Cek laporan',
        'diverifikasi' => 'Siap diproses',
        'diproses' => 'Sedang diproses',
        'tuntas' => 'Selesai',
        'ditolak' => 'Ditolak',
        'semua' => 'Semua laporan',
    ];
    $dates = ['' => 'Semua tanggal', 'hari_ini' => 'Hari ini', '7_hari' => '7 hari terakhir', 'bulan_ini' => 'Bulan ini'];
    // Terlama: laporan paling lama menunggu di atas, supaya tidak ada laporan yang tenggelam
    $sorts = ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'dukungan' => 'Dukungan terbanyak'];

    $status = array_key_exists((string) request('status'), $tabs) ? (string) request('status') : 'menunggu';
    $category = array_key_exists(request('kategori'), $categories) ? request('kategori') : '';
    $villages = array_values(array_unique(array_column($reports, 'kelurahan')));
    sort($villages);
    $village = in_array(request('kelurahan'), $villages, true) ? request('kelurahan') : '';
    $date = array_key_exists((string) request('tanggal'), $dates) ? (string) request('tanggal') : '';
    $sort = array_key_exists(request('urut'), $sorts) ? request('urut') : 'terbaru';
    $search = strtoupper(trim((string) request('cari')));

    $since = match ($date) {
        'hari_ini' => now()->startOfDay(),
        '7_hari' => now()->subDays(6)->startOfDay(),
        'bulan_ini' => now()->startOfMonth(),
        default => null,
    };

    // Filter selain status dipakai juga untuk angka di tab, supaya angkanya selalu sinkron
    $filtered = array_values(array_filter($reports, fn (array $r): bool => ($category === '' || $r['category'] === $category)
        && ($village === '' || $r['kelurahan'] === $village)
        && ($since === null || \Illuminate\Support\Carbon::parse($r['reported_at'])->gte($since))
        && ($search === '' || str_contains($r['code'], $search) || str_contains(strtoupper($r['address'].' '.$r['kelurahan']), $search))));

    $counts = array_count_values(array_column($filtered, 'status'));
    $counts['semua'] = count($filtered);
    $shown = $status === 'semua' ? $filtered : array_values(array_filter($filtered, fn (array $r): bool => $r['status'] === $status));

    usort($shown, fn (array $a, array $b): int => match (true) {
        $sort === 'dukungan' => [$b['supports'], $b['reported_at']] <=> [$a['supports'], $a['reported_at']],
        $sort === 'terlama' => $a['reported_at'] <=> $b['reported_at'],
        default => ($status === 'tuntas'
            ? [$b['completed_at'], $b['reported_at']] <=> [$a['completed_at'], $a['reported_at']]   // baru selesai di atas
            : $b['reported_at'] <=> $a['reported_at']),
    });

    $hasFilter = $category !== '' || $village !== '' || $date !== '' || $search !== '';
    $query = fn (array $change): array => array_filter(array_merge([
        'status' => $status === 'menunggu' ? null : $status,
        'kategori' => $category ?: null,
        'kelurahan' => $village ?: null,
        'tanggal' => $date ?: null,
        'urut' => $sort === 'terbaru' ? null : $sort,
        'cari' => $search ?: null,
    ], $change));
@endphp

@section('content')
    <div class="app-content">
        <header class="page-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
            <div>
                <h1 class="page-title mb-1">Daftar laporan</h1>
                <p class="text-secondary mb-0">
                    <i class="ph ph-buildings"></i> {{ $unit }} · menerima semua kecamatan (akun demo) · <strong>{{ count($reports) }} laporan</strong>
                </p>
            </div>
        </header>

        @if (session('status'))
            <div class="alert alert-success rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif

        @error('action')
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 status-ditolak fw-semibold" role="alert">
                <i class="ph-bold ph-warning"></i>{{ $message }}
            </div>
        @enderror

        {{-- 4 Langkah Penanganan Laporan (Warna interaktif sesuai status) --}}
        <nav class="flow-tabs flow-tabs-4 mb-2" aria-label="Langkah penanganan laporan">
            @foreach ($steps as $key => $step)
                @if (! $loop->first)
                    <i class="ph-bold ph-caret-right flow-tabs-arrow" aria-hidden="true"></i>
                @endif
                <a href="{{ route('petugas.laporan', $query(['status' => $key === 'menunggu' ? null : $key])) }}"
                   class="flow-tab flow-tab-{{ $key }} {{ $status === $key ? 'is-active' : '' }}"
                   @if ($status === $key) aria-current="page" @endif>
                    <span class="flow-tab-num">
                        <i class="ph-bold {{ $step['icon'] }}"></i>
                    </span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="flow-tab-step">Tahap {{ $loop->iteration }}</span>
                        <span class="flow-tab-title">{{ $step['title'] }}</span>
                        <span class="flow-tab-hint">{{ $step['hint'] }}</span>
                    </span>
                    <span class="flow-tab-count">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Tab tambahan: Ditolak & Semua laporan --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
                @foreach (['ditolak' => 'ph-x-circle', 'semua' => 'ph-list-bullets'] as $key => $icon)
                    <a href="{{ route('petugas.laporan', $query(['status' => $key])) }}"
                       class="flow-extra flow-extra-{{ $key }} {{ $status === $key ? 'is-active' : '' }}"
                       @if ($status === $key) aria-current="page" @endif>
                        <i class="ph-bold {{ $icon }}"></i>
                        <span>{{ $tabs[$key] }}</span>
                        <span class="count">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>
            @if ($hasFilter)
                <a href="{{ route('petugas.laporan', array_filter(['status' => $status === 'menunggu' ? null : $status])) }}"
                   class="btn btn-sm btn-link text-decoration-none px-0 fw-semibold">
                    <i class="ph-bold ph-x-circle"></i> Hapus semua filter
                </a>
            @endif
        </div>

        {{-- Baris Filter & Pencarian: lebar lega agar teks tidak terpotong --}}
        <form method="GET" action="{{ route('petugas.laporan') }}" class="filter-bar-clean mb-3 mb-lg-4" role="search">
            @if ($status !== 'menunggu')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <div class="filter-search-row">
                <div class="filter-search flex-grow-1">
                    <label for="cari" class="visually-hidden">Cari nomor atau lokasi laporan</label>
                    <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="cari" name="cari" class="form-control" value="{{ $search }}" placeholder="Cari nomor laporan (misal 0019) atau alamat..." autocomplete="off">
                </div>
                <button type="submit" class="btn btn-primary px-4 flex-shrink-0">
                    <i class="ph-bold ph-magnifying-glass"></i>Cari
                </button>
            </div>

            <div class="filter-selects-grid">
                <div>
                    <label for="kategori" class="visually-hidden">Kategori</label>
                    <select id="kategori" name="kategori" class="form-select {{ $category ? 'is-filtered' : '' }}" onchange="this.form.submit()">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $value => $label)
                            <option value="{{ $value }}" @selected($category === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kelurahan" class="visually-hidden">Kelurahan</label>
                    <select id="kelurahan" name="kelurahan" class="form-select {{ $village ? 'is-filtered' : '' }}" onchange="this.form.submit()">
                        <option value="">Semua kelurahan</option>
                        @foreach ($villages as $v)
                            <option value="{{ $v }}" @selected($village === $v)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal" class="visually-hidden">Tanggal</label>
                    <select id="tanggal" name="tanggal" class="form-select {{ $date ? 'is-filtered' : '' }}" onchange="this.form.submit()">
                        @foreach ($dates as $value => $label)
                            <option value="{{ $value }}" @selected($date === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="urut" class="visually-hidden">Urutkan</label>
                    <select id="urut" name="urut" class="form-select {{ $sort !== 'terbaru' ? 'is-filtered' : '' }}" onchange="this.form.submit()">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>Urut: {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>

        @if (count($shown) === 0)
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-tray"></i></span>
                <h2 class="dash-title mb-1">{{ $hasFilter ? 'Tidak ada laporan yang cocok' : 'Tidak ada laporan di tahap ini' }}</h2>
                <p class="text-secondary mb-3">{{ $hasFilter ? 'Coba ubah kata kunci atau hapus saringan.' : 'Semua laporan di tahap ini sudah ditangani. Kerja bagus.' }}</p>
                <a href="{{ $hasFilter ? route('petugas.laporan', array_filter(['status' => $status === 'menunggu' ? null : $status])) : route('petugas.laporan', ['status' => 'semua']) }}" class="btn btn-outline-primary px-4">{{ $hasFilter ? 'Hapus filter' : 'Lihat semua laporan' }}</a>
            </div>
        @else
            <section class="dash-card p-0 overflow-hidden">
                {{-- Banner Panduan Kontekstual sesuai Tab yang Dibuka --}}
                <div class="step-guide-banner step-guide-{{ $status }}">
                    <div class="d-flex align-items-start gap-2">
                        <i class="ph-bold {{ $steps[$status]['icon'] ?? ($status === 'ditolak' ? 'ph-x-circle' : 'ph-list-bullets') }} mt-1 flex-shrink-0"></i>
                        <div class="small">
                            <strong style="color: var(--tn-ink);">{{ count($shown) }} laporan{{ $hasFilter ? ' sesuai filter' : '' }}.</strong>
                            @isset($steps[$status])
                                <span>{{ $steps[$status]['todo'] }}</span>
                            @elseif ($status === 'ditolak')
                                <span>Laporan yang ditolak tetap dicatat agar pelapor mengetahui alasannya. Tekan Lihat alasan untuk rinciannya.</span>
                            @else
                                <span>Seluruh laporan dari semua tahap. Tekan baris laporan untuk melihat foto, peta, dan riwayat.</span>
                            @endisset
                        </div>
                    </div>
                </div>

                <ol class="officer-list list-unstyled mb-0">
                    @foreach ($shown as $report)
                        @include('partials.petugas-report-row', ['report' => $report, 'withActions' => true])
                    @endforeach
                </ol>
            </section>
        @endif
    </div>

    {{-- ===== Modal Tolak (aksi cepat) ===== --}}
    @php
        $reopen = old('from') === 'list' && $errors->any() ? old('action') : null;
        $reopenCode = $reopen ? old('code') : null;
        $oldReason = $reopen === 'reject' ? old('reason') : null;
    @endphp
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ $reopen === 'reject' ? route('petugas.laporan.update', $reopenCode) : '' }}" class="modal-content rounded-5 border-0" data-validate novalidate data-action-template="{{ route('petugas.laporan.update', '__CODE__') }}">
                @csrf
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="from" value="list">
                <input type="hidden" name="code" value="{{ $reopen === 'reject' ? $reopenCode : '' }}">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <div class="text-caption text-secondary" data-code-label>{{ $reopen === 'reject' ? $reopenCode : '' }}</div>
                        <h2 class="dash-title" id="rejectModalTitle">Tolak laporan</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="fw-semibold mb-2" style="color: var(--tn-ink);">Alasan penolakan</div>
                    <div class="category-list mb-2 {{ $errors->has('reason') ? 'is-invalid-group' : '' }}" data-field-group="Alasan penolakan">
                        @foreach (\App\Http\Controllers\PetugasReportController::REJECT_REASONS as $value => $label)
                            <input type="radio" class="btn-check" name="reason" id="q_reason_{{ $value }}" value="{{ $value }}" @checked($oldReason === $value) required>
                            <label class="category-option py-2" for="q_reason_{{ $value }}">
                                <span class="flex-grow-1">{{ $label }}</span>
                                <span class="category-radio" aria-hidden="true"></span>
                            </label>
                        @endforeach
                    </div>
                    @error('reason')<div class="field-error mb-2"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror

                    <div class="mb-3 d-none" data-original-field>
                        <label for="q_original_code" class="form-label">Nomor laporan asli</label>
                        <input type="text" id="q_original_code" name="original_code" class="form-control @error('original_code') is-invalid @enderror" value="{{ $reopen === 'reject' ? old('original_code') : '' }}" placeholder="TN-20261203-0011" data-msg="Tulis nomor laporan aslinya.">
                        @error('original_code')
                            <div class="invalid-feedback d-flex align-items-center gap-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>
                        @else
                            <div class="form-text">Laporan asli harus ada, kategorinya sama, dan lokasinya berdekatan.</div>
                        @enderror
                    </div>

                    <div>
                        <label for="q_reject_note" class="form-label">Catatan untuk pelapor <span class="text-secondary fw-normal" data-note-optional>(opsional)</span></label>
                        <textarea id="q_reject_note" name="note" rows="2" class="form-control @error('note') is-invalid @enderror" maxlength="500" placeholder="Contoh: lokasi di halaman rumah warga" data-msg="Tulis catatan untuk alasan lain.">{{ $reopen === 'reject' ? old('note') : '' }}</textarea>
                        @error('note')<div class="invalid-feedback d-flex align-items-center gap-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger flex-grow-1"><i class="ph-bold ph-x-circle"></i>Tolak laporan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Modal Selesai: Wajib unggah foto bukti & pilih keterangan baru bisa selesai ===== --}}
    <div class="modal fade" id="completeModal" tabindex="-1" aria-labelledby="completeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ $reopen === 'complete' ? route('petugas.laporan.update', $reopenCode) : '' }}" enctype="multipart/form-data" class="modal-content rounded-5 border-0" data-validate novalidate data-action-template="{{ route('petugas.laporan.update', '__CODE__') }}">
                @csrf
                <input type="hidden" name="action" value="complete">
                <input type="hidden" name="from" value="list">
                <input type="hidden" name="code" value="{{ $reopen === 'complete' ? $reopenCode : '' }}">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <div class="text-caption text-secondary" data-code-label>{{ $reopen === 'complete' ? $reopenCode : '' }}</div>
                        <h2 class="dash-title" id="completeModalTitle">Kirim bukti untuk menyelesaikan</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    {{-- Ringkasan Syarat Wajib Sebelum Selesai (Interaktif) --}}
                    <div class="proof-checklist mb-3" id="q_checklist">
                        <div class="text-caption fw-semibold mb-1">Syarat wajib sebelum selesai</div>
                        <div class="d-flex flex-column gap-1 small">
                            <div class="proof-check-item" id="q_checkPhoto">
                                <i class="ph-bold ph-circle"></i>
                                <span>1. Unggah foto bukti kondisi terbaru</span>
                            </div>
                            <div class="proof-check-item" id="q_checkType">
                                <i class="ph-bold ph-circle"></i>
                                <span>2. Pilih keterangan penyelesaian</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <span class="form-label d-block">Foto bukti <span class="text-danger">*</span></span>
                        {{-- Dua pilihan seperti di halaman Lapor: kamera atau galeri. Foto diperkecil otomatis (public/js/proof-photo.js) --}}
                        <div id="q_proofDrop" class="photo-drop proof-drop {{ $errors->has('proof') ? 'is-invalid-group' : '' }}">
                            <span class="photo-drop-empty">
                                <span class="icon-circle mb-1"><i class="ph ph-camera"></i></span>
                                <span class="fw-semibold" style="color: var(--tn-ink);">Ambil atau pilih foto bukti sekarang</span>
                                <span class="text-caption text-secondary mb-2">Dari kamera atau galeri HP. Foto besar diperkecil otomatis.</span>
                                <span class="d-flex flex-wrap justify-content-center gap-2">
                                    <label for="q_proofCamera" class="btn btn-accent px-3 mb-0"><i class="ph-bold ph-camera"></i>Buka kamera</label>
                                    <label for="q_proof" class="btn btn-outline-primary px-3 mb-0"><i class="ph-bold ph-images"></i>Pilih dari galeri</label>
                                </span>
                            </span>
                            <span class="proof-busy d-none" id="q_proofBusy"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Menyiapkan foto...</span>
                            <img id="q_proofPreview" alt="Pratinjau foto bukti" class="d-none">
                            <label for="q_proof" class="photo-retake d-none mb-0" id="q_proofRetake"><i class="ph-bold ph-arrows-clockwise"></i>Ganti foto</label>
                        </div>
                        <input type="file" id="q_proofCamera" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1">
                        <input type="file" id="q_proof" name="proof" accept="image/*" class="visually-hidden" required data-msg="Foto bukti wajib dilampirkan sebelum menyelesaikan laporan.">
                        <div class="field-error mt-1 d-none" id="q_proofError"><i class="ph-bold ph-warning-circle"></i><span></span></div>
                        @error('proof')<div class="field-error mt-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <div class="form-label">Keterangan penyelesaian <span class="text-danger">*</span></div>
                        <div class="category-list {{ $errors->has('completion_type') ? 'is-invalid-group' : '' }}" data-field-group="Keterangan penyelesaian">
                            @foreach (\App\Http\Controllers\PetugasReportController::COMPLETION_TYPES as $value => $label)
                                <input type="radio" class="btn-check" name="completion_type" id="q_completion_{{ $value }}" value="{{ $value }}" @checked($reopen === 'complete' && old('completion_type') === $value) required>
                                <label class="category-option py-2" for="q_completion_{{ $value }}">
                                    <span class="category-icon"><i class="ph {{ $value === 'ditangani_petugas' ? 'ph-broom' : 'ph-check-square' }}"></i></span>
                                    <span class="flex-grow-1">
                                        <span class="d-block fw-semibold">{{ $label }}</span>
                                        <span class="d-block text-caption text-secondary">{{ $value === 'ditangani_petugas' ? 'Petugas yang membersihkan lokasi' : 'Lokasi sudah bersih saat petugas datang' }}</span>
                                    </span>
                                    <span class="category-radio" aria-hidden="true"></span>
                                </label>
                            @endforeach
                        </div>
                        @error('completion_type')<div class="field-error mt-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label for="q_complete_note" class="form-label">Catatan <span class="text-secondary fw-normal">(opsional)</span></label>
                        <textarea id="q_complete_note" name="note" rows="2" class="form-control" maxlength="500" placeholder="Contoh: sampah diangkut 1 truk">{{ $reopen === 'complete' ? old('note') : '' }}</textarea>
                    </div>
                    <p class="text-caption text-secondary mb-0 mt-2">Pelapor mendapat +5 poin setelah laporan tuntas.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="q_completeSubmit" class="btn btn-primary btn-proof-locked flex-grow-1">
                        <i class="ph-bold ph-lock" id="q_completeIcon"></i>
                        <span id="q_completeLabel">Lengkapi bukti terlebih dahulu</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/form-validation.js') }}?v={{ filemtime(public_path('js/form-validation.js')) }}"></script>
    <script src="{{ asset('js/proof-photo.js') }}?v={{ filemtime(public_path('js/proof-photo.js')) }}"></script>
    <script>
        (function () {
            const proofInput = document.getElementById('q_proof');
            const proofBusy = document.getElementById('q_proofBusy');
            const proofError = document.getElementById('q_proofError');
            const proofDrop = document.getElementById('q_proofDrop');
            const proofPreview = document.getElementById('q_proofPreview');
            const proofRetake = document.getElementById('q_proofRetake');
            const checkPhoto = document.getElementById('q_checkPhoto');
            const checkType = document.getElementById('q_checkType');
            const completeSubmit = document.getElementById('q_completeSubmit');
            const completeIcon = document.getElementById('q_completeIcon');
            const completeLabel = document.getElementById('q_completeLabel');
            const completeForm = document.querySelector('#completeModal form');

            // Perbarui status checklist syarat wajib bukti selesai secara interaktif
            function syncCompleteChecklist() {
                const hasPhoto = proofInput && proofInput.files && proofInput.files.length > 0;
                const hasType = completeForm && completeForm.querySelector('input[name="completion_type"]:checked') !== null;

                checkPhoto.classList.toggle('is-done', hasPhoto);
                checkPhoto.querySelector('i').className = hasPhoto ? 'ph-bold ph-check-circle' : 'ph-bold ph-circle';

                checkType.classList.toggle('is-done', hasType);
                checkType.querySelector('i').className = hasType ? 'ph-bold ph-check-circle' : 'ph-bold ph-circle';

                const ready = hasPhoto && hasType;
                completeSubmit.classList.toggle('btn-proof-locked', !ready);
                completeIcon.className = ready ? 'ph-bold ph-check-circle' : 'ph-bold ph-lock';
                completeLabel.textContent = ready ? 'Kirim bukti & tandai selesai' : 'Lengkapi bukti terlebih dahulu';
            }

            // Isi nomor laporan ke modal sesuai tombol yang diklik
            ['rejectModal', 'completeModal'].forEach(function (id) {
                const modal = document.getElementById(id);
                const form = modal.querySelector('form');
                modal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) { return; }
                    const code = button.dataset.code;
                    form.setAttribute('action', form.dataset.actionTemplate.replace('__CODE__', code));
                    form.querySelector('input[name="code"]').value = code;
                    form.querySelector('[data-code-label]').textContent = code;
                    form.querySelectorAll('.js-error').forEach(function (e) { e.remove(); });
                    form.querySelectorAll('.is-invalid-group').forEach(function (e) { e.classList.remove('is-invalid-group'); });

                    if (id === 'rejectModal') {
                        const duplicate = button.dataset.duplicate;
                        form.querySelectorAll('input[name="reason"]').forEach(function (r) { r.checked = duplicate !== '' && r.value === 'duplikat'; });
                        form.querySelector('#q_original_code').value = duplicate || '';
                        form.querySelector('#q_reject_note').value = '';
                        syncReason();
                    }

                    if (id === 'completeModal') {
                        form.reset();
                        form.querySelector('input[name="code"]').value = code;
                        proof.reset();
                    }
                });
            });

            // Tolak: kolom tambahan sesuai alasan
            const rejectForm = document.querySelector('#rejectModal form');
            function syncReason() {
                const checked = rejectForm.querySelector('input[name="reason"]:checked');
                const reason = checked ? checked.value : '';
                rejectForm.querySelector('[data-original-field]').classList.toggle('d-none', reason !== 'duplikat');
                rejectForm.querySelector('#q_original_code').required = reason === 'duplikat';
                rejectForm.querySelector('#q_reject_note').required = reason === 'lainnya';
                rejectForm.querySelector('[data-note-optional]').classList.toggle('d-none', reason === 'lainnya');
            }
            rejectForm.querySelectorAll('input[name="reason"]').forEach(function (r) { r.addEventListener('change', syncReason); });
            syncReason();

            // Foto bukti dari kamera atau galeri: diperkecil dulu, lalu pratinjau & sinkronisasi checklist
            const proof = TuntasProof.attach({
                input: proofInput,
                camera: document.getElementById('q_proofCamera'),
                onChange: function (file) {
                    if (proofPreview.src) {
                        URL.revokeObjectURL(proofPreview.src);
                    }
                    if (file) {
                        proofPreview.src = URL.createObjectURL(file);
                    } else {
                        proofPreview.removeAttribute('src');
                    }
                    proofPreview.classList.toggle('d-none', !file);
                    proofRetake.classList.toggle('d-none', !file);
                    proofDrop.classList.toggle('has-photo', !!file);
                    if (file) {
                        proofDrop.classList.remove('is-invalid-group');
                    }
                    syncCompleteChecklist();
                },
                onBusy: function (busy) {
                    proofBusy.classList.toggle('d-none', !busy);
                    proofDrop.classList.toggle('is-busy', busy);
                    completeSubmit.disabled = busy;
                },
                onError: function (message) {
                    proofError.classList.toggle('d-none', !message);
                    proofError.querySelector('span').textContent = message;
                },
            });
            completeForm.querySelectorAll('input[name="completion_type"]').forEach(function (radio) {
                radio.addEventListener('change', syncCompleteChecklist);
            });
            syncCompleteChecklist();

            // Buka lagi modal yang gagal disimpan supaya pesan kesalahannya terlihat
            @if ($reopen === 'reject' || $reopen === 'complete')
                bootstrap.Modal.getOrCreateInstance(document.getElementById('{{ $reopen }}Modal')).show();
            @endif
        })();
    </script>
@endpush

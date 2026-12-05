{{-- Daftar laporan petugas (PRD halaman 16). Data dari PetugasReportController. --}}
@extends('layouts.petugas', ['title' => 'Daftar laporan - Tuntas'])

@php
    // Alur kerja petugas dalam 3 langkah (+ Ditolak dan Semua sebagai pilihan tambahan)
    $steps = [
        'menunggu' => ['title' => 'Cek laporan', 'hint' => 'Valid, atau tolak dengan alasan', 'todo' => 'Periksa foto dan lokasinya, lalu tekan Valid atau Tolak.'],
        'diverifikasi' => ['title' => 'Tangani & kirim bukti', 'hint' => 'Bersihkan, lalu foto buktinya', 'todo' => 'Setelah lokasi dibersihkan, tekan Kirim bukti dan foto kondisinya sekarang.'],
        'tuntas' => ['title' => 'Selesai', 'hint' => 'Bukti sudah terkirim', 'todo' => 'Laporan yang sudah ada foto buktinya. Tekan Lihat bukti untuk membuka.'],
    ];
    $tabs = ['menunggu' => 'Cek laporan', 'diverifikasi' => 'Tangani & kirim bukti', 'tuntas' => 'Selesai', 'ditolak' => 'Ditolak', 'semua' => 'Semua laporan'];
    $dates = ['' => 'Semua tanggal', 'hari_ini' => 'Hari ini', '7_hari' => '7 hari terakhir', 'bulan_ini' => 'Bulan ini'];
    $sorts = ['terbaru' => 'Terbaru', 'dukungan' => 'Dukungan terbanyak'];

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

    // Filter selain status dipakai juga untuk angka di tab, supaya angkanya sesuai isi daftar
    $filtered = array_values(array_filter($reports, fn (array $r): bool => ($category === '' || $r['category'] === $category)
        && ($village === '' || $r['kelurahan'] === $village)
        && ($since === null || \Illuminate\Support\Carbon::parse($r['reported_at'])->gte($since))
        && ($search === '' || str_contains($r['code'], $search))));

    $counts = array_count_values(array_column($filtered, 'status'));
    $counts['semua'] = count($filtered);
    $shown = $status === 'semua' ? $filtered : array_values(array_filter($filtered, fn (array $r): bool => $r['status'] === $status));

    usort($shown, fn (array $a, array $b): int => $sort === 'dukungan'
        ? [$b['supports'], $b['reported_at']] <=> [$a['supports'], $a['reported_at']]
        : $b['reported_at'] <=> $a['reported_at']);

    $hasFilter = $category !== '' || $village !== '' || $date !== '' || $search !== '';
    $query = fn (array $change): array => array_filter(array_merge([
        'status' => $status === 'menunggu' ? null : $status, 'kategori' => $category ?: null, 'kelurahan' => $village ?: null,
        'tanggal' => $date ?: null, 'urut' => $sort === 'terbaru' ? null : $sort, 'cari' => $search ?: null,
    ], $change));
@endphp

@section('content')
    <div class="app-content">
        <header class="page-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
            <div>
                <h1 class="page-title mb-1">Daftar laporan</h1>
                <p class="text-secondary mb-0"><i class="ph ph-buildings"></i> Wilayah {{ $unit }} · {{ count($reports) }} laporan</p>
            </div>
            <form method="POST" action="{{ route('petugas.laporan.reset') }}">
                @csrf
                <button type="submit" class="btn btn-link btn-sm text-secondary p-0"><i class="ph ph-arrow-counter-clockwise"></i> Kembalikan data contoh</button>
            </form>
        </header>

        @if (session('status'))
            <div class="alert alert-success rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif

        @error('action')
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 status-ditolak" role="alert"><i class="ph-bold ph-warning"></i>{{ $message }}</div>
        @enderror

        {{-- Langkah kerja petugas: 1 cek → 2 tangani & kirim bukti → 3 selesai --}}
        <nav class="flow-tabs mb-2" aria-label="Langkah penanganan laporan">
            @foreach ($steps as $key => $step)
                @if (! $loop->first)<i class="ph-bold ph-caret-right flow-tabs-arrow" aria-hidden="true"></i>@endif
                <a href="{{ route('petugas.laporan', $query(['status' => $key === 'menunggu' ? null : $key])) }}"
                   class="flow-tab {{ $status === $key ? 'is-active' : '' }}" @if ($status === $key) aria-current="page" @endif>
                    <span class="flow-tab-num">{{ $loop->iteration }}</span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="flow-tab-title">{{ $step['title'] }}</span>
                        <span class="flow-tab-hint">{{ $step['hint'] }}</span>
                    </span>
                    <span class="flow-tab-count">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach (['ditolak' => 'ph-x-circle', 'semua' => 'ph-list'] as $key => $icon)
                <a href="{{ route('petugas.laporan', $query(['status' => $key])) }}" class="flow-extra {{ $status === $key ? 'is-active' : '' }}" @if ($status === $key) aria-current="page" @endif>
                    <i class="ph-bold {{ $icon }}"></i>{{ $tabs[$key] }} <span class="count">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        {{-- Filter lain: berubah langsung saat dipilih --}}
        <form method="GET" action="{{ route('petugas.laporan') }}" class="filter-bar mb-3 mb-lg-4" role="search">
            @if ($status !== 'semua')<input type="hidden" name="status" value="{{ $status }}">@endif
            <div class="filter-search">
                <label for="cari" class="visually-hidden">Cari nomor laporan</label>
                <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                <input type="search" id="cari" name="cari" class="form-control" value="{{ $search }}" placeholder="Cari nomor, contoh 0019" autocomplete="off">
            </div>
            <div>
                <label for="kategori" class="visually-hidden">Kategori</label>
                <select id="kategori" name="kategori" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected($category === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kelurahan" class="visually-hidden">Kelurahan</label>
                <select id="kelurahan" name="kelurahan" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelurahan</option>
                    @foreach ($villages as $v)
                        <option value="{{ $v }}" @selected($village === $v)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal" class="visually-hidden">Tanggal</label>
                <select id="tanggal" name="tanggal" class="form-select" onchange="this.form.submit()">
                    @foreach ($dates as $value => $label)
                        <option value="{{ $value }}" @selected($date === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="urut" class="visually-hidden">Urutkan</label>
                <select id="urut" name="urut" class="form-select" onchange="this.form.submit()">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>Urut: {{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        @if (count($shown) === 0)
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-tray"></i></span>
                <h2 class="dash-title mb-1">{{ $hasFilter ? 'Tidak ada laporan yang cocok' : 'Tidak ada laporan di langkah ini' }}</h2>
                <p class="text-secondary mb-3">{{ $hasFilter ? 'Coba ganti langkah atau hapus filter.' : 'Semua sudah beres. Cek langkah lain.' }}</p>
                <a href="{{ $hasFilter ? route('petugas.laporan', array_filter(['status' => $status === 'menunggu' ? null : $status])) : route('petugas.laporan', ['status' => 'semua']) }}" class="btn btn-outline-primary px-4">{{ $hasFilter ? 'Hapus filter' : 'Lihat semua laporan' }}</a>
            </div>
        @else
            <section class="dash-card p-0 overflow-hidden">
                <div class="d-flex justify-content-between align-items-start gap-3 px-3 px-md-4 pt-3 pb-2">
                    <span class="small text-secondary">
                        <strong style="color: var(--tn-ink);">{{ count($shown) }} laporan{{ $hasFilter ? ' sesuai filter' : '' }}.</strong>
                        @isset($steps[$status]){{ $steps[$status]['todo'] }}@endisset
                        @if ($status === 'ditolak') Tekan Lihat alasan untuk membuka penjelasan yang dikirim ke pelapor.@endif
                    </span>
                    @if ($hasFilter)
                        <a href="{{ route('petugas.laporan', array_filter(['status' => $status === 'menunggu' ? null : $status])) }}" class="small fw-semibold text-nowrap">Hapus filter</a>
                    @endif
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

    {{-- ===== Modal Selesai (aksi cepat) ===== --}}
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
                        <h2 class="dash-title" id="completeModalTitle">Kirim bukti</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <span class="form-label d-block">Foto bukti</span>
                        <label for="q_proof" id="q_proofDrop" class="photo-drop proof-drop {{ $errors->has('proof') ? 'is-invalid-group' : '' }}">
                            <span class="photo-drop-empty">
                                <span class="icon-circle mb-1"><i class="ph ph-camera"></i></span>
                                <span class="fw-semibold" style="color: var(--tn-ink);">Ambil foto lokasi sekarang</span>
                                <span class="text-caption text-secondary">JPG, PNG, atau WebP, maksimal 5 MB</span>
                            </span>
                            <img id="q_proofPreview" alt="Pratinjau foto bukti" class="d-none">
                        </label>
                        <input type="file" id="q_proof" name="proof" accept="image/jpeg,image/png,image/webp" capture="environment" class="visually-hidden" required data-msg="Foto bukti wajib dilampirkan.">
                        @error('proof')<div class="field-error mt-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <div class="form-label">Keterangan penyelesaian</div>
                        <div class="category-list {{ $errors->has('completion_type') ? 'is-invalid-group' : '' }}" data-field-group="Keterangan penyelesaian">
                            @foreach (\App\Http\Controllers\PetugasReportController::COMPLETION_TYPES as $value => $label)
                                <input type="radio" class="btn-check" name="completion_type" id="q_completion_{{ $value }}" value="{{ $value }}" @checked($reopen === 'complete' && old('completion_type') === $value) required>
                                <label class="category-option py-2" for="q_completion_{{ $value }}">
                                    <span class="category-icon"><i class="ph {{ $value === 'ditangani_petugas' ? 'ph-broom' : 'ph-sparkle' }}"></i></span>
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

                    <div>
                        <label for="q_complete_note" class="form-label">Catatan <span class="text-secondary fw-normal">(opsional)</span></label>
                        <textarea id="q_complete_note" name="note" rows="2" class="form-control" maxlength="500" placeholder="Contoh: sampah diangkut 1 truk">{{ $reopen === 'complete' ? old('note') : '' }}</textarea>
                    </div>
                    <p class="text-caption text-secondary mb-0 mt-2">Pelapor mendapat +5 poin setelah laporan tuntas.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="ph-bold ph-paper-plane-tilt"></i>Kirim bukti &amp; selesai</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/form-validation.js') }}?v={{ filemtime(public_path('js/form-validation.js')) }}"></script>
    <script>
        (function () {
            // Isi nomor laporan ke modal sesuai tombol yang diklik
            ['rejectModal', 'completeModal'].forEach(function (id) {
                const modal = document.getElementById(id);
                const form = modal.querySelector('form');
                modal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) { return; }
                    const code = button.dataset.code;
                    // setAttribute, karena form.action tertutup input bernama "action"
                    form.setAttribute('action', form.dataset.actionTemplate.replace('__CODE__', code));
                    form.querySelector('input[name="code"]').value = code;
                    form.querySelector('[data-code-label]').textContent = code;
                    form.querySelectorAll('.js-error').forEach(function (e) { e.remove(); });

                    if (id === 'rejectModal') {
                        const duplicate = button.dataset.duplicate;
                        form.querySelectorAll('input[name="reason"]').forEach(function (r) { r.checked = duplicate !== '' && r.value === 'duplikat'; });
                        form.querySelector('#q_original_code').value = duplicate || '';
                        form.querySelector('#q_reject_note').value = '';
                        syncReason();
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

            // Pratinjau foto bukti
            const proof = document.getElementById('q_proof');
            proof.addEventListener('change', function () {
                const file = proof.files[0];
                if (!file) { return; }
                const preview = document.getElementById('q_proofPreview');
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
                document.getElementById('q_proofDrop').classList.add('has-photo');
            });

            // Buka lagi modal yang gagal disimpan supaya pesan kesalahannya terlihat
            @if ($reopen === 'reject' || $reopen === 'complete')
                bootstrap.Modal.getOrCreateInstance(document.getElementById('{{ $reopen }}Modal')).show();
            @endif
        })();
    </script>
@endpush

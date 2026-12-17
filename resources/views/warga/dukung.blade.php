{{-- Semua laporan publik (yang masih Diverifikasi bisa didukung) dan riwayat dukungan warga. Data dari ResidentController::dukung. --}}
@extends('layouts.warga', ['title' => 'Bantu dukung - Tuntas'])

@section('content')
    <div class="app-content">
        <header class="page-head mb-3 mb-lg-4">
            <a href="{{ route('warga.beranda') }}" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 mb-2"><i class="ph-bold ph-arrow-left"></i>Beranda</a>
            <h1 class="page-title mb-1">Bantu dukung</h1>
            <p class="text-secondary mb-0">Semua laporan yang sudah diverifikasi petugas, ditambah laporan Anda yang baru dikirim. Laporan yang belum ditangani bisa Anda dukung agar lebih cepat ditangani.</p>
        </header>

        <nav class="status-tabs mb-3 mb-lg-4" aria-label="Bagian halaman bantu dukung">
            <a href="{{ route('warga.dukung') }}" class="status-tab {{ $tab === 'semua' ? 'is-active' : '' }}" @if ($tab === 'semua') aria-current="page" @endif>Semua laporan</a>
            <a href="{{ route('warga.dukung', ['tab' => 'riwayat']) }}" class="status-tab {{ $tab === 'riwayat' ? 'is-active' : '' }}" @if ($tab === 'riwayat') aria-current="page" @endif>Riwayat dukungan<span class="tab-count">{{ $historyCount }}</span></a>
        </nav>

        @if ($tab === 'riwayat')
            <p class="small text-secondary mb-3">Laporan yang pernah Anda dukung. Poin +1 masuk jika laporan itu valid.</p>
            @if (empty($history))
                <div class="empty-state">
                    <span class="icon-circle mb-3"><i class="ph ph-hand-heart"></i></span>
                    <h2 class="dash-title mb-1">Belum ada dukungan</h2>
                    <p class="text-secondary mb-3">Dukung laporan warga lain di tab Semua laporan.</p>
                    <a href="{{ route('warga.dukung') }}" class="btn btn-outline-primary px-4">Lihat semua laporan</a>
                </div>
            @else
                <div class="row g-2 g-lg-3">
                    @foreach ($history as $item)
                        <div class="col-xl-6">
                            <a href="{{ route('warga.laporan.show', $item['code']) }}" class="support-card h-100 text-reset text-decoration-none">
                                <span class="my-report-thumb" @if ($item['photo']) style="background-image: url('{{ $item['photo'] }}');" @endif>
                                    @unless ($item['photo'])<i class="ph ph-image"></i>@endunless
                                </span>
                                <div class="support-card-body">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <x-status-badge :status="$item['status']" class="flex-shrink-0" />
                                        <span class="officer-supports"><i class="ph-bold ph-hand-heart"></i><span>{{ $item['supports'] }} dukungan</span></span>
                                    </div>
                                    <h2 class="report-row-title mb-0">{{ $item['category'] }}</h2>
                                    <div class="small text-secondary text-truncate"><i class="ph ph-map-pin"></i> {{ $item['address'] }}</div>
                                    <div class="text-caption text-secondary">
                                        <i class="ph ph-clock"></i> Anda dukung {{ $item['supported_at'] }}
                                        · @if ($item['points'] > 0)<span class="fw-semibold text-success">+{{ $item['points'] }} poin</span>@elseif ($item['status'] === 'ditolak') 0 poin (laporan ditolak) @else poin menunggu laporan valid @endif
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        @else

        {{-- Cara kerja singkat --}}
        <ol class="support-steps mb-3 mb-lg-4">
            <li class="support-step">
                <span class="support-step-icon"><i class="ph-bold ph-eye"></i></span>
                <div>
                    <div class="support-step-title">1. Periksa laporan</div>
                    <p class="support-step-text">Lihat foto dan patokan lokasinya.</p>
                </div>
            </li>
            <li class="support-step">
                <span class="support-step-icon"><i class="ph-bold ph-hand-heart"></i></span>
                <div>
                    <div class="support-step-title">2. Tekan Dukung</div>
                    <p class="support-step-text">Jika Anda juga melihat sampah tersebut.</p>
                </div>
            </li>
            <li class="support-step">
                <span class="support-step-icon"><i class="ph-bold ph-coins"></i></span>
                <div>
                    <div class="support-step-title">3. Dapat +1 poin</div>
                    <p class="support-step-text">Jika laporan valid, maksimal 5 per hari.</p>
                </div>
            </li>
        </ol>

        {{-- Saring --}}
        <form method="GET" action="{{ route('warga.dukung') }}" class="stat-filters mb-3">
            <div>
                <label for="kategori" class="form-label small mb-1">Jenis sampah</label>
                <select id="kategori" name="kategori" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kecamatan" class="form-label small mb-1">Kecamatan</label>
                <select id="kecamatan" name="kecamatan" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kecamatan</option>
                    @foreach ($districts as $name)
                        <option value="{{ $name }}" @selected($district === $name)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="urut" class="form-label small mb-1">Urutkan</label>
                <select id="urut" name="urut" class="form-select" onchange="this.form.submit()">
                    <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
                    <option value="terlama" @selected($sort === 'terlama')>Terlama</option>
                    <option value="terdekat" @selected($sort === 'terdekat')>Terdekat dari saya</option>
                    <option value="dukungan" @selected($sort === 'dukungan')>Dukungan terbanyak</option>
                </select>
            </div>
            @if ($category || $district || $sort !== 'terbaru')
                <a href="{{ route('warga.dukung') }}" class="btn btn-link fw-semibold align-self-end px-0">Atur ulang</a>
            @endif
            <noscript><button type="submit" class="btn btn-primary align-self-end">Terapkan</button></noscript>
        </form>

        <p class="small text-secondary mb-3">
            {{ $reports->count() }} laporan publik · {{ $reports->where('can_support', true)->where('supported', false)->count() }} bisa Anda dukung · Anda sudah mendukung {{ $supportedToday }} hari ini
        </p>

        @if ($reports->isEmpty())
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-hand-heart"></i></span>
                <h2 class="dash-title mb-1">Belum ada laporan publik</h2>
                <p class="text-secondary mb-3">Sepertinya sekitar Anda sedang bersih. Coba ubah saringan, atau lihat sebaran laporan di peta.</p>
                <a href="{{ route('peta') }}" class="btn btn-outline-primary px-4">Buka peta</a>
            </div>
        @else
            <div class="row g-2 g-lg-3">
                @foreach ($reports as $item)
                    <div class="col-xl-6">
                        <article class="support-card h-100" data-support-card>
                            <span class="my-report-thumb" @if ($item['photo']) style="background-image: url('{{ $item['photo'] }}');" @endif>
                                @unless ($item['photo'])<i class="ph ph-image"></i>@endunless
                            </span>
                            <div class="support-card-body">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <x-status-badge :status="$item['status']" class="flex-shrink-0" />
                                    <span class="officer-supports {{ $item['supports'] >= 5 ? 'is-high' : '' }}" data-support-count>
                                        <i class="ph-bold ph-hand-heart"></i><span>{{ $item['supports'] }} dukungan</span>
                                    </span>
                                </div>
                                <h2 class="report-row-title mb-0">{{ $item['category'] }}</h2>
                                <div class="small text-secondary text-truncate"><i class="ph ph-map-pin"></i> {{ $item['address'] }}</div>
                                <div class="text-caption text-secondary text-truncate"><i class="ph ph-clock"></i> {{ $item['time'] }} · <i class="ph ph-navigation-arrow"></i> {{ $item['distance'] }} dari Anda · {{ $item['landmark'] }}</div>
                            </div>
                            <div class="support-card-actions">
                                <a href="{{ route('warga.laporan.show', $item['code']) }}" class="btn btn-outline-primary">
                                    <i class="ph ph-eye"></i>Lihat detail
                                </a>
                                @if ($item['supported'])
                                    <button type="button" class="btn btn-support is-supported" disabled>
                                        <i class="ph-bold ph-check-circle"></i><span>Didukung</span>
                                    </button>
                                @elseif ($item['mine'])
                                    <span class="btn btn-support is-supported pe-none" aria-disabled="true"><i class="ph-bold ph-user"></i><span>Laporan Anda</span></span>
                                @elseif (! $item['can_support'])
                                    <span class="btn btn-support is-supported pe-none" aria-disabled="true"><i class="ph-bold ph-lock-simple"></i><span>{{ $item['status'] === 'tuntas' ? 'Sudah tuntas' : 'Sedang ditangani' }}</span></span>
                                @else
                                    <button type="button" class="btn btn-support" data-support-url="{{ $item['support_url'] }}">
                                        <i class="ph-bold ph-hand-heart"></i><span>Dukung</span>
                                    </button>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-support-url]').forEach(function (button) {
            button.addEventListener('click', function () {
                const card = button.closest('[data-support-card]');
                button.disabled = true;

                fetch(button.dataset.supportUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                })
                    .then(function (response) { return response.json(); })
                    .then(function (result) {
                        if (!result.ok) { throw new Error(result.message); }
                        card.querySelector('[data-support-count] span').textContent = result.supports + ' dukungan';
                        button.classList.add('is-supported');
                        button.innerHTML = '<i class="ph-bold ph-check-circle"></i><span>Didukung</span>';
                    })
                    .catch(function () {
                        button.disabled = false;
                        button.innerHTML = '<i class="ph-bold ph-arrow-clockwise"></i><span>Coba lagi</span>';
                    });
            });
        });
    </script>
@endpush

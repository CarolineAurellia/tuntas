{{-- Peringkat pelapor (PRD halaman 5). Bisa dibuka publik; warga yang login melihat posisinya disorot. --}}
@extends($isResident ? 'layouts.warga' : 'layouts.guest', ['title' => 'Peringkat - Tuntas'])

@php
    $user = $isResident ? auth()->user() : null;
    $me = $user ? ($user->username ?? $user->name) : null;

    $periods = ['bulan' => 'Bulan ini', 'tahun' => 'Tahun ini', 'semua' => 'Sepanjang masa'];
    $period = array_key_exists(request('periode'), $periods) ? request('periode') : 'bulan';
    $districts = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];
    $district = in_array(request('kecamatan'), $districts, true) ? request('kecamatan') : '';

    // $ranked dari ResidentController::peringkat (laporan tuntas, lalu total poin).

    $top = array_slice($ranked, 0, 3);
    $rest = array_slice($ranked, 3, 17);
    $myIndex = $me ? array_search($me, array_column($ranked, 'username'), true) : false;

    $monthName = now()->locale('id')->translatedFormat('F Y');
    $subtitle = match ($period) {
        'bulan' => "Periode {$monthName}. Mulai dari nol setiap tanggal 1, jadi pelapor baru tetap punya peluang.",
        'tahun' => 'Periode tahun '.now()->year.'.',
        default => 'Peringkat sepanjang masa. Peringkat pertama mendapat gelar Legenda Tuntas.',
    };
    $podiumOrder = array_filter([1 => $top[1] ?? null, 0 => $top[0] ?? null, 2 => $top[2] ?? null]);
@endphp

@section('content')
    <div class="{{ $isResident ? 'app-content' : 'container py-4 py-lg-5' }}">
        <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
            <div>
                <div class="eyebrow mb-2">Peringkat pelapor</div>
                <h1 class="page-title mb-1">Peringkat {{ strtolower($periods[$period]) }}</h1>
                <p class="text-secondary mb-0" style="max-width: 40rem;">{{ $subtitle }}</p>
            </div>
        </header>

        {{-- Filter periode + kecamatan --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 mb-lg-4">
            <div class="seg-toggle" style="min-width: min(100%, 22rem);" role="group" aria-label="Periode peringkat">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('peringkat', array_filter(['periode' => $key === 'bulan' ? null : $key, 'kecamatan' => $district ?: null])) }}" class="seg-link {{ $period === $key ? 'is-active' : '' }}" @if ($period === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('peringkat') }}">
                @if ($period !== 'bulan')<input type="hidden" name="periode" value="{{ $period }}">@endif
                <label for="kecamatan" class="visually-hidden">Kecamatan</label>
                <select id="kecamatan" name="kecamatan" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kecamatan</option>
                    @foreach ($districts as $d)
                        <option value="{{ $d }}" @selected($district === $d)>{{ $d }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if (count($ranked) === 0)
            <div class="empty-state">
                <span class="icon-circle mb-2"><i class="ph ph-trophy"></i></span>
                <div class="fw-semibold">Belum ada laporan tuntas di {{ $district }}</div>
                <div class="small text-secondary mb-3">Belum ada pelapor di kecamatan ini. Jadilah yang pertama.</div>
                <a href="{{ route('peringkat', array_filter(['periode' => $period === 'bulan' ? null : $period])) }}" class="btn btn-outline-primary px-4">Lihat semua kecamatan</a>
            </div>
        @else
            {{-- ===== Podium 3 besar ===== --}}
            <section class="rank-hero mb-3 mb-lg-4" aria-label="Tiga besar">
                <div class="rank-hero-podium" data-rank-board>
                    @foreach ($podiumOrder as $index => $leader)
                        @php $rank = $index + 1; $isMe = $me === $leader['username']; @endphp
                        <div class="hero-col hero-rank-{{ $rank }}">
                            @if ($rank === 1)<i class="ph-fill ph-crown hero-crown" aria-hidden="true"></i>@endif
                            <span class="hero-avatar">{{ substr($leader['username'], 0, 1) }}</span>
                            <div class="hero-name text-truncate" title="{{ $leader['username'] }}">{{ $leader['username'] }}@if ($isMe) <span class="hero-me">Anda</span>@endif</div>
                            <div class="hero-title text-truncate">
                                @if ($rank === 1 && $period === 'semua')
                                    <i class="ph-fill ph-medal"></i> Legenda Tuntas
                                @else
                                    {{ $leader['title'] }}
                                @endif
                            </div>
                            <div class="hero-base">
                                <span class="hero-rank">{{ $rank }}</span>
                                <span class="hero-score">{{ $leader['done'] }} tuntas</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="row g-3 g-lg-4 rank-layout">
                {{-- ===== Peringkat 4 dan seterusnya: digulir di dalam kotak, tingginya mengikuti panel kanan ===== --}}
                <div class="col-lg-8 rank-list-col">
                    <section class="dash-card p-0 overflow-hidden rank-list-card">
                        <div class="rank-table-head d-none d-md-flex">
                            <span style="width: 2.5rem;">#</span>
                            <span class="flex-grow-1">Pelapor</span>
                            <span style="width: 10rem;">Kecamatan</span>
                            <span class="text-end" style="width: 5.5rem;">Tuntas</span>
                            <span class="text-end" style="width: 5rem;">Poin</span>
                        </div>
                        @if (count($rest) === 0)
                            <p class="small text-secondary p-4 mb-0">Baru {{ count($ranked) }} pelapor di daftar ini.</p>
                        @endif
                        @php $leaderTop = max(1, $ranked[0]['done'] ?? 1); @endphp
                        <ol class="list-unstyled mb-0 row-list rank-scroll" start="4" data-rank-board>
                            @foreach ($rest as $leader)
                                @php $isMe = $me === $leader['username']; @endphp
                                <li class="rank-row has-share {{ $isMe ? 'is-me' : '' }}" style="--share: {{ round($leader['done'] / $leaderTop * 100) }}%;">
                                    <span class="rank-pos">{{ $loop->iteration + 3 }}</span>
                                    <span class="avatar">{{ substr($leader['username'], 0, 1) }}</span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="podium-name text-truncate">{{ $leader['username'] }}@if ($isMe) <span class="small fw-normal text-secondary">(Anda)</span>@endif</div>
                                        <div class="text-caption text-secondary text-truncate"><i class="ph-fill ph-medal" style="color: var(--tn-butter-ink);"></i> {{ $leader['title'] }}<span class="d-md-none"> · {{ $leader['district'] }}</span></div>
                                    </div>
                                    <span class="small text-secondary d-none d-md-block text-truncate" style="width: 10rem;">{{ $leader['district'] }}</span>
                                    <span class="rank-done" style="width: 6.5rem;">{{ $leader['done'] }} <span class="text-caption fw-normal text-secondary">tuntas</span></span>
                                    <span class="small text-secondary text-end d-none d-md-block" style="width: 5rem;">{{ $leader['points'] }}</span>
                                </li>
                            @endforeach
                        </ol>
                        <p class="rank-list-note"><i class="ph ph-info"></i> Diurutkan berdasarkan laporan tuntas {{ strtolower($periods[$period]) }}. Hanya username dan gelar yang ditampilkan.</p>
                    </section>
                </div>

                {{-- ===== Posisimu / ajakan daftar ===== --}}
                <aside class="col-lg-4">
                    <div class="leader-aside">
                    @if ($isResident)
                        <div class="leader-panel">
                            <h2 class="dash-title text-white"><i class="ph-bold ph-user text-accent"></i> Posisi Anda</h2>
                            @if ($myIndex !== false)
                                <div class="leader-me">
                                    <span class="leader-me-rank">#{{ $myIndex + 1 }}</span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-semibold text-truncate">{{ $me }}</div>
                                        <div class="small text-mint">Dari {{ count($ranked) }} pelapor</div>
                                    </div>
                                    <span class="small text-accent fw-semibold text-nowrap">{{ $ranked[$myIndex]['done'] }} tuntas</span>
                                </div>
                                @if ($myIndex === 0)
                                    <p class="small text-mint mb-0">Anda berada di peringkat pertama. Pertahankan posisi Anda.</p>
                                @else
                                    @php $gap = $ranked[$myIndex - 1]['done'] - $ranked[$myIndex]['done'] + 1; @endphp
                                    <div class="leader-gap">
                                        <i class="ph-bold ph-trend-up"></i>
                                        <span><strong>{{ $gap }} laporan tuntas lagi</strong> untuk menyalip {{ $ranked[$myIndex - 1]['username'] }} di posisi #{{ $myIndex }}.</span>
                                    </div>
                                @endif
                            @else
                                <p class="small text-mint mb-0">Belum ada laporan Anda yang tuntas di {{ $district ?: 'periode ini' }}.</p>
                            @endif
                            <a href="{{ route('warga.lapor') }}" class="btn btn-accent mt-auto"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
                        </div>
                    @else
                        <div class="cta-gradient rounded-5 p-4 d-flex flex-column gap-3">
                            <h2 class="dash-title text-white mb-0">Mau masuk peringkat?</h2>
                            <p class="text-mint small mb-0">Daftar, laporkan sampah di sekitar Anda, dan kumpulkan laporan tuntas. Peringkat bulanan dimulai dari nol setiap tanggal 1.</p>
                            <a href="{{ route('register') }}" class="btn btn-accent">Daftar sekarang</a>
                            <a href="{{ route('login') }}" class="small text-white text-center fw-semibold">Sudah punya akun? Masuk</a>
                        </div>
                    @endif
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        // Gulir daftar peringkat (bukan halamannya) ke baris akun Anda
        (function () {
            const list = document.querySelector('.rank-scroll');
            const mine = list && list.querySelector('.is-me');
            if (!mine) { return; }
            list.scrollTop = mine.offsetTop - list.clientHeight / 2 + mine.offsetHeight / 2;
        })();
    </script>
@endpush

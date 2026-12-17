@extends('layouts.warga', ['title' => 'Poin & Hadiah - Tuntas'])

@php
    $user = auth()->user();
    $points = $user->points ?? 0;
    $lifetime = $user->lifetime_points ?? 0;
    $nextTier = $user->nextTier();
    $progress = $nextTier ? min(100, round($lifetime / $nextTier['points'] * 100)) : 100;

    $tabs = ['hadiah' => 'Tukar hadiah', 'klaim' => 'Hadiah saya', 'riwayat' => 'Riwayat', 'peringkat' => 'Peringkat'];
    // $claims, $districts, dan $lastDistrict juga dari ResidentController::poin.
    $openClaims = $claims->filter->isOpen()->count();
    $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'hadiah';

    // $rewards, $history, $ranked, dan $myAllTime dari ResidentController::poin.

    $historyFilter = in_array(request('jenis'), ['in', 'out'], true) ? request('jenis') : 'semua';
    $shownHistory = $historyFilter === 'semua' ? $history : array_values(array_filter($history, fn (array $h): bool => $h['type'] === $historyFilter));

    // Peringkat: berdasarkan jumlah laporan tuntas pada periode itu (PRD bagian 5)
    $periods = ['bulan' => 'Bulan ini', 'tahun' => 'Tahun ini', 'semua' => 'Sepanjang masa'];
    $period = array_key_exists(request('periode'), $periods) ? request('periode') : 'bulan';
    $districts = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];
    $district = in_array(request('kecamatan'), $districts, true) ? request('kecamatan') : '';

    $myIndex = array_search($user->id, array_column($ranked, 'id'), true);
@endphp

@section('content')
    <div class="app-content">
        <header class="page-head mb-3 mb-lg-4">
            <h1 class="page-title mb-1">Poin &amp; Hadiah</h1>
            <p class="text-secondary mb-0">Laporan yang tepat mendapat poin. Tukarkan poin Anda dengan hadiah.</p>
        </header>

        {{-- Saldo + cara dapat poin --}}
        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-lg-5">
                <div class="points-panel h-100 d-flex flex-column gap-3">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="small text-mint mb-1">Saldo poin</div>
                            <div class="display-num text-accent" style="font-size: 2.75rem; line-height: 1;" id="balance"><x-count-up :value="$points" data-count-once="saldo-{{ $user->id }}" /></div>
                        </div>
                        <span class="badge-status badge-butter"><i class="ph-bold ph-medal"></i>{{ $user->tierTitle() }}</span>
                    </div>
                    <div class="d-flex gap-3 small">
                        <div><span class="text-mint">Total terkumpul</span><div class="fw-bold text-white">{{ number_format($lifetime, 0, ',', '.') }} poin</div></div>
                        <div><span class="text-mint">Laporan tuntas</span><div class="fw-bold text-white">{{ $myAllTime }} laporan</div></div>
                    </div>
                    <div class="mt-auto">
                        @if ($nextTier)
                            <div class="progress mb-2" role="progressbar" aria-label="Progres gelar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" style="height: .5rem; --bs-progress-bg: rgba(255,255,255,.15); --bs-progress-bar-bg: var(--tn-accent);">
                                <div class="progress-bar" style="width: {{ $progress }}%"></div>
                            </div>
                            <div class="small text-mint">{{ $nextTier['points'] - $lifetime }} poin lagi menuju <strong class="text-white">{{ $nextTier['title'] }}</strong></div>
                        @else
                            <div class="small text-mint">Anda sudah mencapai gelar tertinggi.</div>
                        @endif
                        <div class="text-caption text-mint mt-1">Menukar hadiah tidak menurunkan gelar Anda.</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="dash-card h-100">
                    <h2 class="dash-title mb-3">Cara dapat poin</h2>
                    <ul class="earn-list">
                        <li><span class="earn-amount">+10</span><div><div class="fw-semibold">Laporan Anda valid</div><div class="small text-secondary">Foto jelas dan lokasi tepat</div></div></li>
                        <li><span class="earn-amount">+5</span><div><div class="fw-semibold">Sampah sudah dibersihkan</div><div class="small text-secondary">Masuk otomatis setelah ada foto bukti</div></div></li>
                        <li><span class="earn-amount">+1</span><div><div class="fw-semibold">Laporan yang Anda dukung valid</div><div class="small text-secondary">Maksimal 5 poin per hari</div></div></li>
                        <li class="is-zero"><span class="earn-amount">0</span><div><div class="fw-semibold">Laporan ditolak</div><div class="small text-secondary">Yang dihargai ketepatan, bukan jumlah laporan</div></div></li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Tab --}}
        <nav class="status-tabs mb-3 mb-lg-4" aria-label="Bagian halaman poin">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('warga.poin', ['tab' => $key]) }}" class="status-tab {{ $tab === $key ? 'is-active' : '' }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}@if ($key === 'klaim' && $openClaims > 0)<span class="tab-count">{{ $openClaims }}</span>@endif</a>
            @endforeach
        </nav>

        @if (session('status'))
            <div class="alert alert-success rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 status-ditolak fw-semibold" role="alert">
                <i class="ph-bold ph-warning"></i>{{ session('error') }}
            </div>
        @endif

        @if ($tab === 'hadiah')
            {{-- ===== Tukar hadiah ===== --}}
            <div class="row g-3">
                @foreach ($rewards as $reward)
                    @php
                        $soldOut = $reward['stock'] === 0;
                        $short = $reward['cost'] - $points;
                    @endphp
                    <div class="col-6 col-md-4 col-xl-3">
                        <article class="reward-card {{ $soldOut ? 'is-soldout' : '' }}">
                            <div class="reward-card-media"><i class="ph {{ $reward['icon'] }}"></i>
                                @if ($soldOut)<span class="reward-flag">Stok habis</span>@endif
                            </div>
                            <div class="reward-card-body">
                                <h3 class="reward-card-title">{{ $reward['name'] }}</h3>
                                <p class="text-caption text-secondary mb-2">{{ $reward['desc'] }}</p>
                                <div class="reward-method"><i class="ph-bold {{ $reward['method'] === 'pulsa' ? 'ph-paper-plane-tilt' : 'ph-storefront' }}"></i>{{ $reward['method'] === 'pulsa' ? 'Dikirim ke HP' : 'Ambil di kantor kecamatan' }}</div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="reward-cost"><i class="ph-fill ph-coins"></i>{{ $reward['cost'] }}</span>
                                    <span class="text-caption text-secondary">Stok {{ $reward['stock'] }}</span>
                                </div>
                                @if ($soldOut)
                                    <button type="button" class="btn btn-outline-primary btn-sm w-100" disabled>Stok habis</button>
                                @elseif ($short > 0)
                                    <button type="button" class="btn btn-outline-primary btn-sm w-100" disabled>Kurang {{ $short }} poin</button>
                                @else
                                    <button type="button" class="btn btn-primary btn-sm w-100" data-redeem="{{ $reward['id'] }}" data-name="{{ $reward['name'] }}" data-desc="{{ $reward['desc'] }}" data-icon="{{ $reward['icon'] }}" data-cost="{{ $reward['cost'] }}" data-method="{{ $reward['method'] }}">Tukar</button>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @elseif ($tab === 'klaim')
            {{-- ===== Hadiah saya: status klaim dan cara mengambil ===== --}}
            <ol class="support-steps mb-3 mb-lg-4">
                <li class="support-step">
                    <span class="support-step-icon"><i class="ph-bold ph-package"></i></span>
                    <div>
                        <div class="support-step-title">1. Disiapkan petugas</div>
                        <p class="support-step-text">Biasanya 1–3 hari kerja setelah ditukar.</p>
                    </div>
                </li>
                <li class="support-step">
                    <span class="support-step-icon"><i class="ph-bold ph-storefront"></i></span>
                    <div>
                        <div class="support-step-title">2. Siap diambil</div>
                        <p class="support-step-text">Datang ke kantor kecamatan pilihan Anda dalam {{ \App\Models\RewardClaim::PICKUP_DAYS }} hari.</p>
                    </div>
                </li>
                <li class="support-step">
                    <span class="support-step-icon"><i class="ph-bold ph-qr-code"></i></span>
                    <div>
                        <div class="support-step-title">3. Tunjukkan kode klaim</div>
                        <p class="support-step-text">Petugas mencocokkan kode, lalu hadiah diserahkan.</p>
                    </div>
                </li>
            </ol>

            @if ($claims->isEmpty())
                <div class="empty-state">
                    <span class="icon-circle mb-3"><i class="ph ph-gift"></i></span>
                    <h2 class="dash-title mb-1">Belum ada hadiah yang ditukar</h2>
                    <p class="text-secondary mb-3">Kumpulkan poin dari laporan yang tuntas, lalu pilih hadiah yang Anda suka. Statusnya bisa dipantau di sini.</p>
                    <a href="{{ route('warga.poin') }}" class="btn btn-outline-primary px-4">Lihat hadiah</a>
                </div>
            @else
                <div class="row g-3">
                    @foreach ($claims as $claim)
                        @php
                            $meta = $claim->statusMeta();
                            $reward = \App\Models\PointTransaction::REWARDS[$claim->reward_id] ?? null;
                            $stages = $claim->isPickup()
                                ? ['disiapkan' => 'Disiapkan', 'siap_diambil' => 'Siap diambil', 'selesai' => 'Diambil']
                                : ['disiapkan' => 'Disiapkan', 'selesai' => 'Terkirim'];
                            $stageIndex = array_search($claim->status, array_keys($stages), true);
                        @endphp
                        <div class="col-lg-6">
                            <article class="claim-card {{ $claim->isOpen() ? '' : 'is-closed' }}" id="klaim-{{ $claim->code }}">
                                <div class="d-flex align-items-start gap-3">
                                    <span class="claim-icon"><i class="ph {{ $reward['icon'] ?? 'ph-gift' }}"></i></span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <h2 class="report-row-title mb-0">{{ $claim->reward_name }}</h2>
                                            <span class="badge-status {{ $meta['class'] }}"><i class="ph-bold {{ $meta['icon'] }}"></i>{{ $meta['label'] }}</span>
                                        </div>
                                        <div class="text-caption text-secondary">Ditukar {{ $claim->created_at->locale('id')->translatedFormat('j M Y') }} · {{ $claim->cost }} poin</div>
                                    </div>
                                </div>

                                @if ($claim->status !== 'dibatalkan')
                                    <ol class="claim-track" aria-label="Tahap klaim">
                                        @foreach ($stages as $key => $label)
                                            <li class="{{ $loop->index < $stageIndex ? 'is-done' : '' }} {{ $loop->index === $stageIndex ? ($claim->status === 'selesai' ? 'is-done' : 'is-current') : '' }}">{{ $label }}</li>
                                        @endforeach
                                    </ol>
                                @endif

                                @if ($claim->isOpen())
                                    <div class="claim-code">
                                        <div>
                                            <div class="text-caption text-secondary">Kode klaim</div>
                                            <strong data-claim-code>{{ $claim->code }}</strong>
                                        </div>
                                        <button type="button" class="btn btn-outline-primary btn-sm" data-copy-code="{{ $claim->code }}"><i class="ph ph-copy"></i>Salin</button>
                                    </div>
                                @endif

                                <div class="claim-info">
                                    @if ($claim->status === 'dibatalkan')
                                        <i class="ph-bold ph-arrow-counter-clockwise"></i>
                                        <span>{{ $claim->cancel_reason }}. {{ $claim->cost }} poin sudah dikembalikan ke saldo Anda.</span>
                                    @elseif ($claim->isPickup())
                                        <i class="ph-bold ph-map-pin"></i>
                                        <span>
                                            @if ($claim->status === 'disiapkan')
                                                Akan diambil di <strong>Kantor Kecamatan {{ $claim->pickup_district }}</strong>. Tunggu sampai status berubah menjadi Siap diambil.
                                            @elseif ($claim->status === 'siap_diambil')
                                                Ambil di <strong>Kantor Kecamatan {{ $claim->pickup_district }}</strong> pada hari kerja sebelum <strong>{{ $claim->expires_at->locale('id')->translatedFormat('j F Y') }}</strong>. Tunjukkan kode klaim kepada petugas.
                                            @else
                                                Diambil di Kantor Kecamatan {{ $claim->pickup_district }} pada {{ $claim->completed_at?->locale('id')->translatedFormat('j M Y') }}.
                                            @endif
                                        </span>
                                    @else
                                        <i class="ph-bold ph-device-mobile"></i>
                                        <span>
                                            @if ($claim->status === 'selesai')
                                                Pulsa terkirim ke {{ $claim->maskedPhone() }} pada {{ $claim->completed_at?->locale('id')->translatedFormat('j M Y') }}.
                                            @else
                                                Pulsa akan dikirim ke <strong>{{ $claim->maskedPhone() }}</strong>. Anda tidak perlu datang ke kantor.
                                            @endif
                                        </span>
                                    @endif
                                </div>

                                @if ($claim->canBeCancelledByOwner())
                                    <form method="POST" action="{{ route('warga.poin.claim.cancel', $claim) }}" class="mt-2" onsubmit="return confirm('Batalkan penukaran {{ $claim->reward_name }}? Poin akan dikembalikan.');">
                                        @csrf
                                        <button type="submit" class="btn btn-link btn-sm px-0 fw-semibold" style="color: var(--tn-danger);"><i class="ph ph-x-circle"></i>Batalkan penukaran</button>
                                    </form>
                                @endif
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
        @elseif ($tab === 'riwayat')
            {{-- ===== Riwayat poin ===== --}}
            <div class="dash-card">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach (['semua' => 'Semua', 'in' => 'Poin masuk', 'out' => 'Poin keluar'] as $key => $label)
                        <a href="{{ route('warga.poin', array_filter(['tab' => 'riwayat', 'jenis' => $key === 'semua' ? null : $key])) }}" class="status-tab status-tab-sm {{ $historyFilter === $key ? 'is-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
                <ul class="list-unstyled mb-0 row-list">
                    @foreach ($shownHistory as $item)
                        <li class="d-flex align-items-center gap-3 py-3">
                            <span class="history-icon {{ $item['type'] === 'in' ? 'is-in' : 'is-out' }}"><i class="ph-bold {{ $item['type'] === 'in' ? 'ph-arrow-down-left' : 'ph-gift' }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold" style="color: var(--tn-ink);">{{ $item['title'] }}</div>
                                <div class="small text-secondary">{{ $item['ref'] }} · {{ $item['date'] }}</div>
                            </div>
                            <span class="history-amount {{ $item['type'] === 'in' ? 'is-in' : 'is-out' }}">{{ $item['type'] === 'in' ? '+' : '−' }}{{ $item['amount'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @else
            {{-- ===== Peringkat ===== --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="seg-toggle" style="min-width: 18rem;" role="group" aria-label="Periode peringkat">
                    @foreach ($periods as $key => $label)
                        <a href="{{ route('warga.poin', array_filter(['tab' => 'peringkat', 'periode' => $key, 'kecamatan' => $district ?: null])) }}" class="seg-link {{ $period === $key ? 'is-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
                <form method="GET" action="{{ route('warga.poin') }}" class="d-flex gap-2">
                    <input type="hidden" name="tab" value="peringkat">
                    <input type="hidden" name="periode" value="{{ $period }}">
                    <label for="kecamatan" class="visually-hidden">Kecamatan</label>
                    <select id="kecamatan" name="kecamatan" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua kecamatan</option>
                        @foreach ($districts as $d)
                            <option value="{{ $d }}" @selected($district === $d)>{{ $d }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="row g-3">
                <div class="col-lg-7">
                    @if (count($ranked) > 0)
                        <x-leaderboard :reporters="array_slice($ranked, 0, 10)" :highlight="$user->username ?? $user->name" />
                    @else
                        <div class="empty-state">
                            <span class="icon-circle mb-2"><i class="ph ph-trophy"></i></span>
                            <div class="fw-semibold">Belum ada pelapor di kecamatan ini</div>
                            <div class="small text-secondary">Jadilah yang pertama.</div>
                        </div>
                    @endif
                </div>
                <div class="col-lg-5">
                    <div class="leader-panel">
                        <h2 class="dash-title text-white"><i class="ph-bold ph-user text-accent"></i> Posisi Anda</h2>
                        @if ($myIndex !== false)
                            <div class="leader-me">
                                <span class="leader-me-rank">#{{ $myIndex + 1 }}</span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $user->username ?? $user->name }}</div>
                                    <div class="small text-mint">Dari {{ count($ranked) }} pelapor · {{ $periods[$period] }}</div>
                                </div>
                                <span class="small text-accent fw-semibold text-nowrap">{{ $ranked[$myIndex]['done'] }} tuntas</span>
                            </div>
                            @if ($myIndex === 0)
                                <p class="small text-mint mb-0">Anda berada di peringkat pertama. Pertahankan posisi Anda.</p>
                            @endif
                        @else
                            <p class="small text-mint mb-0">Belum ada laporan Anda yang tuntas di {{ $district }}.</p>
                        @endif
                        <p class="text-caption text-mint mb-0 mt-auto">Diurutkan berdasarkan laporan tuntas. Hanya username dan gelar yang ditampilkan.</p>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Tukar hadiah dalam 3 langkah: pilih cara terima -> konfirmasi -> berhasil --}}
    <div class="modal fade" id="redeemModal" tabindex="-1" aria-labelledby="redeemTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-5 border-0 p-2">
                <div class="modal-body">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                        <ol class="redeem-steps" aria-label="Langkah penukaran">
                            <li data-step-dot="1"><span>1</span>Pilih</li>
                            <li data-step-dot="2"><span>2</span>Konfirmasi</li>
                            <li data-step-dot="3"><span>3</span>Selesai</li>
                        </ol>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    {{-- Langkah 1: detail hadiah + cara terima --}}
                    <div data-redeem-step="1">
                        <div class="redeem-item mb-3">
                            <span class="claim-icon"><i class="ph" id="redeemIcon"></i></span>
                            <div class="min-w-0">
                                <h2 class="dash-title mb-0" id="redeemTitle">Hadiah</h2>
                                <div class="small text-secondary" id="redeemDesc"></div>
                                <span class="reward-cost mt-1"><i class="ph-fill ph-coins"></i><span id="redeemCostLabel"></span></span>
                            </div>
                        </div>

                        {{-- Barang: pilih kantor kecamatan tempat mengambil --}}
                        <div class="mb-3" id="pickupField">
                            <label for="pickup_district" class="form-label small fw-semibold">Ambil di kantor kecamatan</label>
                            <select id="pickup_district" class="form-select">
                                <option value="">Pilih kecamatan</option>
                                @foreach ($districts as $name)
                                    <option value="{{ $name }}" @selected($lastDistrict === $name)>Kantor Kecamatan {{ $name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Hadiah diambil di kantor ini setelah statusnya Siap diambil.</div>
                        </div>

                        {{-- Pulsa: nomor HP tujuan --}}
                        <div class="mb-3 d-none" id="phoneField">
                            <label for="phone" class="form-label small fw-semibold">Nomor HP tujuan pulsa</label>
                            <input type="tel" id="phone" class="form-control" inputmode="numeric" placeholder="08xxxxxxxxxx" maxlength="13" autocomplete="tel">
                            <div class="form-text">Pastikan nomornya benar. Pulsa yang sudah dikirim tidak bisa dipindahkan.</div>
                        </div>

                        <div class="small fw-semibold mb-3 d-none" style="color: var(--tn-danger);" data-redeem-error role="alert"></div>
                        <button type="button" class="btn btn-primary w-100" id="redeemNext">Lanjut<i class="ph-bold ph-arrow-right"></i></button>
                    </div>

                    {{-- Langkah 2: ringkasan sebelum poin dipotong --}}
                    <div class="d-none" data-redeem-step="2">
                        <h2 class="dash-title mb-1">Periksa sebelum menukar</h2>
                        <p class="small text-secondary mb-3">Poin dipotong setelah Anda menekan Tukar sekarang.</p>
                        <dl class="redeem-summary mb-3">
                            <div><dt>Hadiah</dt><dd id="sumName"></dd></div>
                            <div><dt id="sumPlaceLabel">Tempat ambil</dt><dd id="sumPlace"></dd></div>
                            <div><dt>Saldo sekarang</dt><dd><span id="sumBefore"></span> poin</dd></div>
                            <div><dt>Dipakai</dt><dd class="is-out">−<span id="sumCost"></span> poin</dd></div>
                            <div class="is-total"><dt>Sisa saldo</dt><dd><span id="sumAfter"></span> poin</dd></div>
                        </dl>
                        <div class="small fw-semibold mb-3 d-none" style="color: var(--tn-danger);" data-redeem-error role="alert"></div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary" id="redeemBack"><i class="ph-bold ph-arrow-left"></i>Ubah</button>
                            <button type="button" class="btn btn-primary flex-grow-1" id="confirmRedeem"><i class="ph-bold ph-gift"></i>Tukar sekarang</button>
                        </div>
                    </div>

                    {{-- Langkah 3: berhasil --}}
                    <div class="text-center d-none" data-redeem-step="3">
                        <span class="redeem-success-icon mx-auto mb-3"><i class="ph-fill ph-check-circle"></i></span>
                        <h2 class="dash-title mb-1">Hadiah berhasil ditukar</h2>
                        <p class="small text-secondary mb-3">Simpan kode ini. Kode juga ada di tab Hadiah saya.</p>
                        <div class="claim-code mb-3 text-start">
                            <div>
                                <div class="text-caption text-secondary">Kode klaim</div>
                                <strong id="claimCode"></strong>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="copyNewCode"><i class="ph ph-copy"></i>Salin</button>
                        </div>
                        <ol class="claim-howto text-start mb-3" id="howtoPickup">
                            <li>Petugas menyiapkan hadiah, biasanya 1–3 hari kerja.</li>
                            <li>Pantau status di tab <strong>Hadiah saya</strong>. Tunggu sampai <strong>Siap diambil</strong>.</li>
                            <li>Datang ke <strong id="claimPlace"></strong> dan tunjukkan kode klaim kepada petugas.</li>
                        </ol>
                        <ol class="claim-howto text-start mb-3 d-none" id="howtoPulsa">
                            <li>Petugas mengirim pulsa ke <strong id="claimPhone"></strong>.</li>
                            <li>Status berubah menjadi <strong>Terkirim</strong> di tab <strong>Hadiah saya</strong>. Anda tidak perlu datang ke kantor.</li>
                        </ol>
                        <div class="d-flex flex-column gap-2">
                            <a href="{{ route('warga.poin', ['tab' => 'klaim']) }}" class="btn btn-primary"><i class="ph-bold ph-gift"></i>Lihat hadiah saya</a>
                            <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            // Penukaran disimpan lewat POST /poin/tukar; saldo di halaman mengikuti jawaban server.
            let balance = @json($points);
            const modalEl = document.getElementById('redeemModal');
            const modal = new bootstrap.Modal(modalEl);
            const pickupSelect = document.getElementById('pickup_district');
            const phoneInput = document.getElementById('phone');
            let current = null;

            function goTo(step) {
                modalEl.querySelectorAll('[data-redeem-step]').forEach(function (panel) {
                    panel.classList.toggle('d-none', panel.dataset.redeemStep !== String(step));
                });
                modalEl.querySelectorAll('[data-step-dot]').forEach(function (dot) {
                    const n = parseInt(dot.dataset.stepDot, 10);
                    dot.classList.toggle('is-done', n < step);
                    dot.classList.toggle('is-current', n === step);
                });
                showError('');
            }

            function showError(message) {
                modalEl.querySelectorAll('[data-redeem-error]').forEach(function (box) {
                    box.textContent = message;
                    box.classList.toggle('d-none', !message);
                });
            }

            function cleanPhone() {
                return phoneInput.value.replace(/\D/g, '');
            }

            document.querySelectorAll('[data-redeem]').forEach(function (button) {
                button.addEventListener('click', function () {
                    current = {
                        button: button,
                        name: button.dataset.name,
                        desc: button.dataset.desc,
                        icon: button.dataset.icon,
                        cost: parseInt(button.dataset.cost, 10),
                        method: button.dataset.method,
                    };
                    document.getElementById('redeemTitle').textContent = current.name;
                    document.getElementById('redeemDesc').textContent = current.desc;
                    document.getElementById('redeemIcon').className = 'ph ' + current.icon;
                    document.getElementById('redeemCostLabel').textContent = current.cost + ' poin';
                    document.getElementById('pickupField').classList.toggle('d-none', current.method !== 'ambil');
                    document.getElementById('phoneField').classList.toggle('d-none', current.method !== 'pulsa');
                    goTo(1);
                    modal.show();
                });
            });

            // Langkah 1 -> 2: periksa isian dulu
            document.getElementById('redeemNext').addEventListener('click', function () {
                const isPickup = current.method === 'ambil';
                const problem = isPickup
                    ? (pickupSelect.value ? '' : 'Pilih kantor kecamatan tempat Anda mengambil hadiah.')
                    : (/^08\d{8,11}$/.test(cleanPhone()) ? '' : 'Nomor HP harus diawali 08 dan berisi 10–13 angka.');
                if (problem) {
                    showError(problem);
                    return;
                }
                document.getElementById('sumName').textContent = current.name;
                document.getElementById('sumPlaceLabel').textContent = isPickup ? 'Tempat ambil' : 'Dikirim ke';
                document.getElementById('sumPlace').textContent = isPickup ? 'Kantor Kecamatan ' + pickupSelect.value : cleanPhone();
                document.getElementById('sumBefore').textContent = balance.toLocaleString('id-ID');
                document.getElementById('sumCost').textContent = current.cost.toLocaleString('id-ID');
                document.getElementById('sumAfter').textContent = (balance - current.cost).toLocaleString('id-ID');
                goTo(2);
            });

            document.getElementById('redeemBack').addEventListener('click', function () { goTo(1); });

            // Langkah 2 -> 3: kirim ke server
            document.getElementById('confirmRedeem').addEventListener('click', function () {
                if (!current || current.cost > balance) {
                    return;
                }
                const confirmButton = this;
                confirmButton.disabled = true;
                const data = new FormData();
                data.append('reward', current.button.dataset.redeem);
                if (current.method === 'ambil') { data.append('pickup_district', pickupSelect.value); } else { data.append('phone', cleanPhone()); }

                fetch(@json(route('warga.poin.redeem')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                    body: data,
                })
                    .then(function (response) { return response.json(); })
                    .then(function (result) {
                        confirmButton.disabled = false;
                        if (!result.ok) {
                            const firstError = result.errors ? Object.values(result.errors)[0][0] : null;
                            showError(firstError || result.message || 'Penukaran gagal, silakan coba lagi.');
                            return;
                        }
                        balance = result.balance;
                        afterRedeem(result);
                    })
                    .catch(function () {
                        confirmButton.disabled = false;
                        showError('Penukaran gagal, silakan coba lagi.');
                    });
            });

            function afterRedeem(result) {
                document.getElementById('balance').textContent = balance.toLocaleString('id-ID');
                document.getElementById('claimCode').textContent = result.code;
                document.getElementById('howtoPickup').classList.toggle('d-none', result.method !== 'ambil');
                document.getElementById('howtoPulsa').classList.toggle('d-none', result.method !== 'pulsa');
                document.getElementById('claimPlace').textContent = result.place;
                document.getElementById('claimPhone').textContent = result.place;
                goTo(3);
                if (window.TuntasFx) { window.TuntasFx.burst(document.querySelector('.redeem-success-icon')); }

                // Perbarui tombol lain sesuai saldo baru
                document.querySelectorAll('[data-redeem]').forEach(function (button) {
                    const cost = parseInt(button.dataset.cost, 10);
                    if (cost > balance) {
                        button.className = 'btn btn-outline-primary btn-sm w-100';
                        button.disabled = true;
                        button.textContent = 'Kurang ' + (cost - balance) + ' poin';
                    }
                });
            }

            // Salin kode klaim (modal dan tab Hadiah saya)
            function copyCode(button, code) {
                if (navigator.clipboard) { navigator.clipboard.writeText(code); }
                button.innerHTML = '<i class="ph-bold ph-check"></i>Tersalin';
                window.setTimeout(function () { button.innerHTML = '<i class="ph ph-copy"></i>Salin'; }, 1800);
            }
            document.getElementById('copyNewCode').addEventListener('click', function () {
                copyCode(this, document.getElementById('claimCode').textContent);
            });
            document.querySelectorAll('[data-copy-code]').forEach(function (button) {
                button.addEventListener('click', function () { copyCode(button, button.dataset.copyCode); });
            });
        })();
    </script>
@endpush

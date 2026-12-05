{{-- Klaim hadiah warga: siapkan barang, kirim pulsa, serahkan hadiah dengan mencocokkan kode. Data dari PetugasRewardController::index. --}}
@extends('layouts.petugas', ['title' => 'Hadiah - Tuntas'])

@section('content')
    <div class="app-content">
        <header class="page-head mb-3 mb-lg-4">
            <h1 class="page-title mb-1">Klaim hadiah</h1>
            <p class="text-secondary mb-0">Siapkan hadiah yang ditukar warga, lalu serahkan setelah kode klaimnya cocok.</p>
        </header>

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

        <div class="row g-3 g-lg-4 align-items-start">
            {{-- ===== Cek kode yang ditunjukkan warga ===== --}}
            <div class="col-lg-5 order-lg-2">
                <section class="claim-check mb-3">
                    <h2 class="dash-title text-white mb-1"><i class="ph-bold ph-qr-code text-accent"></i> Warga datang mengambil?</h2>
                    <p class="small text-mint mb-3">Ketik kode klaim dari layar HP warga.</p>
                    <form method="GET" action="{{ route('petugas.hadiah') }}" class="d-flex gap-2">
                        <label for="kode" class="visually-hidden">Kode klaim</label>
                        <input type="text" id="kode" name="kode" class="form-control" placeholder="TNH-XXXXXX" value="{{ $searched }}" autocomplete="off" required>
                        <button type="submit" class="btn btn-accent px-3">Cek</button>
                    </form>
                </section>

                @if ($searched !== '')
                    @if (! $found)
                        <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 status-ditolak fw-semibold" role="alert">
                            <i class="ph-bold ph-warning"></i>Kode {{ strtoupper($searched) }} tidak ditemukan. Periksa lagi hurufnya.
                        </div>
                    @else
                        @php $meta = $found->statusMeta(); @endphp
                        <section class="claim-card mb-3">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span class="fw-bold" style="color: var(--tn-primary); letter-spacing: .04em;">{{ $found->code }}</span>
                                <span class="badge-status {{ $meta['class'] }}"><i class="ph-bold {{ $meta['icon'] }}"></i>{{ $meta['label'] }}</span>
                            </div>
                            <dl class="detail-list mb-0">
                                <dt>Hadiah</dt>
                                <dd>{{ $found->reward_name }}</dd>
                                <dt>Warga</dt>
                                <dd>{{ $found->user->username }}</dd>
                                <dt>{{ $found->isPickup() ? 'Tempat ambil' : 'Nomor HP' }}</dt>
                                <dd class="mb-0">{{ $found->isPickup() ? 'Kantor Kecamatan '.$found->pickup_district : $found->phone }}</dd>
                            </dl>

                            @if ($found->status === 'siap_diambil')
                                <form method="POST" action="{{ route('petugas.hadiah.update', $found) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="serahkan">
                                    <input type="hidden" name="code" value="{{ $searched }}">
                                    <button type="submit" class="btn btn-primary w-100"><i class="ph-bold ph-hand-heart"></i>Serahkan hadiah</button>
                                </form>
                            @elseif ($found->status === 'disiapkan')
                                <p class="small text-secondary mb-0"><i class="ph ph-info"></i> Hadiah belum ditandai siap. Siapkan dulu dari daftar <strong>Perlu disiapkan</strong>.</p>
                            @elseif ($found->status === 'selesai')
                                <p class="small text-secondary mb-0"><i class="ph ph-info"></i> Sudah selesai pada {{ $found->completed_at?->locale('id')->translatedFormat('j M Y, H.i') }}. Jangan serahkan lagi.</p>
                            @else
                                <p class="small text-secondary mb-0"><i class="ph ph-info"></i> Klaim ini dibatalkan ({{ $found->cancel_reason }}).</p>
                            @endif
                        </section>
                    @endif
                @endif
            </div>

            {{-- ===== Daftar kerja ===== --}}
            <div class="col-lg-7 order-lg-1">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <nav class="status-tabs" aria-label="Saring berdasarkan status">
                        @foreach ($tabs as $key => $label)
                            <a href="{{ route('petugas.hadiah', array_filter(['status' => $key, 'kecamatan' => $district])) }}"
                               class="status-tab status-tab-sm {{ $tab === $key ? 'is-active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                                {{ $label }}<span class="tab-count">{{ $counts[$key] ?? 0 }}</span>
                            </a>
                        @endforeach
                    </nav>
                    <form method="GET" action="{{ route('petugas.hadiah') }}">
                        <input type="hidden" name="status" value="{{ $tab }}">
                        <label for="kecamatan" class="visually-hidden">Kecamatan</label>
                        <select id="kecamatan" name="kecamatan" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua kecamatan</option>
                            @foreach ($districts as $name)
                                <option value="{{ $name }}" @selected($district === $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                @if ($claims->isEmpty())
                    <div class="empty-state">
                        <span class="icon-circle mb-3"><i class="ph ph-gift"></i></span>
                        <h2 class="dash-title mb-1">Tidak ada klaim di sini</h2>
                        <p class="text-secondary mb-0">Klaim baru muncul di sini begitu ada warga yang menukar poinnya.</p>
                    </div>
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($claims as $claim)
                            <article class="claim-card">
                                <div class="d-flex align-items-start gap-3">
                                    <span class="claim-icon"><i class="ph {{ \App\Models\PointTransaction::REWARDS[$claim->reward_id]['icon'] ?? 'ph-gift' }}"></i></span>
                                    <div class="flex-grow-1 min-w-0">
                                        <h2 class="report-row-title mb-0">{{ $claim->reward_name }}</h2>
                                        <div class="small text-secondary text-truncate">
                                            {{ $claim->user->username }} ·
                                            @if ($claim->isPickup())
                                                <i class="ph ph-storefront"></i> Kec. {{ $claim->pickup_district }}
                                            @else
                                                <i class="ph ph-device-mobile"></i> {{ $claim->phone }}
                                            @endif
                                        </div>
                                        <div class="text-caption text-secondary">
                                            @if ($claim->status === 'siap_diambil')
                                                Batas ambil {{ $claim->expires_at->locale('id')->translatedFormat('j M Y') }}
                                            @elseif ($claim->status === 'selesai')
                                                Selesai {{ $claim->completed_at?->locale('id')->translatedFormat('j M Y') }}
                                            @else
                                                Ditukar {{ $claim->created_at->locale('id')->diffForHumans() }}
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if ($claim->status === 'disiapkan')
                                    <div class="d-flex gap-2">
                                        <form method="POST" action="{{ route('petugas.hadiah.update', $claim) }}" class="flex-grow-1">
                                            @csrf
                                            @if ($claim->isPickup())
                                                <input type="hidden" name="action" value="siap">
                                                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="ph-bold ph-package"></i>Tandai siap diambil</button>
                                            @else
                                                <input type="hidden" name="action" value="kirim">
                                                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="ph-bold ph-paper-plane-tilt"></i>Tandai pulsa terkirim</button>
                                            @endif
                                        </form>
                                        <form method="POST" action="{{ route('petugas.hadiah.update', $claim) }}" onsubmit="return confirm('Batalkan klaim {{ $claim->code }}? Poin warga dikembalikan.');">
                                            @csrf
                                            <input type="hidden" name="action" value="batal">
                                            <button type="submit" class="btn btn-outline-primary btn-sm">Batalkan</button>
                                        </form>
                                    </div>
                                @elseif ($claim->status === 'siap_diambil')
                                    <p class="text-caption text-secondary mb-0"><i class="ph ph-info"></i> Serahkan lewat kotak <strong>Warga datang mengambil?</strong> setelah warga menunjukkan kodenya.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

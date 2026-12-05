@extends('layouts.warga', ['title' => 'Poin & Hadiah - Tuntas'])

@php
    $user = auth()->user();
    $points = $user->points ?? 0;
    $lifetime = $user->lifetime_points ?? 0;
    $nextTier = $user->nextTier();
    $progress = $nextTier ? min(100, round($lifetime / $nextTier['points'] * 100)) : 100;

    $tabs = ['hadiah' => 'Tukar hadiah', 'riwayat' => 'Riwayat', 'peringkat' => 'Peringkat'];
    $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'hadiah';

    // ===== Data contoh. Nanti dari tabel rewards, point_transactions, dan hitungan laporan tuntas. =====
    $rewards = [
        ['id' => 1, 'name' => 'Sedotan bambu', 'desc' => 'Satu set isi 4 dengan sikat pembersih', 'cost' => 40, 'stock' => 25, 'icon' => 'ph-leaf'],
        ['id' => 2, 'name' => 'Bibit tanaman', 'desc' => 'Bibit pohon buah untuk ditanam di rumah', 'cost' => 50, 'stock' => 40, 'icon' => 'ph-plant'],
        ['id' => 3, 'name' => 'Tas belanja kain', 'desc' => 'Tas lipat untuk belanja tanpa plastik', 'cost' => 80, 'stock' => 18, 'icon' => 'ph-tote'],
        ['id' => 4, 'name' => 'Pulsa Rp10.000', 'desc' => 'Untuk semua operator, dikirim ke nomormu', 'cost' => 100, 'stock' => 30, 'icon' => 'ph-device-mobile'],
        ['id' => 5, 'name' => 'Botol minum lipat', 'desc' => 'Silikon tahan panas, 500 ml', 'cost' => 120, 'stock' => 0, 'icon' => 'ph-drop'],
        ['id' => 6, 'name' => 'Tumbler stainless', 'desc' => 'Menjaga minuman tetap dingin sampai 12 jam', 'cost' => 150, 'stock' => 12, 'icon' => 'ph-coffee'],
        ['id' => 7, 'name' => 'Voucher makan UMKM', 'desc' => 'Senilai Rp25.000 di warung mitra Tuntas', 'cost' => 200, 'stock' => 10, 'icon' => 'ph-bowl-food'],
        ['id' => 8, 'name' => 'Kaos Tuntas', 'desc' => 'Kaos katun dengan logo Tuntas', 'cost' => 250, 'stock' => 8, 'icon' => 'ph-t-shirt'],
    ];

    $history = [
        ['type' => 'in', 'amount' => 5, 'title' => 'Laporan tuntas ditangani', 'ref' => 'TN-20261128-0042', 'date' => '29 Nov 2026'],
        ['type' => 'in', 'amount' => 10, 'title' => 'Laporan diverifikasi petugas', 'ref' => 'TN-20261128-0042', 'date' => '28 Nov 2026'],
        ['type' => 'in', 'amount' => 1, 'title' => 'Laporan yang kamu dukung diverifikasi', 'ref' => 'TN-20261127-0016', 'date' => '27 Nov 2026'],
        ['type' => 'out', 'amount' => 40, 'title' => 'Tukar hadiah: Sedotan bambu', 'ref' => 'Kode klaim TNH-7Q4K', 'date' => '26 Nov 2026'],
        ['type' => 'in', 'amount' => 10, 'title' => 'Laporan diverifikasi petugas', 'ref' => 'TN-20261125-0031', 'date' => '25 Nov 2026'],
        ['type' => 'in', 'amount' => 5, 'title' => 'Laporan tuntas ditangani', 'ref' => 'TN-20261120-0009', 'date' => '21 Nov 2026'],
    ];
    $historyFilter = in_array(request('jenis'), ['in', 'out'], true) ? request('jenis') : 'semua';
    $shownHistory = $historyFilter === 'semua' ? $history : array_values(array_filter($history, fn (array $h): bool => $h['type'] === $historyFilter));

    // Peringkat: berdasarkan jumlah laporan tuntas pada periode itu (PRD bagian 5)
    $periods = ['bulan' => 'Bulan ini', 'tahun' => 'Tahun ini', 'semua' => 'Sepanjang masa'];
    $period = array_key_exists(request('periode'), $periods) ? request('periode') : 'bulan';
    $districts = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];
    $district = in_array(request('kecamatan'), $districts, true) ? request('kecamatan') : '';

    $leaders = config('demo.leaderboard');
    if (! in_array($user->username ?? $user->name, array_column($leaders, 'username'), true)) {
        $leaders[] = ['username' => $user->username ?? $user->name, 'title' => $user->tierTitle(), 'district' => 'Semarang Tengah', 'points' => $lifetime, 'done' => config('demo.new_resident_done')];
    }
    $myAllTime = collect($leaders)->firstWhere('username', $user->username ?? $user->name)['done']['semua'] ?? 0;
    $ranked = array_values(array_filter($leaders, fn (array $l): bool => $district === '' || $l['district'] === $district));
    usort($ranked, fn (array $a, array $b): int => $b['done'][$period] <=> $a['done'][$period]);
    $ranked = array_map(fn (array $l): array => ['username' => $l['username'], 'title' => $l['title'], 'done' => $l['done'][$period]], $ranked);
    $myIndex = array_search($user->username ?? $user->name, array_column($ranked, 'username'), true);
@endphp

@section('content')
    <div class="app-content">
        <header class="page-head mb-3 mb-lg-4">
            <h1 class="page-title mb-1">Poin &amp; Hadiah</h1>
            <p class="text-secondary mb-0">Laporan yang tepat dihargai poin. Tukar poinmu dengan hadiah ramah lingkungan.</p>
        </header>

        {{-- Saldo + cara dapat poin --}}
        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-lg-5">
                <div class="points-panel h-100 d-flex flex-column gap-3">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="small text-mint mb-1">Saldo poin</div>
                            <div class="display-num text-accent" style="font-size: 2.75rem; line-height: 1;" id="balance">{{ number_format($points, 0, ',', '.') }}</div>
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
                            <div class="small text-mint">Kamu sudah di gelar tertinggi.</div>
                        @endif
                        <div class="text-caption text-mint mt-1">Tukar hadiah tidak menurunkan gelar: gelar dihitung dari total poin terkumpul.</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="dash-card h-100">
                    <h2 class="dash-title mb-3">Cara dapat poin</h2>
                    <ul class="earn-list">
                        <li><span class="earn-amount">+10</span><div><div class="fw-semibold">Laporanmu diverifikasi petugas</div><div class="small text-secondary">Foto jelas dan lokasinya tepat</div></div></li>
                        <li><span class="earn-amount">+5</span><div><div class="fw-semibold">Laporanmu tuntas ditangani</div><div class="small text-secondary">Masuk otomatis setelah petugas mengunggah foto bukti</div></div></li>
                        <li><span class="earn-amount">+1</span><div><div class="fw-semibold">Laporan yang kamu dukung diverifikasi</div><div class="small text-secondary">Maksimal 5 poin per hari</div></div></li>
                        <li class="is-zero"><span class="earn-amount">0</span><div><div class="fw-semibold">Laporan ditolak</div><div class="small text-secondary">Yang dihargai ketepatan, bukan banyaknya laporan</div></div></li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Tab --}}
        <nav class="status-tabs mb-3 mb-lg-4" aria-label="Bagian halaman poin">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('warga.poin', ['tab' => $key]) }}" class="status-tab {{ $tab === $key ? 'is-active' : '' }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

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
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="reward-cost"><i class="ph-fill ph-coins"></i>{{ $reward['cost'] }}</span>
                                    <span class="text-caption text-secondary">Stok {{ $reward['stock'] }}</span>
                                </div>
                                @if ($soldOut)
                                    <button type="button" class="btn btn-outline-primary btn-sm w-100" disabled>Stok habis</button>
                                @elseif ($short > 0)
                                    <button type="button" class="btn btn-outline-primary btn-sm w-100" disabled>Kurang {{ $short }} poin</button>
                                @else
                                    <button type="button" class="btn btn-primary btn-sm w-100" data-redeem="{{ $reward['id'] }}" data-name="{{ $reward['name'] }}" data-cost="{{ $reward['cost'] }}">Tukar</button>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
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
                            <div class="small text-secondary">Jadilah yang pertama melapor di sini.</div>
                        </div>
                    @endif
                </div>
                <div class="col-lg-5">
                    <div class="leader-panel">
                        <h2 class="dash-title text-white"><i class="ph-bold ph-user text-accent"></i> Posisimu</h2>
                        @if ($myIndex !== false)
                            <div class="leader-me">
                                <span class="leader-me-rank">#{{ $myIndex + 1 }}</span>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">{{ $user->username ?? $user->name }}</div>
                                    <div class="small text-accent">{{ $ranked[$myIndex]['done'] }} laporan tuntas · {{ $periods[$period] }}</div>
                                </div>
                            </div>
                            @if ($myIndex > 0)
                                <p class="small text-mint mb-0">{{ $ranked[$myIndex - 1]['done'] - $ranked[$myIndex]['done'] + 1 }} laporan tuntas lagi untuk menyusul {{ $ranked[$myIndex - 1]['username'] }}.</p>
                            @else
                                <p class="small text-mint mb-0">Kamu di puncak. Pertahankan!</p>
                            @endif
                        @else
                            <p class="small text-mint mb-0">Kamu belum punya laporan tuntas di {{ $district }}.</p>
                        @endif
                        <p class="text-caption text-mint mb-0 mt-auto">Peringkat dihitung dari jumlah laporan yang tuntas. Yang tampil hanya username dan gelar, bukan nama asli.</p>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Konfirmasi tukar hadiah --}}
    <div class="modal fade" id="redeemModal" tabindex="-1" aria-labelledby="redeemTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-5 border-0 p-2">
                <div class="modal-body" id="redeemConfirm">
                    <span class="icon-circle mb-3"><i class="ph ph-gift"></i></span>
                    <h2 class="dash-title mb-1" id="redeemTitle">Tukar hadiah ini?</h2>
                    <p class="small text-secondary mb-3"><strong id="redeemName" style="color: var(--tn-ink);"></strong> seharga <strong id="redeemCost" style="color: var(--tn-ink);"></strong> poin. Saldomu jadi <strong id="redeemAfter" style="color: var(--tn-primary);"></strong> poin.</p>
                    <div class="d-flex flex-column gap-2">
                        <button type="button" class="btn btn-primary" id="confirmRedeem"><i class="ph-bold ph-gift"></i>Ya, tukar sekarang</button>
                        <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
                    </div>
                </div>
                <div class="modal-body text-center d-none" id="redeemDone">
                    <span class="success-icon mx-auto"><i class="ph-bold ph-check"></i></span>
                    <h2 class="dash-title mb-1">Hadiah berhasil ditukar!</h2>
                    <p class="small text-secondary mb-3">Simpan kode klaim ini. Kode juga tersimpan di tab Riwayat.</p>
                    <div class="report-code mb-3">Kode klaim <strong id="claimCode"></strong></div>
                    <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            // SIMULASI: penukaran belum disimpan ke server (tabel reward_claims & point_transactions menyusul).
            let balance = @json($points);
            const modalEl = document.getElementById('redeemModal');
            const modal = new bootstrap.Modal(modalEl);
            let current = null;

            document.querySelectorAll('[data-redeem]').forEach(function (button) {
                button.addEventListener('click', function () {
                    current = { button: button, name: button.dataset.name, cost: parseInt(button.dataset.cost, 10) };
                    document.getElementById('redeemName').textContent = current.name;
                    document.getElementById('redeemCost').textContent = current.cost;
                    document.getElementById('redeemAfter').textContent = balance - current.cost;
                    document.getElementById('redeemConfirm').classList.remove('d-none');
                    document.getElementById('redeemDone').classList.add('d-none');
                    modal.show();
                });
            });

            document.getElementById('confirmRedeem').addEventListener('click', function () {
                if (!current || current.cost > balance) {
                    return;
                }
                balance -= current.cost;
                document.getElementById('balance').textContent = balance.toLocaleString('id-ID');
                const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                let code = 'TNH-';
                for (let i = 0; i < 4; i++) { code += chars[Math.floor(Math.random() * chars.length)]; }
                document.getElementById('claimCode').textContent = code;
                document.getElementById('redeemConfirm').classList.add('d-none');
                document.getElementById('redeemDone').classList.remove('d-none');

                // Perbarui tombol lain sesuai saldo baru
                document.querySelectorAll('[data-redeem]').forEach(function (button) {
                    const cost = parseInt(button.dataset.cost, 10);
                    if (cost > balance) {
                        button.className = 'btn btn-outline-primary btn-sm w-100';
                        button.disabled = true;
                        button.textContent = 'Kurang ' + (cost - balance) + ' poin';
                    }
                });
            });
        })();
    </script>
@endpush

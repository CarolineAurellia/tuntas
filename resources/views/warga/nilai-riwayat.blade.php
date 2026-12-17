{{-- Riwayat penilaian relawan dan hasilnya dibanding keputusan petugas. Data dari VolunteerController::history. --}}
@extends('layouts.warga', ['title' => 'Riwayat penilaian - Tuntas'])

@section('content')
    <div class="app-content" style="max-width: 52rem;">
        <header class="page-head mb-3 mb-lg-4">
            <a href="{{ route('relawan.nilai') }}" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 mb-2"><i class="ph-bold ph-arrow-left"></i>Nilai laporan</a>
            <h1 class="page-title mb-1">Riwayat penilaian</h1>
            <p class="text-secondary mb-0">
                @php $settledCount = $counts['sesuai'] + $counts['tidak_sesuai']; @endphp
                @if ($settledCount > 0)
                    Akurasi {{ number_format($counts['sesuai'] / $settledCount * 100, 0) }}% dari {{ $settledCount }} penilaian yang sudah diputuskan petugas.
                @else
                    Akurasi muncul setelah petugas memutuskan laporan yang Anda nilai.
                @endif
                Penilaian yang masih menunggu petugas belum dihitung.
            </p>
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

        <nav class="status-tabs mb-2" aria-label="Saring berdasarkan hasil">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('relawan.nilai.riwayat', $key === 'semua' ? [] : ['hasil' => $key]) }}" class="status-tab status-tab-sm {{ $tab === $key ? 'is-active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }}<span class="tab-count">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
        <p class="small text-secondary mb-3">
            @switch($tab)
                @case('menunggu')
                    Laporan yang sudah Anda nilai tetapi belum diperiksa petugas. Hasilnya belum diketahui dan belum masuk hitungan akurasi. Selama masih di sini, penilaian bisa Anda batalkan.
                    @break
                @case('sesuai')
                    Penilaian Anda sama dengan keputusan petugas. Setiap penilaian di sini menaikkan akurasi Anda.
                    @break
                @case('tidak_sesuai')
                    Penilaian Anda berbeda dengan keputusan petugas. Bandingkan alasannya supaya penilaian berikutnya lebih tepat.
                    @break
                @default
                    Semua laporan yang pernah Anda nilai, dari yang terbaru.
            @endswitch
        </p>

        @if ($reviews->isEmpty())
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-clipboard-text"></i></span>
                <h2 class="dash-title mb-1">Belum ada penilaian di sini</h2>
                <p class="text-secondary mb-3">Penilaian yang Anda kirim dari halaman Nilai laporan akan tercatat di sini.</p>
                <a href="{{ route('relawan.nilai') }}" class="btn btn-outline-primary px-4">Mulai menilai</a>
            </div>
        @else
            <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                @foreach ($reviews as $review)
                    @php
                        $report = $review->report;
                        $myVerdict = $review->verdict === 'layak' ? 'Layak' : 'Tidak layak · '.($rejectReasons[$review->reason] ?? $review->reason);
                        [$resultClass, $resultIcon, $resultLabel] = match (true) {
                            $review->agreed_by_officer === true => ['status-tuntas', 'ph-check-circle', 'Sesuai keputusan petugas'],
                            $review->agreed_by_officer === false => ['status-ditolak', 'ph-x-circle', 'Tidak sesuai keputusan petugas'],
                            $report === null || $report->trashed() => ['status-menunggu', 'ph-minus-circle', 'Laporan dihapus pelapor, tidak dihitung'],
                            default => ['result-waiting', 'ph-hourglass-medium', 'Menunggu keputusan petugas'],
                        };
                    @endphp
                    <li class="dash-card history-card">
                        <span class="history-thumb" @if ($report && ! $report->trashed() && $report->photoUrl()) style="background-image: url('{{ $report->photoUrl() }}');" @endif>
                            @unless ($report && ! $report->trashed() && $report->photoUrl())
                                <i class="ph ph-image"></i>
                            @endunless
                        </span>
                        <div class="min-w-0 flex-grow-1 d-flex flex-column gap-1">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-caption text-secondary">
                                        <span class="fw-semibold">{{ $report?->code ?? 'Laporan' }}</span> · Dinilai {{ $review->created_at->locale('id')->diffForHumans() }}
                                    </div>
                                    <div class="report-row-title text-truncate">{{ $report?->categoryName() ?? '-' }}</div>
                                </div>
                                <span class="d-inline-flex align-items-center gap-1 rounded-pill px-2 py-1 text-caption fw-semibold text-nowrap {{ $resultClass }}">
                                    <i class="ph-bold {{ $resultIcon }}"></i>{{ $resultLabel }}
                                </span>
                            </div>
                            @if ($report?->landmark)
                                <div class="small text-secondary text-truncate"><i class="ph ph-map-pin"></i> {{ $report->landmark }} · {{ $report->district }}</div>
                            @endif
                            <dl class="history-verdicts small mb-0 mt-1">
                                <dt>Penilaian Anda</dt>
                                <dd>{{ $myVerdict }}</dd>
                                <dt>Keputusan petugas</dt>
                                <dd>
                                    @if ($review->agreed_by_officer !== null)
                                        {{ $report?->status === 'ditolak' ? 'Tidak layak · '.($rejectReasons[$report->reject_reason] ?? 'ditolak') : 'Layak' }}
                                    @elseif ($report === null || $report->trashed())
                                        Tidak ada, laporan sudah dihapus
                                    @else
                                        Belum diputuskan
                                    @endif
                                </dd>
                            </dl>
                            @if ($review->agreed_by_officer === null && $report && ! $report->trashed() && $report->status === 'menunggu')
                                <form method="POST" action="{{ route('relawan.nilai.destroy', $report->code) }}" class="mt-1"
                                      onsubmit="return confirm('Batalkan penilaian {{ $report->code }}? Laporan akan kembali ke daftar Nilai laporan dan bisa Anda nilai ulang.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link btn-sm text-danger fw-semibold p-0 text-decoration-none">
                                        <i class="ph-bold ph-arrow-counter-clockwise"></i> Batalkan penilaian
                                    </button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection

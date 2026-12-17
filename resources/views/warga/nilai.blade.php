{{-- Daftar laporan Menunggu dicek untuk relawan: satu kartu untuk satu laporan (PRD bagian 6).
     Identitas pelapor disembunyikan. Data dari VolunteerController::index. --}}
@extends('layouts.warga', ['title' => 'Nilai laporan - Tuntas'])

@section('content')
    <div class="app-content">
        <header class="page-head d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
            <div>
                <h1 class="page-title mb-1">Nilai laporan</h1>
                <p class="text-secondary mb-0">Bantu petugas menyaring laporan baru. Penilaian Anda bersifat saran, keputusan akhir ada di petugas.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                {{-- Angka ringkas (bukan tautan) + satu tautan ke riwayat, supaya tidak ada tiga tombol ke halaman yang sama --}}
                <span class="chip-white chip-waiting" title="Laporan baru yang belum Anda nilai"><i class="ph-bold ph-hourglass-medium"></i>{{ $remaining }} perlu dinilai</span>
                <span class="chip-white bg-mint" title="Penilaian yang Anda kirim hari ini"><i class="ph-bold ph-check"></i>{{ $reviewedToday }} dinilai hari ini</span>
                @if ($accuracy !== null)
                    <span class="chip-white bg-mint" title="Penilaian Anda yang sama dengan keputusan petugas"><i class="ph-bold ph-target"></i>Akurasi {{ number_format((float) $accuracy, 0) }}%</span>
                @endif
                <a href="{{ route('relawan.nilai.riwayat') }}" class="chip-white chip-link chip-outline">Riwayat penilaian<i class="ph-bold ph-caret-right"></i></a>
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

        @if ($reports->isEmpty())
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-check-circle"></i></span>
                <h2 class="dash-title mb-1">Terima kasih, semua laporan sudah Anda nilai</h2>
                <p class="text-secondary mb-3">Laporan baru akan muncul di sini. Total {{ $reviewedTotal }} laporan sudah Anda bantu saring.</p>
                <a href="{{ route('warga.beranda') }}" class="btn btn-outline-primary px-4">Kembali ke beranda</a>
            </div>
        @else
            <div class="row g-3">
                @foreach ($reports as $report)
                    <div class="col-sm-6 col-xl-4">
                        <a href="{{ route('relawan.nilai.show', $report->code) }}" class="review-card">
                            <span class="review-card-photo" @if ($report->photoUrl()) style="background-image: url('{{ $report->photoUrl() }}');" @endif>
                                @unless ($report->photoUrl())
                                    <i class="ph ph-image"></i>
                                @endunless
                                <span class="review-card-no">{{ $loop->iteration }}</span>
                            </span>
                            <span class="review-card-body">
                                <span class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="text-caption fw-semibold text-secondary">{{ $report->code }}</span>
                                    <span class="text-caption text-secondary text-nowrap">{{ $report->created_at->locale('id')->diffForHumans() }}</span>
                                </span>
                                <span class="review-card-title">{{ $report->categoryName() }}</span>
                                <span class="small text-secondary text-truncate"><i class="ph ph-map-pin"></i> {{ $report->landmark }} · {{ $report->district }}</span>
                                @if ($report->ai_category)
                                    <span class="text-caption text-secondary"><i class="ph-bold ph-scan"></i> AI menebak: {{ $categories[$report->ai_category] ?? $report->ai_category }}</span>
                                @endif
                                <span class="review-card-cta">Nilai laporan<i class="ph-bold ph-arrow-right"></i></span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection

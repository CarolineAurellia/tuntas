@extends('layouts.warga', ['title' => $code.' - Tuntas'])

@php
    // Data contoh. Nanti diganti dengan Report::where('code', $code)->firstOrFail().
    $report = [
        'code' => $code,
        'category' => 'Tumpukan sampah liar',
        'status' => 'diproses',
        'address' => 'Jl. Prof. Soedarto, Tembalang',
        'landmark' => 'Depan halte, sebelah warung bakso',
        'description' => 'Sampah plastik dan kardus menumpuk sejak seminggu, mulai bau.',
        'supports' => 12,
        'reject_reason' => null, // diisi jika status ditolak
    ];

    // Laporan milik sendiri tidak bisa didukung (PRD bagian 5)
    $isOwnReport = false;

    // Riwayat status, terbaru di atas
    $timeline = [
        ['status' => 'diproses', 'time' => '29 Nov, 08.05', 'unit' => 'Petugas UPT Kebersihan Tembalang', 'note' => 'Petugas menuju lokasi.'],
        ['status' => 'diverifikasi', 'time' => '28 Nov, 09.40', 'unit' => 'Petugas UPT Kebersihan Tembalang', 'note' => 'Laporan valid.'],
        ['status' => 'menunggu', 'time' => '28 Nov, 07.12', 'unit' => null, 'note' => 'Laporan terkirim.'],
    ];
@endphp

@section('content')
    <div class="container py-4" style="max-width: 1040px;">
        {{-- Judul --}}
        <div class="d-flex align-items-center gap-2 mb-3">
            <a href="{{ url()->previous() }}" class="btn btn-link p-0 text-secondary" style="min-height: 44px; min-width: 44px;" aria-label="Kembali">
                <i class="ph ph-arrow-left" style="font-size: 1.5rem;"></i>
            </a>
            <div class="flex-grow-1">
                <div class="text-caption text-secondary">{{ $report['code'] }}</div>
                <h1 class="mb-0">{{ $report['category'] }}</h1>
            </div>
            <x-status-badge :status="$report['status']" />
        </div>

        {{-- Alasan penolakan ditampilkan paling atas jika ditolak --}}
        @if ($report['status'] === 'ditolak' && $report['reject_reason'])
            <div class="alert rounded-4 d-flex gap-2 mb-3 border-0 status-ditolak">
                <i class="ph-bold ph-x-circle"></i>
                <div><strong>Laporan ditolak.</strong> {{ $report['reject_reason'] }}</div>
            </div>
        @endif

        <div class="row g-3 g-lg-4">
            {{-- Kiri: foto + info --}}
            <div class="col-lg-7 d-flex flex-column gap-3">
                @if ($report['status'] === 'tuntas')
                    {{-- Foto sebelum dan sesudah --}}
                    <div class="row g-2">
                        <div class="col-6"><div class="rounded-4 bg-mint d-flex align-items-center justify-content-center" style="aspect-ratio: 4 / 3;"><span class="small text-secondary">Sebelum</span></div></div>
                        <div class="col-6"><div class="rounded-4 bg-mint d-flex align-items-center justify-content-center" style="aspect-ratio: 4 / 3;"><span class="small text-secondary">Sesudah</span></div></div>
                    </div>
                @else
                    <div class="rounded-4 bg-mint d-flex align-items-center justify-content-center" style="aspect-ratio: 4 / 3;">
                        <i class="ph ph-image text-primary" style="font-size: 3rem;"></i>
                    </div>
                @endif

                <section class="card rounded-4">
                    <div class="card-body p-3 p-md-4">
                        <dl class="row mb-0 small">
                            <dt class="col-4 fw-semibold">Lokasi</dt>
                            <dd class="col-8">{{ $report['address'] }}</dd>
                            <dt class="col-4 fw-semibold">Patokan</dt>
                            <dd class="col-8">{{ $report['landmark'] }}</dd>
                            <dt class="col-4 fw-semibold">Deskripsi</dt>
                            <dd class="col-8">{{ $report['description'] }}</dd>
                            <dt class="col-4 fw-semibold">Dukungan</dt>
                            <dd class="col-8 mb-0">{{ $report['supports'] }} warga</dd>
                        </dl>
                    </div>
                </section>
            </div>

            {{-- Kanan: timeline status --}}
            <div class="col-lg-5">
                <section class="card rounded-4">
                    <div class="card-body p-3 p-md-4">
                        <h2 class="mb-3">Riwayat status</h2>
                        <ol class="list-unstyled mb-0">
                            @foreach ($timeline as $step)
                                <li class="d-flex gap-3 {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}">
                                    <i class="ph-fill ph-circle {{ $loop->first ? 'text-primary' : 'text-secondary' }}" style="font-size: .75rem; margin-top: .375rem;"></i>
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <x-status-badge :status="$step['status']" />
                                            <span class="text-caption text-secondary">{{ $step['time'] }}</span>
                                        </div>
                                        <div class="small">{{ $step['note'] }}</div>
                                        @if ($step['unit'])
                                            <div class="text-caption text-secondary">{{ $step['unit'] }}</div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- Tombol dukung menempel di bawah, hanya untuk laporan orang lain --}}
    @unless ($isOwnReport)
        <div class="action-bar">
            <div class="container p-0 d-flex align-items-center gap-3" style="max-width: 1040px;">
                <div class="small text-secondary flex-grow-1">{{ $report['supports'] }} warga mendukung laporan ini</div>
                {{-- Penyimpanan dukungan (POST) dibuat menyusul --}}
                <button type="button" class="btn btn-primary">
                    <i class="ph-bold ph-hand-heart"></i>Dukung
                </button>
            </div>
        </div>
    @endunless
@endsection

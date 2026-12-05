{{-- Jadi relawan: syarat pelapor aktif, tombol daftar (terkunci jika belum memenuhi), dan status pengajuan.
     Data dari VolunteerApplicationController::show. --}}
@extends('layouts.warga', ['title' => 'Jadi relawan - Tuntas'])

@php
    $minDone = \App\Models\VolunteerApplication::MIN_DONE_REPORTS;
    $minRate = \App\Models\VolunteerApplication::MIN_DONE_RATE;
    $pending = $application?->status === 'menunggu';
    $rejected = $application?->status === 'ditolak';
    $canApply = ! $isVolunteer && ! $pending && $eligibility['eligible'];
    $doneProgress = min(100, (int) round($eligibility['done'] / $minDone * 100));
    $idStatus = match (true) {
        $isVolunteer => ['Terverifikasi', 'status-tuntas', 'ph-check-circle'],
        $pending => ['Sedang diperiksa petugas', 'status-diverifikasi', 'ph-hourglass-medium'],
        default => ['Diisi di formulir pendaftaran', 'status-menunggu', 'ph-identification-card'],
    };
@endphp

@section('content')
    <div class="app-content" style="max-width: 60rem;">
        <header class="page-head mb-3 mb-lg-4">
            <h1 class="page-title mb-1">Jadi relawan</h1>
            <p class="text-secondary mb-0">Bantu petugas menyaring laporan baru di sekitar Anda.</p>
        </header>

        @if (session('status'))
            <div class="alert alert-success rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-warning rounded-4 d-flex align-items-center gap-2 border-0 fw-semibold" role="alert">
                <i class="ph-bold ph-warning"></i>{{ session('error') }}
            </div>
        @endif

        {{-- Status pengajuan --}}
        @if ($isVolunteer)
            <section class="volunteer-status is-approved mb-3">
                <span class="volunteer-status-icon"><i class="ph-fill ph-seal-check"></i></span>
                <div class="flex-grow-1">
                    <h2 class="dash-title mb-1">Anda sudah menjadi relawan</h2>
                    <p class="small mb-0">Terima kasih. Laporan baru di sekitar Anda menunggu penilaian.</p>
                </div>
                <a href="{{ route('relawan.nilai') }}" class="btn btn-primary px-4">Mulai menilai<i class="ph-bold ph-arrow-right"></i></a>
            </section>
        @elseif ($pending)
            <section class="volunteer-status is-pending mb-3">
                <span class="volunteer-status-icon"><i class="ph-bold ph-hourglass-medium"></i></span>
                <div>
                    <h2 class="dash-title mb-1">Pengajuan sedang diperiksa</h2>
                    <p class="small mb-0">Dikirim {{ $application->created_at->locale('id')->translatedFormat('j F Y') }}. Petugas mencocokkan foto KTP dan swafoto dengan data akun Anda.</p>
                </div>
                <form method="POST" action="{{ route('warga.relawan.cancel') }}" onsubmit="return confirm('Batalkan pengajuan relawan? Foto KTP dan swafoto Anda akan dihapus.');">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm px-3 bg-white"><i class="ph-bold ph-x"></i>Batalkan pengajuan</button>
                </form>
            </section>
        @elseif ($rejected)
            <section class="volunteer-status is-rejected mb-3">
                <span class="volunteer-status-icon"><i class="ph-bold ph-warning"></i></span>
                <div>
                    <h2 class="dash-title mb-1">Pengajuan sebelumnya ditolak</h2>
                    <p class="small mb-0">{{ $application->rejectReasonLabel() }}@if ($application->reject_note): {{ $application->reject_note }}@endif. Perbaiki fotonya, lalu ajukan lagi.</p>
                </div>
            </section>
        @endif

        <div class="row g-3 g-lg-4">
            {{-- Tugas relawan --}}
            <div class="col-lg-5">
                <section class="greet-hero h-100">
                    <span class="greet-kicker mb-2">Tugas relawan</span>
                    <ul class="volunteer-duties">
                        <li><i class="ph-bold ph-funnel"></i><span><strong>Menilai laporan baru</strong> di kecamatan pilihan Anda: layak atau tidak.</span></li>
                        <li><i class="ph-bold ph-copy"></i><span><strong>Menandai laporan ganda</strong> agar petugas tidak bekerja dua kali.</span></li>
                        <li><i class="ph-bold ph-shield-check"></i><span><strong>Keputusan akhir tetap di petugas.</strong> Penilaian Anda mempercepat antrean.</span></li>
                    </ul>
                </section>
            </div>

            {{-- Syarat --}}
            <div class="col-lg-7">
                <section class="dash-card h-100 d-flex flex-column">
                    <h2 class="dash-title mb-3">Syarat menjadi relawan</h2>
                    <ol class="volunteer-reqs mb-4">
                        <li class="{{ $eligibility['enoughDone'] ? 'is-met' : '' }}">
                            <span class="volunteer-req-icon"><i class="ph-bold {{ $eligibility['enoughDone'] ? 'ph-check' : 'ph-clipboard-text' }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-semibold">Minimal {{ $minDone }} laporan tuntas</span>
                                    <span class="small fw-bold text-nowrap">{{ min($eligibility['done'], $minDone) }}/{{ $minDone }}</span>
                                </div>
                                <div class="progress mt-2" role="progressbar" aria-label="Laporan tuntas" aria-valuenow="{{ $doneProgress }}" aria-valuemin="0" aria-valuemax="100" style="height: .375rem;">
                                    <div class="progress-bar" style="width: {{ $doneProgress }}%"></div>
                                </div>
                            </div>
                        </li>
                        <li class="{{ $eligibility['enoughRate'] ? 'is-met' : '' }}">
                            <span class="volunteer-req-icon"><i class="ph-bold {{ $eligibility['enoughRate'] ? 'ph-check' : 'ph-percent' }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-semibold">Minimal {{ $minRate }}% laporan tuntas</span>
                                    <span class="small fw-bold text-nowrap">{{ $eligibility['decided'] > 0 ? $eligibility['rate'].'%' : '-' }}</span>
                                </div>
                                <div class="progress mt-2" role="progressbar" aria-label="Persentase laporan tuntas" aria-valuenow="{{ $eligibility['rate'] }}" aria-valuemin="0" aria-valuemax="100" style="height: .375rem;">
                                    <div class="progress-bar" style="width: {{ $eligibility['rate'] }}%"></div>
                                </div>
                                <div class="text-caption text-secondary mt-1">Dihitung dari laporan yang sudah tuntas atau ditolak. Laporan yang masih berjalan tidak dihitung.</div>
                            </div>
                        </li>
                        <li class="{{ $isVolunteer ? 'is-met' : '' }}">
                            <span class="volunteer-req-icon"><i class="ph-bold {{ $isVolunteer ? 'ph-check' : 'ph-identification-card' }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">Verifikasi KTP dan wajah</div>
                                <span class="badge-status {{ $idStatus[1] }} mt-1"><i class="ph-bold {{ $idStatus[2] }}"></i>{{ $idStatus[0] }}</span>
                            </div>
                        </li>
                    </ol>

                    <div class="mt-auto">
                        @if ($canApply)
                            <a href="{{ route('warga.relawan.create') }}" class="btn btn-primary w-100"><i class="ph-bold ph-user-plus"></i>Daftar jadi relawan</a>
                        @elseif (! $isVolunteer && ! $pending)
                            <button type="button" class="btn btn-locked w-100" data-bs-toggle="modal" data-bs-target="#lockedModal">
                                <i class="ph-bold ph-lock-simple"></i>Daftar jadi relawan
                            </button>
                            <p class="text-caption text-secondary text-center mt-2 mb-0">Tombol terbuka setelah Anda menjadi pelapor aktif.</p>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- Pop-up tombol terkunci --}}
    @unless ($canApply || $isVolunteer || $pending)
        <div class="modal fade" id="lockedModal" tabindex="-1" aria-labelledby="lockedTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-5 border-0 p-2">
                    <div class="modal-body text-center">
                        <span class="lock-badge mx-auto mb-3"><i class="ph-fill ph-lock-simple"></i></span>
                        <h2 class="dash-title mb-2" id="lockedTitle">Jadilah pelapor aktif dulu</h2>
                        <p class="small text-secondary mb-3">Pendaftaran relawan terbuka untuk pelapor aktif: minimal <strong>{{ $minDone }} laporan tuntas</strong> dengan persentase tuntas minimal <strong>{{ $minRate }}%</strong>.</p>
                        <div class="locked-stats mb-3">
                            <div class="{{ $eligibility['enoughDone'] ? 'is-met' : '' }}">
                                <strong>{{ $eligibility['done'] }}/{{ $minDone }}</strong>
                                <span>laporan tuntas</span>
                            </div>
                            <div class="{{ $eligibility['enoughRate'] ? 'is-met' : '' }}">
                                <strong>{{ $eligibility['decided'] > 0 ? $eligibility['rate'].'%' : '-' }}</strong>
                                <span>tuntas (target {{ $minRate }}%)</span>
                            </div>
                        </div>
                        <p class="text-caption text-secondary mb-3"><i class="ph ph-lightbulb"></i> Foto yang jelas dan lokasi yang tepat membuat laporan lebih cepat tuntas.</p>
                        <div class="d-flex flex-column gap-2">
                            <a href="{{ route('warga.lapor') }}" class="btn btn-primary"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
                            <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Mengerti</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endunless
@endsection

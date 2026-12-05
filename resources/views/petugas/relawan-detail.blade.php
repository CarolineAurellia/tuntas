{{-- Periksa satu pengajuan relawan: foto KTP + swafoto berdampingan dengan data akun, lalu setujui atau tolak.
     Data dari PetugasVolunteerController::show. --}}
@extends('layouts.petugas', ['title' => 'Periksa relawan - Tuntas'])

@php
    $isPending = $application->status === 'menunggu';
@endphp

@section('content')
    <div class="app-content">
        <header class="page-head mb-3 mb-lg-4">
            <a href="{{ route('petugas.relawan', ['status' => $application->status]) }}" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 mb-2"><i class="ph-bold ph-arrow-left"></i>Pengajuan relawan</a>
            <h1 class="page-title mb-1">{{ $applicant->name }}</h1>
            <p class="text-secondary mb-0">{{ $applicant->username }} · ingin membantu di Kecamatan {{ $application->district }}</p>
        </header>

        @if (session('status'))
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 status-ditolak fw-semibold" role="alert">
                <i class="ph-bold ph-warning"></i>{{ session('error') }}
            </div>
        @endif

        <div class="row g-3 g-lg-4 align-items-start">
            {{-- Foto KTP dan swafoto --}}
            <div class="col-lg-7 d-flex flex-column gap-3">
                <section class="dash-card">
                    <h2 class="dash-title mb-3">Foto verifikasi</h2>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="small fw-semibold mb-2">Foto KTP</div>
                            <a href="{{ route('petugas.relawan.photo', [$application, 'ktp']) }}" target="_blank" rel="noopener" class="id-photo" title="Buka ukuran penuh">
                                <img src="{{ route('petugas.relawan.photo', [$application, 'ktp']) }}" alt="Foto KTP {{ $applicant->name }}">
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <div class="small fw-semibold mb-2">Swafoto memegang KTP</div>
                            <a href="{{ route('petugas.relawan.photo', [$application, 'swafoto']) }}" target="_blank" rel="noopener" class="id-photo" title="Buka ukuran penuh">
                                <img src="{{ route('petugas.relawan.photo', [$application, 'swafoto']) }}" alt="Swafoto {{ $applicant->name }}">
                            </a>
                        </div>
                    </div>
                    <p class="text-caption text-secondary mt-3 mb-0"><i class="ph ph-lock"></i> Foto ini hanya bisa dibuka petugas. Tekan foto untuk memperbesar.</p>
                </section>

                <section class="dash-card">
                    <h2 class="dash-title mb-3">Data akun untuk dicocokkan</h2>
                    <dl class="detail-list detail-list-wide mb-0">
                        <dt>Nama lengkap</dt>
                        <dd>{{ $applicant->name }}</dd>
                        <dt>NIK</dt>
                        <dd>{{ $applicant->maskedNik() ?? '-' }}</dd>
                        <dt>Tanggal lahir</dt>
                        <dd>{{ $applicant->birth_date?->locale('id')->translatedFormat('j F Y') ?? '-' }}</dd>
                        <dt>Jenis kelamin</dt>
                        <dd>{{ ['L' => 'Laki-laki', 'P' => 'Perempuan'][$applicant->gender] ?? '-' }}</dd>
                        <dt>Rekam jejak</dt>
                        <dd class="mb-0">{{ $eligibility['done'] }} laporan tuntas · {{ $eligibility['rate'] }}% tuntas</dd>
                    </dl>
                    @if ($application->motivation)
                        <hr style="border-color: var(--tn-line); opacity: 1;">
                        <div class="small text-secondary mb-1">Alasan</div>
                        <p class="mb-0">“{{ $application->motivation }}”</p>
                    @endif
                </section>
            </div>

            {{-- Keputusan --}}
            <div class="col-lg-5 volunteer-decision">
                @if ($isPending)
                    <section class="dash-card">
                        <h2 class="dash-title mb-2">Periksa lalu putuskan</h2>
                        <ul class="id-tips mb-3">
                            <li><i class="ph-bold ph-check"></i>Nama, NIK, dan tanggal lahir di KTP sama dengan data akun</li>
                            <li><i class="ph-bold ph-check"></i>Wajah di swafoto sama dengan foto di KTP</li>
                            <li><i class="ph-bold ph-check"></i>KTP di swafoto adalah KTP yang sama</li>
                        </ul>

                        <form method="POST" action="{{ route('petugas.relawan.update', $application) }}" class="mb-3">
                            @csrf
                            <input type="hidden" name="action" value="setujui">
                            <button type="submit" class="btn btn-primary w-100"><i class="ph-bold ph-seal-check"></i>Setujui jadi relawan</button>
                        </form>

                        <form method="POST" action="{{ route('petugas.relawan.update', $application) }}" class="volunteer-reject">
                            @csrf
                            <input type="hidden" name="action" value="tolak">
                            <div class="small fw-semibold mb-2">Atau tolak dengan alasan</div>
                            @foreach ($reasons as $value => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="reject_reason" id="reason_{{ $value }}" value="{{ $value }}" @checked(old('reject_reason') === $value)>
                                    <label class="form-check-label small" for="reason_{{ $value }}">{{ $label }}</label>
                                </div>
                            @endforeach
                            @error('reject_reason')<div class="small fw-semibold mt-1" style="color: var(--tn-danger);">{{ $message }}</div>@enderror
                            <textarea name="reject_note" class="form-control form-control-sm mt-2" rows="2" maxlength="280" placeholder="Catatan untuk warga (wajib jika alasan lain)">{{ old('reject_note') }}</textarea>
                            @error('reject_note')<div class="small fw-semibold mt-1" style="color: var(--tn-danger);">{{ $message }}</div>@enderror
                            <button type="submit" class="btn btn-outline-danger w-100 mt-3"><i class="ph-bold ph-x"></i>Tolak pengajuan</button>
                        </form>
                        <a href="{{ route('petugas.relawan') }}" class="btn btn-link w-100 mt-2 text-secondary">Batal, putuskan nanti</a>
                    </section>
                @else
                    <section class="dash-card">
                        <span class="badge-status {{ $application->status === 'disetujui' ? 'status-tuntas' : 'status-ditolak' }} mb-2">
                            <i class="ph-bold {{ $application->status === 'disetujui' ? 'ph-seal-check' : 'ph-x-circle' }}"></i>{{ $application->status === 'disetujui' ? 'Disetujui' : 'Ditolak' }}
                        </span>
                        <p class="small text-secondary mb-0">
                            Oleh {{ $application->reviewer?->name ?? 'petugas' }} pada {{ $application->reviewed_at?->locale('id')->translatedFormat('j F Y, H.i') }}.
                            @if ($application->status === 'ditolak')
                                Alasan: {{ $application->rejectReasonLabel() }}@if ($application->reject_note) ({{ $application->reject_note }})@endif.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('petugas.relawan.update', $application) }}" class="mt-3"
                              onsubmit="return confirm('{{ $application->status === 'disetujui' ? 'Batalkan persetujuan? Status relawan warga ini akan dicabut.' : 'Batalkan penolakan? Pengajuan kembali ke daftar perlu dicek.' }}');">
                            @csrf
                            <input type="hidden" name="action" value="batalkan">
                            <button type="submit" class="btn btn-outline-danger w-100"><i class="ph-bold ph-arrow-counter-clockwise"></i>Batalkan keputusan</button>
                        </form>
                        <p class="text-caption text-secondary mt-2 mb-0">{{ $application->status === 'disetujui' ? 'Status relawan dicabut dan pengajuan kembali ke daftar perlu dicek.' : 'Pengajuan kembali ke daftar perlu dicek.' }}</p>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection

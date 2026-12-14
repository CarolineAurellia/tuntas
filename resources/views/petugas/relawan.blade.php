{{-- Daftar pengajuan relawan untuk diperiksa petugas. Data dari PetugasVolunteerController::index. --}}
@extends('layouts.petugas', ['title' => 'Pengajuan relawan - Tuntas'])

@section('content')
    <div class="app-content" style="max-width: 52rem;">
        <header class="page-head mb-3 mb-lg-4">
            <h1 class="page-title mb-1">Pengajuan relawan</h1>
            <p class="text-secondary mb-0">Cocokkan foto KTP dan swafoto dengan data akun sebelum menyetujui.</p>
        </header>

        @if (session('status'))
            <div class="alert alert-success rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif

        <nav class="status-tabs mb-3" aria-label="Saring berdasarkan status">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('petugas.relawan', ['status' => $key]) }}" class="status-tab status-tab-sm {{ $tab === $key ? 'is-active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }}<span class="tab-count">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        @if ($tab === 'aktif')
            <p class="small text-secondary mb-3">Akurasi dihitung dari penilaian yang sudah Anda putuskan. Penilaian yang masih menunggu belum dihitung.</p>
            @if ($volunteers->isEmpty())
                <div class="empty-state">
                    <span class="icon-circle mb-3"><i class="ph ph-users-three"></i></span>
                    <h2 class="dash-title mb-1">Belum ada relawan aktif</h2>
                    <p class="text-secondary mb-0">Relawan muncul di sini setelah pengajuannya disetujui.</p>
                </div>
            @else
                <div class="d-flex flex-column gap-2">
                    @foreach ($volunteers as $volunteer)
                        <div class="volunteer-row">
                            <x-user-avatar :user="$volunteer" class="avatar" />
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate" style="color: var(--tn-ink);">{{ $volunteer->name }} <span class="fw-normal text-secondary">· {{ $volunteer->username }}</span></div>
                                <div class="small text-secondary">
                                    {{ $volunteer->reviews_total }} dinilai · {{ $volunteer->reviews_settled }} sudah diputuskan · {{ $volunteer->reviews_waiting }} menunggu
                                </div>
                            </div>
                            <div class="text-end text-nowrap">
                                @if ($volunteer->reviews_settled > 0)
                                    <div class="fw-bold" style="color: var(--tn-primary);">{{ number_format($volunteer->reviews_agreed / $volunteer->reviews_settled * 100, 0) }}%</div>
                                    <div class="text-caption text-secondary">{{ $volunteer->reviews_agreed }} dari {{ $volunteer->reviews_settled }} sesuai</div>
                                @else
                                    <div class="text-caption text-secondary">Belum ada akurasi</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @elseif ($applications->isEmpty())
            <div class="empty-state">
                <span class="icon-circle mb-3"><i class="ph ph-identification-card"></i></span>
                <h2 class="dash-title mb-1">Tidak ada pengajuan di sini</h2>
                <p class="text-secondary mb-0">Pengajuan muncul setelah pelapor aktif mengirim formulir relawan.</p>
            </div>
        @else
            <div class="d-flex flex-column gap-2">
                @foreach ($applications as $application)
                    <a href="{{ route('petugas.relawan.show', $application) }}" class="volunteer-row">
                        <x-user-avatar :user="$application->user" class="avatar" />
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate" style="color: var(--tn-ink);">{{ $application->user->name }} <span class="fw-normal text-secondary">· {{ $application->user->username }}</span></div>
                            <div class="small text-secondary text-truncate">
                                <i class="ph ph-map-pin"></i> {{ $application->district }} ·
                                @if ($application->status === 'menunggu')
                                    Dikirim {{ $application->created_at->locale('id')->diffForHumans() }}
                                @else
                                    Diputuskan {{ $application->reviewed_at?->locale('id')->translatedFormat('j M Y') }}
                                @endif
                            </div>
                        </div>
                        <span class="fw-semibold small text-nowrap" style="color: var(--tn-primary);">Periksa<i class="ph-bold ph-caret-right"></i></span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection

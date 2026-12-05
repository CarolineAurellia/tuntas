{{-- Akun petugas: identitas, pekerjaan yang menunggu, dan ringkasan kerja. Data dari PetugasReportController::account. --}}
@extends('layouts.petugas', ['title' => 'Akun - Tuntas'])

@php
    $user = auth()->user();
    $unit = config('demo.unit.name');
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $handledTotal = array_sum($handledCounts);
    $waitingTotal = collect($todo)->sum('count');
@endphp

@section('content')
    <div class="app-content">
        <h1 class="page-title mb-3 mb-lg-4">Akun</h1>

        <div class="row g-3 g-lg-4">
            {{-- Kiri: identitas petugas --}}
            <div class="col-lg-5 d-flex flex-column gap-3">
                <section class="greet-hero">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="greet-avatar officer-avatar">{{ substr($user->name, 0, 1) }}</span>
                        <div class="min-w-0">
                            <div class="small text-mint">{{ $greeting }},</div>
                            <div class="greet-title text-truncate" style="font-size: 1.5rem;">{{ $user->name }}</div>
                            <div class="small text-mint text-truncate">{{ $user->email }}</div>
                        </div>
                    </div>
                    <dl class="officer-meta mb-0">
                        <div><dt>Unit</dt><dd>{{ $unit }}</dd></div>
                        <div><dt>Wilayah</dt><dd>Kecamatan {{ config('demo.unit.district') }}</dd></div>
                    </dl>
                </section>

                <section class="dash-card">
                    <h2 class="dash-title mb-2"><i class="ph ph-shield-check text-primary"></i> Privasi pelapor</h2>
                    <p class="small text-secondary mb-0">Anda dapat melihat nama asli pelapor untuk keperluan verifikasi. Warga lain hanya melihat username pelapor dan unit Anda.</p>
                </section>

                <form action="{{ route('logout') }}" method="POST" class="mt-lg-auto">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="ph-bold ph-sign-out"></i>Keluar</button>
                </form>
            </div>

            {{-- Kanan: pekerjaan dan hasil kerja --}}
            <div class="col-lg-7 d-flex flex-column gap-3">
                <section class="dash-card">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="dash-title mb-0">Pekerjaan menunggu</h2>
                        <span class="chip-white bg-mint">{{ $waitingTotal }} total</span>
                    </div>
                    <div class="todo-grid">
                        @foreach ($todo as $item)
                            <a href="{{ $item['url'] }}" class="todo-item {{ $item['count'] > 0 ? 'has-work' : '' }}">
                                <span class="todo-icon"><i class="ph {{ $item['icon'] }}"></i></span>
                                <span class="min-w-0 flex-grow-1">
                                    <span class="todo-count">{{ $item['count'] }}</span>
                                    <span class="d-block small text-secondary text-truncate">{{ $item['label'] }}</span>
                                </span>
                                <i class="ph-bold ph-caret-right todo-arrow"></i>
                            </a>
                        @endforeach
                    </div>
                    @if ($waitingTotal === 0)
                        <p class="small text-secondary mt-3 mb-0"><i class="ph ph-coffee"></i> Semua beres untuk saat ini. Terima kasih sudah menjaga Semarang tetap bersih.</p>
                    @endif
                </section>

                <section class="dash-card">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="dash-title mb-0">Laporan yang Anda tangani</h2>
                        <span class="small text-secondary">{{ $handledTotal }} laporan</span>
                    </div>
                    <div class="row g-2">
                        @foreach (['diproses' => ['Sedang diproses', 'ph-truck'], 'tuntas' => ['Selesai', 'ph-check-circle'], 'ditolak' => ['Ditolak', 'ph-x-circle']] as $status => [$label, $icon])
                            <div class="col-4">
                                <div class="handled-tile status-{{ $status }}">
                                    <i class="ph {{ $icon }}"></i>
                                    <div class="stat-number" style="font-size: 1.5rem;">{{ $handledCounts[$status] ?? 0 }}</div>
                                    <div class="text-caption">{{ $label }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection

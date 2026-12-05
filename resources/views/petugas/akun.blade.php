{{-- Akun petugas: identitas, unit, dan ringkasan kerja. Dibuka dari tab Akun di HP. --}}
@extends('layouts.petugas', ['title' => 'Akun - Tuntas'])

@php
    $user = auth()->user();
    $unit = config('demo.unit.name');
    $handled = array_filter(config('demo.unit.reports'), fn (array $r): bool => ($r['handler'] ?? null) === $user->name);
    $handledCounts = array_count_values(array_column($handled, 'status'));
@endphp

@section('content')
    <div class="app-content" style="max-width: 44rem;">
        <h1 class="page-title mb-3 mb-lg-4">Akun</h1>

        <section class="dash-card mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="greet-avatar" style="width: 3.5rem; height: 3.5rem; font-size: 1.5rem;">{{ substr($user->name, 0, 1) }}</span>
                <div class="min-w-0">
                    <div class="fw-bold fs-5" style="color: var(--tn-ink);">{{ $user->name }}</div>
                    <div class="small text-secondary text-truncate">{{ $user->email }}</div>
                    <span class="badge-status badge-primary mt-1"><i class="ph-bold ph-identification-badge"></i>Petugas</span>
                </div>
            </div>
            <hr style="border-color: var(--tn-line); opacity: 1;">
            <dl class="detail-list mb-0">
                <dt>Unit</dt>
                <dd>{{ $unit }}</dd>
                <dt>Wilayah</dt>
                <dd class="mb-0">Kecamatan {{ config('demo.unit.district') }}</dd>
            </dl>
        </section>

        <section class="dash-card mb-3">
            <h2 class="dash-title mb-3">Laporan yang kamu tangani</h2>
            <div class="row g-2">
                @foreach (['diverifikasi' => 'Perlu kirim bukti', 'tuntas' => 'Selesai', 'ditolak' => 'Ditolak'] as $status => $label)
                    <div class="col-4">
                        <div class="rounded-4 p-3 h-100" style="background: var(--tn-page);">
                            <div class="stat-number" style="font-size: 1.5rem;">{{ $handledCounts[$status] ?? 0 }}</div>
                            <div class="text-caption text-secondary">{{ $label }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="dash-card">
            <h2 class="dash-title mb-2">Privasi pelapor</h2>
            <p class="small text-secondary mb-0">Kamu bisa melihat nama asli pelapor untuk keperluan verifikasi. Publik hanya melihat username dan unitmu, bukan namamu.</p>
        </section>

        <form action="{{ route('logout') }}" method="POST" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-outline-danger w-100"><i class="ph-bold ph-sign-out"></i>Keluar</button>
        </form>
    </div>
@endsection

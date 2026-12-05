{{-- Kartu poin warga: saldo, gelar, dan progres ke tier berikutnya --}}
@props([
    'points' => 0,
    'tier' => 'Warga Peduli',
    'lifetimePoints' => 0,
    'nextTier' => null, // ['title' => 'Pelapor Aktif', 'points' => 50] atau null jika tier tertinggi
])

@php
    $progress = $nextTier ? min(100, round($lifetimePoints / $nextTier['points'] * 100)) : 100;
@endphp

<div {{ $attributes->merge(['class' => 'card rounded-5 border-0 bg-primary text-white']) }}>
    <div class="card-body p-4">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="small" style="color: var(--tn-mint);">Saldo poin</span>
            <span class="badge-status badge-butter">
                <i class="ph-bold ph-medal"></i>{{ $tier }}
            </span>
        </div>

        <div class="d-flex align-items-baseline gap-2 mb-3">
            <span class="display-num" style="color: var(--tn-accent);">{{ number_format($points, 0, ',', '.') }}</span>
            <span style="color: var(--tn-mint);">poin</span>
        </div>

        @if ($nextTier)
            <div class="progress mb-2" role="progressbar" aria-label="Progres gelar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"
                 style="height: .5rem; --bs-progress-bg: rgba(255, 255, 255, .2); --bs-progress-bar-bg: var(--tn-accent);">
                <div class="progress-bar" style="width: {{ $progress }}%"></div>
            </div>
            <div class="small" style="color: var(--tn-mint);">
                {{ $nextTier['points'] - $lifetimePoints }} poin lagi menuju <strong class="text-white">{{ $nextTier['title'] }}</strong>
            </div>
        @else
            <div class="small" style="color: var(--tn-mint);">Anda sudah mencapai gelar tertinggi.</div>
        @endif
    </div>
</div>

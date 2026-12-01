{{-- Komponen Kartu Poin Warga Tuntas --}}
@props([
    'points' => 0,
    'tier' => 'Penjaga Lingkungan',
    'name' => null,
])

<div {{ $attributes->merge(['class' => 'card rounded-5 border-0 text-white p-4 shadow-sm']) }} style="background-color: var(--tn-primary);">
    <!-- Baris Atas: Label & Badge Tier -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: rgba(255, 255, 255, 0.15);">
                <i class="ph-bold ph-coins" style="font-size: 1.25rem; color: var(--tn-accent);"></i>
            </div>
            <span class="fw-medium small text-white-50">Eco Points Kamu</span>
        </div>
        <!-- Badge Tier Warna Mentega (Butter) -->
        <span class="badge-status badge-butter">
            <i class="ph-bold ph-medal"></i>{{ $tier }}
        </span>
    </div>

    <!-- Angka Poin Utama (Gabarito + Lime) -->
    <div class="d-flex align-items-baseline gap-2 mb-2">
        <span class="display-num" style="color: var(--tn-accent); font-size: 2.75rem;">
            {{ number_format($points, 0, ',', '.') }}
        </span>
        <span class="fw-semibold text-white-50">poin</span>
    </div>

    <!-- Keterangan Tambahan -->
    @if($name)
        <div class="small text-white-50">
            Atas nama <strong class="text-white">{{ $name }}</strong>
        </div>
    @else
        <div class="small text-white-50">
            +50 poin lagi untuk naik ke tier berikutnya!
        </div>
    @endif
</div>

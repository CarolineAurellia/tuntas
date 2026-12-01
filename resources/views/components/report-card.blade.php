{{-- Komponen Kartu Laporan Tuntas --}}
@props([
    'image' => null,
    'title' => 'Laporan Sampah Liar',
    'location' => 'Kota Semarang',
    'time' => 'Baru saja',
    'status' => 'menunggu',
])

<div {{ $attributes->merge(['class' => 'card bg-white shadow-sm']) }} style="border: 1px solid var(--tn-line);">
    <div class="card-body p-3">
        <div class="d-flex gap-3 align-items-center">
            <!-- Thumbnail Foto Laporan -->
            @if($image)
                <img src="{{ $image }}" alt="{{ $title }}" class="rounded-3 flex-shrink-0" style="width: 84px; height: 84px; object-fit: cover;">
            @else
                <div class="rounded-3 flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 84px; height: 84px; background-color: var(--tn-mint); color: var(--tn-primary);">
                    <i class="ph-bold ph-image" style="font-size: 2rem;"></i>
                </div>
            @endif

            <!-- Rincian Laporan -->
            <div class="flex-grow-1 overflow-hidden">
                <div class="d-flex align-items-center justify-content-between mb-1 gap-2">
                    <x-status-badge :status="$status" />
                    <span class="text-caption text-secondary flex-shrink-0">{{ $time }}</span>
                </div>
                <h3 class="h3 mb-1 text-truncate" style="font-size: 1rem;" title="{{ $title }}">
                    {{ $title }}
                </h3>
                <div class="d-flex align-items-center gap-1 text-secondary small text-truncate">
                    <i class="ph-bold ph-map-pin flex-shrink-0"></i>
                    <span class="text-truncate">{{ $location }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

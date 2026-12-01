{{-- Komponen Badge Status Laporan Tuntas --}}
@props([
    'status' => 'menunggu', // menunggu | diverifikasi | diproses | tuntas | ditolak
])

@php
    $statusKey = strtolower(trim($status));
    
    // Pemetaan status sesuai design-system.md
    $statusMap = [
        'menunggu' => [
            'class' => 'status-menunggu',
            'icon'  => 'ph-clock',
            'label' => 'Menunggu dicek',
        ],
        'diverifikasi' => [
            'class' => 'status-diverifikasi',
            'icon'  => 'ph-shield-check',
            'label' => 'Diverifikasi',
        ],
        'diproses' => [
            'class' => 'status-diproses',
            'icon'  => 'ph-truck',
            'label' => 'Diproses',
        ],
        'tuntas' => [
            'class' => 'status-tuntas',
            'icon'  => 'ph-check-circle',
            'label' => 'Tuntas',
        ],
        'ditolak' => [
            'class' => 'status-ditolak',
            'icon'  => 'ph-x-circle',
            'label' => 'Ditolak',
        ],
    ];

    $current = $statusMap[$statusKey] ?? [
        'class' => 'status-menunggu',
        'icon'  => 'ph-info',
        'label' => ucfirst($status),
    ];
@endphp

<span {{ $attributes->merge(['class' => 'badge-status ' . $current['class']]) }}>
    <i class="ph-bold {{ $current['icon'] }}"></i>
    <span>{{ $current['label'] }}</span>
</span>

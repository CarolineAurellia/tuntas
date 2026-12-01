{{-- Logo Tuntas: simbol tong sampah + tulisan "tuntas" (lihat docs/design-system.md bagian Logo) --}}
@props([
    'href' => null,
    'size' => 'md', // md: header & sidebar (32px + 24px) | lg: halaman masuk (64px + 44px)
    'onPrimary' => false,
])

@php
    $markSize = $size === 'lg' ? 64 : 32;
    $wordmarkSize = $size === 'lg' ? '2.75rem' : '1.5rem';
    $markFile = $onPrimary ? 'images/tuntas-logo-mark-di-hijau.svg' : 'images/tuntas-logo-mark.svg';
    $tag = $href ? 'a' : 'span';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['tuntas-logo', 'on-primary' => $onPrimary]) }}>
    <img src="{{ asset($markFile) }}" alt="" width="{{ $markSize }}" height="{{ $markSize }}">
    <span class="tuntas-wordmark" style="font-size: {{ $wordmarkSize }};">tuntas</span>
</{{ $tag }}>

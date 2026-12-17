{{--
    Ringkasan saran relawan untuk petugas: Layak / Tidak layak (beserta alasan jika semua relawan sepakat tidak layak).
    Dipakai di Ringkasan dan Daftar laporan. Laporan Menunggu yang belum dinilai diberi tanda "Belum dinilai relawan".
--}}
@props(['report'])

@php
    $reviews = $report['volunteer_reviews'] ?? [];
    $layak = count(array_filter($reviews, fn (array $r): bool => $r['verdict'] === 'layak'));
    $tidak = count($reviews) - $layak;
    $reasons = array_values(array_unique(array_filter(array_column(array_filter($reviews, fn (array $r): bool => $r['verdict'] !== 'layak'), 'reason'))));
@endphp

@if ($reviews)
    @if ($tidak === 0)
        <span {{ $attributes->class('badge-status verdict-layak') }} title="Saran relawan">
            <i class="ph-bold ph-thumbs-up"></i>{{ 'Relawan: Layak'.($layak > 1 ? ' ('.$layak.')' : '') }}
        </span>
    @elseif ($layak === 0)
        <span {{ $attributes->class('badge-status verdict-tidak') }} title="Saran relawan{{ $reasons ? ': '.implode(', ', $reasons) : '' }}">
            <i class="ph-bold ph-thumbs-down"></i>{{ 'Relawan: Tidak layak'.($reasons ? ' · '.$reasons[0] : '') }}
        </span>
    @else
        <span {{ $attributes->class('badge-status badge-butter') }} title="Saran relawan berbeda">
            <i class="ph-bold ph-scales"></i>Relawan: {{ $layak }} layak, {{ $tidak }} tidak layak
        </span>
    @endif
@elseif (($report['status'] ?? '') === 'menunggu')
    <span {{ $attributes->class('badge-status status-menunggu') }} title="Belum ada relawan yang menilai laporan ini">
        <i class="ph ph-user-circle-dashed"></i>Belum dinilai relawan
    </span>
@endif

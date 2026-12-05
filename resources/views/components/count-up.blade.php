{{-- Angka yang berjalan dari 0 saat terlihat. Tanpa JavaScript tetap tampil angka sebenarnya. --}}
@props(['value' => 0, 'decimals' => 0, 'suffix' => '', 'prefix' => ''])
<span {{ $attributes->merge(['class' => 'tabular-nums']) }} data-count-to="{{ $value }}" data-decimals="{{ $decimals }}" data-suffix="{{ $suffix }}" data-prefix="{{ $prefix }}">{{ $prefix }}<span data-count-number>{{ number_format((float) $value, $decimals, ',', '.') }}</span>@if ($suffix !== '')<span @class(['count-suffix', 'is-plus' => $suffix === '+'])>{{ $suffix }}</span>@endif</span>

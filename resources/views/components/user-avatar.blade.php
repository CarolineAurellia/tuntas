{{-- Avatar pengguna: foto profil jika ada, selain itu huruf pertama username. Ukuran & warna dari class pemanggil. --}}
@props(['user'])

@php
    $photoUrl = $user->avatarUrl();
@endphp

<span {{ $attributes->class(['has-photo' => $photoUrl]) }} @if ($photoUrl) style="background-image: url('{{ $photoUrl }}');" @endif>
    @unless ($photoUrl){{ substr($user->username ?? $user->name, 0, 1) }}@endunless
</span>

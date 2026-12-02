{{-- Indikator langkah daftar: 1 Data diri -> 2 Verifikasi email --}}
@props(['current' => 1])

<ol class="auth-steps" aria-label="Langkah pendaftaran">
    <li class="{{ $current === 1 ? 'is-current' : 'is-done' }}" @if ($current === 1) aria-current="step" @endif>
        <span class="auth-step-no">@if ($current > 1)<i class="ph-bold ph-check"></i>@else 1 @endif</span>
        Data diri
    </li>
    <li class="auth-step-line" aria-hidden="true"></li>
    <li class="{{ $current === 2 ? 'is-current' : '' }}" @if ($current === 2) aria-current="step" @endif>
        <span class="auth-step-no">2</span>
        Verifikasi email
    </li>
</ol>

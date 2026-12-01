@extends('layouts.warga', ['title' => 'Beranda Warga - Tuntas'])

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 800px;">
    <!-- Kartu Sambutan & Sesi Akun -->
    <div class="card bg-white p-4 shadow-sm" style="border: 1px solid var(--tn-line);">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
            <div>
                <span class="badge-status status-tuntas mb-2">Akun Warga</span>
                <h1 class="h1 mb-1">Halo, {{ auth()->user()->username ?? auth()->user()->name }}!</h1>
                <p class="text-secondary mb-0">Selamat datang di dashboard warga Tuntas.</p>
            </div>

            <!-- Tombol Keluar (Logout) -->
            <div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="ph-bold ph-sign-out"></i>Keluar
                    </button>
                </form>
            </div>
        </div>

        <!-- Rincian Singkat Akun Warga -->
        <div class="p-3 rounded-3" style="background-color: var(--tn-mint);">
            <div class="row g-2">
                <div class="col-6 col-md-3">
                    <span class="text-caption text-secondary d-block">Nama Lengkap</span>
                    <strong class="small">{{ auth()->user()->name }}</strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-caption text-secondary d-block">Tier Saat Ini</span>
                    <strong class="small">Tier {{ auth()->user()->tier ?? 1 }}</strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-caption text-secondary d-block">Eco Points</span>
                    <strong class="small">{{ number_format(auth()->user()->points ?? 0) }} Poin</strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-caption text-secondary d-block">Peran</span>
                    <strong class="small text-capitalize">{{ auth()->user()->role }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

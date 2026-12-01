@extends('layouts.petugas', ['title' => 'Ringkasan Petugas - Tuntas'])

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 800px;">
    <!-- Kartu Sambutan & Sesi Akun Petugas -->
    <div class="card bg-white p-4 shadow-sm" style="border: 1px solid var(--tn-line);">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
            <div>
                <span class="badge-status status-diverifikasi mb-2">Petugas Kebersihan</span>
                <h1 class="h1 mb-1">Halo, {{ auth()->user()->username ?? auth()->user()->name }}!</h1>
                <p class="text-secondary mb-0">Selamat datang di ringkasan penanganan sampah Kota Semarang.</p>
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

        <!-- Rincian Singkat Akun Petugas -->
        <div class="p-3 rounded-3" style="background-color: var(--tn-mint);">
            <div class="row g-2">
                <div class="col-6 col-md-4">
                    <span class="text-caption text-secondary d-block">Nama Petugas</span>
                    <strong class="small">{{ auth()->user()->name }}</strong>
                </div>
                <div class="col-6 col-md-4">
                    <span class="text-caption text-secondary d-block">Unit Tugas</span>
                    <strong class="small">Petugas Kebersihan Kota</strong>
                </div>
                <div class="col-6 col-md-4">
                    <span class="text-caption text-secondary d-block">Peran Sistem</span>
                    <strong class="small text-capitalize">{{ auth()->user()->role }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

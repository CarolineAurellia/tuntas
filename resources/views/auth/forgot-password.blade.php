@extends('layouts.guest', ['title' => 'Lupa password - Tuntas'])

{{-- Lupa password langkah 1: masukkan email terdaftar, kode dikirim ke email (PasswordResetController). --}}
@section('content')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5" style="max-width: 440px;">
            <div class="text-center mb-4">
                <x-logo size="lg" class="mb-3" />
                <h1 class="h1 mb-2">Lupa password?</h1>
                <p class="text-secondary mb-0">Masukkan email akun Anda. Kami kirim kode 6 angka untuk membuat password baru.</p>
            </div>

            <div class="card bg-white p-4 shadow-sm mb-4" style="border: 1px solid var(--tn-line);">
                <form action="{{ route('password.email') }}" method="POST" data-validate novalidate>
                    @csrf
                    <div class="mb-4">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
                               placeholder="nama@email.com" value="{{ old('email') }}" autocomplete="email" required autofocus>
                        @error('email')
                            <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>
                        @else
                            <div class="form-text">Gunakan email yang Anda daftarkan</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><i class="ph-bold ph-paper-plane-tilt"></i>Kirim kode</button>
                </form>

                <div class="text-center mt-3 pt-3 border-top" style="border-color: var(--tn-line) !important;">
                    <span class="text-secondary small">Sudah ingat password?</span>
                    <a href="{{ route('login') }}" class="small fw-semibold text-decoration-none ms-1" style="color: var(--tn-primary);">Kembali masuk</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

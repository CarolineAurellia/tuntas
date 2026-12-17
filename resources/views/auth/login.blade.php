@extends('layouts.guest', ['title' => 'Masuk - Tuntas'])

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5" style="max-width: 440px;">
            
            <!-- Judul Halaman -->
            <div class="text-center mb-4">
                <x-logo size="lg" class="mb-3" />
                <h1 class="h1 mb-2">Masuk ke Tuntas</h1>
                <p class="text-secondary mb-0">Masuk untuk melaporkan sampah dan mengumpulkan poin.</p>
            </div>

            <!-- Kartu Formulir Login -->
            <div class="card bg-white p-4 shadow-sm mb-4" style="border: 1px solid var(--tn-line);">
                {{-- Pesan setelah ganti password atau hapus akun --}}
                @if (session('status'))
                    <div class="d-flex align-items-start gap-2 rounded-4 px-3 py-2 mb-3 status-tuntas small fw-semibold" role="status">
                        <i class="ph-bold ph-check-circle mt-1"></i><span>{{ session('status') }}</span>
                    </div>
                @endif

                <form id="formLogin" action="{{ route('login') }}" method="POST" data-validate>
                    @csrf
                    
                    <!-- Kolom Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control {{ (isset($errors) && $errors->has('email')) ? 'is-invalid' : '' }}" 
                               placeholder="nama@email.com"
                               value="{{ old('email') }}"
                               autocomplete="email"
                               required>
                        
                        <!-- Pesan Error Validasi di Bawah Kolom Email -->
                        @if(isset($errors) && $errors->has('email'))
                            <div class="invalid-feedback d-flex align-items-center gap-1 mt-1">
                                <i class="ph-bold ph-warning-circle"></i>
                                <span>{{ $errors->first('email') }}</span>
                            </div>
                        @else
                            <div class="form-text">Gunakan email yang Anda daftarkan</div>
                        @endif
                    </div>

                    <!-- Kolom Password -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label mb-0">Password</label>
                            <!-- Link Lupa Password -->
                            <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color: var(--tn-primary); font-weight: 500;">
                                Lupa password?
                            </a>
                        </div>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-control {{ (isset($errors) && $errors->has('password')) ? 'is-invalid' : '' }}" 
                               placeholder="Masukkan password Anda"
                               autocomplete="current-password"
                               required>
                        @if(isset($errors) && $errors->has('password'))
                            <div class="invalid-feedback d-flex align-items-center gap-1 mt-1">
                                <i class="ph-bold ph-warning-circle"></i>
                                <span>{{ $errors->first('password') }}</span>
                            </div>
                        @endif
                    </div>

                    <!-- Tombol Utama Satu-satunya di Layar -->
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ph-bold ph-sign-in"></i>Masuk
                    </button>
                </form>

                <!-- Link Registrasi -->
                <div class="text-center mt-3 pt-3 border-top" style="border-color: var(--tn-line) !important;">
                    <span class="text-secondary small">Belum punya akun?</span>
                    <a href="/register" class="small fw-semibold text-decoration-none ms-1" style="color: var(--tn-primary);">
                        Daftar sekarang
                    </a>
                </div>
            </div>

            <!-- Kotak Akun Demo untuk Juri -->
            <div class="card p-3 p-md-4 shadow-sm" style="border: 1.5px dashed var(--tn-line-strong); background-color: var(--tn-page);">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge-status badge-butter">
                        <i class="ph-bold ph-shield-star"></i>Akun demo untuk juri
                    </span>
                    <span class="text-caption text-secondary">Password: <strong>password</strong></span>
                </div>
                
                <p class="small text-secondary mb-3">
                    Tekan tombol <strong>Pilih</strong> untuk mengisi email dan password secara otomatis:
                </p>

                <!-- Akun 1: warga baru -->
                <div class="bg-white p-2 p-md-3 rounded-3 border mb-2 d-flex align-items-center justify-content-between gap-2" style="border-color: var(--tn-line) !important;">
                    <div class="overflow-hidden">
                        <div class="d-flex align-items-center gap-1 mb-1">
                            <span class="badge-status status-diverifikasi py-0 px-2">Warga baru</span>
                            <span class="small fw-semibold text-truncate">Budi Santoso</span>
                        </div>
                        <div class="text-caption text-secondary text-truncate">warga@tuntas.test · coba lapor dari awal</div>
                    </div>
                    <button type="button" 
                            class="btn btn-outline-primary btn-sm px-3 flex-shrink-0" 
                            onclick="isiAkun('warga@tuntas.test', 'password')">
                        Pilih
                    </button>
                </div>

                <!-- Akun 2: warga aktif (sudah punya poin & gelar) -->
                <div class="bg-white p-2 p-md-3 rounded-3 border mb-2 d-flex align-items-center justify-content-between gap-2" style="border-color: var(--tn-line) !important;">
                    <div class="overflow-hidden">
                        <div class="d-flex align-items-center gap-1 mb-1">
                            <span class="badge-status badge-butter py-0 px-2">Warga aktif</span>
                            <span class="small fw-semibold text-truncate">Siti Rahmawati</span>
                        </div>
                        <div class="text-caption text-secondary text-truncate">siti@tuntas.test · lihat poin, hadiah, dan peringkat</div>
                    </div>
                    <button type="button" 
                            class="btn btn-outline-primary btn-sm px-3 flex-shrink-0" 
                            onclick="isiAkun('siti@tuntas.test', 'password')">
                        Pilih
                    </button>
                </div>


                <!-- Akun 3: Relawan (Warga Terpercaya) -->
                <div class="bg-white p-2 p-md-3 rounded-3 border mb-2 d-flex align-items-center justify-content-between gap-2" style="border-color: var(--tn-line) !important;">
                    <div class="overflow-hidden">
                        <div class="d-flex align-items-center gap-1 mb-1">
                            <span class="badge-status status-tuntas py-0 px-2">Relawan</span>
                            <span class="small fw-semibold text-truncate">Dewi Lestari</span>
                        </div>
                        <div class="text-caption text-secondary text-truncate">relawan@tuntas.test · bisa menyaring laporan</div>
                    </div>
                    <button type="button" 
                            class="btn btn-outline-primary btn-sm px-3 flex-shrink-0" 
                            onclick="isiAkun('relawan@tuntas.test', 'password')">
                        Pilih
                    </button>
                </div>

                <!-- Akun 4: Petugas -->
                <div class="bg-white p-2 p-md-3 rounded-3 border d-flex align-items-center justify-content-between gap-2" style="border-color: var(--tn-line) !important;">
                    <div class="overflow-hidden">
                        <div class="d-flex align-items-center gap-1 mb-1">
                            <span class="badge-status badge-primary py-0 px-2">Petugas</span>
                            <span class="small fw-semibold text-truncate">Hendra Setiawan</span>
                        </div>
                        <div class="text-caption text-secondary text-truncate">petugas@tuntas.test · verifikasi dan tangani laporan</div>
                    </div>
                    <button type="button" 
                            class="btn btn-outline-primary btn-sm px-3 flex-shrink-0" 
                            onclick="isiAkun('petugas@tuntas.test', 'password')">
                        Pilih
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Script untuk Isi Akun Demo Otomatis -->
<script>
    function isiAkun(email, password) {
        const emailInput = document.getElementById('email');
        const passInput = document.getElementById('password');
        
        emailInput.value = email;
        passInput.value = password;
        
        // Hapus kelas error jika ada
        emailInput.classList.remove('is-invalid');
        passInput.classList.remove('is-invalid');

        emailInput.focus();
    }
</script>
@endsection

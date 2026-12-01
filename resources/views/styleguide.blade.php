@extends('layouts.warga')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 860px;">
    <!-- Judul Halaman -->
    <div class="mb-4">
        <span class="badge-status badge-butter mb-2">Design System</span>
        <h1 class="h1 mb-1">Panduan Gaya & Komponen Tuntas</h1>
        <p class="text-secondary mb-0">Halaman acuan tampilan komponen visual, warna, tombol, kolom isian, dan kartu.</p>
    </div>

    <!-- 1. Tombol (Buttons) -->
    <section class="card bg-white p-4 mb-4 shadow-sm" style="border: 1px solid var(--tn-line);">
        <h2 class="h2 mb-2">1. Jenis Tombol</h2>
        <p class="text-secondary small mb-3">Tinggi minimal 48px, sudut rounded-pill, satu tombol utama per layar.</p>
        
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <!-- Tombol Utama (Primary) -->
            <button type="button" class="btn btn-primary">
                <i class="ph-bold ph-paper-plane-tilt"></i>Kirim laporan
            </button>

            <!-- Tombol Sorotan (Accent Lime) -->
            <a href="#lapor" class="btn btn-accent">
                <i class="ph-bold ph-camera"></i>Lapor sekarang
            </a>

            <!-- Tombol Garis Luar (Outline Primary) -->
            <a href="#peta" class="btn btn-outline-primary">
                <i class="ph-bold ph-map-trifold"></i>Lihat peta
            </a>

            <!-- Tombol Bahaya / Aksi Kritis (Danger) -->
            <button type="button" class="btn btn-danger">
                <i class="ph-bold ph-trash"></i>Tolak laporan
            </button>

            <!-- Tombol Tautan (Link) -->
            <button type="button" class="btn btn-link">
                Lihat selengkapnya
            </button>
        </div>

        <!-- Tombol Disabled -->
        <div class="pt-2 border-top" style="border-color: var(--tn-line) !important;">
            <span class="text-caption text-secondary d-block mb-2">Kondisi Nonaktif (Disabled):</span>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary" disabled>
                    <i class="ph-bold ph-lock"></i>Tombol nonaktif
                </button>
                <button type="button" class="btn btn-accent" disabled>
                    <i class="ph-bold ph-camera"></i>Lapor nonaktif
                </button>
            </div>
        </div>
    </section>

    <!-- 2. Kolom Isian (Form Controls) -->
    <section class="card bg-white p-4 mb-4 shadow-sm" style="border: 1px solid var(--tn-line);">
        <h2 class="h2 mb-2">2. Kolom Isian</h2>
        <p class="text-secondary small mb-3">Tinggi minimal 48px, teks 16px, sudut 12px (rounded-3), dilengkapi label dan teks bantuan.</p>

        <div class="row g-3">
            <!-- Kolom Isian Lokasi -->
            <div class="col-12 col-md-6">
                <label for="lokasi" class="form-label">Lokasi Temuan Sampah</label>
                <input type="text" id="lokasi" name="lokasi" class="form-control" placeholder="Jl. Pandanaran No. 45, Mugassari">
                <div class="form-text">Otomatis terisi dari GPS atau ketik manual</div>
            </div>

            <!-- Teks Patokan Lokasi (Sesuai masukan) -->
            <div class="col-12 col-md-6">
                <label for="patokan_teks" class="form-label">Teks Patokan Lokasi</label>
                <input type="text" id="patokan_teks" name="patokan_teks" class="form-control" placeholder="Contoh: Depan pos ronda RT 03, seberang warung soto">
                <div class="form-text">Bantu petugas menemukan titik sampah lebih cepat</div>
            </div>

            <!-- Foto Patokan Opsional (Sesuai masukan) -->
            <div class="col-12 col-md-6">
                <label for="foto_patokan" class="form-label">Foto Patokan Lingkungan (Opsional)</label>
                <input type="file" id="foto_patokan" name="foto_patokan" class="form-control" accept="image/*">
                <div class="form-text">Foto sudut pandang sekitar/gedung terdekat jika titik sampah tersembunyi</div>
            </div>

            <!-- Pilihan Jenis Sampah (AI) -->
            <div class="col-12 col-md-6">
                <label for="kategori" class="form-label">Jenis Sampah</label>
                <select id="kategori" name="kategori" class="form-select">
                    <option selected>Pilih jenis sampah...</option>
                    <option value="plastik">Sampah Plastik</option>
                    <option value="organik">Sampah Organik</option>
                    <option value="liar">Tumpukan Sampah Liar</option>
                    <option value="lainnya">Lainnya</option>
                </select>
                <div class="form-text">Dideteksi otomatis oleh AI dari foto utama</div>
            </div>

            <!-- Contoh Kolom NIK dengan Error (Untuk acuan form registrasi/profil) -->
            <div class="col-12">
                <label for="nik" class="form-label">NIK (Nomor Induk Kependudukan)</label>
                <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16"
                       class="form-control is-invalid" value="3374012" placeholder="3374xxxxxxxxxxxx">
                <div class="form-text">16 angka sesuai KTP</div>
                <div class="invalid-feedback d-flex align-items-center gap-1">
                    <i class="ph-bold ph-warning-circle"></i>NIK harus 16 angka
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Badge Status Laporan & Badge Tier -->
    <section class="card bg-white p-4 mb-4 shadow-sm" style="border: 1px solid var(--tn-line);">
        <h2 class="h2 mb-2">3. Badge Status & Tier</h2>
        <p class="text-secondary small mb-3">Selalu berisi ikon + tulisan, tidak pernah mengandalkan warna saja.</p>

        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <x-status-badge status="menunggu" />
            <x-status-badge status="diverifikasi" />
            <x-status-badge status="diproses" />
            <x-status-badge status="tuntas" />
            <x-status-badge status="ditolak" />
        </div>

        <div class="pt-2 border-top" style="border-color: var(--tn-line) !important;">
            <span class="text-caption text-secondary d-block mb-2">Badge Tier Khusus (Warna Mentega/Butter):</span>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="badge-status badge-butter">
                    <i class="ph-bold ph-medal"></i>Warga Baru
                </span>
                <span class="badge-status badge-butter">
                    <i class="ph-bold ph-shield-star"></i>Penjaga Lingkungan
                </span>
                <span class="badge-status badge-butter">
                    <i class="ph-bold ph-crown"></i>Pahlawan Kebersihan
                </span>
            </div>
        </div>
    </section>

    <!-- 4. Kartu Poin Warga (x-points-card) -->
    <section class="mb-4">
        <h2 class="h2 mb-2">4. Kartu Poin Warga</h2>
        <p class="text-secondary small mb-3">Kartu utama sudut 24px (rounded-5), warna hijau tua Tuntas, angka lime mencolok.</p>
        
        <div class="row">
            <div class="col-12 col-md-7 col-lg-6">
                <x-points-card :points="180" tier="Penjaga Lingkungan" :lifetime-points="220" :next-tier="['title' => 'Relawan Tuntas', 'points' => 300]" />
            </div>
        </div>
    </section>

    <!-- 5. Kartu Laporan (x-report-card) -->
    <section class="mb-4">
        <h2 class="h2 mb-2">5. Kartu Laporan Warga</h2>
        <p class="text-secondary small mb-3">Kartu daftar dengan sudut 16px, foto pendukung, judul, lokasi, waktu, dan badge status.</p>

        <div class="d-flex flex-column gap-3">
            <!-- Contoh 1: Menunggu -->
            <x-report-card 
                title="Tumpukan Kantong Plastik Liar di Trotoar" 
                location="Jl. Pandanaran No. 45, Mugassari" 
                time="10 menit lalu" 
                status="menunggu" 
            />

            <!-- Contoh 2: Diverifikasi -->
            <x-report-card 
                title="Sampah Ranting Pohon Menumpuk Setelah Hujan" 
                location="Taman Indonesia Kaya, Jl. Menteri Supeno" 
                time="1 jam lalu" 
                status="diverifikasi" 
            />

            <!-- Contoh 3: Diproses -->
            <x-report-card 
                title="Limbah Kardus dan Kemasan Minuman Pinggir Selokan" 
                location="Depan Pasar Johar Baru, Kauman" 
                time="3 jam lalu" 
                status="diproses" 
            />

            <!-- Contoh 4: Tuntas -->
            <x-report-card 
                title="Pembersihan Sampah Liar Dekat Halte BRT" 
                location="Halte Simpang Lima, Pleburan" 
                time="Kemarin" 
                status="tuntas" 
            />

            <!-- Contoh 5: Ditolak -->
            <x-report-card 
                title="Foto Buram di Area Rumah Pribadi" 
                location="Kecamatan Gajahmungkur" 
                time="2 hari lalu" 
                status="ditolak" 
            />
        </div>
    </section>
</div>
@endsection

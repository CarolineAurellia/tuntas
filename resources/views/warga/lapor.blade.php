@extends('layouts.warga', ['title' => 'Lapor - Tuntas'])

@php
    // Daftar tetap dari PRD bagian 7
    $categories = [
        'tumpukan_liar' => 'Tumpukan sampah liar',
        'saluran_air' => 'Sampah di saluran air/sungai',
        'fasilitas_umum' => 'Sampah berserakan di fasilitas umum',
        'tempat_sampah_rusak' => 'Tempat sampah umum rusak atau kurang',
        'lainnya' => 'Lainnya',
    ];

    $districts = [
        'Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati',
        'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan',
        'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu',
    ];
@endphp

@section('content')
    {{-- Penyimpanan laporan (POST /lapor) belum dibuat, ini baru tampilannya --}}
    <form action="{{ url('/lapor') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="container py-4" style="max-width: 1040px;">
            <div class="d-flex align-items-center gap-2 mb-4">
                <a href="{{ route('warga.beranda') }}" class="btn btn-link p-0 text-secondary" style="min-height: 44px; min-width: 44px;" aria-label="Kembali ke beranda">
                    <i class="ph ph-arrow-left" style="font-size: 1.5rem;"></i>
                </a>
                <h1 class="mb-0">Lapor sampah</h1>
            </div>

            <div class="row g-3 g-lg-4">
                {{-- Kolom kiri: foto + kategori --}}
                <div class="col-lg-6 d-flex flex-column gap-3">
                    {{-- 1. Foto --}}
                    <section class="card rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <h2 class="d-flex align-items-center gap-2 mb-1"><span class="step-number" style="width: 1.75rem; height: 1.75rem; font-size: .875rem;">1</span>Foto masalahnya</h2>
                            <p class="small text-secondary mb-3">Hindari wajah orang dan plat nomor.</p>

                            <label for="photo" class="d-flex flex-column align-items-center justify-content-center gap-1 rounded-4 border text-center p-3 bg-mint" style="min-height: 180px; cursor: pointer; border-style: dashed !important; border-color: var(--tn-line-strong) !important;">
                                <img id="photoPreview" src="" alt="Pratinjau foto" class="img-fluid rounded-3 d-none" style="max-height: 240px;">
                                <span id="photoPlaceholder" class="d-flex flex-column align-items-center gap-1">
                                    <i class="ph ph-camera text-primary" style="font-size: 2.5rem;"></i>
                                    <span class="fw-semibold text-primary">Ambil atau pilih foto</span>
                                    <span class="text-caption text-secondary">JPG, PNG, atau WebP, maksimal 5 MB</span>
                                </span>
                            </label>
                            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" class="visually-hidden" required>
                        </div>
                    </section>

                    {{-- 2. Kategori --}}
                    <section class="card rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <h2 class="d-flex align-items-center gap-2 mb-1"><span class="step-number" style="width: 1.75rem; height: 1.75rem; font-size: .875rem;">2</span>Kategori</h2>
                            {{-- Nanti diisi saran AI. Kalau AI gagal, pesan ini yang tampil (PRD bagian 7) --}}
                            <p class="small text-secondary mb-3"><i class="ph ph-sparkle"></i> Kategori belum terdeteksi, pilih manual.</p>

                            <div class="d-flex flex-column gap-2">
                                @foreach ($categories as $value => $label)
                                    <div class="form-check border rounded-3 p-3 ps-5 mb-0">
                                        <input class="form-check-input" type="radio" name="category" id="category_{{ $value }}" value="{{ $value }}" required>
                                        <label class="form-check-label w-100" for="category_{{ $value }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                </div>

                {{-- Kolom kanan: lokasi + deskripsi --}}
                <div class="col-lg-6 d-flex flex-column gap-3">
                    {{-- 3. Lokasi --}}
                    <section class="card rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <h2 class="d-flex align-items-center gap-2 mb-3"><span class="step-number" style="width: 1.75rem; height: 1.75rem; font-size: .875rem;">3</span>Lokasi</h2>

                            {{-- Peta Leaflet + GPS menyusul. Sementara kotak penanda posisi peta. --}}
                            <div class="rounded-4 border d-flex flex-column align-items-center justify-content-center text-center text-secondary mb-3 p-3" style="height: 180px; background: var(--tn-page);">
                                <i class="ph ph-map-pin" style="font-size: 2rem;"></i>
                                <span class="small">Peta lokasi: pin dari GPS, bisa digeser</span>
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label">Alamat</label>
                                <input type="text" id="address" name="address" class="form-control" placeholder="Jl. Pandanaran No. 45">
                            </div>
                            <div class="mb-3">
                                <label for="district" class="form-label">Kecamatan</label>
                                <select id="district" name="district" class="form-select" required>
                                    <option value="">Pilih kecamatan</option>
                                    @foreach ($districts as $district)
                                        <option value="{{ $district }}">{{ $district }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="landmark" class="form-label">Patokan</label>
                                <input type="text" id="landmark" name="landmark" class="form-control" placeholder="Depan halte BRT Simpang Lima" required>
                                <div class="form-text">Wajib. Bantu petugas menemukan titiknya.</div>
                            </div>
                        </div>
                    </section>

                    {{-- 4. Deskripsi --}}
                    <section class="card rounded-4">
                        <div class="card-body p-3 p-md-4">
                            <h2 class="d-flex align-items-center gap-2 mb-3"><span class="step-number" style="width: 1.75rem; height: 1.75rem; font-size: .875rem;">4</span>Deskripsi <span class="small text-secondary fw-normal">(opsional)</span></h2>
                            <label for="description" class="visually-hidden">Deskripsi</label>
                            <textarea id="description" name="description" class="form-control" rows="3" placeholder="Sampah plastik menumpuk sejak seminggu, mulai bau"></textarea>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- Tombol kirim menempel di bawah layar --}}
        <div class="action-bar">
            <div class="container p-0" style="max-width: 1040px;">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="ph-bold ph-paper-plane-tilt"></i>Kirim laporan
                </button>
            </div>
        </div>
    </form>

    {{-- Tampilkan pratinjau foto setelah dipilih --}}
    <script>
        document.getElementById('photo').addEventListener('change', function (event) {
            const file = event.target.files[0];
            if (!file) {
                return;
            }
            const preview = document.getElementById('photoPreview');
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('d-none');
            document.getElementById('photoPlaceholder').classList.add('d-none');
        });
    </script>
@endsection

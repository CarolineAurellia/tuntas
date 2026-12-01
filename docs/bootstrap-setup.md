# Pasang di Laravel + Bootstrap

Bagian ini untuk tim dan Antigravity: cara membuat Bootstrap tampil sesuai design system Tuntas.

## 1. Isi `<head>` di layout utama

Tempel di `resources/views/layouts/app.blade.php`, di dalam `<head>`:

```html
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

<!-- Favicon (file dari grup aset Logo, simpan di public/images/) -->
<link rel="icon" type="image/svg+xml" href="{{ asset('images/tuntas-favicon.svg') }}">

<!-- Font -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Gabarito:wght@500;700&family=Hanken+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Ikon Phosphor -->
<script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>

<!-- Gaya Tuntas: HARUS setelah Bootstrap -->
<link href="{{ asset('css/tuntas.css') }}" rel="stylesheet">
```

Sebelum `</body>`:

```html
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
```

## 2. Buat file `public/css/tuntas.css`

File ini mengubah warna, font, sudut, dan ukuran Bootstrap menjadi gaya Tuntas, dan menambahkan class yang belum ada di Bootstrap (`btn-accent`, badge status, navigasi).

```css
/* ===== Token Tuntas ===== */
:root {
  --tn-primary: #064E44;
  --tn-primary-hover: #053F37;
  --tn-primary-active: #04332C;
  --tn-accent: #B8E62E;
  --tn-accent-hover: #A6D21F;
  --tn-mint: #E4F5DC;
  --tn-butter: #FFEFA8;
  --tn-butter-ink: #4A3A00;
  --tn-ink: #10231E;
  --tn-ink-secondary: #4E615B;
  --tn-ink-muted: #5F7068;
  --tn-line: #DDE3DF;
  --tn-line-strong: #849590;
  --tn-page: #F5F7F2;
  --tn-danger: #A32018;

  /* Bootstrap memakai token Tuntas */
  --bs-primary: #064E44;
  --bs-primary-rgb: 6, 78, 68;
  --bs-danger: #A32018;
  --bs-danger-rgb: 163, 32, 24;
  --bs-body-font-family: "Hanken Grotesk", system-ui, sans-serif;
  --bs-body-font-size: 1rem;
  --bs-body-line-height: 1.5;
  --bs-body-color: #10231E;
  --bs-body-bg: #F5F7F2;
  --bs-secondary-color: #4E615B;
  --bs-heading-color: #10231E;
  --bs-border-color: #DDE3DF;
  --bs-link-color: #064E44;
  --bs-link-color-rgb: 6, 78, 68;
  --bs-link-hover-color: #053F37;
  --bs-link-hover-color-rgb: 5, 63, 55;
  --bs-border-radius-lg: .75rem;   /* rounded-3 = 12px */
  --bs-border-radius-xl: 1rem;     /* rounded-4 = 16px */
  --bs-border-radius-xxl: 1.5rem;  /* rounded-5 = 24px */
  --bs-focus-ring-color: rgba(6, 78, 68, .3);
}

/* ===== Huruf ===== */
h1, h2, h3, h4, .h1, .h2, .h3, .h4, .display-num {
  font-family: "Gabarito", system-ui, sans-serif;
  font-weight: 700;
  color: var(--tn-ink);
}
h1, .h1 { font-size: 1.5rem; line-height: 1.25; }
h2, .h2 { font-size: 1.125rem; line-height: 1.33; }
h3, .h3 { font-size: 1rem; line-height: 1.375; }
.display-num { font-size: 2rem; line-height: 1.1; }
@media (min-width: 992px) {
  h1, .h1 { font-size: 2rem; }
  h2, .h2 { font-size: 1.375rem; }
}
.small, small { font-size: .875rem; }
.text-caption { font-size: .75rem; }

/* ===== Logo ===== */
.tuntas-logo { display: inline-flex; align-items: center; gap: .5rem; text-decoration: none; }
.tuntas-wordmark {
  font-family: "Gabarito", system-ui, sans-serif;
  font-weight: 700; font-size: 1.5rem; line-height: 1;
  letter-spacing: -0.02em; color: #064E44;
}
.tuntas-logo.on-primary .tuntas-wordmark { color: #FFFFFF; }

/* ===== Tombol ===== */
.btn {
  --bs-btn-font-weight: 600;
  --bs-btn-font-size: 1rem;
  --bs-btn-padding-x: 1.25rem;
  --bs-btn-padding-y: .75rem;
  --bs-btn-border-radius: 50rem;
  --bs-btn-border-width: 1.5px;
  min-height: 48px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: .5rem;
}
.btn i { font-size: 1.25rem; }
.btn-primary {
  --bs-btn-bg: #064E44; --bs-btn-border-color: #064E44;
  --bs-btn-hover-bg: #053F37; --bs-btn-hover-border-color: #053F37;
  --bs-btn-active-bg: #04332C; --bs-btn-active-border-color: #04332C;
  --bs-btn-disabled-bg: #ECEFEC; --bs-btn-disabled-border-color: #ECEFEC;
  --bs-btn-disabled-color: #5F7068; --bs-btn-disabled-opacity: 1;
  --bs-btn-focus-shadow-rgb: 6, 78, 68;
}
.btn-accent {
  --bs-btn-color: #064E44; --bs-btn-bg: #B8E62E; --bs-btn-border-color: #B8E62E;
  --bs-btn-hover-color: #064E44; --bs-btn-hover-bg: #A6D21F; --bs-btn-hover-border-color: #A6D21F;
  --bs-btn-active-color: #064E44; --bs-btn-active-bg: #98C21A; --bs-btn-active-border-color: #98C21A;
  --bs-btn-disabled-bg: #ECEFEC; --bs-btn-disabled-border-color: #ECEFEC;
  --bs-btn-disabled-color: #5F7068; --bs-btn-disabled-opacity: 1;
  --bs-btn-focus-shadow-rgb: 6, 78, 68;
}
.btn-outline-primary {
  --bs-btn-color: #064E44; --bs-btn-bg: #FFFFFF; --bs-btn-border-color: #849590;
  --bs-btn-hover-color: #064E44; --bs-btn-hover-bg: #E4F5DC; --bs-btn-hover-border-color: #064E44;
  --bs-btn-active-color: #064E44; --bs-btn-active-bg: #E4F5DC; --bs-btn-active-border-color: #064E44;
}
.btn-danger {
  --bs-btn-bg: #A32018; --bs-btn-border-color: #A32018;
  --bs-btn-hover-bg: #8A1B14; --bs-btn-hover-border-color: #8A1B14;
  --bs-btn-active-bg: #731611; --bs-btn-active-border-color: #731611;
}
.btn-link { --bs-btn-color: #064E44; text-underline-offset: 3px; }

/* ===== Kolom isian ===== */
.form-label { font-weight: 600; font-size: .875rem; margin-bottom: .375rem; }
.form-control, .form-select {
  min-height: 48px;
  font-size: 1rem;
  border: 1.5px solid #849590;
  border-radius: .75rem;
  background-color: #FFFFFF;
}
.form-control::placeholder { color: #5F7068; }
.form-control:focus, .form-select:focus {
  border-color: #064E44;
  box-shadow: 0 0 0 .25rem #E4F5DC;
}
.form-control.is-invalid { border-color: #A32018; }
.invalid-feedback { color: #A32018; font-size: .75rem; }
.form-text { font-size: .75rem; color: #4E615B; }

/* ===== Kartu ===== */
.card { --bs-card-border-color: #DDE3DF; --bs-card-border-radius: 1rem; }

/* ===== Badge status dan tier ===== */
.badge-status {
  display: inline-flex; align-items: center; gap: .25rem;
  padding: .1875rem .625rem; border-radius: 50rem;
  font-size: .75rem; font-weight: 600; line-height: 1rem;
}
.status-menunggu    { background: #ECEFEC; color: #3D4D47; }
.status-diverifikasi{ background: #E3EDFB; color: #1E4F9A; }
.status-diproses    { background: #FDEBDC; color: #9A4508; }
.status-tuntas      { background: #E9F7C4; color: #064E44; }
.status-ditolak     { background: #FDE7E5; color: #A32018; }
.badge-butter       { background: #FFEFA8; color: #4A3A00; }

/* ===== Navigasi bawah (HP) ===== */
.bottom-nav {
  position: fixed; left: 0; right: 0; bottom: 0; z-index: 1030;
  display: flex; justify-content: space-around; align-items: flex-end;
  background: #FFFFFF; border-top: 1px solid #DDE3DF;
  box-shadow: 0 -2px 12px rgba(16, 35, 30, .06);
  padding: .375rem .25rem calc(.625rem + env(safe-area-inset-bottom));
}
.bottom-nav a {
  display: flex; flex-direction: column; align-items: center; gap: .125rem;
  min-width: 56px; font-size: .75rem; color: #5F7068; text-decoration: none;
}
.bottom-nav a i { font-size: 1.5rem; }
.bottom-nav a.active { color: #064E44; font-weight: 600; }
.bottom-nav .fab {
  width: 56px; height: 56px; margin-top: -1.5rem; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  background: #064E44; color: #B8E62E; border: 4px solid #FFFFFF;
  box-shadow: 0 6px 16px rgba(6, 78, 68, .3);
}
.bottom-nav .fab i { font-size: 1.5rem; }
body.has-bottom-nav { padding-bottom: calc(84px + env(safe-area-inset-bottom)); }
@media (min-width: 992px) {
  .bottom-nav { display: none; }
  body.has-bottom-nav { padding-bottom: 0; }
}

/* ===== Sidebar (desktop) ===== */
.sidebar {
  width: 240px; min-height: 100vh; position: sticky; top: 0;
  background: #FFFFFF; border-right: 1px solid #DDE3DF;
  padding: 1rem .75rem; display: none; flex-direction: column; gap: .25rem;
}
@media (min-width: 992px) { .sidebar { display: flex; } }
.sidebar .nav-item-link {
  display: flex; align-items: center; gap: .625rem;
  padding: .625rem .75rem; border-radius: .75rem;
  color: #4E615B; text-decoration: none; font-weight: 500;
}
.sidebar .nav-item-link i { font-size: 1.25rem; }
.sidebar .nav-item-link:hover { background: #F5F7F2; color: #064E44; }
.sidebar .nav-item-link.active { background: #E4F5DC; color: #064E44; font-weight: 600; }
```

## 3. Contoh pakai di Blade

Logo (simpan ketiga file dari grup aset Logo di `public/images/`):

```html
<a href="{{ url('/') }}" class="tuntas-logo">
  <img src="{{ asset('images/tuntas-logo-mark.svg') }}" width="32" height="32" alt="">
  <span class="tuntas-wordmark">tuntas</span>
</a>

<!-- Di atas latar hijau tua (primary) -->
<div class="tuntas-logo on-primary">
  <img src="{{ asset('images/tuntas-logo-mark-di-hijau.svg') }}" width="32" height="32" alt="">
  <span class="tuntas-wordmark">tuntas</span>
</div>
```

Tombol:

```html
<button class="btn btn-primary"><i class="ph-bold ph-paper-plane-tilt"></i>Kirim laporan</button>
<a href="/lapor" class="btn btn-accent"><i class="ph-bold ph-camera"></i>Lapor sekarang</a>
<a href="/peta" class="btn btn-outline-primary">Lihat peta</a>
```

Badge status:

```html
<span class="badge-status status-diproses"><i class="ph-bold ph-truck"></i>Diproses</span>
```

Kolom isian NIK dengan error:

```html
<label for="nik" class="form-label">NIK</label>
<input id="nik" name="nik" inputmode="numeric" maxlength="16"
       class="form-control @error('nik') is-invalid @enderror" placeholder="3374xxxxxxxxxxxx">
<div class="form-text">16 angka sesuai KTP</div>
@error('nik')
  <div class="invalid-feedback d-flex align-items-center gap-1"><i class="ph-bold ph-warning-circle"></i>{{ $message }}</div>
@enderror
```

Navigasi bawah warga (tambahkan class `has-bottom-nav` di `<body>`):

```html
<nav class="bottom-nav">
  <a href="/" class="{{ request()->is('/') ? 'active' : '' }}"><i class="{{ request()->is('/') ? 'ph-fill' : 'ph' }} ph-house"></i>Beranda</a>
  <a href="/peta"><i class="ph ph-map-trifold"></i>Peta</a>
  <a href="/lapor" class="fab" aria-label="Lapor"><i class="ph-bold ph-camera"></i></a>
  <a href="/laporanku"><i class="ph ph-list-bullets"></i>Laporanku</a>
  <a href="/poin"><i class="ph ph-gift"></i>Poin</a>
</nav>
```

Profil dibuka lewat avatar di kanan atas, dan Peringkat dibuka dari tab di halaman Poin serta kartu di Beranda.

Menu sesuai peran: buat satu file menu, lalu tampilkan isinya berdasarkan peran pengguna, misalnya `@if(auth()->user()->role === 'petugas') ... @else ... @endif`. Menu "Saring laporan" hanya muncul jika pengguna adalah relawan.

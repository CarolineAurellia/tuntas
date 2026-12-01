<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'Tuntas - Semarang Bebas Sampah' }}</title>

    <!-- Font Gabarito & Hanken Grotesk -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Gabarito:wght@500;700&family=Hanken+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Ikon Phosphor -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>

    <!-- Gaya Tuntas: HARUS setelah Bootstrap -->
    <link href="{{ asset('css/tuntas.css') }}" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
    <!-- Navbar Pengunjung Responsif -->
    <nav class="navbar navbar-expand-lg bg-white sticky-top border-bottom" style="border-color: var(--tn-line) !important; z-index: 1040;">
        <div class="container py-1">
            <!-- Brand Logo -->
            <a class="navbar-brand d-flex align-items-center gap-2" href="/">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background-color: var(--tn-mint); color: var(--tn-primary);">
                    <i class="ph-bold ph-leaf" style="font-size: 1.35rem;"></i>
                </div>
                <div>
                    <span class="h3 mb-0 d-block" style="color: var(--tn-primary); line-height: 1;">Tuntas</span>
                    <span class="text-caption text-secondary d-none d-sm-block">Semarang Bersih</span>
                </div>
            </a>

            <!-- Tombol Hamburger Mobile -->
            <button class="navbar-toggler border-0 p-2" type="button" data-bs-toggle="collapse" data-bs-target="#navbarGuestMenu" aria-controls="navbarGuestMenu" aria-expanded="false" aria-label="Toggle navigasi">
                <i class="ph-bold ph-list" style="font-size: 1.75rem; color: var(--tn-primary);"></i>
            </button>

            <!-- Menu Tautan -->
            <div class="collapse navbar-collapse" id="navbarGuestMenu">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 py-2 py-lg-0 gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link px-3 {{ request()->is('/') ? 'active fw-semibold' : '' }}" style="{{ request()->is('/') ? 'color: var(--tn-primary);' : '' }}" href="/">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 {{ request()->is('tentang*') ? 'active fw-semibold' : '' }}" style="{{ request()->is('tentang*') ? 'color: var(--tn-primary);' : '' }}" href="/tentang">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 {{ request()->is('peta*') ? 'active fw-semibold' : '' }}" style="{{ request()->is('peta*') ? 'color: var(--tn-primary);' : '' }}" href="/peta">Peta Publik</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 {{ request()->is('statistik*') ? 'active fw-semibold' : '' }}" style="{{ request()->is('statistik*') ? 'color: var(--tn-primary);' : '' }}" href="/statistik">Statistik</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 {{ request()->is('peringkat*') ? 'active fw-semibold' : '' }}" style="{{ request()->is('peringkat*') ? 'color: var(--tn-primary);' : '' }}" href="/peringkat">Peringkat</a>
                    </li>
                </ul>

                <!-- Tombol Aksi Kanan -->
                <div class="d-flex align-items-center gap-2 pt-2 pt-lg-0">
                    @auth
                        @if(auth()->user()->role === 'petugas')
                            <a href="/petugas/ringkasan" class="btn btn-primary btn-sm px-3">
                                <i class="ph-bold ph-shield-check"></i>Panel Petugas
                            </a>
                        @else
                            <a href="/beranda" class="btn btn-primary btn-sm px-3">
                                <i class="ph-bold ph-user"></i>Dashboard
                            </a>
                        @endif
                    @else
                        <a href="/login" class="btn btn-outline-primary btn-sm px-3">Masuk</a>
                        <a href="/register" class="btn btn-accent btn-sm px-3">
                            <i class="ph-bold ph-sparkle"></i>Daftar
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Konten Halaman Pengunjung -->
    <main class="flex-grow-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Footer Pengunjung -->
    <footer class="bg-white border-top py-4 mt-auto" style="border-color: var(--tn-line) !important;">
        <div class="container">
            <div class="row g-4 justify-content-between align-items-center">
                <div class="col-12 col-md-5">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: var(--tn-mint); color: var(--tn-primary);">
                            <i class="ph-bold ph-leaf" style="font-size: 1.15rem;"></i>
                        </div>
                        <span class="h4 mb-0" style="color: var(--tn-primary);">Tuntas</span>
                    </div>
                    <p class="text-secondary small mb-0">Platform pelaporan dan pengelolaan sampah terintegrasi berbasis AI & partisipasi warga Kota Semarang.</p>
                </div>
                <div class="col-12 col-md-6 text-md-end">
                    <div class="d-flex flex-wrap gap-3 justify-content-md-end mb-2 small">
                        <a href="/tentang" class="text-secondary text-decoration-none">Tentang Kami</a>
                        <a href="/peta" class="text-secondary text-decoration-none">Peta Sebaran</a>
                        <a href="/statistik" class="text-secondary text-decoration-none">Statistik Publik</a>
                        <a href="/peringkat" class="text-secondary text-decoration-none">Leaderboard</a>
                        <a href="/styleguide" class="text-secondary text-decoration-none">Design System</a>
                    </div>
                    <div class="text-caption text-secondary">
                        © {{ date('Y') }} Tuntas • Semarang Bersih & Berkelanjutan
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? 'Tuntas - Lapor sampah, pantau sampai tuntas'])
    @stack('head')
</head>
<body class="d-flex flex-column min-vh-100">
    {{-- Navbar pengunjung: hijau tua --}}
    <nav class="navbar navbar-expand-lg navbar-brand-dark sticky-top" style="z-index: 1040;">
        <div class="container py-2">
            <x-logo href="/" :on-primary="true" class="navbar-brand" />

            <button class="navbar-toggler border-0 p-2" type="button" data-bs-toggle="collapse" data-bs-target="#navbarGuestMenu" aria-controls="navbarGuestMenu" aria-expanded="false" aria-label="Buka menu">
                <i class="ph-bold ph-list" style="font-size: 1.75rem;"></i>
            </button>

            <div class="collapse navbar-collapse" id="navbarGuestMenu">
                <ul class="navbar-nav mx-auto gap-lg-1 py-3 py-lg-0">
                    <li class="nav-item"><a class="nav-link" href="/#cara-kerja">Cara kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="/#peta">Peta laporan</a></li>
                    <li class="nav-item"><a class="nav-link" href="/#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->is('statistik*') ? 'active' : '' }}" href="/statistik">Statistik</a></li>
                </ul>

                <div class="d-flex flex-column flex-lg-row gap-2 pb-3 pb-lg-0">
                    @auth
                        <a href="{{ auth()->user()->role === 'petugas' ? route('petugas.ringkasan') : route('warga.beranda') }}" class="btn btn-accent px-4">
                            <i class="ph-bold ph-squares-four"></i>Buka dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-link text-white text-decoration-none px-3">Masuk</a>
                        <a href="/register" class="btn btn-outline-light text-white px-4">Daftar</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="border-top bg-white">
        <div class="container py-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4 mb-4">
                <div style="max-width: 28rem;">
                    <x-logo class="mb-2" />
                    <p class="text-secondary mb-0">Teman lapor sampah ruang publik warga Kota Semarang. Cepat, terbuka, dan bareng-bareng.</p>
                </div>
                <nav aria-label="Tautan footer" class="d-flex flex-wrap gap-4">
                    <a href="/#cara-kerja" class="fw-semibold text-decoration-none">Cara kerja</a>
                    <a href="/#peta" class="fw-semibold text-decoration-none">Peta laporan</a>
                    <a href="/statistik" class="fw-semibold text-decoration-none">Statistik</a>
                    <a href="/peringkat" class="fw-semibold text-decoration-none">Peringkat</a>
                </nav>
            </div>
            <div class="border-top pt-3 text-caption text-secondary">© {{ date('Y') }} Tuntas. Untuk ruang publik Semarang yang lebih bersih.</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>

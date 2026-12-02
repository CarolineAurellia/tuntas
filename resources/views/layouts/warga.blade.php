<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? 'Tuntas - Warga'])
    @stack('head')
</head>
<body class="has-bottom-nav">
    <div class="d-flex min-vh-100">
        <!-- Sidebar Desktop (Warga) -->
        @include('partials.sidebar-warga')

        <!-- Area Konten Utama -->
        <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
            <!-- Header HP: logo di kiri -->
            <header class="d-lg-none app-topbar px-3 py-2 d-flex align-items-center justify-content-between">
                <x-logo :href="route('warga.beranda')" :on-primary="true" />
                <x-logout-button :icon-only="true" />
            </header>

            <main class="flex-grow-1">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Navigasi Bawah HP (Warga) -->
    @include('partials.bottom-nav-warga')

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>

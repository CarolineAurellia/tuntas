<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? 'Tuntas - Petugas'])
    @stack('head')
</head>
<body class="has-bottom-nav">
    @include('partials.splash')
    <div class="d-flex min-vh-100">
        <!-- Sidebar Desktop (Petugas) -->
        @include('partials.sidebar-petugas')

        <!-- Area Konten Utama -->
        <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
            <!-- Header HP: logo di kiri -->
            <header class="d-lg-none app-topbar px-3 py-2 d-flex align-items-center gap-2">
                <x-logo :href="route('petugas.ringkasan')" :on-primary="true" />
                <span class="text-caption text-mint">Petugas</span>
                <x-logout-button :icon-only="true" class="ms-auto" />
            </header>

            <main class="flex-grow-1">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Navigasi Bawah HP (Petugas) -->
    @include('partials.bottom-nav-petugas')

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>

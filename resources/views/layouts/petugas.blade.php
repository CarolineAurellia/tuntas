<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'Tuntas - Petugas' }}</title>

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
<body class="has-bottom-nav">
    <div class="d-flex min-vh-100">
        <!-- Sidebar Desktop (Petugas) -->
        @include('partials.sidebar-petugas')

        <!-- Area Konten Utama -->
        <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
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
</body>
</html>

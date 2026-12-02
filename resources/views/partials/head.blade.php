<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $title }}</title>

<!-- Favicon -->
<link rel="icon" type="image/svg+xml" href="{{ asset('images/tuntas-favicon.svg') }}">

<!-- Font Gabarito & Hanken Grotesk -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Gabarito:wght@500;700&family=Hanken+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">

<!-- Bootstrap 5.3 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Ikon Phosphor -->
<script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>

<!-- Gaya Tuntas: HARUS setelah Bootstrap -->
{{-- ?v= berubah tiap file diedit, supaya browser tidak memakai CSS lama dari cache --}}
<link href="{{ asset('css/tuntas.css') }}?v={{ filemtime(public_path('css/tuntas.css')) }}" rel="stylesheet">

<!-- Validasi form: pesan kesalahan di bawah kolom, bukan popup browser -->
<script src="{{ asset('js/form-validation.js') }}?v={{ filemtime(public_path('js/form-validation.js')) }}" defer></script>

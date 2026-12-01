<!-- Sidebar Petugas (Desktop) -->
<aside class="sidebar">
    <!-- Logo & Penanda Petugas -->
    <div class="d-flex align-items-center gap-2 px-2 py-3 mb-2">
        <x-logo :href="route('petugas.ringkasan')" />
        <span class="text-caption text-secondary">Petugas</span>
    </div>

    <!-- Menu Navigasi Petugas -->
    <a href="{{ route('petugas.ringkasan') }}" class="nav-item-link {{ request()->is('petugas/ringkasan*') || request()->is('petugas') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/ringkasan*') || request()->is('petugas') ? 'ph-fill' : 'ph' }} ph-squares-four"></i>
        <span>Ringkasan</span>
    </a>
    <a href="/petugas/laporan" class="nav-item-link {{ request()->is('petugas/laporan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/laporan*') ? 'ph-fill' : 'ph' }} ph-clipboard-text"></i>
        <span>Daftar laporan</span>
    </a>

    <!-- Keluar, di bagian bawah sidebar -->
    <x-logout-button class="mt-auto" />
</aside>

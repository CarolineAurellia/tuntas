<!-- Sidebar Warga (Desktop) -->
<aside class="sidebar">
    <!-- Logo & Nama Aplikasi -->
    <div class="px-2 py-3 mb-2">
        <x-logo :href="route('warga.beranda')" />
    </div>

    <!-- Tombol Lapor lime di atas menu (sesuai docs) -->
    <a href="/lapor" class="btn btn-accent w-100 mb-3">
        <i class="ph-bold ph-camera"></i>Lapor sekarang
    </a>

    <!-- Menu Navigasi Warga -->
    <a href="{{ route('warga.beranda') }}" class="nav-item-link {{ request()->is('beranda') ? 'active' : '' }}">
        <i class="{{ request()->is('beranda') ? 'ph-fill' : 'ph' }} ph-house"></i>
        <span>Beranda</span>
    </a>
    <a href="/peta" class="nav-item-link {{ request()->is('peta*') ? 'active' : '' }}">
        <i class="{{ request()->is('peta*') ? 'ph-fill' : 'ph' }} ph-map-trifold"></i>
        <span>Peta</span>
    </a>
    <a href="/laporanku" class="nav-item-link {{ request()->is('laporanku*') ? 'active' : '' }}">
        <i class="{{ request()->is('laporanku*') ? 'ph-fill' : 'ph' }} ph-clipboard-text"></i>
        <span>Laporanku</span>
    </a>
    <a href="/poin" class="nav-item-link {{ request()->is('poin*') ? 'active' : '' }}">
        <i class="{{ request()->is('poin*') ? 'ph-fill' : 'ph' }} ph-coins"></i>
        <span>Poin & Hadiah</span>
    </a>
    <a href="/peringkat" class="nav-item-link {{ request()->is('peringkat*') ? 'active' : '' }}">
        <i class="{{ request()->is('peringkat*') ? 'ph-fill' : 'ph' }} ph-trophy"></i>
        <span>Peringkat</span>
    </a>
    <a href="/profil" class="nav-item-link {{ request()->is('profil*') ? 'active' : '' }}">
        <i class="{{ request()->is('profil*') ? 'ph-fill' : 'ph' }} ph-user"></i>
        <span>Profil</span>
    </a>

    <!-- Keluar, di bagian bawah sidebar -->
    <x-logout-button class="mt-auto" />
</aside>

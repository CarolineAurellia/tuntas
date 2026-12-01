<!-- Sidebar Warga (Desktop) -->
<aside class="sidebar">
    <!-- Logo & Nama Aplikasi -->
    <div class="d-flex align-items-center gap-2 px-2 py-3 mb-2">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: var(--tn-mint); color: var(--tn-primary);">
            <i class="ph-bold ph-leaf" style="font-size: 1.25rem;"></i>
        </div>
        <div>
            <span class="h2 mb-0 d-block" style="color: var(--tn-primary); line-height: 1;">Tuntas</span>
            <span class="text-caption text-secondary">Semarang Bersih</span>
        </div>
    </div>

    <!-- Tombol Lapor lime di atas menu (sesuai docs) -->
    <a href="/lapor" class="btn btn-accent w-100 mb-3">
        <i class="ph-bold ph-camera"></i>Lapor sekarang
    </a>

    <!-- Menu Navigasi Warga -->
    <a href="/" class="nav-item-link {{ request()->is('/') ? 'active' : '' }}">
        <i class="{{ request()->is('/') ? 'ph-fill' : 'ph' }} ph-house"></i>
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
    <a href="/styleguide" class="nav-item-link {{ request()->is('styleguide*') ? 'active' : '' }}">
        <i class="{{ request()->is('styleguide*') ? 'ph-fill' : 'ph' }} ph-palette"></i>
        <span>Styleguide</span>
    </a>
</aside>

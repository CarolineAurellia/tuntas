<!-- Navigasi Bawah Petugas (HP) -->
<nav class="bottom-nav">
    <a href="/petugas" class="{{ request()->is('petugas') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas') ? 'ph-fill' : 'ph' }} ph-squares-four"></i>
        <span>Ringkasan</span>
    </a>
    <a href="/petugas/laporan" class="{{ request()->is('petugas/laporan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/laporan*') ? 'ph-fill' : 'ph' }} ph-clipboard-text"></i>
        <span>Laporan</span>
    </a>
    <a href="/petugas/profil" class="{{ request()->is('petugas/profil*') || request()->is('petugas/akun*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/profil*') || request()->is('petugas/akun*') ? 'ph-fill' : 'ph' }} ph-user"></i>
        <span>Akun</span>
    </a>
</nav>

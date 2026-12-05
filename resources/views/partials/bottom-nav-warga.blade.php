<!-- Navigasi Bawah Warga (HP) -->
<nav class="bottom-nav">
    <a href="{{ route('warga.beranda') }}" class="{{ request()->is('beranda') ? 'active' : '' }}">
        <i class="{{ request()->is('beranda') ? 'ph-fill' : 'ph' }} ph-house"></i>
        <span>Beranda</span>
    </a>
    <a href="/peta" class="{{ request()->is('peta*') ? 'active' : '' }}">
        <i class="{{ request()->is('peta*') ? 'ph-fill' : 'ph' }} ph-map-trifold"></i>
        <span>Peta</span>
    </a>
    <!-- Tombol FAB Kamera di tengah -->
    <a href="/lapor" class="fab" aria-label="Lapor">
        <i class="ph-bold ph-camera"></i>
    </a>
    <a href="/laporanku" class="{{ request()->is('laporanku*') ? 'active' : '' }}">
        <i class="{{ request()->is('laporanku*') ? 'ph-fill' : 'ph' }} ph-clipboard-text"></i>
        <span>Laporan Saya</span>
    </a>
    <a href="/poin" class="{{ request()->is('poin*') ? 'active' : '' }}">
        <i class="{{ request()->is('poin*') ? 'ph-fill' : 'ph' }} ph-coins"></i>
        <span>Poin</span>
    </a>
</nav>

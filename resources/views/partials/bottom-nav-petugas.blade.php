<!-- Navigasi Bawah Petugas (HP) -->
<nav class="bottom-nav">
    <a href="{{ route('petugas.ringkasan') }}" class="{{ request()->is('petugas', 'petugas/ringkasan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas', 'petugas/ringkasan*') ? 'ph-fill' : 'ph' }} ph-squares-four"></i>
        <span>Ringkasan</span>
    </a>
    <a href="{{ route('petugas.laporan') }}" class="{{ request()->is('petugas/laporan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/laporan*') ? 'ph-fill' : 'ph' }} ph-clipboard-text"></i>
        <span>Laporan</span>
    </a>
    <a href="{{ route('petugas.hadiah') }}" class="{{ request()->is('petugas/hadiah*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/hadiah*') ? 'ph-fill' : 'ph' }} ph-gift"></i>
        <span>Hadiah</span>
    </a>
    <a href="{{ route('petugas.relawan') }}" class="{{ request()->is('petugas/relawan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/relawan*') ? 'ph-fill' : 'ph' }} ph-identification-card"></i>
        <span>Relawan</span>
    </a>
    <a href="{{ route('petugas.akun') }}" class="{{ request()->is('petugas/akun*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/akun*') ? 'ph-fill' : 'ph' }} ph-user"></i>
        <span>Akun</span>
    </a>
</nav>

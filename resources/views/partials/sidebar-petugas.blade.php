{{-- $waitingCount dari View composer di AppServiceProvider --}}
<!-- Sidebar Petugas (Desktop) -->
<aside class="sidebar">
    <div class="px-2 pb-3 mb-2 d-flex align-items-center gap-2">
        <x-logo :href="route('petugas.ringkasan')" :on-primary="true" />
        <span class="text-caption sidebar-label">Petugas</span>
    </div>

    <a href="{{ route('petugas.ringkasan') }}" class="nav-item-link {{ request()->is('petugas', 'petugas/ringkasan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas', 'petugas/ringkasan*') ? 'ph-fill' : 'ph' }} ph-squares-four"></i>
        <span>Ringkasan</span>
    </a>
    <a href="{{ route('petugas.laporan') }}" class="nav-item-link {{ request()->is('petugas/laporan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/laporan*') ? 'ph-fill' : 'ph' }} ph-tray"></i>
        <span>Daftar laporan</span>
        @if ($waitingCount > 0)
            <span class="nav-count" title="Menunggu dicek">{{ $waitingCount }}</span>
        @endif
    </a>
    <a href="{{ route('petugas.hadiah') }}" class="nav-item-link {{ request()->is('petugas/hadiah*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/hadiah*') ? 'ph-fill' : 'ph' }} ph-gift"></i>
        <span>Klaim hadiah</span>
    </a>
    <a href="{{ route('petugas.relawan') }}" class="nav-item-link {{ request()->is('petugas/relawan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/relawan*') ? 'ph-fill' : 'ph' }} ph-identification-card"></i>
        <span>Pengajuan relawan</span>
        @if ($pendingVolunteerCount > 0)
            <span class="nav-count" title="Perlu dicek">{{ $pendingVolunteerCount }}</span>
        @endif
    </a>
    <a href="{{ route('petugas.akun') }}" class="nav-item-link {{ request()->is('petugas/akun*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/akun*') ? 'ph-fill' : 'ph' }} ph-user"></i>
        <span>Akun</span>
    </a>

    <x-logout-button class="mt-auto" />
</aside>

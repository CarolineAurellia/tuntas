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
    <a href="/petugas/laporan" class="nav-item-link {{ request()->is('petugas/laporan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/laporan*') ? 'ph-fill' : 'ph' }} ph-tray"></i>
        <span>Daftar laporan</span>
        <span class="nav-count">14</span>
    </a>

    <x-logout-button class="mt-auto" />
</aside>

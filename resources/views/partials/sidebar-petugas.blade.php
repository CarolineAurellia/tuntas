<!-- Sidebar Petugas (Desktop) -->
<aside class="sidebar">
    <!-- Logo & Indikator Petugas -->
    <div class="d-flex align-items-center gap-2 px-2 py-3 mb-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: var(--tn-mint); color: var(--tn-primary);">
            <i class="ph-bold ph-shield-check" style="font-size: 1.25rem;"></i>
        </div>
        <div>
            <span class="h2 mb-0 d-block" style="color: var(--tn-primary); line-height: 1;">Tuntas</span>
            <span class="badge-status status-diverifikasi py-0 px-2 mt-1">Petugas</span>
        </div>
    </div>

    <!-- Menu Navigasi Petugas -->
    <a href="/petugas/ringkasan" class="nav-item-link {{ request()->is('petugas/ringkasan*') || request()->is('petugas') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/ringkasan*') || request()->is('petugas') ? 'ph-fill' : 'ph' }} ph-squares-four"></i>
        <span>Ringkasan</span>
    </a>
    <a href="/petugas/laporan" class="nav-item-link {{ request()->is('petugas/laporan*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/laporan*') ? 'ph-fill' : 'ph' }} ph-clipboard-text"></i>
        <span>Daftar Laporan</span>
    </a>
</aside>

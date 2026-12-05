@php
    // Jumlah laporan yang menunggu dicek (data contoh + perubahan demo di session)
    $demoOverrides = session('petugas_demo', []);
    $waitingCount = count(array_filter(config('demo.unit.reports'), fn (array $r): bool => ($demoOverrides[$r['code']]['status'] ?? $r['status']) === 'menunggu'));
@endphp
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
    <a href="{{ route('petugas.akun') }}" class="nav-item-link {{ request()->is('petugas/akun*') ? 'active' : '' }}">
        <i class="{{ request()->is('petugas/akun*') ? 'ph-fill' : 'ph' }} ph-user"></i>
        <span>Akun</span>
    </a>

    <x-logout-button class="mt-auto" />
</aside>

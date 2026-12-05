<!-- Sidebar Warga (Desktop) -->
@php
    $sidebarUser = auth()->user();
    $isVolunteer = $sidebarUser && ($sidebarUser->role === 'relawan' || $sidebarUser->is_volunteer);
    $menu = [
        ['url' => route('warga.beranda'), 'pattern' => 'beranda', 'icon' => 'ph-house', 'label' => 'Beranda'],
        ['url' => '/peta', 'pattern' => 'peta*', 'icon' => 'ph-map-trifold', 'label' => 'Peta'],
        ['url' => '/laporanku', 'pattern' => 'laporanku*', 'icon' => 'ph-clipboard-text', 'label' => 'Laporan Saya'],
        ['url' => route('warga.dukung'), 'pattern' => 'dukung*', 'icon' => 'ph-hand-heart', 'label' => 'Bantu dukung'],
        ['url' => '/poin', 'pattern' => 'poin*', 'icon' => 'ph-coins', 'label' => 'Poin & Hadiah'],
        ['url' => '/peringkat', 'pattern' => 'peringkat*', 'icon' => 'ph-trophy', 'label' => 'Peringkat'],
        ['url' => route('warga.profil'), 'pattern' => 'profil*', 'icon' => 'ph-user', 'label' => 'Profil'],
    ];
@endphp
<aside class="sidebar">
    <div class="px-2 pb-3 mb-2">
        <x-logo :href="route('warga.beranda')" :on-primary="true" />
    </div>

    <a href="{{ route('warga.lapor') }}" class="btn btn-accent mb-3 me-3">
        <i class="ph-bold ph-camera"></i>Lapor sekarang
    </a>

    @foreach ($menu as $item)
        @php
            // Tab Peringkat ada di halaman Poin: nyalakan menu Peringkat, bukan Poin & Hadiah
            $onRankingTab = request()->is('poin*') && request('tab') === 'peringkat';
            $active = match ($item['pattern']) {
                'poin*' => request()->is('poin*') && ! $onRankingTab,
                'peringkat*' => request()->is('peringkat*') || $onRankingTab,
                default => request()->is($item['pattern']),
            };
        @endphp
        <a href="{{ $item['url'] }}" class="nav-item-link {{ $active ? 'active' : '' }}">
            <i class="{{ $active ? 'ph-fill' : 'ph' }} {{ $item['icon'] }}"></i>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach

    {{-- Khusus relawan --}}
    @unless ($isVolunteer)
        <a href="{{ route('warga.relawan') }}" class="nav-item-link {{ request()->is('relawan*') ? 'active' : '' }}">
            <i class="{{ request()->is('relawan*') ? 'ph-fill' : 'ph' }} ph-user-plus"></i>
            <span>Jadi relawan</span>
        </a>
    @endunless
    @if ($isVolunteer)
        <a href="{{ route('relawan.nilai') }}" class="nav-item-link {{ request()->is('nilai*') ? 'active' : '' }}">
            <i class="{{ request()->is('nilai*') ? 'ph-fill' : 'ph' }} ph-funnel"></i>
            <span>Nilai laporan</span>
            @if ($volunteerQueueCount > 0)
                <span class="nav-count">{{ $volunteerQueueCount }}</span>
            @endif
        </a>
    @endif

    <x-logout-button class="mt-auto" />
</aside>

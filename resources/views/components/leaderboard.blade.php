{{-- Peringkat: 3 besar sebagai podium (juara 1 di tengah), sisanya daftar.
     Hierarki: username paling menonjol -> gelar -> jumlah laporan tuntas. --}}
@props([
    'reporters' => [], // [['username' => 'sitirahma', 'title' => 'Penjaga Lingkungan', 'done' => 14], ...] sudah urut
    'highlight' => null, // username pengguna yang login, akan disorot
])

@php
    $top = array_slice($reporters, 0, 3);
    $rest = array_slice($reporters, 3);
    // Urutan tampil podium: juara 2, juara 1, juara 3
    $podiumOrder = array_filter([1 => $top[1] ?? null, 0 => $top[0] ?? null, 2 => $top[2] ?? null]);
@endphp

<div {{ $attributes->merge(['class' => 'card rounded-4 overflow-hidden']) }}>
    <div class="podium" data-rank-board>
        @foreach ($podiumOrder as $index => $reporter)
            @php
                $rank = $index + 1;
                $isMe = $highlight && $highlight === $reporter['username'];
            @endphp
            <div class="podium-col rank-{{ $rank }}">
                <span class="avatar podium-avatar">{{ substr($reporter['username'], 0, 1) }}</span>
                <div class="podium-name text-truncate" title="{{ $reporter['username'] }}">{{ $reporter['username'] }}</div>
                <div class="text-caption text-secondary text-truncate mb-2">{{ $reporter['title'] }}</div>
                @if ($isMe)
                    <span class="badge-status status-tuntas mb-2">Anda</span>
                @endif
                <div class="podium-base">
                    <span class="podium-rank">{{ $rank }}</span>
                    <span class="podium-score">{{ $reporter['done'] }} tuntas</span>
                </div>
            </div>
        @endforeach
    </div>

    @if (count($rest) > 0)
        @php $leaderTop = max(1, $reporters[0]['done'] ?? 1); @endphp
        <ol class="list-unstyled mb-0 row-list border-top" start="4" data-rank-board>
            @foreach ($rest as $reporter)
                @php $isMe = $highlight && $highlight === $reporter['username']; @endphp
                <li class="rank-item has-share d-flex align-items-center gap-3 px-3 py-3 {{ $isMe ? 'bg-mint is-me' : '' }}" style="--share: {{ round($reporter['done'] / $leaderTop * 100) }}%;">
                    <span class="fw-semibold text-secondary" style="width: 1.5rem;">{{ $loop->iteration + 3 }}</span>
                    <span class="avatar">{{ substr($reporter['username'], 0, 1) }}</span>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="podium-name text-truncate">{{ $reporter['username'] }}</div>
                        <div class="text-caption text-secondary">{{ $reporter['title'] }}</div>
                    </div>
                    <span class="fw-semibold text-nowrap" style="color: var(--tn-primary);">{{ $reporter['done'] }} <span class="text-caption fw-normal text-secondary">tuntas</span></span>
                </li>
            @endforeach
        </ol>
    @endif
</div>

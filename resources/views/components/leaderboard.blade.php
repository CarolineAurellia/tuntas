{{-- Daftar peringkat. Urutan tampilan: username (paling menonjol) -> gelar -> jumlah laporan tuntas --}}
@props([
    'reporters' => [], // [['username' => 'sitirahma', 'title' => 'Penjaga Lingkungan', 'done' => 14], ...]
    'highlight' => null, // username pengguna yang login, akan disorot
])

<div {{ $attributes->merge(['class' => 'card rounded-4 overflow-hidden']) }}>
    <ol class="list-unstyled mb-0 row-list">
        @foreach ($reporters as $reporter)
            @php $isMe = $highlight && $highlight === $reporter['username']; @endphp
            <li class="d-flex align-items-center gap-3 px-3 px-md-4 py-3 {{ $isMe ? 'bg-mint' : '' }}">
                {{-- Nomor peringkat: juara 1 ditandai lime di atas hijau tua --}}
                @if ($loop->first)
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-accent fw-bold flex-shrink-0" style="width: 2rem; height: 2rem;">1</span>
                @else
                    <span class="d-inline-flex align-items-center justify-content-center fw-semibold text-secondary flex-shrink-0" style="width: 2rem;">{{ $loop->iteration }}</span>
                @endif

                <span class="avatar">{{ substr($reporter['username'], 0, 1) }}</span>

                <div class="flex-grow-1 overflow-hidden">
                    <div class="text-truncate" style="font-family: 'Gabarito', system-ui, sans-serif; font-weight: 700; font-size: 1.125rem; line-height: 1.2;">
                        {{ $reporter['username'] }}@if ($isMe) <span class="small fw-normal text-secondary">(kamu)</span>@endif
                    </div>
                    <div class="text-caption text-secondary d-flex align-items-center gap-1">
                        <i class="ph-fill ph-medal" style="color: var(--tn-butter-ink);"></i>{{ $reporter['title'] }}
                    </div>
                </div>

                <div class="text-end flex-shrink-0">
                    <div class="fw-bold" style="font-family: 'Gabarito', system-ui, sans-serif; font-size: 1.25rem; line-height: 1;">{{ $reporter['done'] }}</div>
                    <div class="text-caption text-secondary">tuntas</div>
                </div>
            </li>
        @endforeach
    </ol>
</div>

{{-- Tombol keluar. Pakai :iconOnly="true" untuk header HP --}}
@props(['iconOnly' => false])

<form action="{{ route('logout') }}" method="POST" {{ $attributes }}>
    @csrf
    @if($iconOnly)
        <button type="submit" class="btn btn-link p-0 text-secondary" style="min-height: 44px; min-width: 44px;" aria-label="Keluar">
            <i class="ph ph-sign-out" style="font-size: 1.5rem;"></i>
        </button>
    @else
        <button type="submit" class="nav-item-link w-100 border-0 bg-transparent">
            <i class="ph ph-sign-out"></i>
            <span>Keluar</span>
        </button>
    @endif
</form>

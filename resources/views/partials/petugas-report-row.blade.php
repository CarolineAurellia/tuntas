{{--
    Satu baris laporan petugas. Menyesuaikan lebar wadahnya (container query di tuntas.css):
    sempit = kartu bertumpuk, lebar = satu baris. Tidak pernah perlu digeser ke samping.
    $withActions: tampilkan tombol Valid / Tolak / Selesai (butuh modal di halaman Daftar laporan).
--}}
@php
    $categoryNames = \App\Http\Controllers\ReportAnalysisController::CATEGORIES;
    $isDuplicateFlag = $report['duplicate_of'] && $report['status'] === 'menunggu';
@endphp

<li class="officer-row">
    <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="officer-main">
        <span class="officer-thumb" @if ($report['photo']) style="background-image: url('{{ asset('images/hero.jpg') }}');" @endif>
            @unless ($report['photo'])<i class="ph ph-image"></i>@endunless
        </span>
        <span class="min-w-0 d-flex flex-column gap-1">
            <span class="text-caption text-secondary">{{ $report['code'] }} · {{ $report['reported_label'] }}</span>
            <span class="officer-title">{{ $categoryNames[$report['category']] }}</span>
            @if ($report['status'] === 'ditolak' && isset($report['reject']))
                <span class="row-note row-note-danger"><i class="ph-bold ph-x-circle"></i> Alasan: {{ \App\Http\Controllers\PetugasReportController::REJECT_REASONS[$report['reject']['reason']] }}@if ($report['reject']['original']) ({{ $report['reject']['original'] }})@endif</span>
            @elseif ($report['status'] === 'tuntas' && isset($report['completion']))
                <span class="row-note row-note-ok"><i class="ph-bold ph-check-circle"></i> {{ \App\Http\Controllers\PetugasReportController::COMPLETION_TYPES[$report['completion']['type']] }} · ada foto bukti</span>
            @elseif ($isDuplicateFlag)
                <span class="text-caption" style="color: var(--tn-danger);"><i class="ph-bold ph-copy"></i> Kemungkinan duplikat dari {{ $report['duplicate_of'] }}</span>
            @else
                <span class="text-caption text-secondary officer-place"><i class="ph ph-map-pin"></i> {{ $report['kelurahan'] }} · {{ $report['address'] }}</span>
            @endif
        </span>
    </a>

    <div class="officer-meta">
        <x-status-badge :status="$report['status']" />
        <span class="officer-supports {{ $report['supports'] >= 5 ? 'is-high' : '' }}" title="Jumlah dukungan warga">
            <i class="ph-bold ph-hand-heart"></i>{{ $report['supports'] }}<span class="visually-hidden"> dukungan</span>
        </span>
    </div>

    @if ($withActions ?? false)
        @include('partials.petugas-quick-actions', ['report' => $report])
    @endif
</li>

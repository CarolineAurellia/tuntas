{{--
    Satu baris laporan petugas. Responsif lewat container query di tuntas.css:
    sempit = kartu bertumpuk, lebar = baris terstruktur dengan status, dukungan, dan aksi cepat.
--}}
@php
    $categoryNames = \App\Http\Controllers\ReportAnalysisController::CATEGORIES;
    $isDuplicateFlag = $report['duplicate_of'] && $report['status'] === 'menunggu';
@endphp

<li class="officer-row status-row-{{ $report['status'] }}">
    <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="officer-main">
        <span class="officer-thumb" @if ($report['photo']) style="background-image: url('{{ $report['photo'] }}');" @endif>
            @unless ($report['photo'])<i class="ph ph-image"></i>@endunless
        </span>
        <span class="min-w-0 d-flex flex-column gap-1">
            <span class="d-flex flex-wrap align-items-center gap-2 text-caption text-secondary">
                <span class="fw-semibold" style="color: var(--tn-ink);">{{ $report['code'] }}</span>
                <span>· {{ $report['reported_label'] }}</span>
                @if ($report['supports'] >= 5 && in_array($report['status'], ['menunggu', 'diverifikasi', 'diproses'], true))
                    <span class="badge-status badge-butter py-0 px-2"><i class="ph-bold ph-fire"></i>Prioritas</span>
                @endif
                @if ($report['overdue'] ?? false)
                    <span class="badge-status badge-late py-0 px-2" title="Batas layanan: dicek 24 jam, tuntas 3 hari sejak dilaporkan"><i class="ph-bold ph-warning-circle"></i>{{ $report['deadline'] }}</span>
                @endif
            </span>

            <span class="officer-title">
                {{ $categoryNames[$report['category']] }}
                <span class="officer-open-hint">Detail <i class="ph-bold ph-arrow-right"></i></span>
            </span>

            @if ($report['status'] === 'ditolak' && isset($report['reject']))
                <span class="row-note row-note-danger">
                    <i class="ph-bold ph-x-circle"></i>
                    Alasan: {{ \App\Http\Controllers\PetugasReportController::REJECT_REASONS[$report['reject']['reason']] }}@if ($report['reject']['original']) ({{ $report['reject']['original'] }})@endif
                </span>
            @elseif ($report['status'] === 'tuntas' && isset($report['completion']))
                <span class="row-note row-note-ok">
                    <i class="ph-bold ph-check-circle"></i>
                    {{ \App\Http\Controllers\PetugasReportController::COMPLETION_TYPES[$report['completion']['type']] }} · ada foto bukti
                </span>
            @elseif ($isDuplicateFlag)
                <span class="row-note row-note-danger">
                    <i class="ph-bold ph-copy"></i>
                    Kemungkinan duplikat dari {{ $report['duplicate_of'] }}
                </span>
            @else
                <span class="text-caption text-secondary officer-place">
                    <i class="ph ph-map-pin"></i> {{ $report['kelurahan'] }} · {{ $report['address'] }}
                </span>
                @if (! empty($report['landmark']))
                    <span class="text-caption text-secondary officer-place">
                        <i class="ph ph-signpost"></i> Patokan: {{ $report['landmark'] }}
                    </span>
                @endif
            @endif
        </span>
    </a>

    <div class="officer-meta">
        <x-status-badge :status="$report['status']" />
        <x-volunteer-verdict :report="$report" />
        <span class="officer-supports {{ $report['supports'] >= 5 ? 'is-high' : '' }}" title="Jumlah dukungan warga">
            <i class="ph-bold ph-hand-heart"></i>
            <span>{{ $report['supports'] }} dukungan</span>
        </span>
    </div>

    @if ($withActions ?? false)
        @include('partials.petugas-quick-actions', ['report' => $report])
    @endif
</li>

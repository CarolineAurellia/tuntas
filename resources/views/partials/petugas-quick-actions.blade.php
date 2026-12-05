{{--
    Aksi petugas di Daftar laporan, sesuai langkah:
    1. Cek laporan  → Valid / Tolak (wajib alasan)
    2. Tangani      → Kirim bukti (wajib foto bukti)
    3. Selesai / Ditolak → hanya lihat bukti atau alasan
    Tolak dan Kirim bukti membuka modal karena ada isian wajib (PRD bagian 7).
--}}
<div class="quick-actions">
    @if ($report['status'] === 'menunggu')
        <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}">
            @csrf
            <input type="hidden" name="action" value="verify">
            <input type="hidden" name="from" value="list">
            <button type="submit" class="btn btn-sm btn-primary"><i class="ph-bold ph-check"></i>Valid</button>
        </form>
        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
                data-code="{{ $report['code'] }}" data-duplicate="{{ $report['duplicate_of'] }}"><i class="ph-bold ph-x"></i>Tolak</button>
    @elseif ($report['status'] === 'diverifikasi')
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#completeModal"
                data-code="{{ $report['code'] }}"><i class="ph-bold ph-camera"></i>Kirim bukti</button>
    @elseif ($report['status'] === 'tuntas')
        <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="btn btn-sm btn-outline-primary"><i class="ph-bold ph-image"></i>Lihat bukti</a>
    @elseif ($report['status'] === 'ditolak')
        <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="btn btn-sm btn-outline-danger"><i class="ph-bold ph-info"></i>Lihat alasan</a>
    @endif
</div>

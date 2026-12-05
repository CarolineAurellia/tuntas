{{--
    Aksi cepat petugas di Daftar laporan sesuai 4 tahap kerja:
    1. Menunggu dicek  → Valid / Tolak (wajib alasan)
    2. Siap diproses   → Mulai proses (ubah ke Diproses)
    3. Sedang diproses → Kirim bukti & selesai (wajib foto bukti + keterangan)
    4. Selesai / Ditolak → Lihat bukti atau Lihat alasan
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
        <form method="POST" action="{{ route('petugas.laporan.update', $report['code']) }}">
            @csrf
            <input type="hidden" name="action" value="process">
            <input type="hidden" name="from" value="list">
            <button type="submit" class="btn btn-sm btn-step-process"><i class="ph-bold ph-truck"></i>Mulai proses</button>
        </form>
    @elseif ($report['status'] === 'diproses')
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#completeModal"
                data-code="{{ $report['code'] }}"><i class="ph-bold ph-camera"></i>Kirim bukti &amp; selesai</button>
    @elseif ($report['status'] === 'tuntas')
        <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="btn btn-sm btn-outline-primary"><i class="ph-bold ph-image"></i>Lihat bukti</a>
    @elseif ($report['status'] === 'ditolak')
        <a href="{{ route('petugas.laporan.show', $report['code']) }}" class="btn btn-sm btn-outline-danger"><i class="ph-bold ph-info"></i>Lihat alasan</a>
    @endif
</div>

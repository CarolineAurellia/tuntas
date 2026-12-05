<?php

/*
| Data contoh untuk tampilan sebelum tabel laporan tersedia.
| Nanti diganti dengan hitungan laporan berstatus Tuntas per pengguna (PRD bagian 5).
|
| Supaya masuk akal, angka di sini mengikuti aturan poin PRD:
| - setiap laporan tuntas = +15 poin (+10 diverifikasi, +5 tuntas), ditambah poin dukungan/laporan yang baru diverifikasi
| - "points" = total poin terkumpul (dasar gelar), jadi points >= 15 x done.semua
| - gelar: Warga Peduli < 50, Pelapor Aktif >= 50, Penjaga Lingkungan >= 150 (+akurasi), Relawan Tuntas >= 300
| - "done" = jumlah laporan tuntas: bulan ini, tahun ini, sepanjang masa
*/

return [
    'leaderboard' => [
        ['username' => 'sitirahma', 'title' => 'Penjaga Lingkungan', 'district' => 'Semarang Tengah', 'points' => 220, 'done' => ['bulan' => 5, 'tahun' => 12, 'semua' => 13]],
        ['username' => 'dewi_relawan', 'title' => 'Relawan Tuntas', 'district' => 'Tembalang', 'points' => 350, 'done' => ['bulan' => 4, 'tahun' => 15, 'semua' => 21]],
        ['username' => 'arif.tmb', 'title' => 'Pelapor Aktif', 'district' => 'Tembalang', 'points' => 140, 'done' => ['bulan' => 4, 'tahun' => 8, 'semua' => 8]],
        ['username' => 'nadia.smg', 'title' => 'Penjaga Lingkungan', 'district' => 'Semarang Selatan', 'points' => 205, 'done' => ['bulan' => 3, 'tahun' => 9, 'semua' => 12]],
        ['username' => 'rizal_bnyk', 'title' => 'Pelapor Aktif', 'district' => 'Banyumanik', 'points' => 118, 'done' => ['bulan' => 3, 'tahun' => 6, 'semua' => 7]],
        ['username' => 'putri.kotalama', 'title' => 'Pelapor Aktif', 'district' => 'Semarang Utara', 'points' => 96, 'done' => ['bulan' => 2, 'tahun' => 6, 'semua' => 6]],
        ['username' => 'sekar.candi', 'title' => 'Pelapor Aktif', 'district' => 'Candisari', 'points' => 131, 'done' => ['bulan' => 2, 'tahun' => 7, 'semua' => 8]],
        ['username' => 'bayu_ngaliyan', 'title' => 'Warga Peduli', 'district' => 'Ngaliyan', 'points' => 45, 'done' => ['bulan' => 2, 'tahun' => 2, 'semua' => 2]],
        ['username' => 'lina_gajah', 'title' => 'Pelapor Aktif', 'district' => 'Gajahmungkur', 'points' => 88, 'done' => ['bulan' => 1, 'tahun' => 5, 'semua' => 5]],
        ['username' => 'yoga.pdr', 'title' => 'Warga Peduli', 'district' => 'Pedurungan', 'points' => 42, 'done' => ['bulan' => 1, 'tahun' => 2, 'semua' => 2]],
        ['username' => 'fajar.genuk', 'title' => 'Warga Peduli', 'district' => 'Genuk', 'points' => 30, 'done' => ['bulan' => 1, 'tahun' => 2, 'semua' => 2]],
        ['username' => 'maya_tugu', 'title' => 'Pelapor Aktif', 'district' => 'Tugu', 'points' => 74, 'done' => ['bulan' => 1, 'tahun' => 4, 'semua' => 4]],
    ],

    // Akun demo yang login tapi belum ada di daftar di atas (misalnya budisantoso, 25 poin):
    // 1 laporan tuntas (15 poin) + 1 laporan baru diverifikasi (10 poin) = 25 poin, masih Warga Peduli.
    'new_resident_done' => ['bulan' => 1, 'tahun' => 1, 'semua' => 1],

    // Ringkasan laporan per akun demo untuk halaman Profil (nanti dihitung dari tabel laporan).
    // valid = diverifikasi/tuntas, rejected = ditolak; akurasi = valid ÷ (valid + ditolak).
    'resident_stats' => [
        'budisantoso' => ['reports' => 3, 'valid' => 2, 'rejected' => 0, 'done' => 1],
        'sitirahma' => ['reports' => 17, 'valid' => 15, 'rejected' => 1, 'done' => 13],
        'dewi_relawan' => ['reports' => 25, 'valid' => 23, 'rejected' => 1, 'done' => 21],
    ],

    /*
    | Laporan di wilayah unit petugas demo (dipakai Ringkasan, Daftar laporan, dan Detail petugas).
    | Riwayat status dibuat otomatis dari status + waktu lapor, lihat PetugasReportController.
    | "handler" = petugas yang menangani; "reject" dan "completion" diisi sesuai status.
    */
    'unit' => [
        'name' => 'UPT Kebersihan Tembalang',
        'district' => 'Tembalang',
        'reports' => [
            ['code' => 'TN-20261205-0021', 'category' => 'saluran_air', 'kelurahan' => 'Tembalang', 'address' => 'Jl. Banjarsari Selatan, Tembalang', 'landmark' => 'Gorong-gorong depan Indomaret Banjarsari', 'description' => 'Saluran tersumbat plastik dan styrofoam, air meluap ke jalan kalau hujan.', 'reported_at' => '2026-12-05 07:48', 'supports' => 7, 'status' => 'menunggu', 'duplicate_of' => null, 'reporter' => ['name' => 'Rina Wulandari', 'username' => 'rina.tmb', 'title' => 'Pelapor Aktif'], 'lat' => -7.0516, 'lng' => 110.4381, 'photo' => true, 'handler' => null],
            ['code' => 'TN-20261205-0019', 'category' => 'tumpukan_liar', 'kelurahan' => 'Bulusan', 'address' => 'Jl. Bulusan Utara, Bulusan', 'landmark' => 'Lahan kosong sebelah musala Al-Ikhlas', 'description' => 'Tumpukan sampah rumah tangga di pinggir jalan.', 'reported_at' => '2026-12-05 06:55', 'supports' => 1, 'status' => 'menunggu', 'duplicate_of' => 'TN-20261203-0011', 'reporter' => ['name' => 'Budi Santoso', 'username' => 'budisantoso', 'title' => 'Warga Peduli'], 'lat' => -7.0473, 'lng' => 110.4418, 'photo' => true, 'handler' => null],
            ['code' => 'TN-20261204-0016', 'category' => 'fasilitas_umum', 'kelurahan' => 'Sumurboto', 'address' => 'Taman Sumurboto, Jl. Sumurboto', 'landmark' => 'Dekat ayunan, sisi utara taman', 'description' => 'Bekas bungkus makanan berserakan setelah acara akhir pekan.', 'reported_at' => '2026-12-04 19:12', 'supports' => 4, 'status' => 'menunggu', 'duplicate_of' => null, 'reporter' => ['name' => 'Arif Nugroho', 'username' => 'arif.tmb', 'title' => 'Pelapor Aktif'], 'lat' => -7.0452, 'lng' => 110.4322, 'photo' => true, 'handler' => null],
            ['code' => 'TN-20261204-0014', 'category' => 'tempat_sampah_rusak', 'kelurahan' => 'Pedalangan', 'address' => 'Jl. Durian Raya, Pedalangan', 'landmark' => 'Halte Durian, seberang apotek', 'description' => 'Tempat sampah halte jebol, sampah jatuh ke trotoar.', 'reported_at' => '2026-12-04 15:30', 'supports' => 0, 'status' => 'menunggu', 'duplicate_of' => null, 'reporter' => ['name' => 'Yoga Pratama', 'username' => 'yoga.pdr', 'title' => 'Warga Peduli'], 'lat' => -7.0555, 'lng' => 110.4262, 'photo' => false, 'handler' => null],
            ['code' => 'TN-20261204-0009', 'category' => 'tumpukan_liar', 'kelurahan' => 'Meteseh', 'address' => 'Jl. Klentengsari, Meteseh', 'landmark' => 'Turunan dekat jembatan kecil', 'description' => 'Sampah dibuang di tebing, makin lama makin tinggi.', 'reported_at' => '2026-12-04 08:21', 'supports' => 12, 'status' => 'menunggu', 'duplicate_of' => null, 'reporter' => ['name' => 'Dewi Lestari', 'username' => 'dewi_relawan', 'title' => 'Relawan Tuntas'], 'lat' => -7.0628, 'lng' => 110.4457, 'photo' => true, 'handler' => null],
            ['code' => 'TN-20261203-0011', 'category' => 'tumpukan_liar', 'kelurahan' => 'Bulusan', 'address' => 'Jl. Bulusan Utara, Bulusan', 'landmark' => 'Lahan kosong sebelah musala Al-Ikhlas', 'description' => 'Tumpukan sampah liar sekitar 2 meter, sudah mulai bau.', 'reported_at' => '2026-12-03 09:05', 'supports' => 9, 'status' => 'diverifikasi', 'duplicate_of' => null, 'reporter' => ['name' => 'Siti Rahmawati', 'username' => 'sitirahma', 'title' => 'Penjaga Lingkungan'], 'lat' => -7.0470, 'lng' => 110.4420, 'photo' => true, 'handler' => null],
            ['code' => 'TN-20261203-0007', 'category' => 'tempat_sampah_rusak', 'kelurahan' => 'Tembalang', 'address' => 'Taman Undip, Jl. Prof. Soedarto', 'landmark' => 'Pintu masuk taman dari arah bundaran', 'description' => 'Dua tempat sampah terpilah patah tutupnya.', 'reported_at' => '2026-12-03 07:40', 'supports' => 2, 'status' => 'diverifikasi', 'duplicate_of' => null, 'reporter' => ['name' => 'Nadia Putri', 'username' => 'nadia.smg', 'title' => 'Penjaga Lingkungan'], 'lat' => -7.0560, 'lng' => 110.4330, 'photo' => false, 'handler' => 'Hendra Setiawan'],
            ['code' => 'TN-20261202-0015', 'category' => 'fasilitas_umum', 'kelurahan' => 'Tembalang', 'address' => 'Halte Jl. Prof. Soedarto, Tembalang', 'landmark' => 'Depan halte, sebelah warung bakso', 'description' => 'Sampah plastik dan kardus berserakan di sekitar halte.', 'reported_at' => '2026-12-02 10:03', 'supports' => 12, 'status' => 'diverifikasi', 'duplicate_of' => null, 'reporter' => ['name' => 'Rizal Hakim', 'username' => 'rizal_bnyk', 'title' => 'Pelapor Aktif'], 'lat' => -7.0503, 'lng' => 110.4362, 'photo' => true, 'handler' => 'Hendra Setiawan'],
            ['code' => 'TN-20261202-0010', 'category' => 'saluran_air', 'kelurahan' => 'Kramas', 'address' => 'Jl. Kramas Raya, Kramas', 'landmark' => 'Saluran samping lapangan voli', 'description' => 'Saluran penuh sampah daun dan plastik.', 'reported_at' => '2026-12-02 08:15', 'supports' => 6, 'status' => 'diverifikasi', 'duplicate_of' => null, 'reporter' => ['name' => 'Sekar Ayu', 'username' => 'sekar.candi', 'title' => 'Pelapor Aktif'], 'lat' => -7.0598, 'lng' => 110.4401, 'photo' => true, 'handler' => 'Agus Prasetyo'],
            ['code' => 'TN-20261201-0012', 'category' => 'tumpukan_liar', 'kelurahan' => 'Kramas', 'address' => 'Jl. Kramas Tengah, Kramas', 'landmark' => 'Ujung gang buntu dekat pos ronda', 'description' => 'Tumpukan sampah di ujung gang.', 'reported_at' => '2026-12-01 14:45', 'supports' => 4, 'status' => 'tuntas', 'duplicate_of' => null, 'reporter' => ['name' => 'Siti Rahmawati', 'username' => 'sitirahma', 'title' => 'Penjaga Lingkungan'], 'lat' => -7.0612, 'lng' => 110.4385, 'photo' => true, 'handler' => 'Hendra Setiawan', 'completion' => ['type' => 'ditangani_petugas', 'note' => 'Sampah diangkut 1 truk, lokasi dipasangi papan larangan.']],
            ['code' => 'TN-20261130-0008', 'category' => 'fasilitas_umum', 'kelurahan' => 'Rowosari', 'address' => 'Lapangan Rowosari', 'landmark' => 'Tribun kayu sisi timur', 'description' => 'Botol dan gelas plastik berserakan di tribun.', 'reported_at' => '2026-11-30 16:20', 'supports' => 3, 'status' => 'tuntas', 'duplicate_of' => null, 'reporter' => ['name' => 'Maya Sari', 'username' => 'maya_tugu', 'title' => 'Pelapor Aktif'], 'lat' => -7.0680, 'lng' => 110.4520, 'photo' => true, 'handler' => 'Agus Prasetyo', 'completion' => ['type' => 'sudah_bersih', 'note' => 'Saat dicek sudah dibersihkan karang taruna setelah kerja bakti.']],
            ['code' => 'TN-20261130-0005', 'category' => 'fasilitas_umum', 'kelurahan' => 'Rowosari', 'address' => 'Lapangan Rowosari', 'landmark' => 'Tribun lapangan', 'description' => 'Sampah plastik di lapangan.', 'reported_at' => '2026-11-30 17:02', 'supports' => 0, 'status' => 'ditolak', 'duplicate_of' => 'TN-20261130-0008', 'reporter' => ['name' => 'Fajar Ramadhan', 'username' => 'fajar.genuk', 'title' => 'Warga Peduli'], 'lat' => -7.0681, 'lng' => 110.4518, 'photo' => false, 'handler' => 'Agus Prasetyo', 'reject' => ['reason' => 'duplikat', 'note' => null, 'original' => 'TN-20261130-0008']],
            ['code' => 'TN-20261129-0003', 'category' => 'tumpukan_liar', 'kelurahan' => 'Sendangmulyo', 'address' => 'Perum Sendangmulyo Blok C', 'landmark' => 'Halaman belakang rumah C-12', 'description' => 'Sampah menumpuk di belakang rumah tetangga.', 'reported_at' => '2026-11-29 11:10', 'supports' => 0, 'status' => 'ditolak', 'duplicate_of' => null, 'reporter' => ['name' => 'Lina Marlina', 'username' => 'lina_gajah', 'title' => 'Pelapor Aktif'], 'lat' => -7.0390, 'lng' => 110.4560, 'photo' => true, 'handler' => 'Hendra Setiawan', 'reject' => ['reason' => 'bukan_publik', 'note' => 'Lokasi berada di lahan pribadi, disarankan lapor ke RT setempat.', 'original' => null]],
        ],
    ],
];

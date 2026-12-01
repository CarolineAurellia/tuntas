# BottomNav

Navigasi bawah untuk semua pengguna yang sudah login di layar di bawah 992px; isi menunya mengikuti peran.

- Menempel di bawah layar (`.bottom-nav`), maksimal 5 item, ikon 24px dengan label 12px.
- Menu aktif memakai ikon `ph-fill` dan warna hijau tua; yang lain `ph` abu-abu.
- Warga: Beranda, Peta, tombol kamera bulat di tengah (Lapor), Laporanku, Poin. Profil dibuka lewat avatar di kanan atas. Peringkat dibuka dari tab di halaman Poin dan dari kartu di Beranda.
- Relawan (target tambahan): sama seperti warga; "Saring laporan" dibuka dari Beranda.
- Petugas: Ringkasan, Laporan, Akun. Peta sebaran ada di halaman Ringkasan.
- Menu yang fiturnya belum dibuat tidak ditampilkan.
- Tambahkan class `has-bottom-nav` di `<body>` supaya konten terakhir tidak tertutup; ruang ini sudah memperhitungkan bar browser iPhone.
- Di 992px ke atas, navigasi ini disembunyikan dan diganti Sidebar.

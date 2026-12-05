# Tuntas

Tuntas adalah web untuk melaporkan sampah di ruang publik Kota Semarang: warga memotret, AI mengenali jenis sampahnya, petugas DLH memverifikasi dan menangani, lalu warga mendapat Eco Points. Design system ini adalah acuan tampilan untuk seluruh tim dan untuk Antigravity. Kalau ada keputusan tampilan yang tidak tertulis di sini, tanyakan dulu sebelum membuat gaya baru.

Tuntas berupa **web**, bukan aplikasi: dibuka di browser HP (mobile web) dan di laptop (desktop web). Desainnya **mobile-first**: rancang untuk HP dulu, baru dilebarkan. Dibangun dengan Laravel (Blade) dan **Bootstrap 5.3**. Cara memasangnya ada di bagian "Pasang di Laravel + Bootstrap".

## Kepribadian: ramah

Tuntas terasa hangat, bulat, dan santai, seperti teman yang mengajak menjaga kota, bukan formulir kantor pemerintahan.

- **Halaman warga** memakai gaya ramah penuh: sudut bulat besar, lime untuk aksi penting, poin dan tier ditonjolkan.
- **Dashboard petugas** memakai warna, font, dan sudut yang sama, tetapi lebih tenang: lebih padat, sedikit warna mencolok, poin tidak ditonjolkan.

## Logo

Logo Tuntas adalah **tong sampah dengan tutup sedikit terangkat dan centang lime di badannya**: sampah yang dilaporkan warga sudah beres ditangani. Tutup yang terangkat membuatnya terasa hidup, sesuai kepribadian ramah. File ada di grup aset **Logo**.

| File | Dipakai di |
| --- | --- |
| `tuntas-logo-mark.svg` | Latar terang (`page`, `surface`, `mint`): header HP, sidebar desktop, halaman masuk, navbar pengunjung |
| `tuntas-logo-mark-di-hijau.svg` | Latar `primary`: kartu poin, banner hijau, layar pembuka |
| `tuntas-favicon.svg` | Favicon di tab browser; versi lebih tebal untuk ukuran 32px ke bawah |

- **Tulisan "tuntas"** selalu huruf kecil, Gabarito 700, `letter-spacing: -0.02em`. Warnanya `primary` di latar terang dan putih di latar `primary`. Ditulis sebagai teks HTML (class `tuntas-wordmark`), bukan gambar.
- **Susunan:** simbol di kiri, tulisan di kanan, jarak 8px. Simbol 32px + tulisan 24px di header dan sidebar; simbol 64px + tulisan 44px di halaman masuk.
- **Ukuran minimum** simbol 24px. Di bawah itu pakai `tuntas-favicon.svg`.
- **Jangan** mengganti warnanya, memutar atau memiringkan simbol, memberi bayangan, atau menaruh simbol hijau di atas latar lime.

## Gaya bahasa

Pakai bahasa Indonesia baku dengan sapaan "Anda" (dan "saya" untuk label milik pengguna, misalnya "Laporan Saya"). Kalimat tetap pendek dan jelas. Hindari kata tidak baku seperti "nggak", "aja", "buat", "bikin", "biar", "beres". Tombol diawali kata kerja.

| Pakai | Hindari |
| --- | --- |
| Foto sampah yang Anda temukan | Jepret sampah yang kamu lihat |
| Lapor sekarang | Klik di sini untuk melapor |
| Laporan Anda sedang ditangani petugas | Laporanmu lagi ditangani petugas |
| NIK harus 16 angka | Error: input tidak valid |
| +50 poin masuk ke akun Anda | Selamat!!! Anda berhasil mendapatkan poin!!! |

## Warna

Semua warna ada di bagian Colors. Aturan pakainya:

- **Hijau tua (`primary`)** adalah warna Tuntas: tombol utama, kartu poin, menu aktif, link.
- **Lime (`accent`)** hanya untuk aksi sorotan (tombol Lapor, tombol kamera) dan angka atau ikon penting **di atas hijau tua**. Lime tidak pernah dipakai sebagai warna teks di latar terang. Teks di atas lime selalu hijau tua.
- **Mint (`mint`)** untuk latar area atas halaman warga, latar menu aktif, dan cincin fokus kolom isian.
- **Kuning mentega (`butter`)** hanya untuk badge tier (misalnya "Penjaga Lingkungan") dan label "Baru". Jangan dipakai di tempat lain supaya tetap terasa spesial.
- **Merah (`danger`)** hanya untuk tombol tolak/hapus di dashboard petugas dan pesan error.
- **Satu tombol utama per layar.** Aksi lain memakai tombol outline atau link.

### Status laporan

Status selalu tampil sebagai badge berisi **ikon + tulisan**, tidak pernah warna saja, supaya tetap jelas bagi pengguna buta warna dan saat layar HP silau.

| Status | Arti | Ikon Phosphor | Token |
| --- | --- | --- | --- |
| Menunggu dicek | Sudah terkirim, belum diperiksa petugas | `ph-clock` | `menunggu-bg` / `menunggu-fg` |
| Diverifikasi | Petugas menyatakan laporan valid | `ph-shield-check` | `diverifikasi-bg` / `diverifikasi-fg` |
| Diproses | Sedang ditangani petugas | `ph-truck` | `diproses-bg` / `diproses-fg` |
| Tuntas | Selesai ditangani, ada foto bukti | `ph-check-circle` | `tuntas-bg` / `tuntas-fg` |
| Ditolak | Tidak valid (dengan alasan) | `ph-x-circle` | `ditolak-bg` / `ditolak-fg` |

## Huruf

- **Gabarito** (tebal 700) untuk judul dan angka besar.
- **Hanken Grotesk** untuk semua teks isi, label, dan tombol.
- Teks isi dan kolom isian **16px**. Kolom isian yang lebih kecil membuat HP (terutama iPhone) nge-zoom otomatis.
- Ukuran paling kecil **12px**, hanya untuk waktu, label badge, dan teks bantuan.
- Judul halaman 24px di HP dan 32px di desktop. Judul bagian 18px di HP dan 22px di desktop.

## Jarak dan sudut

Jarak hanya memakai skala bawaan Bootstrap. Jangan menulis angka jarak sendiri.

| Bootstrap | Ukuran | Dipakai untuk |
| --- | --- | --- |
| `1` (mis. `gap-1`) | 4px | ikon ke teks di badge |
| `2` (mis. `gap-2`) | 8px | antar baris di dalam kartu |
| `3` (mis. `p-3`) | 16px | isi kartu, tepi layar HP, antar kartu |
| `4` (mis. `mb-4`) | 24px | antar bagian halaman di HP |
| `5` (mis. `mb-lg-5`) | 48px | antar bagian halaman di desktop |

Makin besar elemennya, makin bulat sudutnya:

| Elemen | Sudut | Class |
| --- | --- | --- |
| Tombol, badge, chip | pill | `rounded-pill` |
| Kolom isian | 12px | `rounded-3` |
| Kartu daftar, kartu laporan | 16px | `rounded-4` |
| Kartu utama (kartu poin) | 24px | `rounded-5` |

Tombol dan kolom isian tingginya minimal **48px** supaya mudah ditekan jempol.

## Ikon

Pakai **Phosphor Icons** saja, jangan campur dengan set lain.

- Versi biasa (`ph`) untuk hampir semua ikon.
- Versi isi (`ph-fill`) untuk menu navigasi yang sedang aktif.
- Versi tebal (`ph-bold`) untuk ikon di dalam tombol dan badge.
- Ukuran 20px di tombol dan teks, 24px di navigasi.

## Navigasi

Semua pengguna yang sudah login memakai **satu kerangka yang sama**: navigasi bawah di HP dan sidebar di desktop. **Isi menunya menyesuaikan peran**, dan tiap peran tidak melihat menu peran lain.

| Siapa | HP (di bawah 992px) | Desktop (992px ke atas) |
| --- | --- | --- |
| Pengunjung (belum login) | Navbar atas dengan tombol menu (dilipat) | Navbar atas: Tentang, Peta, Statistik, Peringkat, tombol Masuk |
| Warga | Navigasi bawah: Beranda, Peta, tombol kamera (Lapor) di tengah, Laporanku, Poin. Profil lewat avatar di kanan atas | Sidebar: tombol Lapor lime, lalu Beranda, Peta, Laporanku, Poin & Hadiah, Peringkat, Profil |
| Relawan (target tambahan) | Sama seperti warga; "Saring laporan" dibuka dari Beranda | Sama seperti warga + menu "Saring laporan" |
| Petugas | Navigasi bawah: Ringkasan, Laporan, Akun | Sidebar: Ringkasan, Daftar laporan |

- Navigasi bawah maksimal 5 item.
- Peringkat dibuka dari tab di halaman Poin dan dari kartu di Beranda. Peta sebaran petugas ada di halaman Ringkasan.
- Menu yang fiturnya belum dibuat tidak ditampilkan.
- Karena ini web, halaman dengan navigasi bawah wajib diberi ruang kosong di bawah supaya konten terakhir tidak tertutup dan tidak bentrok dengan bar browser iPhone.
- Di desktop, isi halaman dibatasi lebarnya (`container`), tidak melebar sampai ujung layar.
- Di HP, tabel di dashboard petugas berubah menjadi daftar kartu.

## Daftar cek sebelum halaman dianggap selesai

- Dicek di lebar HP (sekitar 375px) dulu, baru desktop.
- Hanya ada satu tombol utama.
- Semua warna memakai token di sini, tidak ada kode warna baru.
- Status laporan berupa badge ikon + tulisan.
- Kolom isian punya label di atas dan pesan error yang jelas.
- Teks tidak ada yang lebih kecil dari 12px.
- Tombol dan kolom isian minimal 48px.

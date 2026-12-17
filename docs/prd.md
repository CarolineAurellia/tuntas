# Tuntas — PRD (Product Requirements Document)

> Versi: v6, 14 Desember 2026 (disesuaikan dengan aplikasi yang sudah jadi dan online di https://tuntas.net)
> Versi sebelumnya: draf v5, 30 November 2026
> Lomba: Web Application Techcomfest 2027 — Sub-Tema 1, Smart Governance & Public Service (SDG 16)
> Mitra yang dibayangkan: Dinas Lingkungan Hidup Kota Semarang (di tampilan disebut "petugas")
> Stack: Laravel 13 (Blade) + PHP 8.5 + Bootstrap 5.3 + Phosphor Icons + Leaflet. AI foto memakai Google Gemini. Database SQLite saat pengembangan, MySQL di hosting
> Hosting: cPanel JogjaHost, domain https://tuntas.net, pembaruan lewat Git Version Control + `.cpanel.yml`
> Repositori: https://github.com/CarolineAurellia/tuntas
> Tampilan: ikuti `docs/design-system.md`. Jika ada yang bertentangan soal tampilan, design system yang berlaku

## 0. Ringkasan

Tuntas adalah web untuk melaporkan masalah sampah di ruang publik Kota Semarang memakai foto, AI, dan GPS. Setiap laporan bisa dilacak, didukung warga lain, dinilai relawan, diputuskan petugas, dan dipertanggungjawabkan secara terbuka lewat peta dan statistik publik. Laporan baru bisa ditandai tuntas jika petugas melampirkan foto bukti. Warga yang berkontribusi mendapat poin, gelar, dan peringkat, lalu bisa menukar poin dengan hadiah.

- **Batas pengumpulan karya:** 18 Desember 2026 pukul 23.59 WIB (target internal: 17 Desember)
- **Yang dikumpulkan:** video demo, tautan GitHub, dan tautan hosting
- **Data dummy:** laporan contoh, katalog hadiah, akun demo (dengan NIK palsu yang strukturnya valid), penilaian relawan contoh
- **Sudah berfungsi penuh:** registrasi + verifikasi NIK + OTP email, login 3 peran, kirim laporan dengan AI, cek laporan ganda, dukung laporan, 4 tahap penanganan petugas, poin, gelar, peringkat, tukar hadiah, pengajuan relawan, penilaian relawan

### Arti label status

- **Selesai:** sudah dibuat dan berjalan di https://tuntas.net
- **Sebagian:** sudah ada, tetapi berbeda dari rencana awal (perbedaannya dicatat)
- **Nanti:** tidak dikerjakan untuk lomba, cukup disebut sebagai rencana pengembangan
- **Tidak dibuat:** sengaja tidak dibuat (alasannya dicatat)

## 1. Masalah, solusi, dan pembeda

### Masalah

Aduan sampah di ruang publik seperti tumpukan liar, sampah di saluran air, sampah berserakan di fasilitas umum, dan tempat sampah umum yang rusak sering tidak jelas tindak lanjutnya. Warga tidak tahu laporannya diproses atau tidak. Instansi sulit memetakan sebaran masalah dan membuktikan kinerjanya kepada publik. Di lapangan, pembagian tugas petugas sering tidak jelas, sehingga laporan bisa tidak ada yang menangani.

### Solusi

Tuntas menghubungkan warga, relawan, dan petugas kebersihan Kota Semarang. Warga melapor cukup dengan foto, AI mengisi jenis sampah, dan warga lain bisa mendukung laporan yang sama. Relawan membantu menyaring laporan baru, petugas memutuskan dan menangani dalam 4 tahap yang jelas, dan laporan baru bisa ditandai tuntas dengan foto bukti. Publik bisa memantau semuanya lewat peta dan statistik. Poin, gelar, peringkat, dan hadiah mendorong warga terus berpartisipasi.

### Enam pilar pembeda (masukan dosen)

| Pilar | Wujud di Tuntas | Status |
| --- | --- | --- |
| **Verifikasi** | Registrasi dengan NIK (format, tanggal lahir, dan jenis kelamin dicek; satu NIK satu akun) + OTP email; verifikasi lanjutan foto KTP + swafoto untuk calon relawan | Selesai |
| **Kolaborasi** | Warga lain mendukung laporan yang sama (halaman Bantu dukung); relawan menilai laporan baru sebelum petugas memutuskan | Selesai |
| **Gamifikasi** | Poin, gelar, peringkat 3 periode, tukar hadiah | Selesai (lencana tidak dibuat) |
| **Presentasi** | Peta laporan, timeline status, foto sebelum–sesudah | Selesai |
| **Transparansi** | Statistik publik termasuk jumlah dan alasan penolakan, cara laporan tuntas, riwayat setiap perubahan status | Selesai |
| **Otomatisasi** | AI (Gemini) mengisi jenis sampah dan deskripsi dari foto; deteksi laporan ganda dari foto, titik, dan kategori | Selesai |

### Pembeda dari kanal aduan yang sudah ada

- **SILAMPAH (Dinas Lingkungan Hidup Kota Semarang):** aplikasi lapor sampah resmi, tetapi menurut penelitian Undip (2024) aplikasinya mengalami kendala sejak 2019 sehingga tidak dapat digunakan lagi. Sumber: https://ejournal3.undip.ac.id/index.php/jpgs/article/view/43453
- **Lapor Semar (dulu Lapor Hendi, terhubung ke SP4N-LAPOR!):** kanal aduan umum Pemkot untuk semua jenis masalah, bukan khusus sampah
- **Tuntas:** khusus sampah ruang publik, dengan enam pilar di atas

## 2. Peran pengguna

| Peran | Siapa | Bisa apa | Status |
| --- | --- | --- | --- |
| Pengunjung | Siapa saja, tanpa login | Melihat landing page, peta, statistik, peringkat | Selesai |
| Warga | Pengguna terdaftar yang lolos verifikasi NIK dan OTP email | Melapor, menghapus laporan sendiri yang belum dicek, mendukung laporan, melacak status, mengumpulkan dan menukar poin, mengelola profil, mengajukan diri menjadi relawan | Selesai |
| Relawan | Warga yang memenuhi syarat (bagian 6) dan pengajuannya disetujui petugas | Semua kemampuan warga, ditambah menilai laporan Menunggu dicek (Layak / Tidak layak), melihat riwayat penilaian, dan membatalkan penilaian selama petugas belum memutuskan. Keputusan akhir tetap di petugas | Selesai |
| Petugas | Petugas UPT kebersihan kecamatan. Akun dibuat lewat seeder | Menangani laporan di wilayahnya dalam 4 tahap, memeriksa pengajuan relawan, memantau akurasi relawan, memproses klaim hadiah | Selesai |

Di akun demo, petugas hanya melihat laporan di wilayah unitnya, yaitu Kecamatan Tembalang (`config('demo.unit.district')`). Antrean relawan berisi laporan Menunggu dicek dari semua kecamatan.

## 3. Daftar fitur dan status

| Fitur | Status | Catatan |
| --- | --- | --- |
| Registrasi dengan NIK + username, verifikasi email (OTP) | Selesai | Kirim ulang kode dengan jeda 60 detik. Email dikirim dari `noreply@tuntas.net` |
| Login 3 peran (warga, relawan, petugas) | Selesai | Setelah login, diarahkan sesuai peran; batas percobaan login |
| Lupa password (reset lewat email) | Nanti | Belum dibuat; password bisa diganti di Profil setelah login |
| Lapor: foto, jenis sampah dari AI, lokasi GPS + patokan, deskripsi | Selesai | AI mengisi jenis sampah dan deskripsi. Kalau AI gagal, jenis sampah dipilih manual |
| Deteksi laporan ganda | Selesai | Foto yang sama persis, titik ≤ 20 m (apa pun jenisnya), atau jenis sama dalam radius 50 m |
| Hapus laporan sendiri selama belum dicek | Selesai | Untuk laporan yang salah kirim |
| Dukung laporan | Selesai | Hanya laporan berstatus Diverifikasi. Ada halaman Bantu dukung |
| Laporanku + timeline status | Selesai | |
| Petugas: 4 tahap penanganan | Selesai | Cek laporan → Siap diproses → Diproses → Tuntas, ditambah tab Ditolak dan Semua laporan |
| Keterangan penyelesaian: "Ditangani petugas" atau "Sudah bersih saat dicek" | Selesai | Agar statistik kinerja jujur |
| Riwayat status (audit trail) | Selesai | Tercatat otomatis |
| Peta laporan | Selesai | Data fasilitas (TPS, bank sampah) tidak dibuat |
| Statistik publik | Selesai | Termasuk jumlah dan alasan penolakan |
| Poin + katalog hadiah + klaim | Selesai | Klaim diproses petugas: ambil di kantor UPT atau pulsa dikirim |
| Gelar | Selesai | Lihat bagian 5 |
| Peringkat bulan ini, tahun ini, sepanjang masa | Selesai | Menampilkan username + gelar, tidak pernah nama asli |
| Landing page | Selesai | Halaman Tentang tidak dibuat; isinya digabung ke landing page |
| Profil (foto, data akun, ganti password) | Selesai | |
| Relawan: pengajuan, verifikasi KTP + swafoto, penilaian, akurasi | Selesai | 1 relawan menilai, petugas memutuskan |
| Riwayat penilaian relawan + batalkan penilaian | Selesai | |
| Tab Relawan aktif di petugas | Selesai | Jumlah penilaian dan akurasi tiap relawan |
| Lencana | Tidak dibuat | Gelar dan peringkat dianggap cukup untuk lomba |
| Username tampil di laporan publik | Tidak dibuat | Kolom `show_public_profile` sudah ada, belum dipakai |
| Relawan versi lengkap (2–3 relawan per laporan, laporan uji) | Nanti | |
| Pencabutan status relawan otomatis jika akurasi < 70% | Nanti | Saat ini petugas bisa membatalkan persetujuan secara manual |
| Notifikasi | Nanti | |
| Misi komunitas per kecamatan | Nanti | |
| Peringkat antar-UPT/kecamatan | Nanti | |
| Panel admin terpisah | Nanti | Untuk sekarang digabung ke peran petugas |
| Integrasi verifikasi NIK ke Dukcapil | Nanti | Butuh kerja sama resmi |
| Pengaburan wajah/plat nomor otomatis | Nanti | |
| Forum/feed komunitas | Tidak dibuat | Tuntas adalah layanan publik, bukan media sosial |

### User story dan kriteria selesai

1. **Sebagai warga, saya ingin mendaftar dengan NIK supaya akun saya terverifikasi.**
   - Selesai jika: form registrasi berisi nama, username, NIK, tanggal lahir, jenis kelamin, email, password, dan centang persetujuan; NIK yang formatnya salah, tidak cocok dengan tanggal lahir/jenis kelamin, atau sudah terdaftar ditolak dengan pesan yang jelas di dekat kolomnya; username unik; akun aktif setelah kode OTP email dimasukkan.
2. **Sebagai pengguna, saya ingin login dan masuk ke halaman sesuai peran.**
   - Selesai jika: warga dan relawan masuk ke Beranda, petugas ke Ringkasan; warga tidak bisa membuka halaman petugas dan sebaliknya; warga biasa tidak bisa membuka halaman penilaian relawan.
3. **Sebagai warga, saya ingin memotret masalah sampah dan mengirim laporan.**
   - Selesai jika: foto dari kamera atau galeri; AI mengisi jenis sampah dan deskripsi yang bisa diubah; lokasi terisi dari GPS, pin bisa digeser, tampilan satelit, alamat bisa diedit; patokan wajib; sistem mengecek laporan ganda sebelum menyimpan; laporan tersimpan dengan status Menunggu dicek dan nomor laporan.
4. **Sebagai warga, saya ingin mendukung laporan yang sudah ada.**
   - Selesai jika: tombol Dukung ada di detail laporan, halaman Bantu dukung, dan peringatan laporan ganda; satu akun hanya sekali per laporan; tidak bisa mendukung laporan sendiri; jumlah dukungan bertambah dan terlihat.
5. **Sebagai warga, saya ingin melacak laporan saya.**
   - Selesai jika: daftar laporan dengan filter status; detail menampilkan timeline lengkap (waktu, unit petugas, catatan, foto bukti) dan alasan penolakan jika ditolak; laporan yang belum dicek bisa dihapus.
6. **Sebagai relawan, saya ingin membantu menyaring laporan baru.**
   - Selesai jika: daftar laporan Menunggu dicek milik orang lain tampil acak tanpa identitas pelapor; relawan memilih Layak atau Tidak layak (dengan alasan), bisa menyarankan jenis sampah lain dan menandai duplikat; riwayat penilaian menampilkan Menunggu petugas, Sesuai, dan Tidak sesuai; penilaian bisa dibatalkan selama petugas belum memutuskan; akurasi dihitung dari penilaian yang sudah diputuskan.
7. **Sebagai petugas, saya ingin memverifikasi laporan masuk.**
   - Selesai jika: laporan dibagi per tahap; laporan "kemungkinan duplikat" ditandai; kotak Saran relawan tampil; tombol Valid dan Tolak; Tolak wajib memilih alasan (dan menautkan laporan asli jika duplikat); Valid mengubah status menjadi Diverifikasi dan memberi pelapor +10 poin; penilaian relawan otomatis ditandai sesuai atau tidak sesuai.
8. **Sebagai petugas, saya ingin memperbarui penanganan.**
   - Selesai jika: status bisa diubah ke Diproses lalu Tuntas; Tuntas wajib foto bukti dan keterangan penyelesaian; pelapor mendapat +5 poin; setiap perubahan tercatat di riwayat.
9. **Sebagai warga atau pengunjung, saya ingin melihat peta.**
   - Selesai jika: titik laporan berwarna sesuai status; klik titik menampilkan detail singkat dan jumlah dukungan; laporan Menunggu dicek dan Ditolak tidak tampil di peta publik.
10. **Sebagai pengunjung, saya ingin melihat statistik penanganan.**
    - Selesai jika: tampil angka dan grafik sesuai bagian 16, termasuk jumlah ditolak per alasan, cara laporan tuntas, per kecamatan, dan per bulan.
11. **Sebagai warga, saya ingin mengumpulkan poin dan menukarnya dengan hadiah.**
    - Selesai jika: saldo dan total poin terkumpul tampil; hadiah bisa ditukar jika saldo cukup dan stok tersedia; kode klaim muncul di riwayat; klaim yang belum diproses bisa dibatalkan dan poin kembali.
12. **Sebagai warga, saya ingin naik gelar.**
    - Selesai jika: gelar dihitung otomatis setiap poin bertambah; gelar tampil di Beranda, Profil, dan Peringkat; Beranda menampilkan progres ke gelar berikutnya.
13. **Sebagai warga atau pengunjung, saya ingin melihat peringkat.**
    - Selesai jika: tab Bulan ini, Tahun ini, Sepanjang masa; filter kecamatan; menampilkan username dan gelar, tidak pernah nama asli; posisi pengguna yang login disorot.

## 4. Verifikasi pengguna

### Verifikasi dasar, untuk semua warga (Selesai)

**Isian registrasi:** nama lengkap sesuai KTP, username, NIK, tanggal lahir, jenis kelamin, email, password, centang persetujuan penggunaan NIK.

**Pengecekan otomatis oleh sistem:**
1. NIK tepat 16 digit angka
2. Digit 7–12 (DDMMYY) cocok dengan tanggal lahir yang diisi; untuk perempuan, tanggal lahir di NIK ditambah 40
3. Jenis kelamin cocok dengan aturan +40 di atas
4. Kode wilayah (digit 1–6) ada di daftar kode wilayah resmi **seluruh Indonesia**, tidak dibatasi Kota Semarang. Pendatang, mahasiswa rantau, dan pekerja dari luar daerah tetap bisa mendaftar dan melapor. Yang menentukan wilayah laporan adalah titik lokasi laporan, bukan alamat KTP
5. NIK belum pernah terdaftar (satu NIK satu akun)
6. Email terverifikasi lewat kode OTP

**NIK percobaan untuk juri** (lahir 15 Agustus 2000): laki-laki `3374011508000001`, perempuan `3374015508000001`. Jika sudah dipakai, ganti 4 digit terakhir. Daftar lengkap ada di README.

Keterbatasan (disampaikan jujur ke juri): nama dan NIK tidak bisa dicocokkan otomatis tanpa akses Dukcapil. Pengecekan format menyaring spam iseng. Pencocokan nama–NIK dilakukan manual pada verifikasi lanjutan.

### Verifikasi lanjutan, hanya untuk calon relawan (Selesai)

- Unggah foto KTP + swafoto memegang KTP, pilih kecamatan, dan tulis motivasi singkat (opsional)
- Petugas mencocokkan nama, NIK, dan wajah secara manual, lalu menyetujui atau menolak dengan alasan: foto KTP tidak jelas, data berbeda dengan akun, wajah tidak sesuai, atau alasan lain
- Keputusan bisa dibatalkan petugas; jika persetujuan dibatalkan, status relawan dicabut
- Foto disimpan di folder privat server yang tidak bisa dibuka lewat web; hanya petugas yang bisa melihatnya lewat halaman pengajuan
- **Perbedaan dari rencana:** rencana awal menghapus foto setelah diputuskan. Saat ini foto masih disimpan supaya keputusan bisa dibatalkan. Penghapusan otomatis setelah jangka waktu tertentu masuk rencana pengembangan

### Perlindungan data NIK (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi)

- Persetujuan eksplisit saat registrasi, dengan penjelasan NIK dipakai untuk apa
- NIK disimpan **terenkripsi** (fitur enkripsi Laravel); untuk cek keunikan dipakai **hash** NIK
- NIK selalu ditampilkan tersamar, misalnya `3374••••••••0003`, termasuk di profil pemiliknya
- Hanya petugas yang dapat melihat nama asli; tidak ada peran yang melihat NIK utuh di tampilan
- Relawan tidak melihat identitas pelapor
- Demo hanya memakai NIK palsu yang strukturnya valid

## 5. Gamifikasi

Prinsip: **hargai ketepatan dan dampak, bukan banyaknya laporan.** Tidak ada streak harian untuk melapor, karena mendorong laporan yang diada-adakan.

### Poin

| Kejadian | Poin |
| --- | --- |
| Laporan diverifikasi petugas | +10 |
| Laporan tuntas ditangani | +5 |
| Mendukung laporan yang sudah diverifikasi | +1 (maksimal 5 per hari) |
| Laporan ditolak | 0 |
| Menukar hadiah | dikurangi sesuai harga hadiah |
| Klaim hadiah dibatalkan | poin dikembalikan ke saldo |

Ada dua angka poin:
- **Saldo poin:** bisa berkurang saat menukar hadiah
- **Total poin terkumpul:** tidak pernah berkurang, dipakai untuk menentukan gelar, sehingga menukar hadiah tidak membuat gelar turun. Poin yang dikembalikan dari klaim batal tidak dihitung sebagai poin baru

**Akurasi laporan** = laporan valid (Diverifikasi, Diproses, Tuntas) ÷ laporan yang sudah diputuskan petugas (valid + Ditolak).

### Gelar

Di tampilan selalu disebut **gelar**. Di database disimpan sebagai angka di kolom `tier`.

| Gelar | Syarat |
| --- | --- |
| Warga Peduli | Baru mendaftar |
| Pelapor Aktif | Total poin ≥ 50 |
| Penjaga Lingkungan | Total poin ≥ 150 dan akurasi ≥ 70% |
| Relawan Tuntas | Total poin ≥ 300, akurasi ≥ 80%, akun ≥ 30 hari |

Gelar tampil di Beranda, Profil, dan Peringkat. Beranda menampilkan progres ke gelar berikutnya. Gelar tidak sama dengan peran relawan: syarat menjadi relawan ada di bagian 6.

### Peringkat

- Tiga tab: **Bulan ini**, **Tahun ini**, **Sepanjang masa**
- Urutan berdasarkan **jumlah laporan yang Tuntas** dalam periode itu; jika sama, dibandingkan total poin
- Menampilkan username + gelar, **tidak pernah nama asli**
- Filter per kecamatan (kecamatan pelapor = kecamatan yang paling sering ia laporkan)
- Dapat dilihat publik tanpa login; posisi pengguna yang login disorot

### Dukung laporan

- Hanya laporan berstatus **Diverifikasi** (sudah valid, belum dikerjakan) yang bisa didukung
- Satu akun hanya bisa mendukung satu laporan sekali; tidak bisa mendukung laporan sendiri
- Tombol dukung muncul di detail laporan, halaman **Bantu dukung**, dan peringatan laporan ganda
- Jumlah dukungan tampil di laporan dan membantu petugas menentukan prioritas
- Publik hanya melihat jumlahnya, bukan siapa yang mendukung

### Hadiah

Katalog hadiah generik tanpa merek (rulebook melarang unsur promosi): sedotan bambu (40), bibit tanaman (50), tas belanja kain (80), pulsa Rp10.000 (100), botol minum lipat (120, stok habis untuk contoh), tumbler (150), voucher makan UMKM (200), kaos Tuntas (250).

- **Ambil di kantor UPT:** warga memilih kecamatan pengambilan. Petugas menandai "Siap diambil", lalu "Sudah diambil" setelah mencocokkan kode klaim. Batas pengambilan 14 hari; lewat dari itu klaim batal otomatis dan poin kembali
- **Pulsa:** warga mengisi nomor HP, petugas menandai "Terkirim"
- Warga bisa membatalkan klaim yang masih disiapkan; petugas juga bisa membatalkan dengan alasan

## 6. Relawan (Selesai)

### Syarat mendaftar

- Minimal **15 laporan Tuntas**
- **Tingkat tuntas ≥ 85%** (laporan Tuntas ÷ laporan Tuntas + Ditolak)
- Lolos verifikasi lanjutan (foto KTP + swafoto) yang diperiksa petugas

Warga yang belum memenuhi syarat melihat progresnya di halaman Jadi relawan.

### Tugas

- Menilai laporan Menunggu dicek: **Layak** / **Tidak layak** + alasan (alasan sama dengan daftar penolakan petugas)
- Menyarankan jenis sampah lain jika AI atau pelapor salah
- Menandai kemungkinan duplikat dengan nomor laporan aslinya
- Menulis catatan untuk petugas (opsional)

Relawan **tidak bisa** menolak atau menyelesaikan laporan secara final. Penilaiannya tampil sebagai kotak **Saran relawan** di detail laporan petugas.

### Hasil penilaian dan akurasi

- Saat petugas memutuskan (Valid atau Tolak), setiap penilaian relawan untuk laporan itu otomatis ditandai **Sesuai** atau **Tidak sesuai**
- **Akurasi relawan** = penilaian Sesuai ÷ penilaian yang sudah diputuskan petugas. Penilaian yang masih menunggu tidak dihitung. Jika belum ada yang diputuskan, akurasi belum ditampilkan
- **Riwayat penilaian** punya tab Semua, Menunggu petugas, Sesuai, dan Tidak sesuai. Laporan yang dihapus pelapor ditandai dan tidak dihitung
- Penilaian bisa **dibatalkan** selama petugas belum memutuskan; laporan kembali ke daftar nilai relawan
- Petugas memantau semua relawan di tab **Relawan aktif**: jumlah dinilai, sudah diputuskan, menunggu, dan akurasi

### Pengaman terhadap relawan usil

- Urutan laporan **diacak per relawan**; relawan tidak bisa memilih laporan tertentu
- Tidak bisa menilai laporan sendiri dan tidak melihat identitas pelapor
- Satu laporan hanya bisa dinilai sekali oleh relawan yang sama
- Semua penilaian tercatat (siapa, kapan, apa)
- Petugas bisa membatalkan persetujuan relawan, sehingga status relawannya dicabut. Karena satu NIK satu akun, akun yang diblokir tidak bisa dibuat ulang

**Rencana pengembangan:** pencabutan otomatis jika akurasi < 70%, satu laporan dinilai 2–3 relawan, dan laporan uji yang jawabannya sudah diketahui petugas.

## 7. Aturan bisnis laporan

- **Status:** Menunggu dicek → Diverifikasi → Diproses → Tuntas, atau Menunggu dicek → Ditolak
- **Penolakan** wajib disertai alasan dari daftar tetap: Duplikat laporan lain (wajib menautkan laporan asli) · Bukan di ruang publik · Foto tidak jelas atau bukan masalah sampah · Lokasi tidak ditemukan · Alasan lain (wajib catatan)
- **Status Tuntas** wajib disertai foto bukti dan **keterangan penyelesaian**:
  - **Ditangani petugas:** petugas yang membersihkan
  - **Sudah bersih saat dicek:** lokasi sudah bersih saat petugas datang (dibersihkan warga, terbawa hujan, dan sebagainya). Foto kondisi saat dicek tetap wajib, supaya petugas tidak asal memilih tanpa datang
  - Statistik publik memisahkan keduanya. Pelapor tetap mendapat poin pada keduanya karena laporannya valid
- **Hapus laporan:** pelapor bisa menghapus laporannya sendiri selama masih Menunggu dicek, misalnya salah kirim. Foto ikut dihapus
- **Batas laporan:** maksimal 10 laporan per akun per hari (anti-spam)
- **Foto:** format JPG/PNG/WebP, maksimal 5 MB per foto, dicek benar-benar gambar. Foto laporan yang belum diverifikasi hanya bisa dibuka pelapor, relawan, dan petugas
- **Hadiah:** tidak bisa diklaim jika saldo kurang atau stok habis; klaim mengurangi saldo dan stok sekaligus
- **Nomor laporan** dibuat otomatis, misalnya TN-20261205-0012
- **Wilayah** dicatat per kecamatan (16 kecamatan di Kota Semarang) dan kelurahan
- **Lingkup:** hanya lokasi ruang publik. TPS dan pembakaran sampah tidak termasuk
- **Jenis sampah (juga label AI):** Tumpukan sampah liar · Sampah di saluran air/sungai · Sampah berserakan di fasilitas umum · Tempat sampah umum rusak atau kurang. Pilihan "Lainnya" dihapus supaya setiap laporan jelas jenisnya
- **Lokasi:** pin GPS (peringatan jika akurasi > ±30 m), pin bisa digeser, tampilan satelit, alamat otomatis yang bisa diedit, **patokan wajib**, foto suasana sekitar opsional

### Laporan ganda

- Saat mengirim, sistem mengecek laporan aktif (Menunggu dicek, Diverifikasi, Diproses) yang:
  - fotonya **sama persis** (sidik foto sama), di mana pun titiknya
  - titiknya **hampir berimpit (≤ 20 m)**, apa pun jenisnya
  - jenisnya **sama dalam radius 50 m**
- Warga memilih mendukung laporan itu atau tetap mengirim
- Laporan yang tetap dikirim diberi tanda "Kemungkinan duplikat" di halaman petugas
- Petugas yang menolak sebagai duplikat wajib menautkan laporan asli
- Laporan duplikat tidak dihitung di statistik dan tidak mendapat poin

### Kondisi gagal dan cara menanganinya

| Kondisi | Yang terjadi |
| --- | --- |
| AI gagal (error, timeout, kuota habis, key belum diisi) | Muncul pesan untuk memilih jenis sampah manual; form tetap bisa dikirim |
| Izin lokasi ditolak / GPS tidak tersedia | Peta dibuka di pusat Kota Semarang; warga menaruh pin secara manual |
| Akurasi GPS buruk (> ±30 m) | Peringatan untuk menggeser pin ke titik yang tepat |
| Foto terlalu besar atau format salah | Pesan error di dekat kolom foto, menyebut batas ukuran dan format |
| Sudah mencapai batas laporan harian | Pesan bahwa batas 10 laporan per hari tercapai |
| Email OTP tidak masuk | Tombol "Kirim ulang kode" (jeda 60 detik) |
| Status laporan sudah diubah petugas lain | Pesan untuk memuat ulang halaman; aksi tidak dijalankan dua kali |
| Relawan membatalkan penilaian setelah petugas memutuskan | Ditolak dengan pesan bahwa petugas sudah memutuskan |

### AI identifikasi

- Memakai **Google Gemini** (vision), dipanggil dari server Laravel; API key disimpan di `.env` dan tidak pernah masuk repositori
- Output JSON terstruktur: jenis sampah (hanya dari 4 pilihan resmi), tingkat keyakinan, apakah foto berisi masalah sampah, tingkat keparahan (ringan/sedang/berat), saran deskripsi
- Hasil AI hanya saran; warga mengonfirmasi atau mengganti. Jenis sampah dari AI disimpan terpisah (`ai_category`) untuk dibandingkan
- Jika AI gagal, form tetap bisa diisi manual

## 8. Hak akses data

| Data | Pemilik akun | Relawan | Petugas | Publik |
| --- | --- | --- | --- | --- |
| Nama asli | Ya | Tidak | Ya | Tidak |
| NIK | Tersamar | Tidak | Tersamar | Tidak |
| Username + gelar | Ya | Ya | Ya | Di peringkat |
| Email | Ya | Tidak | Ya | Tidak |
| Foto KTP + swafoto pengajuan relawan | Tidak ditampilkan lagi | Tidak | Ya | Tidak |
| Nomor, foto, jenis, deskripsi laporan | Ya | Ya, untuk laporan yang dinilai | Ya | Ya, setelah Diverifikasi |
| Titik di peta, alamat, kecamatan, patokan | Ya | Ya | Ya | Ya, setelah Diverifikasi |
| Identitas pelapor | Ya | Tidak | Ya | Tidak |
| Status, timeline, catatan petugas, foto bukti | Ya | – | Ya | Ya |
| Nama petugas | Ya | – | Ya | Hanya unitnya, misalnya "Petugas UPT Kebersihan Tembalang" |
| Jumlah dukungan | Ya | Ya | Ya | Ya |
| Alasan penolakan | Ya | – | Ya | Hanya dalam bentuk jumlah per alasan |
| Penilaian relawan | Riwayat miliknya | Miliknya sendiri | Ya | Tidak |

- **Menunggu dicek:** hanya pelapor, relawan (tanpa identitas pelapor), dan petugas yang melihat
- **Ditolak:** isi laporan hanya untuk pelapor dan petugas; publik melihat jumlah laporan ditolak per kecamatan dan per bulan beserta rincian alasannya
- **Foto:** ada petunjuk agar tidak memotret wajah orang atau plat nomor; petugas boleh menolak foto yang tidak pantas

## 9. User flow

### Alur utama

```
WARGA                         RELAWAN                      PETUGAS
Daftar (NIK + username) → OTP email
  ↓
Login sebagai warga
  ↓
Foto masalah sampah
  ↓
AI isi jenis + deskripsi, GPS isi lokasi
  ↓
Tambah patokan
  ↓
Cek laporan ganda ── ada? → "Dukung laporan itu" (selesai di sini)
  ↓ tidak ada / tetap kirim
Kirim ──(Menunggu dicek)──→ Nilai: Layak / Tidak layak
                                  ↓ (saran relawan)
                                  └──────────────────→ Tahap 1: Cek laporan
                                                          ↓
                                                    Valid atau Tolak?
Lihat status Ditolak + alasan ←────────── Tolak ─────────┤
                              penilaian relawan          ↓ Valid
                              ditandai Sesuai /     Diverifikasi → warga +10 poin
                              Tidak sesuai               ↓
                                                    Tahap 2: Mulai proses
                                                          ↓
                                                    Tahap 3: kirim foto bukti
                                                          ↓
Lihat hasil, +5 poin, gelar naik? ←──────────────── Tahap 4: Tuntas

Setiap perubahan status tercatat dan masuk statistik publik + peringkat.
```

### Alur warga

1. Buka https://tuntas.net → landing page
2. Daftar (NIK, username, OTP email) atau masuk
3. Beranda (sapaan, saldo poin, gelar, progres gelar, ringkasan laporan, kabar terbaru, laporan di sekitar), lalu pilih menu:
   - **Lapor:** foto → AI → lokasi + patokan → deskripsi → cek ganda → kirim → nomor laporan
   - **Peta:** lihat titik laporan → klik titik → detail
   - **Laporanku:** daftar → detail → timeline status; hapus jika masih Menunggu dicek
   - **Bantu dukung:** daftar laporan terverifikasi di sekitar → dukung
   - **Poin & Hadiah:** saldo → pilih hadiah → tukar → kode klaim di riwayat
   - **Peringkat:** bulan ini / tahun ini / sepanjang masa
   - **Profil:** foto, data akun, NIK tersamar, gelar, ganti password
   - **Jadi relawan:** lihat syarat dan progres → ajukan dengan foto KTP + swafoto
4. Keluar

### Alur relawan

1. Masuk → Beranda (menu Nilai laporan ada di sidebar dan Beranda)
2. **Nilai laporan:** jumlah menunggu, dinilai hari ini, akurasi → buka laporan → Layak / Tidak layak + alasan, saran jenis, tanda duplikat, catatan → kirim
3. **Riwayat penilaian:** lihat hasil (Menunggu petugas, Sesuai, Tidak sesuai) → batalkan penilaian jika petugas belum memutuskan

### Alur petugas

1. Masuk → **Ringkasan** (antrean tugas, angka bulan ini, peta sebaran)
2. **Laporan**, Tahap 1 Cek laporan: periksa foto, patokan, lokasi, Saran relawan → Valid atau Tolak (pilih alasan)
3. Tahap 2 Siap diproses: Mulai proses saat berangkat (tombol navigasi ke lokasi)
4. Tahap 3 Diproses: unggah foto bukti + keterangan penyelesaian
5. Tahap 4 Tuntas
6. **Relawan:** periksa pengajuan (Perlu dicek, Disetujui, Ditolak) dan pantau akurasi di Relawan aktif
7. **Hadiah:** siapkan, serahkan, atau kirim pulsa; cari klaim lewat kode
8. **Akun:** pekerjaan menunggu dan laporan yang ditangani → Keluar

### Alur pengunjung (tanpa login)

Landing page → Peta / Statistik / Peringkat → Daftar untuk mulai melapor

## 10. Sitemap (halaman yang sudah jadi)

- **Publik:** Landing page · Peta · Statistik · Peringkat · Masuk · Daftar · Verifikasi kode OTP
- **Warga:** Beranda · Lapor · Laporanku · Detail laporan · Bantu dukung · Poin & Hadiah · Profil · Jadi relawan · Formulir pengajuan relawan
- **Relawan:** Nilai laporan · Detail penilaian · Riwayat penilaian
- **Petugas:** Ringkasan · Laporan (4 tahap + Ditolak + Semua) · Detail laporan · Relawan (Perlu dicek, Disetujui, Ditolak, Relawan aktif) · Detail pengajuan relawan · Hadiah (Perlu disiapkan, Menunggu diambil, Selesai) · Akun

Halaman Tentang tidak dibuat; masalah, solusi, dan cara kerja dijelaskan di landing page. Di tampilan, "Leaderboard" ditulis **Peringkat**.

Navigasi bawah warga di HP: Beranda · Peta · **Lapor** (tombol kamera di tengah) · Laporanku · Poin. Profil dibuka lewat avatar di kanan atas.

Petugas: sidebar desktop dan navigasi bawah HP berisi Ringkasan · Laporan · Hadiah · Relawan · Akun.

## 11. Isi & layout per halaman

### Pola layout umum

- **Semua halaman mobile-first** (dirancang untuk HP 375 px dulu, lalu dilebarkan ke desktop)
- **Halaman warga dan relawan:** navigasi bawah di HP, sidebar kiri di desktop
- **Halaman petugas:** kerangka sama, lebih padat; tabel berubah menjadi daftar kartu di HP
- **Halaman publik:** navbar atas dengan logo, Peta, Statistik, Peringkat, tombol Masuk; di HP menu dilipat
- **Komponen berulang:** badge status, kartu laporan, kartu angka, chip gelar, tombol dukung dengan jumlah, tab status dengan jumlah

### Publik

**1. Landing page:** hero "Laporkan sampah di sekitar Anda, pantau hingga tuntas" dengan tombol Lapor dan Lihat peta · empat langkah dari foto sampai tuntas · cuplikan peta · fitur unggulan · angka kecepatan penanganan · ajakan mendaftar · footer

**2. Peta:** peta penuh, filter status dan jenis, legenda warna; klik titik membuka detail singkat (foto, jenis, status, tanggal, jumlah dukungan)

**3. Statistik:** kartu angka (total, tuntas, diproses, ditolak, rata-rata waktu penanganan); grafik laporan per bulan; cara laporan tuntas; laporan per jenis; alasan laporan ditolak; tabel per kecamatan

**4. Peringkat:** tab Bulan ini / Tahun ini / Sepanjang masa; filter kecamatan; posisi, username, gelar, laporan tuntas, poin; tiga teratas ditonjolkan; posisi sendiri disorot

**5. Masuk:** email + password; kotak akun demo untuk juri

**6. Daftar + Verifikasi OTP:** isian lengkap dengan keterangan kenapa NIK diminta; pesan error spesifik di dekat kolom; lalu masukkan kode OTP dari email

### Warga

**7. Beranda:** sapaan, chip gelar, saldo poin, progres gelar, akurasi relawan (khusus relawan, jika sudah ada), ringkasan laporan per status, laporan terakhir, kabar terbaru, laporan di sekitar untuk didukung

**8. Lapor:** foto + pratinjau (petunjuk: hindari wajah/plat nomor) → hasil AI (jenis + deskripsi, bisa diubah) → lokasi (GPS, pin, satelit, alamat, patokan wajib, foto sekitar opsional) → kirim → cek ganda → layar sukses dengan nomor laporan

**9. Laporanku:** tab status; kartu (foto kecil, jenis, alamat, tanggal, badge, jumlah dukungan)

**10. Detail laporan:** foto, jenis, peta kecil, patokan, deskripsi, nomor; tombol Dukung; timeline status; foto sebelum–sesudah jika Tuntas; alasan penolakan jika Ditolak; tombol hapus jika masih Menunggu dicek

**11. Bantu dukung:** daftar laporan terverifikasi yang belum didukung, urut dari dukungan terbanyak

**12. Poin & Hadiah:** saldo + total poin + gelar; cara dapat poin; katalog hadiah (tombol nonaktif jika poin kurang atau stok habis); riwayat klaim dengan kode dan status

**13. Profil:** foto profil, nama, username, gelar, email, NIK tersamar, ringkasan laporan dan akurasi; ubah profil dan password; Keluar

**14. Jadi relawan:** syarat dan progres (laporan tuntas, tingkat tuntas); status pengajuan; formulir foto KTP + swafoto + kecamatan + motivasi

### Relawan

**15. Nilai laporan:** chip menunggu, dinilai hari ini, akurasi, dan Riwayat penilaian (semua bisa ditekan); daftar laporan untuk dinilai

**16. Detail penilaian:** foto, jenis, lokasi, patokan, deskripsi tanpa identitas pelapor; pilihan Layak / Tidak layak + alasan, saran jenis, nomor laporan asli jika duplikat, catatan

**17. Riwayat penilaian:** akurasi; tab Semua / Menunggu petugas / Sesuai / Tidak sesuai dengan penjelasan tiap tab; kartu berisi foto, penilaian Anda, keputusan petugas, dan tombol Batalkan penilaian

### Petugas

**18. Ringkasan:** antrean tugas (laporan perlu dicek, sedang diproses, dan lainnya), angka bulan ini, peta sebaran

**19. Laporan:** tab Tahap 1 Cek laporan · Tahap 2 Siap diproses · Tahap 3 Diproses · Tahap 4 Tuntas · Ditolak · Semua; pencarian dan saringan; tanda kemungkinan duplikat; jumlah dukungan; aksi cepat per baris

**20. Detail laporan:** foto, foto sekitar, data laporan, patokan, peta dengan tombol navigasi ke lokasi, info pelapor, jumlah dukungan, kotak **Saran relawan**; panel aksi sesuai status; riwayat

**21. Relawan:** tab Perlu dicek / Disetujui / Ditolak / Relawan aktif; detail pengajuan dengan foto KTP + swafoto, Setujui / Tolak + alasan, dan batalkan keputusan

**22. Hadiah:** tab Perlu disiapkan / Menunggu diambil / Selesai; saringan kecamatan; cari kode klaim; aksi Siap diambil, Serahkan, Kirim pulsa, Batalkan

**23. Akun:** profil petugas dan unit, pekerjaan menunggu, laporan yang ditangani, Keluar

## 12. ERD (struktur database yang dipakai)

| Tabel | Isinya |
| --- | --- |
| users | Akun warga, relawan, dan petugas, termasuk NIK terenkripsi, username, poin, gelar, status relawan |
| reports | Laporan sampah (soft delete) |
| report_logs | Riwayat setiap perubahan status |
| report_supports | Dukungan warga pada laporan |
| point_transactions | Catatan poin masuk dan keluar |
| reward_claims | Hadiah yang ditukar warga |
| volunteer_applications | Pengajuan menjadi relawan (foto KTP + swafoto) |
| volunteer_reviews | Penilaian relawan pada laporan |

Katalog hadiah disimpan sebagai konstanta di kode (`PointTransaction::REWARDS`), bukan tabel. Tabel fasilitas dan lencana dari rancangan awal tidak dibuat.

### Kode dbdiagram.io

```
Table users {
  id int [pk, increment]
  name varchar // nama lengkap sesuai KTP, hanya petugas yang melihat
  username varchar [unique]
  email varchar [unique]
  email_verified_at timestamp
  password varchar
  role varchar // warga | relawan | petugas
  nik_encrypted text // NIK terenkripsi
  nik_hash varchar [unique] // untuk cek satu NIK satu akun
  birth_date date
  gender varchar // L | P
  avatar varchar
  points int [default: 0] // saldo, bisa berkurang
  lifetime_points int [default: 0] // total terkumpul, dasar gelar
  tier int [default: 1] // gelar 1-4
  verification_level varchar [default: 'dasar'] // dasar | lanjutan
  is_volunteer boolean [default: false]
  volunteer_accuracy decimal // dihitung dari penilaian yang sudah diputuskan
  show_public_profile boolean [default: false] // belum dipakai
  created_at timestamp
}

Table reports {
  id int [pk, increment]
  code varchar [unique] // TN-20261205-0012
  user_id int [ref: > users.id]
  category varchar // tumpukan_liar | saluran_air | fasilitas_umum | tempat_sampah_rusak
  description text
  address varchar
  landmark varchar // patokan, wajib
  kelurahan varchar
  district varchar // kecamatan
  lat decimal
  lng decimal
  gps_accuracy int
  photo_path varchar
  photo_hash varchar // sidik foto untuk cek foto yang sama
  context_photo_path varchar // foto sekitar, opsional
  ai_category varchar
  ai_confidence int
  status varchar // menunggu | diverifikasi | diproses | tuntas | ditolak
  duplicate_of_id int [ref: > reports.id, null]
  handled_by int [ref: > users.id, null]
  reject_reason varchar // duplikat | bukan_publik | foto_tidak_jelas | lokasi_tidak_ditemukan | lainnya
  reject_note text
  completion_type varchar // ditangani_petugas | sudah_bersih
  completion_note text
  proof_path varchar // foto bukti
  supports_count int [default: 0]
  verified_at timestamp
  completed_at timestamp
  created_at timestamp
  deleted_at timestamp // laporan dihapus pelapor
}

Table report_logs {
  id int [pk, increment]
  report_id int [ref: > reports.id]
  user_id int [ref: > users.id, null] // petugas yang mengubah
  status varchar
  note text
  created_at timestamp
}

Table report_supports {
  id int [pk, increment]
  report_id int [ref: > reports.id]
  user_id int [ref: > users.id]
  created_at timestamp
  indexes {
    (report_id, user_id) [unique]
  }
}

Table point_transactions {
  id int [pk, increment]
  user_id int [ref: > users.id]
  report_id int [ref: > reports.id, null]
  type varchar // report_verified | report_completed | support_verified | reward_claim | reward_refund
  amount int // + masuk, - keluar
  description varchar
  created_at timestamp
}

Table reward_claims {
  id int [pk, increment]
  user_id int [ref: > users.id]
  reward_id int // kunci di PointTransaction::REWARDS
  reward_name varchar
  cost int
  code varchar [unique] // kode klaim
  method varchar // ambil | pulsa
  pickup_district varchar
  phone varchar
  status varchar // disiapkan | siap_diambil | selesai | dibatalkan
  handled_by int [ref: > users.id, null]
  ready_at timestamp
  expires_at timestamp // 14 hari setelah siap diambil
  completed_at timestamp
  cancelled_at timestamp
  cancel_reason varchar
  created_at timestamp
}

Table volunteer_applications {
  id int [pk, increment]
  user_id int [ref: > users.id]
  district varchar
  motivation varchar
  ktp_photo_path varchar // folder privat
  selfie_photo_path varchar // folder privat
  status varchar // menunggu | disetujui | ditolak
  reviewed_by int [ref: > users.id, null]
  reviewed_at timestamp
  reject_reason varchar // ktp_buram | data_beda | wajah_beda | lainnya
  reject_note varchar
  created_at timestamp
}

Table volunteer_reviews {
  id int [pk, increment]
  report_id int [ref: > reports.id]
  user_id int [ref: > users.id] // relawan
  verdict varchar // layak | tidak_layak
  reason varchar
  suggested_category varchar
  duplicate_code varchar
  note text
  agreed_by_officer boolean [null] // null = petugas belum memutuskan
  created_at timestamp
}
```

## 13. Design system

Seluruh aturan tampilan (warna, huruf, ikon, jarak, sudut, komponen, navigasi) ada di `docs/design-system.md`, dan cara memasangnya di Laravel + Bootstrap ada di `docs/bootstrap-setup.md`.

Aturan penulisan di tampilan:
- Bahasa Indonesia baku, menyapa pengguna dengan "Anda"
- Pihak yang menangani laporan selalu disebut **petugas**
- Tingkatan pengguna selalu disebut **gelar**

Nama status di tampilan dan di database:

| Tampilan | Nilai di database | Arti |
| --- | --- | --- |
| Menunggu dicek | `menunggu` | Laporan sudah terkirim, belum diperiksa petugas |
| Diverifikasi | `diverifikasi` | Petugas menyatakan laporan valid |
| Diproses | `diproses` | Sedang ditangani di lapangan |
| Tuntas | `tuntas` | Selesai ditangani, ada foto bukti |
| Ditolak | `ditolak` | Tidak valid, dengan alasan |

## 14. Data dummy (seeder)

- **Akun demo** (password semuanya `password`):
  - Warga: Budi `warga@tuntas.test` (pengguna baru) dan Siti `siti@tuntas.test` (pelapor aktif)
  - Relawan: Dewi `relawan@tuntas.test`, dengan riwayat penilaian contoh yang sudah diputuskan petugas sehingga akurasinya terhitung
  - Petugas: Hendra `petugas@tuntas.test`, unit Kecamatan Tembalang
- **Pengguna tambahan:** warga dengan username, poin, dan gelar beragam agar peringkat terlihat hidup
- **Laporan:** laporan di berbagai kecamatan, semua jenis dan status, lengkap dengan riwayat, dukungan, dan foto bukti
- **Klaim hadiah:** contoh di setiap status
- **Hadiah:** generik tanpa merek

## 15. Kebutuhan non-fungsional

Kriteria Fungsionalitas & Kinerja (bobot 30%) menilai akses lancar lewat tautan hosting, fitur tanpa bug fatal, serta kecepatan dan responsivitas.

| Aspek | Target | Status |
| --- | --- | --- |
| Akses | Bisa dibuka publik lewat https://tuntas.net dengan HTTPS | Selesai |
| Kecepatan | Halaman utama tampil < 3 detik di koneksi HP biasa | Selesai |
| Responsif | Rapi di lebar 375 px (HP), 768 px (tablet), 1440 px (laptop) | Selesai |
| Browser | Chrome dan Safari versi terbaru, Android dan iOS | Selesai |
| Keamanan | Password di-hash; proteksi CSRF; validasi semua input di server; NIK terenkripsi; API key dan password email di `.env` (tidak masuk repositori); batas percobaan (rate limit) pada login, daftar, OTP, lapor, dukung, tukar hadiah, dan pengajuan relawan; file upload dicek benar-benar gambar; foto privat tidak bisa dibuka langsung | Selesai |
| Aksesibilitas | Kontras teks minimal 4,5 : 1; label form terlihat; bisa dioperasikan dengan keyboard; badge status tidak hanya mengandalkan warna | Selesai |
| Pengujian | Test otomatis (Pest) untuk alur utama: registrasi, laporan, petugas, relawan, poin, hadiah | Selesai |
| Repositori | Satu repositori GitHub, README berisi tautan, akun demo, NIK percobaan, fitur, dan tim | Selesai |
| Pembaruan hosting | Update from Remote + Deploy HEAD Commit di cPanel menjalankan `.cpanel.yml` (composer, migrate, salin aset) | Selesai |

## 16. Definisi metrik statistik

| Metrik | Cara menghitung |
| --- | --- |
| Total laporan | Laporan berstatus Diverifikasi, Diproses, Tuntas, dan Ditolak (Menunggu dicek tidak dihitung karena belum diperiksa) |
| Persentase tuntas | Tuntas ÷ (Diverifikasi + Diproses + Tuntas). Laporan Ditolak tidak masuk penyebut |
| Rata-rata waktu penanganan | Rata-rata selisih `created_at` sampai `completed_at` (Tuntas), dalam hari |
| Rata-rata waktu respons | Rata-rata selisih `created_at` sampai `verified_at`, dalam jam |
| Ditolak per alasan | Jumlah laporan Ditolak dikelompokkan per `reject_reason` |
| Tuntas per keterangan | Jumlah laporan Tuntas dikelompokkan per `completion_type` |
| Akurasi pelapor | Laporan valid ÷ (laporan valid + ditolak) milik pengguna tersebut; duplikat dihitung sebagai ditolak |
| Akurasi relawan | Penilaian Sesuai ÷ penilaian yang sudah diputuskan petugas |

Statistik publik bisa difilter per kecamatan dan per bulan.

## 17. Skenario demo (untuk video dan juri)

Kriteria Demo Video berbobot 20%. Video mengikuti satu laporan dari awal sampai tuntas, sekitar 3–4 menit.

**Persiapan:** buka 3 jendela browser yang masing-masing masuk sebagai warga, relawan, dan petugas; siapkan 1 foto sampah asli; **pilih lokasi laporan di Kecamatan Tembalang** supaya muncul di akun petugas demo; rekam di tampilan HP.

1. **Pembuka (pengunjung):** masalah sampah yang tidak jelas tindak lanjutnya → landing page → peta → statistik
2. **Daftar:** isi NIK percobaan → kode OTP masuk ke email
3. **Warga melapor:** unggah foto → AI mengisi jenis dan deskripsi → pilih lokasi di peta → cek laporan ganda → kirim
4. **Laporanku:** laporan baru berstatus Menunggu dicek
5. **Relawan:** Nilai laporan → Layak → buka Riwayat penilaian (Menunggu petugas, bisa dibatalkan)
6. **Petugas Tahap 1:** buka laporan → tunjukkan kotak Saran relawan → Valid
7. **Petugas Tahap 2–4:** Mulai proses → unggah foto bukti → Tuntas
8. **Warga melihat hasil:** status Tuntas, riwayat lengkap, foto bukti, poin +10 dan +5
9. **Hadiah:** warga menukar poin → petugas memproses klaim
10. **Relawan aktif:** akurasi Dewi berubah setelah keputusan petugas
11. **Penutup:** peringkat dan gelar → kembali ke peta (laporan kini tuntas) → tampilkan tautan tuntas.net dan GitHub

Jika waktu dibatasi, adegan 2, 9, dan 10 bisa dipotong. Inti yang wajib: adegan 3, 5, 6, 7, dan 8.

## 18. Jadwal

| Tanggal | Target | Status |
| --- | --- | --- |
| 30 Nov – 2 Des | Uji kemampuan: login → kirim laporan → petugas ubah status → warga melihat status | Selesai |
| 3 – 7 Des | MVP inti: registrasi NIK, Lapor lengkap, halaman petugas, riwayat, poin | Selesai |
| 8 – 12 Des | Fitur pendukung: AI, peta, deteksi ganda + dukung, statistik, gelar, peringkat, hadiah, landing page, relawan | Selesai |
| 13 – 14 Des | Hosting di tuntas.net, email OTP, AI di server, README, riwayat penilaian relawan | Selesai |
| 15 – 16 Des | Rekam dan edit video demo | Berjalan |
| 17 Des | Submit karya (batas akhir 18 Des pukul 23.59 WIB) | |

## 19. Catatan dan hal yang masih terbuka

- **Kunci Gemini lama** pernah terlihat di luar `.env`; sebaiknya dibuat ulang di Google AI Studio lalu diganti di `.env` server
- **Foto pengajuan relawan** belum dihapus otomatis setelah diputuskan (lihat bagian 4)
- **Lupa password** belum dibuat; untuk lomba, akun demo memakai password yang sama
- **Foto contoh di data dummy** masih banyak yang sama; bisa diganti agar video lebih bervariasi
- **Angka poin, ambang gelar, syarat relawan, batas laporan harian:** bisa disesuaikan setelah uji coba dengan pengguna nyata

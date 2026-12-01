# Tuntas — PRD (Product Requirements Document)

> Versi: draf v5, 30 November 2026 (setelah konsultasi dosen pertama; stack, status, dan navigasi disesuaikan dengan design system)
> Lomba: Web Application Techcomfest 2027 — Sub-Tema 1, Smart Governance & Public Service (SDG 16)
> Mitra yang dibayangkan: Dinas Lingkungan Hidup (DLH) Kota Semarang
> Stack: Laravel (Blade) + Bootstrap 5.3 + Phosphor Icons + Leaflet. Database SQLite saat pengembangan; di hosting menyesuaikan server dari dosen (bisa MySQL)
> Tampilan: ikuti `docs/design-system.md`. Jika ada yang bertentangan soal tampilan, design system yang berlaku

## 0. Ringkasan

Tuntas adalah web untuk melaporkan masalah sampah di ruang publik Kota Semarang memakai foto, AI, dan GPS. Setiap laporan bisa dilacak, didukung warga lain, diverifikasi petugas, dan dipertanggungjawabkan secara terbuka lewat peta dan statistik publik. Warga yang berkontribusi mendapat poin, gelar, dan peringkat.

- **Batas pengumpulan karya:** 18 Desember 2026 pukul 23.59 WIB (target internal: 17 Desember)
- **Data dummy:** fasilitas, laporan contoh, katalog hadiah, akun demo (dengan NIK palsu yang strukturnya valid)
- **Harus benar-benar berfungsi:** registrasi + verifikasi NIK, login, kirim laporan, dukung laporan, perubahan status, poin, tier, leaderboard

### Arti label prioritas

- **MVP:** wajib selesai dan berfungsi sebelum 17 Desember
- **Target tambahan:** dikerjakan hanya jika MVP sudah berjalan tanpa error
- **Kalau mampu:** bonus, paling akhir
- **Nanti:** tidak dikerjakan untuk lomba, cukup disebut sebagai rencana pengembangan
- **Tidak dibuat:** sengaja tidak dibuat (alasannya dicatat)

## 1. Masalah, solusi, dan pembeda

### Masalah

Aduan sampah di ruang publik seperti tumpukan liar, sampah di saluran air, sampah berserakan di fasilitas umum, dan tempat sampah umum yang rusak sering tidak jelas tindak lanjutnya. Warga tidak tahu laporannya diproses atau tidak. Instansi sulit memetakan sebaran masalah dan membuktikan kinerjanya kepada publik. Di lapangan, pembagian tugas petugas sering tidak jelas, sehingga laporan bisa tidak ada yang menangani.

### Solusi

Tuntas menghubungkan warga dan DLH Kota Semarang: warga melapor dan saling mendukung laporan, petugas menindaklanjuti dengan bukti, dan publik bisa memantau semuanya. Gamifikasi (poin, tier, leaderboard) mendorong warga terus berpartisipasi, dan ke depan warga paling tepercaya bisa menjadi relawan yang membantu menyaring laporan.

### Enam pilar pembeda (masukan dosen)

| Pilar | Wujud di Tuntas | Prioritas |
| --- | --- | --- |
| **Verifikasi** | Registrasi dengan NIK (format dicek, satu NIK satu akun); verifikasi lanjutan KTP + selfie untuk relawan | NIK dasar: MVP · Lanjutan: target tambahan |
| **Kolaborasi** | Warga lain mendukung (upvote) laporan yang sama; relawan membantu menyaring laporan | Dukung: MVP · Relawan: target tambahan |
| **Gamifikasi** | Poin, tier + gelar, leaderboard 3 periode, lencana | Poin, tier, leaderboard: MVP · Lencana: target tambahan |
| **Presentasi** | Visualisasi proses aduan di lokasi: peta, timeline status, foto sebelum–sesudah | MVP |
| **Transparansi** | Statistik publik termasuk jumlah dan alasan penolakan, audit trail | MVP |
| **Otomatisasi** | AI menyarankan kategori dari foto, deteksi laporan ganda | MVP |

### Pembeda dari kanal aduan yang sudah ada

- **SILAMPAH (DLH Kota Semarang):** aplikasi lapor sampah resmi, tetapi menurut penelitian Undip (2024) aplikasinya mengalami kendala sejak 2019 sehingga tidak dapat digunakan lagi. Sumber: https://ejournal3.undip.ac.id/index.php/jpgs/article/view/43453
- **Lapor Semar (dulu Lapor Hendi, terhubung ke SP4N-LAPOR!):** kanal aduan umum Pemkot untuk semua jenis masalah, bukan khusus sampah
- **Tuntas:** khusus sampah ruang publik, dengan enam pilar di atas

## 2. Peran pengguna

| Peran | Siapa | Bisa apa | Prioritas |
| --- | --- | --- | --- |
| Pengunjung | Siapa saja, tanpa login | Melihat landing page, peta publik, statistik publik, leaderboard | MVP |
| Warga | Pengguna terdaftar dan lolos verifikasi NIK dasar | Melapor, mendukung laporan, melacak status, mengumpulkan dan menukar poin, naik tier, mengelola profil | MVP |
| Relawan | Warga dengan tier tertinggi yang lolos verifikasi lanjutan | Memberi penilaian awal pada laporan Menunggu dicek. Keputusan akhir tetap di petugas | Target tambahan |
| Petugas | Petugas DLH Kota Semarang, misalnya UPT kebersihan kecamatan. Akun dibuat lewat seeder | Memverifikasi atau menolak laporan, mengubah status, mengunggah foto bukti, memeriksa verifikasi lanjutan | MVP |

## 3. Daftar fitur dan prioritas

| Fitur | Prioritas | Catatan |
| --- | --- | --- |
| Registrasi dengan NIK + username, verifikasi email (OTP) | MVP | Lihat bagian 4 |
| Login 2 peran (warga, petugas) | MVP | Setelah login, diarahkan ke dashboard sesuai peran |
| Lupa password (reset lewat email) | MVP | Fitur bawaan Laravel |
| Scan & Lapor: foto, kategori dari AI, lokasi GPS + patokan, deskripsi | MVP | Kalau AI gagal, kategori dipilih manual |
| Deteksi laporan ganda | MVP | Peringatan radius ±50 m + penolakan duplikat oleh petugas |
| Dukung laporan (upvote) | MVP | Pilar kolaborasi |
| Laporanku + timeline status | MVP | |
| Dashboard petugas: verifikasi/tolak, ubah status, foto bukti | MVP | |
| Keterangan penyelesaian: "Ditangani petugas" atau "Sudah bersih saat dicek" | MVP | Agar statistik kinerja jujur; lihat bagian 7 |
| Riwayat status (audit trail) | MVP | Tercatat otomatis |
| Peta: titik laporan + fasilitas | MVP | Data fasilitas dummy |
| Statistik publik | MVP | Termasuk jumlah dan alasan penolakan |
| Eco Points + katalog hadiah + klaim | MVP, versi sederhana | Klaim langsung berhasil, katalog dummy |
| Tier + gelar di bawah username | MVP | Lihat bagian 5 |
| Leaderboard bulan ini, tahun ini, sepanjang masa | MVP | Menampilkan username + gelar, tidak pernah nama asli |
| Landing page + Tentang | MVP | |
| Profil | MVP, versi sederhana | |
| Lencana (3–5 lencana) | Target tambahan | |
| Relawan, versi sederhana | Target tambahan | 1 relawan menilai, petugas memutuskan |
| Verifikasi lanjutan (foto KTP + selfie) | Target tambahan | Syarat menjadi relawan |
| Username tampil di laporan publik + avatar pendukung, dengan pilihan "Tampilkan username saya di laporan publik" | Target tambahan | Bawaan: mati |
| Relawan, versi lengkap (penilaian bersama 2–3 relawan, skor akurasi, laporan uji) | Kalau mampu | |
| Kosmetik (bingkai avatar) | Kalau mampu | Hanya bermakna jika username tampil publik |
| Notifikasi | Nanti | |
| Misi komunitas per kecamatan | Nanti | |
| Leaderboard antar-UPT/kecamatan | Nanti | Gamifikasi untuk petugas |
| Pantauan penolakan per petugas | Nanti | |
| Panel admin terpisah | Nanti | Untuk sekarang digabung ke peran petugas |
| Integrasi verifikasi NIK ke Dukcapil | Nanti | Butuh kerja sama resmi |
| Pengaburan wajah/plat nomor otomatis | Nanti | |
| Forum/feed komunitas | Tidak dibuat | Tuntas adalah layanan publik, bukan media sosial |

### User story dan kriteria selesai (MVP)

1. **Sebagai warga, saya ingin mendaftar dengan NIK supaya akun saya terverifikasi.**
   - Selesai jika: form registrasi berisi nama, username, NIK, tanggal lahir, jenis kelamin, email, password, dan centang persetujuan; NIK yang formatnya salah, tidak cocok dengan tanggal lahir/jenis kelamin, atau sudah terdaftar ditolak dengan pesan yang jelas di dekat kolomnya; username unik; akun aktif setelah kode OTP email dimasukkan.
2. **Sebagai pengguna, saya ingin login dan masuk ke dashboard sesuai peran.**
   - Selesai jika: warga masuk ke dashboard warga, petugas ke dashboard petugas; warga tidak bisa membuka halaman petugas dan sebaliknya; ada fitur lupa password.
3. **Sebagai warga, saya ingin memotret masalah sampah dan mengirim laporan.**
   - Selesai jika: foto dari kamera atau galeri; AI menyarankan kategori yang bisa diubah; lokasi terisi dari GPS, pin bisa digeser, alamat bisa diedit; patokan wajib; sistem mengecek laporan ganda sebelum menyimpan; laporan tersimpan dengan status Menunggu dicek dan nomor laporan.
4. **Sebagai warga, saya ingin mendukung laporan yang sudah ada.**
   - Selesai jika: tombol Dukung ada di detail laporan, popup peta, dan peringatan laporan ganda; satu akun hanya sekali per laporan; tidak bisa mendukung laporan sendiri; jumlah dukungan bertambah dan terlihat.
5. **Sebagai warga, saya ingin melacak laporan saya.**
   - Selesai jika: daftar laporan dengan filter status; detail menampilkan timeline lengkap (waktu, unit petugas, catatan, foto bukti) dan alasan penolakan jika ditolak.
6. **Sebagai petugas, saya ingin memverifikasi laporan masuk.**
   - Selesai jika: daftar laporan bisa difilter dan diurutkan berdasarkan dukungan; laporan "kemungkinan duplikat" ditandai; tombol Valid dan Tolak; Tolak wajib memilih alasan (dan menautkan laporan asli jika duplikat); Valid mengubah status menjadi Diverifikasi dan memberi pelapor +10 poin.
7. **Sebagai petugas, saya ingin memperbarui penanganan.**
   - Selesai jika: status bisa diubah ke Diproses lalu Tuntas; Tuntas wajib foto bukti dan keterangan penyelesaian; pelapor mendapat +5 poin; setiap perubahan tercatat di audit trail.
8. **Sebagai warga atau pengunjung, saya ingin melihat peta.**
   - Selesai jika: titik laporan berwarna sesuai status; fasilitas tampil dengan ikon berbeda; klik titik menampilkan detail singkat dan jumlah dukungan; laporan Menunggu dicek dan Ditolak tidak tampil di peta publik.
9. **Sebagai pengunjung, saya ingin melihat statistik penanganan.**
   - Selesai jika: tampil angka dan grafik sesuai bagian 16 (definisi metrik), termasuk jumlah ditolak per alasan, per kecamatan, dan per bulan.
10. **Sebagai warga, saya ingin mengumpulkan poin dan menukarnya dengan hadiah.**
    - Selesai jika: saldo dan total poin terkumpul tampil; hadiah bisa diklaim jika saldo cukup dan stok tersedia; saldo dan stok berkurang; kode klaim muncul di riwayat.
11. **Sebagai warga, saya ingin naik tier dan melihat gelar saya.**
    - Selesai jika: tier dihitung otomatis setiap poin bertambah; gelar tampil di dashboard, profil, dan leaderboard; dashboard menampilkan progres ke tier berikutnya.
12. **Sebagai warga atau pengunjung, saya ingin melihat leaderboard.**
    - Selesai jika: tab Bulan ini, Tahun ini, Sepanjang masa; filter kecamatan; menampilkan username dan gelar, tidak pernah nama asli; posisi pengguna yang login disorot.

## 4. Verifikasi pengguna

### Verifikasi dasar (MVP), untuk semua warga

**Isian registrasi:** nama lengkap sesuai KTP, username, NIK, tanggal lahir, jenis kelamin, email, password, centang persetujuan penggunaan NIK.

**Pengecekan otomatis oleh sistem:**
1. NIK tepat 16 digit angka
2. Digit 7–12 (DDMMYY) cocok dengan tanggal lahir yang diisi; untuk perempuan, tanggal lahir di NIK ditambah 40
3. Jenis kelamin cocok dengan aturan +40 di atas
4. Kode wilayah (digit 1–6) ada di daftar kode wilayah resmi **seluruh Indonesia**, tidak dibatasi Kota Semarang. Pendatang, mahasiswa rantau, dan pekerja dari luar daerah tetap bisa mendaftar dan melapor. Yang menentukan wilayah laporan adalah titik lokasi laporan, bukan alamat KTP
5. NIK belum pernah terdaftar (satu NIK satu akun)
6. Email terverifikasi lewat kode OTP

Keterbatasan (disampaikan jujur ke juri): nama dan NIK tidak bisa dicocokkan otomatis tanpa akses Dukcapil. Pengecekan format menyaring spam iseng. Pencocokan nama–NIK dilakukan manual pada verifikasi lanjutan.

### Verifikasi lanjutan (target tambahan), hanya untuk calon relawan

- Unggah foto KTP + foto selfie memegang KTP
- Petugas mencocokkan nama, NIK, dan wajah secara manual, lalu menyetujui atau menolak
- Setelah diputuskan, **foto KTP dan selfie dihapus**; yang disimpan hanya status dan siapa yang memeriksa

### Perlindungan data NIK (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi)

- Persetujuan eksplisit saat registrasi, dengan penjelasan NIK dipakai untuk apa
- NIK disimpan **terenkripsi** (fitur enkripsi Laravel); untuk cek keunikan dipakai **hash** NIK
- NIK selalu ditampilkan tersamar, misalnya `3374 •••• •••• 0012`, termasuk di profil pemiliknya
- Hanya petugas yang dapat melihat nama asli; tidak ada peran yang melihat NIK utuh di tampilan
- Demo hanya memakai NIK palsu yang strukturnya valid

## 5. Gamifikasi

Prinsip: **hargai ketepatan dan dampak, bukan banyaknya laporan.** Tidak ada streak harian untuk melapor, karena mendorong laporan yang diada-adakan.

### Poin (angka usulan, boleh diubah)

| Kejadian | Poin |
| --- | --- |
| Laporan diverifikasi petugas | +10 |
| Laporan tuntas ditangani | +5 |
| Laporan yang kamu dukung ternyata diverifikasi | +1 (maksimal 5 per hari) |
| Laporan ditolak | 0 |
| Menukar hadiah | dikurangi sesuai harga hadiah |

Ada dua angka poin:
- **Saldo poin:** bisa berkurang saat menukar hadiah
- **Total poin terkumpul:** tidak pernah berkurang, dipakai untuk menentukan tier, sehingga menukar hadiah tidak membuat tier turun

**Akurasi laporan** = laporan valid ÷ laporan yang sudah diputuskan petugas (valid + ditolak).

### Tier dan gelar (ambang usulan)

| Tier | Gelar | Syarat |
| --- | --- | --- |
| 1 | Warga Peduli | Baru mendaftar |
| 2 | Pelapor Aktif | Total poin ≥ 50 |
| 3 | Penjaga Lingkungan | Total poin ≥ 150 dan akurasi ≥ 70% |
| 4 | Relawan Tuntas | Total poin ≥ 300, akurasi ≥ 80%, akun ≥ 30 hari. Baru bisa mendaftar sebagai relawan (target tambahan) |

Gelar tampil di bawah username di dashboard, profil, dan leaderboard. Dashboard menampilkan progres ke tier berikutnya.

### Leaderboard (MVP)

- Tiga tab: **Bulan ini** (reset tiap bulan, peluang untuk pengguna baru), **Tahun ini**, **Sepanjang masa** (Hall of Fame; peringkat teratas mendapat sebutan "Legenda Tuntas")
- Peringkat berdasarkan **jumlah laporan yang Tuntas** dalam periode itu; jika sama, dibandingkan poin
- Menampilkan username + gelar, **tidak pernah nama asli**
- Filter per kecamatan
- Dapat dilihat publik tanpa login

### Dukung laporan (MVP)

- Satu akun hanya bisa mendukung satu laporan sekali; tidak bisa mendukung laporan sendiri
- Tombol dukung muncul di detail laporan, popup peta, dan peringatan laporan ganda ("Ya, dukung laporan itu")
- Jumlah dukungan tampil di laporan dan membantu petugas menentukan prioritas
- Di MVP, publik hanya melihat jumlahnya, bukan siapa yang mendukung

### Lencana (target tambahan)

Contoh: "Laporan Pertama" · "Pembasmi Selokan" (5 laporan saluran air tuntas) · "Pendukung Setia" (20 dukungan) · "Pelapor Teliti" (akurasi ≥ 95% dari minimal 10 laporan)

## 6. Relawan (target tambahan)

### Syarat

Tier 4 (Relawan Tuntas), lolos verifikasi lanjutan, menyetujui kode etik relawan.

### Tugas

- Memberi penilaian awal pada laporan Menunggu dicek: **Layak** / **Tidak layak** + alasan
- Mengoreksi kategori jika AI salah
- Menandai kemungkinan duplikat

Relawan **tidak bisa** menolak atau menyelesaikan laporan secara final.

### Pengaman terhadap relawan usil

**Versi sederhana (target tambahan):**
- Laporan dibagi **acak**; relawan tidak bisa memilih laporan
- Tidak bisa menilai laporan sendiri dan tidak melihat identitas pelapor
- Semua penilaian tercatat (siapa, kapan, apa)
- Jika petugas membatalkan penilaian relawan, **skor akurasi relawan** turun; di bawah 70% status relawan dicabut otomatis
- Penyalahgunaan dikenai sanksi: status dicabut, poin dikurangi, atau akun diblokir. Karena satu NIK satu akun, akun yang diblokir tidak bisa dibuat ulang

**Versi lengkap (kalau mampu):**
- Satu laporan dinilai 2–3 relawan; hasil dipakai jika mayoritas setuju
- Sesekali sistem menyisipkan **laporan uji** yang jawabannya sudah diketahui petugas

## 7. Aturan bisnis laporan

- **Status:** Menunggu dicek → Diverifikasi → Diproses → Tuntas, atau Menunggu dicek → Ditolak
- **Penolakan** wajib disertai alasan dari daftar tetap: Duplikat (wajib menautkan laporan asli) · Bukan di ruang publik · Foto tidak jelas atau bukan masalah sampah · Lokasi tidak ditemukan · Lainnya (wajib catatan)
- **Status Tuntas** wajib disertai foto bukti dan **keterangan penyelesaian**:
  - **Ditangani petugas:** petugas yang membersihkan
  - **Sudah bersih saat dicek:** lokasi sudah bersih saat petugas datang (dibersihkan warga, terbawa hujan, dan sebagainya). Foto kondisi saat dicek tetap wajib, supaya petugas tidak asal memilih tanpa datang
  - Statistik publik memisahkan keduanya, misalnya "35 tuntas (30 ditangani petugas · 5 sudah bersih saat dicek)". Pelapor tetap mendapat poin pada keduanya karena laporannya valid
- **Batas laporan:** maksimal 10 laporan per akun per hari (anti-spam)
- **Foto:** format JPG/PNG/WebP, maksimal 5 MB per foto sebelum diunggah; dikompres di server menjadi WebP
- **Hadiah:** tidak bisa diklaim jika saldo kurang atau stok habis; klaim mengurangi saldo dan stok sekaligus

### Kondisi gagal dan cara menanganinya

| Kondisi | Yang terjadi |
| --- | --- |
| AI gagal (error, timeout, kuota habis) | Muncul pesan "Kategori belum terdeteksi, pilih manual"; form tetap bisa dikirim |
| Izin lokasi ditolak / GPS tidak tersedia | Peta dibuka di pusat Kota Semarang; warga menaruh pin secara manual |
| Akurasi GPS buruk (> ±30 m) | Peringatan untuk menggeser pin ke titik yang tepat |
| Foto terlalu besar atau format salah | Pesan error di dekat kolom foto, menyebut batas ukuran dan format |
| Koneksi terputus saat mengirim | Data form tidak hilang; tombol Kirim bisa ditekan ulang tanpa membuat laporan ganda |
| Sudah mencapai batas laporan harian | Pesan "Batas 10 laporan per hari tercapai, coba lagi besok" |
| Email OTP tidak masuk | Tombol "Kirim ulang kode" (jeda 60 detik) |
- **Nomor laporan** dibuat otomatis, misalnya TN-20261205-0012
- **Wilayah** dicatat per kecamatan (16 kecamatan di Kota Semarang)
- **Lingkup:** hanya lokasi ruang publik. TPS dan pembakaran sampah tidak termasuk
- **Kategori (juga label AI):** Tumpukan sampah liar · Sampah di saluran air/sungai · Sampah berserakan di fasilitas umum · Tempat sampah umum rusak atau kurang · Lainnya
- **Lokasi:** pin GPS (peringatan jika akurasi > ±30 m), pin bisa digeser, tampilan satelit, alamat otomatis yang bisa diedit, **patokan wajib**, foto suasana sekitar opsional
- **Laporan ganda:**
  - Saat mengirim, sistem mengecek laporan aktif dengan kategori sama dalam radius ±50 m; warga memilih "Ya, dukung laporan itu" atau "Bukan, tetap kirim"
  - Laporan yang tetap dikirim diberi tanda "Kemungkinan duplikat dari TN-xxxx" di dashboard petugas
  - Petugas yang menolak sebagai duplikat wajib menautkan laporan asli; sistem mengecek laporan itu ada, kategorinya sama, dan lokasinya berdekatan
  - Laporan duplikat tidak dihitung di statistik dan tidak mendapat poin

### AI identifikasi

- Memakai API vision model, dipanggil dari server Laravel; API key disimpan di `.env`
- Output JSON: kategori, tingkat keyakinan, apakah foto berisi masalah sampah, tingkat keparahan, saran deskripsi
- Hasil AI hanya saran; warga mengonfirmasi atau mengganti
- Jika AI gagal, form tetap bisa diisi manual

## 8. Hak akses data

| Data | Pemilik akun | Petugas | Publik |
| --- | --- | --- | --- |
| Nama asli | Ya | Ya | Tidak |
| NIK | Tersamar | Tersamar | Tidak |
| Username + gelar | Ya | Ya | Di leaderboard (MVP); di halaman laporan hanya jika pemilik mengaktifkan (target tambahan) |
| Email | Ya | Ya | Tidak |
| Nomor, foto, kategori, deskripsi laporan | Ya | Ya | Ya, setelah Diverifikasi |
| Titik di peta, alamat, kecamatan, patokan | Ya | Ya | Ya, setelah Diverifikasi |
| Koordinat GPS mentah | Tidak ditampilkan | Ya | Tidak |
| Status, timeline, catatan petugas, foto bukti | Ya | Ya | Ya |
| Nama petugas | Ya | Ya | Hanya unitnya, misalnya "Petugas UPT Kebersihan Tembalang" |
| Jumlah dukungan | Ya | Ya | Ya |
| Alasan penolakan | Ya | Ya | Hanya dalam bentuk jumlah per alasan |

- **Menunggu dicek:** hanya pelapor dan petugas yang melihat
- **Ditolak:** isi laporan hanya untuk pelapor dan petugas; publik melihat jumlah laporan ditolak per kecamatan dan per bulan beserta rincian alasannya
- **Foto:** ada petunjuk agar tidak memotret wajah orang atau plat nomor; petugas boleh menolak foto yang tidak pantas

## 9. User flow

### Alur utama

```
WARGA                                   PETUGAS
Daftar (NIK + username) → OTP email
  ↓
Login sebagai warga
  ↓
Foto masalah sampah
  ↓
AI isi kategori, GPS isi lokasi
  ↓
Tambah patokan + deskripsi
  ↓
Cek laporan ganda ── ada? → "Dukung laporan itu" (selesai di sini)
  ↓ tidak ada / tetap kirim
Kirim ──────────(status Menunggu dicek)─────────→ Periksa laporan masuk
                                                ↓
                                          Laporan valid?
Lihat status Ditolak + alasan ←── tidak ───────┤
                                                ↓ ya
                                          Diverifikasi → warga +10 poin
                                                ↓
                                          Diproses: ditangani di lapangan
                                                ↓
Lihat hasil, +5 poin, tier naik? ←──── Tuntas + unggah foto bukti

Setiap perubahan status tercatat (audit trail) dan masuk statistik publik + leaderboard.
```

### Alur warga lengkap

1. Buka website → landing page
2. Registrasi (NIK, username, OTP email) atau login
3. Dashboard warga (saldo poin, gelar, progres tier), lalu pilih menu:
   - **Scan & Lapor:** foto → AI → lokasi + patokan → deskripsi → cek duplikat → kirim → nomor laporan
   - **Peta:** lihat titik laporan dan fasilitas → klik titik → detail → bisa dukung laporan
   - **Laporanku:** daftar → detail → timeline status
   - **Poin & Hadiah:** saldo → pilih hadiah → tukar → kode klaim di riwayat
   - **Leaderboard:** lihat peringkat bulan ini / tahun ini / sepanjang masa
   - **Profil:** data akun, NIK tersamar, gelar, ubah password
4. Logout

### Alur petugas

1. Login → dashboard petugas
2. Daftar laporan, filter Menunggu dicek (urutkan berdasarkan jumlah dukungan atau tanggal)
3. Detail laporan → Valid atau Tolak (pilih alasan)
4. Laporan valid → Mulai Proses → tangani di lapangan (tombol Navigasi ke lokasi)
5. Unggah foto bukti + catatan → Tandai Tuntas
6. Logout

### Alur pengunjung (tanpa login)

Landing page → Peta publik / Statistik publik / Leaderboard → Daftar untuk mulai melapor

## 10. Sitemap (17 halaman MVP)

★ = layar kunci (dibuat prototipe dan hi-fi lebih dulu)

- **Publik:** Landing page ★ · Tentang · Peta publik · Statistik publik · Leaderboard · Login · Registrasi
- **Warga:** Dashboard ★ · Scan & Lapor ★ · Laporanku · Detail laporan ★ · Peta · Poin & Hadiah · Profil
- **Petugas:** Dashboard petugas ★ · Daftar laporan · Detail & verifikasi

Target tambahan: Antrian penilaian (relawan) · Daftar verifikasi lanjutan (petugas) · Pengajuan menjadi relawan (warga)

Di tampilan, "Leaderboard" ditulis **Peringkat**.

Navigasi bawah warga di HP (maksimal 5): Beranda · Peta · **Lapor** (tombol kamera di tengah) · Laporanku · Poin. Peringkat dibuka dari tab di halaman Poin dan dari kartu di Beranda. Profil dibuka lewat avatar di kanan atas.

Sidebar warga di desktop: tombol Lapor, lalu Beranda · Peta · Laporanku · Poin & Hadiah · Peringkat · Profil.

Petugas: sidebar desktop Ringkasan · Daftar laporan; navigasi bawah HP Ringkasan · Laporan · Akun. Peta sebaran ada di halaman Ringkasan.

## 11. Isi & layout per halaman

### Pola layout umum

- **Semua halaman mobile-first** (dirancang untuk HP 375 px dulu, lalu dilebarkan ke desktop)
- **Halaman warga:** navigasi bawah di HP, sidebar kiri di desktop (isi menu lihat bagian 10)
- **Halaman petugas:** kerangka sama dengan warga, tetapi lebih padat; navigasi bawah di HP, sidebar kiri di desktop; tabel berubah menjadi daftar kartu di HP
- **Halaman publik:** navbar atas: logo, Tentang, Peta, Statistik, Peringkat, tombol Masuk; di HP menu dilipat (tombol menu)
- **Komponen berulang:** badge status, kartu laporan, kartu angka statistik, tombol utama, pin peta, chip gelar/tier, tombol dukung dengan jumlah

### Publik

**1. Landing page ★**
- Navbar
- Hero: judul singkat (misalnya "Laporkan sampah, pantau sampai tuntas"), satu kalimat penjelasan, tombol **Lapor Sekarang** dan **Lihat Peta**, ilustrasi atau mockup HP
- Angka ringkas: total laporan, persentase tuntas, rata-rata waktu penanganan
- Cara kerja 4 langkah: Foto → AI mengenali → Petugas menangani → Dapat poin
- Cuplikan peta
- Fitur unggulan (6 kartu sesuai enam pilar): Verifikasi · Kolaborasi · Gamifikasi · Presentasi · Transparansi · Otomatisasi
- Cuplikan leaderboard bulan ini (top 3)
- Ajakan bertindak: tombol Daftar
- Footer

**2. Tentang:** masalah, solusi, kaitan dengan SDG 16, tim

**3. Peta publik:** peta penuh, filter (laporan/fasilitas, status, kategori), legenda warna; klik titik membuka panel detail (foto, kategori, status, tanggal, jumlah dukungan)

**4. Statistik publik:** kartu angka (total, tuntas, diproses, ditolak, rata-rata waktu penanganan); grafik laporan per bulan dan per kategori; tabel kecamatan (laporan, % tuntas, ditolak beserta rincian alasan)

**5. Leaderboard:** tab Bulan ini / Tahun ini / Sepanjang masa; filter kecamatan; daftar peringkat (posisi, username, gelar, jumlah laporan tuntas, poin); top 3 ditonjolkan; jika login, posisi pengguna sendiri disorot

**6. Login:** form email + password; kotak **akun demo untuk juri** (warga dan petugas)

**7. Registrasi:** nama lengkap sesuai KTP, username, NIK (dengan keterangan kenapa diminta), tanggal lahir, jenis kelamin, email, password, centang persetujuan; pesan error spesifik di dekat kolom (misalnya "Tanggal lahir tidak cocok dengan NIK"); langkah berikutnya: masukkan kode OTP dari email

### Warga

**8. Dashboard warga ★**
- Sapaan, username, **chip gelar**, saldo poin
- **Progres tier** (misalnya "35 poin lagi menuju Penjaga Lingkungan")
- Tombol besar **Scan & Lapor**
- Ringkasan laporan saya per status
- 3 laporan terakhir (kartu + badge status)
- Kartu posisi leaderboard bulan ini
- Cuplikan peta sekitar

**9. Scan & Lapor ★**
1. Foto masalah + pratinjau (petunjuk: hindari wajah orang/plat nomor)
2. Hasil AI: saran kategori + tingkat keyakinan, tombol "Ubah kategori"
3. Lokasi: pin GPS + peringatan akurasi, pin bisa digeser, tampilan satelit, alamat/kecamatan otomatis yang bisa diedit, **patokan (wajib)**, foto sekitar (opsional)
4. Deskripsi singkat
5. Ringkasan + **Kirim** → cek duplikat (jika ada: pilihan dukung atau tetap kirim) → layar sukses dengan nomor laporan

**10. Laporanku:** tab status; daftar kartu (foto kecil, kategori, alamat, tanggal, badge, jumlah dukungan)

**11. Detail laporan ★**
- Foto, kategori, peta kecil, patokan, deskripsi, nomor laporan
- Tombol **Dukung** + jumlah dukungan (jika bukan laporan sendiri)
- **Timeline status** vertikal (waktu, unit petugas, catatan)
- Foto sebelum–sesudah jika Tuntas
- Alasan penolakan menonjol jika Ditolak (dengan tautan ke laporan asli jika duplikat)

**12. Peta (warga):** seperti peta publik + filter "Laporan saya" + tombol dukung di popup

**13. Poin & Hadiah:** kartu saldo + total poin terkumpul + gelar; cara mendapatkan poin; grid katalog hadiah (tombol Tukar nonaktif jika poin kurang); tab **Riwayat** poin masuk/keluar dan tab **Peringkat** (isi sama dengan halaman Leaderboard)

**14. Profil:** foto, nama, username, gelar, email, NIK tersamar, jumlah laporan, akurasi laporan, total poin; ubah profil dan password; tombol Keluar

### Petugas

**15. Dashboard petugas ★:** kartu angka (baru, menunggu verifikasi, diproses, tuntas bulan ini); peta sebaran laporan aktif; tabel 5 laporan terbaru (tanda "Kemungkinan duplikat", jumlah dukungan); grafik kecil per kategori

**16. Daftar laporan:** filter status, kategori, kecamatan, tanggal, pencarian nomor; urutkan berdasarkan tanggal atau jumlah dukungan; tabel (nomor, foto kecil, kategori, kecamatan, tanggal, dukungan, badge, Detail)

**17. Detail & verifikasi laporan**
- Kiri: foto masalah, foto sekitar, data laporan, **patokan**, peta dengan tombol **Navigasi ke lokasi** (Google Maps), info pelapor (nama asli), jumlah dukungan
- Kanan: panel aksi sesuai status (Menunggu dicek: Valid/Tolak + daftar alasan · Diverifikasi: Mulai Proses · Diproses: foto bukti + catatan → Tandai Tuntas)
- Bawah: timeline audit trail

## 12. ERD (rancangan database)

### Tabel MVP

| Tabel | Isinya |
| --- | --- |
| users | Akun warga dan petugas, termasuk NIK terenkripsi, username, poin, tier |
| reports | Laporan sampah |
| report_logs | Riwayat setiap perubahan status (audit trail) |
| report_supports | Dukungan (upvote) warga pada laporan |
| facilities | Titik fasilitas di peta (dummy) |
| rewards | Katalog hadiah (dummy) |
| reward_claims | Hadiah yang ditukar warga |
| point_transactions | Catatan poin masuk dan keluar |

### Tabel target tambahan

| Tabel | Isinya |
| --- | --- |
| badges, user_badges | Daftar lencana dan lencana milik pengguna |
| identity_verifications | Pengajuan verifikasi lanjutan (foto dihapus setelah diputuskan) |
| volunteer_reviews | Penilaian relawan pada laporan |

### Kode dbdiagram.io

```
Table users {
  id int [pk, increment]
  name varchar // nama lengkap sesuai KTP, hanya petugas yang melihat
  username varchar [unique]
  email varchar [unique]
  email_verified_at timestamp
  password varchar
  role varchar // warga | petugas
  nik_encrypted text // NIK terenkripsi
  nik_hash varchar [unique] // untuk cek satu NIK satu akun
  birth_date date
  gender varchar // L | P
  avatar varchar
  points int [default: 0] // saldo, bisa berkurang
  lifetime_points int [default: 0] // total terkumpul, untuk tier
  tier int [default: 1] // 1-4
  verification_level varchar [default: 'dasar'] // dasar | lanjutan (target tambahan)
  is_volunteer boolean [default: false] // target tambahan
  volunteer_accuracy decimal // target tambahan
  show_public_profile boolean [default: false] // target tambahan
  created_at timestamp
}

Table reports {
  id int [pk, increment]
  code varchar [unique] // TN-20261205-0012
  user_id int [ref: > users.id]
  photo varchar
  context_photo varchar // foto suasana sekitar, opsional
  ai_category varchar
  category varchar
  description text
  latitude decimal
  longitude decimal
  address varchar
  landmark varchar // patokan lokasi, wajib
  district varchar // kecamatan
  status varchar // menunggu | diverifikasi | diproses | tuntas | ditolak
  possible_duplicate_of int [ref: > reports.id, null]
  supports_count int [default: 0]
  completion_type varchar // ditangani_petugas | sudah_bersih, diisi saat Tuntas
  verified_at timestamp
  completed_at timestamp
  created_at timestamp
}

Table report_logs {
  id int [pk, increment]
  report_id int [ref: > reports.id]
  officer_id int [ref: > users.id]
  from_status varchar
  to_status varchar
  reject_reason varchar // duplikat | bukan_ruang_publik | foto_tidak_jelas | lokasi_tidak_ditemukan | lainnya
  duplicate_of int [ref: > reports.id, null]
  note text
  proof_photo varchar
  created_at timestamp
}

Table report_supports {
  id int [pk, increment]
  report_id int [ref: > reports.id]
  user_id int [ref: > users.id]
  created_at timestamp
  indexes {
    (report_id, user_id) [unique] // satu akun satu dukungan per laporan
  }
}

Table facilities {
  id int [pk, increment]
  name varchar
  type varchar // tps | bank_sampah | daur_ulang | tempat_sampah
  latitude decimal
  longitude decimal
  address varchar
}

Table rewards {
  id int [pk, increment]
  name varchar
  description text
  image varchar
  points_cost int
  stock int
}

Table reward_claims {
  id int [pk, increment]
  user_id int [ref: > users.id]
  reward_id int [ref: > rewards.id]
  points_spent int
  claim_code varchar
  created_at timestamp
}

Table point_transactions {
  id int [pk, increment]
  user_id int [ref: > users.id]
  report_id int [ref: > reports.id, null]
  reward_claim_id int [ref: > reward_claims.id, null]
  type varchar // laporan_diverifikasi | laporan_tuntas | dukungan_valid | tukar_hadiah
  amount int // + masuk, - keluar
  created_at timestamp
}

// ===== Target tambahan =====

Table badges {
  id int [pk, increment]
  code varchar [unique]
  name varchar
  description varchar
  icon varchar
}

Table user_badges {
  id int [pk, increment]
  user_id int [ref: > users.id]
  badge_id int [ref: > badges.id]
  earned_at timestamp
}

Table identity_verifications {
  id int [pk, increment]
  user_id int [ref: > users.id]
  ktp_photo varchar // dihapus setelah diputuskan
  selfie_photo varchar // dihapus setelah diputuskan
  status varchar // menunggu | disetujui | ditolak
  reviewed_by int [ref: > users.id, null]
  reviewed_at timestamp
  created_at timestamp
}

Table volunteer_reviews {
  id int [pk, increment]
  report_id int [ref: > reports.id]
  volunteer_id int [ref: > users.id]
  verdict varchar // layak | tidak_layak
  suggested_category varchar
  reason varchar
  overridden_by_officer boolean [default: false]
  created_at timestamp
}
```

## 13. Design system

Seluruh aturan tampilan (warna, huruf, ikon, jarak, sudut, komponen, navigasi) ada di `docs/design-system.md`, dan cara memasangnya di Laravel + Bootstrap ada di `docs/bootstrap-setup.md`. Bagian ini tidak lagi berisi aturan tampilan.

Nama status di tampilan dan di database:

| Tampilan | Nilai di database | Arti |
| --- | --- | --- |
| Menunggu dicek | `menunggu` | Laporan sudah terkirim, belum diperiksa petugas |
| Diverifikasi | `diverifikasi` | Petugas menyatakan laporan valid |
| Diproses | `diproses` | Sedang ditangani di lapangan |
| Tuntas | `tuntas` | Selesai ditangani, ada foto bukti |
| Ditolak | `ditolak` | Tidak valid, dengan alasan |

Setelah warga mengirim laporan, layar sukses menulis: "Laporan terkirim! Sekarang lagi menunggu dicek petugas."

## 14. Data dummy (seeder)

- **Akun demo:** 1 warga tier 1, 1 warga tier 3 (untuk demo gamifikasi), 2–3 petugas dari UPT kecamatan berbeda. NIK palsu dengan struktur valid (kode wilayah Kota Semarang)
- **Pengguna tambahan:** ±20 warga dengan username, poin, dan tier beragam agar leaderboard terlihat hidup
- **Laporan:** 30–50 laporan di berbagai kecamatan, semua kategori dan status, lengkap dengan riwayat status dan dukungan
- **Fasilitas:** ±20 titik di Kota Semarang
- **Hadiah:** generik tanpa merek (rulebook melarang unsur promosi)

## 15. Kebutuhan non-fungsional

Kriteria Fungsionalitas & Kinerja (bobot 30%) menilai akses lancar lewat tautan hosting, fitur tanpa bug fatal, serta kecepatan dan responsivitas.

| Aspek | Target |
| --- | --- |
| Akses | Bisa dibuka publik lewat tautan hosting dengan HTTPS |
| Kecepatan | Halaman utama tampil < 3 detik di koneksi HP biasa; gambar dikompres dan dimuat bertahap |
| Responsif | Rapi di lebar 375 px (HP), 768 px (tablet), 1440 px (laptop) |
| Browser | Chrome dan Safari versi terbaru, Android dan iOS |
| Keamanan | Password di-hash (bawaan Laravel); proteksi CSRF; validasi semua input di server; NIK terenkripsi; API key di `.env`; batas percobaan login (rate limit); file upload dicek jenis dan ukurannya |
| Aksesibilitas | Kontras teks minimal 4,5 : 1; label form terlihat; bisa dioperasikan dengan keyboard; badge status tidak hanya mengandalkan warna |
| Repositori | Satu repositori GitHub (monorepo), README berisi cara menjalankan, akun demo, dan penjelasan fitur |

## 16. Definisi metrik statistik

| Metrik | Cara menghitung |
| --- | --- |
| Total laporan | Laporan berstatus Diverifikasi, Diproses, Tuntas, dan Ditolak (Menunggu dicek tidak dihitung karena belum diperiksa) |
| Persentase tuntas | Tuntas ÷ (Diverifikasi + Diproses + Tuntas). Laporan Ditolak tidak masuk penyebut |
| Rata-rata waktu penanganan | Rata-rata selisih `created_at` (Menunggu dicek) sampai `completed_at` (Tuntas), dalam hari |
| Rata-rata waktu respons | Rata-rata selisih `created_at` sampai `verified_at`, dalam jam |
| Ditolak per alasan | Jumlah laporan Ditolak dikelompokkan per `reject_reason` |
| Tuntas per keterangan | Jumlah laporan Tuntas dikelompokkan per `completion_type` |
| Akurasi pelapor | Laporan valid ÷ (laporan valid + ditolak) milik pengguna tersebut; duplikat dihitung sebagai ditolak |

Semua metrik bisa difilter per kecamatan dan per bulan.

## 17. Skenario demo (untuk video dan juri)

Kriteria Demo Video berbobot 20%. Skenario ini menjadi naskah video sekaligus panduan juri yang mencoba aplikasi.

1. **Masalah (±30 detik):** aduan sampah yang tidak jelas tindak lanjutnya, SILAMPAH yang berhenti, kanal umum yang tidak khusus sampah
2. **Pengunjung:** buka landing page → peta publik → statistik (termasuk jumlah ditolak) → leaderboard
3. **Registrasi:** daftar dengan NIK palsu yang valid; tunjukkan penolakan NIK yang tidak cocok dengan tanggal lahir
4. **Warga melapor:** foto → AI menyarankan kategori → pin + patokan → kirim; tunjukkan peringatan laporan ganda dan tombol Dukung
5. **Petugas:** login → laporan baru (jumlah dukungan, tanda duplikat) → Valid → Mulai Proses → Navigasi ke lokasi → unggah foto bukti → Tuntas
6. **Warga melihat hasil:** timeline status, foto sebelum–sesudah, poin bertambah, tier naik, posisi di leaderboard
7. **Penolakan yang transparan:** petugas menolak laporan sebagai duplikat → pelapor melihat alasan + tautan laporan asli → statistik publik ikut berubah
8. **Penutup:** enam pilar pembeda dan rencana pengembangan (relawan, integrasi Dukcapil)

## 18. Jadwal

| Tanggal | Target |
| --- | --- |
| 30 Nov – 2 Des | Uji kemampuan: login 2 peran → kirim laporan → petugas ubah status → warga melihat status |
| Konsultasi berikutnya | Bawa hasil uji kemampuan; putuskan bersama dosen apakah target tambahan ikut dikerjakan; tentukan hosting |
| 3 – 7 Des | MVP inti: registrasi NIK, Scan & Lapor lengkap, dashboard petugas, audit trail, poin; **alur utama sudah online** |
| 8 – 12 Des | MVP pendukung: AI, peta, deteksi ganda + dukung, statistik, tier, leaderboard, hadiah, landing page |
| 13 – 14 Des | Perbaikan bug, tampilan HP, data dummy lengkap. **Tidak ada fitur baru setelah 14 Des** |
| 15 – 16 Des | Rekam dan edit video demo, README, akun demo |
| 17 Des | Submit karya (batas akhir 18 Des pukul 23.59 WIB) |

## 19. Hal yang masih terbuka

- **Hosting:** sudah disiapkan dosen; jenis database di server (SQLite atau MySQL) dikonfirmasi saat deploy
- **Penyedia AI** untuk identifikasi foto: ditanyakan ke dosen
- **Angka poin, ambang tier, batas laporan harian:** usulan, bisa disesuaikan
- **Apakah pengguna boleh menyembunyikan diri dari leaderboard** (tampil sebagai "Anonim"): saat ini leaderboard selalu menampilkan username karena username bukan nama asli
- **Kemampuan tim:** ditentukan dari hasil uji kemampuan, lalu dibahas di konsultasi berikutnya untuk memutuskan apakah target tambahan ikut dikerjakan

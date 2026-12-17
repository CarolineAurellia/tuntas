# Tuntas

Lapor sampah liar di jalan atau taman, lalu pantau laporannya sampai benar-benar dibersihkan.

**Coba langsung:** https://tuntas.net

## Sub-tema dan SDG

**Sub-Tema 1 — Smart Governance & Public Service** · SDG 16.6 (lembaga yang efektif, akuntabel, dan transparan) dan SDG 16.7 (pengambilan keputusan yang partisipatif).

Tuntas adalah layanan pengaduan publik untuk kebersihan Kota Semarang. Sampah liar adalah contoh layanannya; yang dibangun adalah cara agar laporan warga ditangani secara transparan, akuntabel, dan efisien.

| Prinsip tata kelola | Yang dilakukan Tuntas |
|---|---|
| **Transparan** | Pelapor memantau status laporannya tahap demi tahap. Peta, statistik penanganan (waktu respons, waktu penanganan, persentase tuntas per kecamatan), dan alasan laporan yang ditolak terbuka untuk umum tanpa login. |
| **Akuntabel** | Petugas tidak bisa menandai laporan selesai tanpa foto bukti. Setiap perubahan status mencatat nama petugas dan waktunya. Laporan yang ditolak wajib punya alasan yang bisa dibaca pelapor. |
| **Efisien** | Relawan menyaring laporan baru sebelum sampai ke petugas. Laporan ganda cukup didukung, tidak perlu dilaporkan ulang, dan laporan dengan banyak dukungan ditandai Prioritas. Petugas langsung mendapat rute ke lokasi. |
| **Partisipatif** | Warga melapor, mendukung laporan warga lain, mendaftar sebagai relawan, dan mendapat poin untuk laporan yang valid. |

## Akun demo

Semua akun demo memakai kata sandi `password`. Masuk lewat halaman **Masuk** dengan email berikut.

| Peran | Nama | Email | Yang bisa dicoba |
|---|---|---|---|
| Warga | Budi Santoso | `warga@tuntas.test` | Membuat laporan dengan foto, mendukung laporan warga lain, memantau status, menukar poin dengan hadiah |
| Warga | Siti Rahmawati | `siti@tuntas.test` | Akun warga kedua, untuk melihat peringkat |
| Petugas | Hendra Setiawan | `petugas@tuntas.test` | Memverifikasi laporan, menuntaskan dengan foto bukti, memeriksa pendaftar relawan, memproses penukaran hadiah |
| Relawan | Dewi Lestari | `relawan@tuntas.test` | Menilai laporan baru (layak atau tidak, duplikat, saran jenis sampah) sebelum diperiksa petugas |

## Mencoba daftar akun baru

Pendaftaran warga baru bisa dicoba di https://tuntas.net/register. Kode verifikasi (OTP) dikirim ke email Anda, jadi gunakan email yang bisa Anda buka. Kalau tidak ada di kotak masuk, periksa folder Spam.

NIK harus 16 angka dan cocok dengan tanggal lahir serta jenis kelamin. Tidak perlu memakai NIK asli, gunakan contoh berikut.

| Jenis kelamin | Tanggal lahir | NIK percobaan |
|---|---|---|
| Laki-laki | 15 Agustus 2000 | `3374011508000001` |
| Perempuan | 15 Agustus 2000 | `3374015508000001` |

Satu NIK hanya bisa dipakai untuk satu akun. Kalau muncul pesan "NIK ini sudah terdaftar", ganti empat angka terakhir, misalnya `0002`, `0003`, dan seterusnya.

Ketentuan lain:

- Username 4–20 karakter, hanya huruf kecil, angka, titik, dan garis bawah
- Kata sandi minimal 8 karakter dan memuat huruf serta angka

## Fitur utama

- **Lapor dengan foto.** Jenis sampah dan deskripsinya terisi otomatis dari foto, lokasi diambil dari peta.
- **Pantau status.** Setiap laporan punya riwayat dari menunggu, diverifikasi, diproses, sampai tuntas dengan foto bukti.
- **Peta laporan.** Semua laporan tampil di peta beserta statusnya.
- **Poin dan hadiah.** Laporan yang tuntas memberi poin, yang bisa ditukar dengan hadiah. Warga aktif naik gelar dan tampil di peringkat.
- **Relawan.** Warga bisa mendaftar sebagai relawan. Setelah disetujui petugas, relawan membantu menilai laporan baru supaya antrean petugas lebih cepat.
- **Statistik.** Ringkasan laporan yang masuk dan yang sudah tuntas.

## Tim

- Caroline Aurellia
- Annisa
- Dhinie

## Menjalankan di komputer sendiri (opsional)

Bagian ini hanya untuk yang ingin menjalankan kode di laptop sendiri. Untuk mencoba Tuntas, cukup buka https://tuntas.net, semua fitur sudah aktif di sana.

Butuh PHP 8.5, Composer, dan Node.js.

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Untuk analisis foto otomatis, isi `GEMINI_API_KEY` di `.env` dengan kunci Gemini Anda sendiri. Tanpa kunci ini fitur lain tetap berjalan.

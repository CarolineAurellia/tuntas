# AGENTS.md — Aturan kerja untuk proyek Tuntas

Baca file ini dan semua file di `docs/` sebelum mengerjakan tugas apa pun.

## Tentang proyek
Tuntas adalah web app pelaporan sampah di ruang publik Kota Semarang (lomba Web Application Techcomfest 2027).
Warga memotret sampah → AI mengenali jenisnya → relawan/petugas DLH memverifikasi dan menangani → warga mendapat Eco Points.
Peran: pengunjung (belum login), warga, relawan (warga loyal yang bantu menyaring laporan), petugas.

## Tim
Tim baru menguasai HTML, CSS, dan JavaScript dan baru belajar Laravel.
- Jelaskan setiap perubahan dengan bahasa Indonesia yang sederhana: file apa yang dibuat/diubah dan untuk apa.
- Tulis kode yang sederhana dan mudah dibaca. Hindari pola yang rumit kalau ada cara yang lebih gampang.
- Beri komentar singkat berbahasa Indonesia di bagian kode yang penting.
- Kerjakan HANYA yang diminta di prompt. Jangan menambah fitur, halaman, atau package lain tanpa bertanya.

## Teknologi (jangan diganti)
- Laravel 12 dengan Blade (bukan Livewire, Inertia, React, atau Vue).
- Bootstrap 5.3 lewat CDN (bukan Tailwind). Jangan pakai Vite untuk CSS Bootstrap.
- Ikon: Phosphor Icons lewat CDN. Jangan pakai set ikon lain.
- Font: Gabarito (judul) + Hanken Grotesk (isi) dari Google Fonts.
- Peta: Leaflet + OpenStreetMap.
- Database: SQLite selama pengembangan. Data boleh dummy (pakai seeder).
- Server lokal: Laravel Herd (situs dibuka di http://tuntas.test).

## Tampilan
- Ikuti `docs/design-system.md` dan `docs/bootstrap-setup.md` sepenuhnya.
- Semua gaya kustom ditulis di `public/css/tuntas.css`. Jangan menulis kode warna baru di luar token yang ada.
- Mobile-first: rancang untuk lebar HP 375px dulu, lalu desktop (≥992px).
- HP: navigasi bawah. Desktop: sidebar. Isi menu menyesuaikan peran.
- Satu tombol utama per layar. Status laporan selalu badge ikon + tulisan.
- Teks isi dan kolom isian 16px, tombol dan kolom isian minimal 48px tinggi.
- Bahasa antarmuka: Indonesia santai, pakai "kamu", tombol diawali kata kerja.

## Struktur Blade
- `resources/views/layouts/` → layout (guest, app warga, app petugas)
- `resources/views/partials/` → potongan yang dipakai ulang (sidebar, navigasi bawah)
- `resources/views/components/` → komponen kecil (badge status, kartu laporan, kartu poin)
- `resources/views/<fitur>/` → halaman per fitur (warga/, petugas/, auth/)

## Cara kerja
- Selesaikan satu tugas kecil, lalu berhenti dan laporkan cara mengeceknya di browser.
- Sebelum menjalankan perintah yang menghapus file/data atau mengubah database, tanya dulu.
- Setelah selesai, cek daftar di bagian "Daftar cek sebelum halaman dianggap selesai" di `docs/design-system.md`.
<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

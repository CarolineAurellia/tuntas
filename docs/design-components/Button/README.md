# Button

Tombol pill setinggi 48px dengan teks diawali kata kerja; hanya satu tombol utama per layar.

| Jenis | Class | Kapan dipakai |
| --- | --- | --- |
| Utama | `btn btn-primary` | Aksi utama halaman: Kirim laporan, Masuk, Simpan. |
| Sorotan | `btn btn-accent` | Khusus aksi lapor, atau tombol di atas latar hijau tua (kartu poin). |
| Outline | `btn btn-outline-primary` | Aksi kedua di samping tombol utama. |
| Link | `btn btn-link` | Aksi ringan: Batal, Lewati. |
| Bahaya | `btn btn-danger` | Tolak atau hapus, hampir hanya di dashboard petugas. |

- Ikon di dalam tombol memakai `ph-bold`, ukuran 20px, di kiri teks.
- Tombol nonaktif hanya jika memang belum bisa dipakai (misalnya foto belum diambil); jelaskan alasannya di dekat tombol.
- Di HP, tombol utama di bagian bawah formulir boleh selebar layar (`w-100`).
- `btn-accent` bukan bawaan Bootstrap; sudah disediakan di `tuntas.css`.

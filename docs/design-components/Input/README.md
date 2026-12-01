# Input

Kolom isian setinggi 48px dengan label selalu di atas, teks 16px, dan pesan error berupa ikon + kalimat jelas.

- Label wajib ada (`form-label`); placeholder hanya contoh isian, bukan pengganti label.
- Teks bantuan di bawah kolom (`form-text`), misalnya "16 angka sesuai KTP".
- Error: tambahkan `is-invalid` dan pesan `invalid-feedback` dengan ikon `ph-warning-circle`. Tulis apa yang salah dan cara memperbaikinya: "NIK harus 16 angka", bukan "Input tidak valid".
- Saat fokus, border berubah hijau tua dengan cincin mint.
- Untuk angka (NIK, nomor HP) pakai `inputmode="numeric"` supaya HP menampilkan keyboard angka.
- Border kolom memakai `line-strong` agar batasnya terlihat jelas.

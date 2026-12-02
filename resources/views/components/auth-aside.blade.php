{{-- Panel samping halaman daftar (desktop): informasi yang memang dibutuhkan di tiap langkah --}}
@props(['step' => 1])

@php
    $content = $step === 1
        ? [
            'eyebrow' => 'Daftar dalam 2 langkah',
            'title' => 'Gabung bareng warga Semarang',
            'text' => 'Daftar sebentar, lalu kamu bisa langsung lapor sampah di ruang publik dan kumpulkan poin.',
            'items' => [
                ['ph-identification-card', 'Kenapa pakai NIK?', 'Satu NIK satu akun, jadi laporan iseng dan akun ganda tersaring.'],
                ['ph-lock-key', 'NIK kamu aman', 'Disimpan terenkripsi dan selalu tampil tersamar, misalnya 3374 •••• •••• 0003.'],
                ['ph-envelope-simple', 'Langkah berikutnya', 'Kode 6 angka dikirim ke emailmu untuk mengaktifkan akun.'],
            ],
            'note' => 'Pendatang dan mahasiswa rantau tetap bisa daftar. Yang dihitung adalah lokasi laporan, bukan alamat KTP.',
        ]
        : [
            'eyebrow' => 'Langkah terakhir',
            'title' => 'Cek kotak masuk emailmu',
            'text' => 'Masukkan kode 6 angka dari email supaya akunmu aktif dan siap dipakai melapor.',
            'items' => [
                ['ph-timer', 'Berlaku 10 menit', 'Lewat dari itu, minta kode baru saja.'],
                ['ph-tray', 'Belum masuk?', 'Cek folder spam atau promosi. Pengirimnya Tuntas.'],
                ['ph-arrow-clockwise', 'Kirim ulang', 'Bisa minta kode baru setelah 60 detik.'],
            ],
            'note' => null,
        ];
@endphp

<aside {{ $attributes->merge(['class' => 'auth-aside']) }}>
    <div class="eyebrow mb-3" style="color: var(--tn-accent);">{{ $content['eyebrow'] }}</div>
    <h1 class="display-num mb-3" style="font-size: clamp(2rem, 3vw, 2.75rem); line-height: 1.1;">{{ $content['title'] }}</h1>
    <p class="text-mint mb-4">{{ $content['text'] }}</p>

    <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
        @foreach ($content['items'] as [$icon, $title, $text])
            <li class="d-flex gap-3">
                <span class="auth-aside-icon"><i class="ph {{ $icon }}"></i></span>
                <div>
                    <div class="fw-semibold text-white">{{ $title }}</div>
                    <div class="small text-mint">{{ $text }}</div>
                </div>
            </li>
        @endforeach
    </ul>

    @if ($content['note'])
        <p class="small text-mint mb-0 mt-4 pt-3" style="border-top: 1px solid rgba(255,255,255,.15);">{{ $content['note'] }}</p>
    @endif
</aside>

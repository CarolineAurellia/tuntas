{{-- Profil warga (PRD halaman 14), mengikuti referensi Stitch "Profil & Pengaturan". Data dari ProfileController. --}}
@extends('layouts.warga', ['title' => 'Profil - Tuntas'])

@php
    $isAdvanced = $user->verification_level === 'lanjutan';
    $passwordErrors = $errors->getBag('password');
    $openPassword = $passwordErrors->any();
    $photoErrors = $errors->getBag('photo');
    $hasPhoto = $user->avatarUrl() !== null;
    $deleteErrors = $errors->getBag('deleteAccount');
    $isDemo = $user->isDemoAccount();
@endphp

@section('content')
    <div class="app-content">
        <header class="d-flex align-items-center justify-content-between gap-3 mb-3 mb-lg-4">
            <h1 class="page-title mb-0">Profil saya</h1>
            <span class="chip-white border py-1"><i class="ph ph-calendar-blank"></i>Sejak {{ $user->created_at?->locale('id')->translatedFormat('M Y') }}</span>
        </header>

        @if (session('status'))
            <div class="alert rounded-4 d-flex align-items-center gap-2 border-0 bg-mint text-primary fw-semibold" role="status">
                <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
            </div>
        @endif

        <div class="profile-grid">
            {{-- ===== Kartu identitas + kontribusi ===== --}}
            <div class="profile-id">
                <section class="dash-card me-card" aria-label="Ringkasan akun">
                    {{-- Foto profil: ketuk foto atau "Tambah foto", langsung terunggah tanpa tombol simpan --}}
                    <form method="POST" action="{{ route('warga.profil.photo.update') }}" enctype="multipart/form-data" id="photoForm">
                        @csrf
                        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="visually-hidden">
                        <label for="photo" class="me-photo" title="Ganti foto profil">
                            <x-user-avatar :user="$user" class="me-photo-img" id="photoPreview" />
                            <span class="me-photo-cam" aria-hidden="true"><i class="ph-bold ph-camera"></i></span>
                            <span class="visually-hidden">{{ $hasPhoto ? 'Ganti foto profil' : 'Tambah foto profil' }}</span>
                        </label>
                    </form>
                    <div class="me-photo-actions">
                        <label for="photo" role="button">{{ $hasPhoto ? 'Ganti foto' : 'Tambah foto' }}</label>
                        @if ($hasPhoto)
                            <span aria-hidden="true">·</span>
                            <form method="POST" action="{{ route('warga.profil.photo.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Hapus</button>
                            </form>
                        @endif
                    </div>

                    <div class="me-name">{{ $user->name }}</div>
                    <div class="text-secondary small">{{ '@'.$user->username }}</div>
                    <span class="me-title"><i class="ph-fill ph-medal"></i>{{ $user->tierTitle() }}</span>

                    @if ($photoErrors->has('photo'))
                        <div class="field-error justify-content-center mt-2"><i class="ph-bold ph-warning-circle"></i><span>{{ $photoErrors->first('photo') }}</span></div>
                    @endif
                </section>
            </div>

            {{-- ===== Data diri ===== --}}
            <div class="profile-data">
                <section class="dash-card">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="dash-title">Data diri</h2>
                        <span class="chip-white bg-mint"><i class="ph-bold ph-seal-check"></i>{{ $isAdvanced ? 'KTP terverifikasi' : 'Email terverifikasi' }}</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="name" class="form-label">Nama lengkap</label>
                            <div class="input-action">
                                <input type="text" id="name" class="form-control locked-field" value="{{ $user->name }}" readonly aria-describedby="lockedHint">
                                <i class="ph ph-lock locked-icon" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label for="nik" class="form-label">NIK</label>
                            <div class="input-action">
                                <input type="text" id="nik" class="form-control locked-field font-monospace" value="{{ $maskedNik ?? '–' }}" readonly aria-describedby="lockedHint">
                                <i class="ph ph-lock locked-icon" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label">Alamat email</label>
                            <div class="input-action">
                                <input type="email" id="email" class="form-control locked-field" value="{{ $user->email }}" readonly aria-describedby="lockedHint">
                                <i class="ph ph-lock locked-icon" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                    <p id="lockedHint" class="text-caption text-secondary mt-2 mb-0">
                        <i class="ph ph-info"></i> Nama mengikuti KTP dan email digunakan untuk masuk, sehingga tidak dapat diubah. Nama dan NIK tidak pernah ditampilkan ke publik.
                    </p>

                    <hr class="my-4" style="border-color: var(--tn-line); opacity: 1;">

                    <form method="POST" action="{{ route('warga.profil.update') }}" data-validate novalidate>
                        @csrf
                        @method('PUT')
                        <label for="username" class="form-label">Username</label>
                        <div class="d-flex gap-2">
                            <div class="input-group">
                                <span class="input-group-text">@</span>
                                <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}"
                                       minlength="4" maxlength="20" pattern="[a-z0-9._]+" autocomplete="username" required
                                       data-msg-pattern="Username hanya huruf kecil, angka, titik, atau garis bawah.">
                            </div>
                            <button type="submit" class="btn btn-primary px-4 flex-shrink-0">Simpan</button>
                        </div>
                        @error('username')
                            <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>
                        @else
                            <div class="form-text">Nama yang ditampilkan di peringkat. 4–20 karakter: huruf kecil, angka, titik, atau garis bawah.</div>
                        @enderror
                    </form>
                </section>

            </div>

            {{-- ===== Keamanan ===== --}}
            <div class="profile-security">
                <section class="dash-card p-0 overflow-hidden">
                    <h2 class="dash-title px-4 pt-4 pb-2 mb-0">Keamanan akun</h2>
                    <ul class="settings-list border-0 rounded-0">
                        <li class="flex-column align-items-stretch p-0">
                            <button class="settings-link" type="button" data-bs-toggle="collapse" data-bs-target="#passwordForm" aria-expanded="{{ $openPassword ? 'true' : 'false' }}" aria-controls="passwordForm">
                                <span class="settings-icon"><i class="ph ph-lock"></i></span>
                                <span class="d-flex flex-column lh-sm">
                                    <span>Ubah password</span>
                                    <span class="text-caption text-secondary fw-normal">Masukkan password lama terlebih dahulu</span>
                                </span>
                                <i class="ph ph-caret-down ms-auto settings-caret"></i>
                            </button>
                            <div class="collapse {{ $openPassword ? 'show' : '' }}" id="passwordForm">
                                <form method="POST" action="{{ route('warga.profil.password') }}" class="px-4 pb-4" data-validate novalidate>
                                    @csrf
                                    @method('PUT')
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Password lama</label>
                                        <div class="input-action">
                                            <input type="password" id="current_password" name="current_password" class="form-control {{ $passwordErrors->has('current_password') ? 'is-invalid' : '' }}" autocomplete="current-password" required>
                                            <button type="button" class="btn-reveal" data-reveal="current_password" aria-label="Tampilkan password"><i class="ph ph-eye"></i></button>
                                        </div>
                                        @if ($passwordErrors->has('current_password'))
                                            <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $passwordErrors->first('current_password') }}</span></div>
                                        @endif
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6">
                                            <label for="password" class="form-label">Password baru</label>
                                            <div class="input-action">
                                                <input type="password" id="password" name="password" class="form-control {{ $passwordErrors->has('password') ? 'is-invalid' : '' }}" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
                                                <button type="button" class="btn-reveal" data-reveal="password" aria-label="Tampilkan password"><i class="ph ph-eye"></i></button>
                                            </div>
                                            @if ($passwordErrors->has('password'))
                                                <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $passwordErrors->first('password') }}</span></div>
                                            @else
                                                <div class="form-text">Gabungan huruf dan angka</div>
                                            @endif
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                                            <div class="input-action">
                                                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                                                <button type="button" class="btn-reveal" data-reveal="password_confirmation" aria-label="Tampilkan password"><i class="ph ph-eye"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary px-4">Simpan password</button>
                                </form>
                            </div>
                        </li>
                        <li class="p-0">
                            <a href="{{ route('warga.relawan') }}" class="settings-link">
                                <span class="settings-icon"><i class="ph ph-hand-heart"></i></span>
                                <span class="d-flex flex-column lh-sm">
                                    <span>{{ $user->isVolunteer() ? 'Status relawan' : 'Jadi relawan' }}</span>
                                    <span class="text-caption text-secondary fw-normal">{{ $user->isVolunteer() ? 'Anda sudah terverifikasi sebagai relawan' : 'Syarat, verifikasi KTP, dan pendaftaran' }}</span>
                                </span>
                                <i class="ph ph-caret-right ms-auto"></i>
                            </a>
                        </li>
                        <li class="p-0">
                            <form method="POST" action="{{ route('logout') }}" class="w-100">
                                @csrf
                                <button type="submit" class="settings-link text-danger">
                                    <span class="settings-icon is-danger"><i class="ph ph-sign-out"></i></span>Keluar dari akun
                                </button>
                            </form>
                        </li>
                        <li class="p-0">
                            <button type="button" class="settings-link text-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                <span class="settings-icon is-danger"><i class="ph ph-trash"></i></span>
                                <span class="d-flex flex-column lh-sm text-start">
                                    <span>Hapus akun</span>
                                    <span class="text-caption text-secondary fw-normal">Data diri dihapus permanen, tidak bisa dibatalkan</span>
                                </span>
                            </button>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>

    {{-- Hapus akun: konfirmasi password + ketik HAPUS (ProfileController::destroy) --}}
    <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('warga.profil.destroy') }}" class="modal-content rounded-5 border-0" data-validate novalidate>
                @csrf
                @method('DELETE')
                <div class="modal-header border-0 pb-0">
                    <h2 class="dash-title text-danger mb-0" id="deleteAccountTitle"><i class="ph-bold ph-warning"></i> Hapus akun?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if ($isDemo)
                        <div class="dev-note">Ini akun demo untuk juri, jadi tidak bisa dihapus. Coba fitur ini dengan akun yang Anda daftarkan sendiri.</div>
                    @else
                        <p class="small mb-2" style="color: var(--tn-ink);">Yang terjadi jika akun dihapus:</p>
                        <ul class="small text-secondary ps-3 mb-3">
                            <li>Nama, email, NIK, tanggal lahir, dan foto profil dihapus permanen.</li>
                            <li>Poin <strong>{{ number_format($user->points, 0, ',', '.') }}</strong>, gelar, dan riwayat hadiah hilang. Klaim hadiah yang belum diambil dibatalkan.</li>
                            <li>Laporan yang belum dicek petugas ikut dihapus. Laporan yang sudah diverifikasi tetap ada tanpa nama Anda, supaya petugas bisa menuntaskannya.</li>
                            <li>Anda bisa mendaftar lagi dengan email yang sama, mulai dari nol.</li>
                        </ul>

                        <div class="mb-3">
                            <label for="delete_password" class="form-label">Password Anda</label>
                            <input type="password" id="delete_password" name="password" class="form-control {{ $deleteErrors->has('password') ? 'is-invalid' : '' }}" autocomplete="current-password" required data-msg="Masukkan password untuk menghapus akun.">
                            @if ($deleteErrors->has('password'))
                                <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $deleteErrors->first('password') }}</span></div>
                            @endif
                        </div>
                        <div>
                            <label for="delete_confirm" class="form-label">Ketik <strong>HAPUS</strong> untuk konfirmasi</label>
                            <input type="text" id="delete_confirm" name="confirm" class="form-control {{ $deleteErrors->has('confirm') ? 'is-invalid' : '' }}" autocomplete="off" required pattern="HAPUS" data-msg="Ketik HAPUS dengan huruf besar.">
                            @if ($deleteErrors->has('confirm'))
                                <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $deleteErrors->first('confirm') }}</span></div>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
                    @unless ($isDemo)
                        <button type="submit" class="btn btn-danger"><i class="ph-bold ph-trash"></i>Hapus akun saya</button>
                    @endunless
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    @if ($deleteErrors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteAccountModal')).show();
            });
        </script>
    @endif
    <script src="{{ asset('js/form-validation.js') }}?v={{ filemtime(public_path('js/form-validation.js')) }}"></script>
    <script>
        // Foto profil: pratinjau langsung lalu otomatis terunggah, tanpa tombol simpan
        (function () {
            const input = document.getElementById('photo');
            const preview = document.getElementById('photoPreview');
            input.addEventListener('change', function () {
                const file = input.files[0];
                if (!file) {
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran foto maksimal 2 MB. Pilih foto lain.');
                    input.value = '';
                    return;
                }
                preview.style.backgroundImage = 'url(' + URL.createObjectURL(file) + ')';
                preview.classList.add('has-photo');
                preview.closest('.me-photo').classList.add('is-uploading');
                document.getElementById('photoForm').submit();
            });
        })();

        // Tampilkan / sembunyikan password
        document.querySelectorAll('[data-reveal]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.reveal);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                button.querySelector('i').className = show ? 'ph ph-eye-slash' : 'ph ph-eye';
            });
        });
    </script>
@endpush

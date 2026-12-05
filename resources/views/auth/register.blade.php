@extends('layouts.guest', ['title' => 'Daftar - Tuntas'])

@section('content')
    <div class="container section">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-5 d-none d-lg-block">
                <x-auth-aside :step="1" />
            </div>

            <div class="col-lg-7">
                <div class="auth-card">
                    <x-auth-steps :current="1" />

                    <h2 class="page-title mb-2" style="font-size: 1.75rem;">Buat akun baru</h2>
                    <p class="text-secondary mb-4">Isi data sesuai KTP kamu. Semua kolom wajib diisi.</p>

                    <form action="{{ route('register.store') }}" method="POST" data-validate>
                        @csrf

                        {{-- Data sesuai KTP --}}
                        <fieldset class="form-section">
                            <legend class="form-group-title">Data sesuai KTP</legend>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="name" class="form-label">Nama lengkap</label>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Rina Septiani" autocomplete="name" minlength="3" maxlength="100" required>
                                    @error('name')<div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>@enderror
                                </div>

                                <div class="col-12">
                                    <label for="nik" class="form-label">NIK</label>
                                    <input type="text" id="nik" name="nik" value="{{ old('nik') }}" class="form-control @error('nik') is-invalid @enderror" placeholder="3374025109040003" inputmode="numeric" pattern="\d{16}" maxlength="16" data-msg="NIK wajib diisi." data-msg-pattern="NIK harus 16 angka sesuai KTP." required>
                                    @error('nik')
                                        <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>
                                    @else
                                        <div class="form-text d-flex justify-content-between"><span>16 angka, sesuai KTP</span><span id="nikCount">0/16</span></div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="birth_date" class="form-label">Tanggal lahir</label>
                                    <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}" class="form-control @error('birth_date') is-invalid @enderror" max="{{ now()->subDay()->format('Y-m-d') }}" required>
                                    @error('birth_date')<div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <span class="form-label d-block" id="genderLabel">Jenis kelamin</span>
                                    <div class="segmented" role="radiogroup" aria-labelledby="genderLabel" data-field-group="Jenis kelamin">
                                        <input type="radio" class="btn-check" name="gender" id="genderL" value="L" @checked(old('gender') === 'L') required>
                                        <label class="btn btn-outline-primary" for="genderL">Laki-laki</label>
                                        <input type="radio" class="btn-check" name="gender" id="genderP" value="P" @checked(old('gender') === 'P')>
                                        <label class="btn btn-outline-primary" for="genderP">Perempuan</label>
                                    </div>
                                    @error('gender')<div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>@enderror
                                </div>

                                {{-- Pengecekan langsung: NIK vs tanggal lahir & jenis kelamin --}}
                                <div class="col-12">
                                    <div id="nikCheck" class="nik-check" aria-live="polite"></div>
                                </div>
                            </div>
                        </fieldset>

                        {{-- Akun --}}
                        <fieldset class="form-section">
                            <legend class="form-group-title">Akun Tuntas</legend>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" id="username" name="username" value="{{ old('username') }}" class="form-control @error('username') is-invalid @enderror" placeholder="pejuang_selokan" autocomplete="username" minlength="4" maxlength="20" pattern="[a-z0-9._]+" data-msg-pattern="Username hanya huruf kecil, angka, titik, atau garis bawah." required>
                                    @error('username')
                                        <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>
                                    @else
                                        <div class="form-text">Tampil di peringkat, bukan nama asli</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@email.com" autocomplete="email" required>
                                    @error('email')
                                        <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>
                                    @else
                                        <div class="form-text">Kode verifikasi dikirim ke sini</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-action">
                                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
                                        <button type="button" class="btn-reveal" data-reveal="password" aria-label="Tampilkan password"><i class="ph ph-eye"></i></button>
                                    </div>
                                    @error('password')
                                        <div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>
                                    @else
                                        <div class="form-text">Gabungan huruf dan angka</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label">Ulangi password</label>
                                    <div class="input-action">
                                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ketik ulang password" autocomplete="new-password" required>
                                        <button type="button" class="btn-reveal" data-reveal="password_confirmation" aria-label="Tampilkan password"><i class="ph ph-eye"></i></button>
                                    </div>
                                </div>
                            </div>
                        </fieldset>

                        {{-- Persetujuan --}}
                        <fieldset class="form-section">
                            <legend class="form-group-title">Persetujuan</legend>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="agree_nik" name="agree_nik" value="1" @checked(old('agree_nik')) data-msg="Setujui dulu penggunaan NIK untuk verifikasi akun." required>
                                <label class="form-check-label" for="agree_nik">Saya setuju NIK saya dipakai untuk verifikasi akun Tuntas</label>
                                @error('agree_nik')<div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>@enderror
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="agree_honest" name="agree_honest" value="1" @checked(old('agree_honest')) data-msg="Centang persetujuan ini dulu sebelum mendaftar." required>
                                <label class="form-check-label" for="agree_honest">Saya akan melapor dengan jujur dan hanya di ruang publik</label>
                                @error('agree_honest')<div class="field-error"><i class="ph-bold ph-warning-circle"></i><span>{{ $message }}</span></div>@enderror
                            </div>
                        </fieldset>

                        <button type="submit" id="registerSubmit" class="btn btn-primary w-100 mt-4" aria-describedby="agreeHint">Lanjut ke verifikasi email<i class="ph-bold ph-arrow-right"></i></button>
                        <p id="agreeHint" class="text-caption text-secondary text-center mt-2 mb-0 d-none"><i class="ph ph-info"></i> Centang kedua persetujuan di atas supaya tombol bisa dipakai.</p>
                    </form>

                    <p class="text-center text-secondary mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold">Masuk di sini</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Tombol daftar baru aktif setelah kedua persetujuan dicentang
        (function () {
            const boxes = [document.getElementById('agree_nik'), document.getElementById('agree_honest')];
            const submit = document.getElementById('registerSubmit');
            const hint = document.getElementById('agreeHint');
            function sync() {
                const ready = boxes.every(function (box) { return box.checked; });
                submit.disabled = !ready;
                hint.classList.toggle('d-none', ready);
            }
            boxes.forEach(function (box) { box.addEventListener('change', sync); });
            sync();
        })();

        (function () {
            const nik = document.getElementById('nik');
            const birthDate = document.getElementById('birth_date');
            const counter = document.getElementById('nikCount');
            const check = document.getElementById('nikCheck');

            // Hanya angka di kolom NIK
            nik.addEventListener('input', function () {
                nik.value = nik.value.replace(/\D/g, '').slice(0, 16);
                if (counter) {
                    counter.textContent = nik.value.length + '/16';
                }
            });

            // Cek langsung: digit 7-12 NIK = DDMMYY, perempuan DD + 40
            function checkNik() {
                const gender = document.querySelector('input[name="gender"]:checked');
                if (nik.value.length !== 16 || !birthDate.value || !gender) {
                    check.className = 'nik-check';
                    check.innerHTML = '';
                    return;
                }
                const nikDay = parseInt(nik.value.slice(6, 8), 10);
                const isFemale = nikDay > 40;
                const [year, month, day] = birthDate.value.split('-');
                const genderOk = (gender.value === 'P') === isFemale;
                const dateOk = (isFemale ? nikDay - 40 : nikDay) === parseInt(day, 10)
                    && nik.value.slice(8, 10) === month
                    && nik.value.slice(10, 12) === year.slice(2);

                if (genderOk && dateOk) {
                    check.className = 'nik-check is-ok';
                    check.innerHTML = '<i class="ph-bold ph-check-circle"></i>NIK cocok dengan tanggal lahir dan jenis kelamin';
                } else {
                    check.className = 'nik-check is-warn';
                    check.innerHTML = '<i class="ph-bold ph-warning"></i>' + (genderOk ? 'Tanggal lahir belum cocok dengan NIK' : 'Jenis kelamin belum cocok dengan NIK');
                }
            }
            [nik, birthDate].forEach(function (el) { el.addEventListener('input', checkNik); });
            document.querySelectorAll('input[name="gender"]').forEach(function (el) { el.addEventListener('change', checkNik); });
            nik.dispatchEvent(new Event('input'));
            checkNik();

            // Ulangi password harus sama
            const password = document.getElementById('password');
            const confirmation = document.getElementById('password_confirmation');
            function checkConfirmation() {
                confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Password belum sama dengan yang di atas.' : '');
            }
            password.addEventListener('input', checkConfirmation);
            confirmation.addEventListener('input', checkConfirmation);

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
        })();
    </script>
@endpush

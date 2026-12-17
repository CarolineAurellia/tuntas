@extends('layouts.guest', ['title' => 'Buat password baru - Tuntas'])

{{-- Lupa password langkah 2: kode dari email + password baru (PasswordResetController). --}}
@section('content')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-6" style="max-width: 520px;">
            <div class="text-center mb-4">
                <x-logo size="lg" class="mb-3" />
                <h1 class="h1 mb-2">Buat password baru</h1>
                <p class="text-secondary mb-0">Jika <strong style="color: var(--tn-ink);">{{ $email }}</strong> terdaftar, kode 6 angka sudah dikirim ke sana. Berlaku {{ $minutes }} menit.</p>
            </div>

            <div class="card bg-white p-4 shadow-sm mb-4" style="border: 1px solid var(--tn-line);">
                @if (session('status'))
                    <div class="d-flex align-items-center gap-2 rounded-4 px-3 py-2 mb-3 status-tuntas small fw-semibold" role="status">
                        <i class="ph-bold ph-check-circle"></i>{{ session('status') }}
                    </div>
                @endif

                {{-- Hanya muncul saat pengembangan: email belum terkirim sungguhan, isinya masuk ke log --}}
                @if ($devOtp)
                    <div class="dev-note mb-3">
                        <strong>Mode pengembangan:</strong> email belum terkirim sungguhan. Kodenya <strong>{{ $devOtp }}</strong>.
                    </div>
                @endif

                <form id="resetForm" action="{{ route('password.update') }}" method="POST" novalidate>
                    @csrf
                    <label class="form-label" id="otpLabel">Kode dari email</label>
                    <div class="otp-boxes @error('otp') is-invalid @enderror" role="group" aria-labelledby="otpLabel">
                        @for ($i = 1; $i <= 6; $i++)
                            <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}" aria-label="Angka ke-{{ $i }}">
                        @endfor
                    </div>
                    <input type="hidden" name="otp" id="otpValue">
                    <div id="otpError" class="field-error {{ $errors->has('otp') ? '' : 'd-none' }}" role="alert">
                        <i class="ph-bold ph-warning-circle"></i><span>{{ $errors->first('otp') ?: 'Masukkan 6 angka kode dari email.' }}</span>
                    </div>

                    <div class="mt-4">
                        <label for="password" class="form-label">Password baru</label>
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

                    <div class="mt-3">
                        <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                        <div class="input-action">
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ketik ulang password" autocomplete="new-password" required>
                            <button type="button" class="btn-reveal" data-reveal="password_confirmation" aria-label="Tampilkan password"><i class="ph ph-eye"></i></button>
                        </div>
                        <div id="confirmError" class="field-error d-none"><i class="ph-bold ph-warning-circle"></i><span>Password belum sama dengan yang di atas.</span></div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mt-4"><i class="ph-bold ph-lock-key"></i>Simpan password baru</button>
                </form>

                <form action="{{ route('password.resend') }}" method="POST" class="d-flex flex-wrap align-items-center justify-content-center gap-1 mt-3">
                    @csrf
                    <span class="small text-secondary">Belum menerima kode?</span>
                    <button type="submit" id="resendButton" class="btn btn-link p-0 fw-semibold small" style="min-height: auto;" data-wait="{{ $resendIn }}">Kirim ulang kode</button>
                </form>

                <div class="text-center mt-3 pt-3 border-top small" style="border-color: var(--tn-line) !important;">
                    <a href="{{ route('password.request') }}" class="text-decoration-none fw-semibold" style="color: var(--tn-primary);">Ganti email</a>
                    <span class="text-secondary mx-1">·</span>
                    <a href="{{ route('login') }}" class="text-decoration-none fw-semibold" style="color: var(--tn-primary);">Kembali masuk</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        (function () {
            const boxes = Array.from(document.querySelectorAll('.otp-box'));
            const hidden = document.getElementById('otpValue');
            const form = document.getElementById('resetForm');
            const otpError = document.getElementById('otpError');
            const password = document.getElementById('password');
            const confirmation = document.getElementById('password_confirmation');
            const confirmError = document.getElementById('confirmError');

            function sync() {
                hidden.value = boxes.map(function (box) { return box.value; }).join('');
                boxes.forEach(function (box) { box.classList.toggle('is-filled', box.value !== ''); });
            }

            boxes.forEach(function (box, index) {
                box.addEventListener('input', function () {
                    box.value = box.value.replace(/\D/g, '').slice(-1);
                    sync();
                    otpError.classList.add('d-none');
                    box.parentElement.classList.remove('is-invalid');
                    if (box.value) {
                        (boxes[index + 1] || password).focus();
                    }
                });
                box.addEventListener('keydown', function (event) {
                    if (event.key === 'Backspace' && !box.value && boxes[index - 1]) {
                        boxes[index - 1].focus();
                    }
                });
                // Tempel kode sekaligus dari email
                box.addEventListener('paste', function (event) {
                    const digits = (event.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
                    if (!digits) {
                        return;
                    }
                    event.preventDefault();
                    digits.split('').forEach(function (digit, i) { if (boxes[i]) { boxes[i].value = digit; } });
                    sync();
                    (digits.length === 6 ? password : boxes[digits.length]).focus();
                });
            });
            boxes[0].focus();

            confirmation.addEventListener('input', function () { confirmError.classList.add('d-none'); });

            form.addEventListener('submit', function (event) {
                sync();
                let first = null;
                if (hidden.value.length !== 6) {
                    otpError.querySelector('span').textContent = 'Masukkan 6 angka kode dari email.';
                    otpError.classList.remove('d-none');
                    boxes[0].parentElement.classList.add('is-invalid');
                    first = boxes.find(function (box) { return !box.value; }) || boxes[0];
                }
                if (confirmation.value !== password.value) {
                    confirmError.classList.remove('d-none');
                    first = first || confirmation;
                }
                if (first) {
                    event.preventDefault();
                    first.focus();
                }
            });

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

            // Hitung mundur kirim ulang (jeda 60 detik)
            const resend = document.getElementById('resendButton');
            let wait = parseInt(resend.dataset.wait, 10) || 0;
            function tick() {
                if (wait > 0) {
                    resend.disabled = true;
                    resend.textContent = 'Kirim ulang dalam 0:' + String(wait).padStart(2, '0');
                    wait--;
                    setTimeout(tick, 1000);
                } else {
                    resend.disabled = false;
                    resend.textContent = 'Kirim ulang kode';
                }
            }
            tick();
        })();
    </script>
@endpush

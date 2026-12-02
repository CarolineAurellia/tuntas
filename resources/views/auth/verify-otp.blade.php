@extends('layouts.guest', ['title' => 'Verifikasi email - Tuntas'])

@section('content')
    <div class="container section">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-5 d-none d-lg-block">
                <x-auth-aside :step="2" />
            </div>

            <div class="col-lg-7">
                <div class="auth-card" style="max-width: 36rem;">
                    <x-auth-steps :current="2" />

                    <h2 class="page-title mb-2" style="font-size: 1.75rem;">Masukkan kode dari email</h2>
                    <p class="text-secondary mb-4">Kode 6 angka sudah dikirim ke <strong style="color: var(--tn-ink);">{{ $email }}</strong>. Berlaku {{ $minutes }} menit.</p>

                    @if (session('unverified'))
                        <div class="d-flex align-items-start gap-2 rounded-4 px-3 py-2 mb-3 status-diproses small fw-semibold" role="status">
                            <i class="ph-bold ph-info mt-1"></i><span>{{ session('unverified') }}</span>
                        </div>
                    @endif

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

                    <form id="otpForm" action="{{ route('register.otp.verify') }}" method="POST">
                        @csrf
                        <label class="form-label" id="otpLabel">Kode verifikasi</label>
                        <div class="otp-boxes @error('otp') is-invalid @enderror" role="group" aria-labelledby="otpLabel">
                            @for ($i = 1; $i <= 6; $i++)
                                <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}" aria-label="Angka ke-{{ $i }}">
                            @endfor
                        </div>
                        <input type="hidden" name="otp" id="otpValue">
                        <div id="otpError" class="field-error {{ $errors->has('otp') ? '' : 'd-none' }}" role="alert">
                            <i class="ph-bold ph-warning-circle"></i><span>{{ $errors->first('otp') ?: 'Masukkan 6 angka kode dari email.' }}</span>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-4"><i class="ph-bold ph-shield-check"></i>Verifikasi dan aktifkan akun</button>
                    </form>

                    <form action="{{ route('register.otp.resend') }}" method="POST" class="d-flex flex-wrap align-items-center justify-content-center gap-1 mt-3">
                        @csrf
                        <span class="small text-secondary">Belum menerima kode?</span>
                        <button type="submit" id="resendButton" class="btn btn-link p-0 fw-semibold small" style="min-height: auto;" data-wait="{{ $resendIn }}">Kirim ulang kode</button>
                    </form>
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
            const form = document.getElementById('otpForm');
            const error = document.getElementById('otpError');

            function sync() {
                hidden.value = boxes.map(function (box) { return box.value; }).join('');
                boxes.forEach(function (box) { box.classList.toggle('is-filled', box.value !== ''); });
            }

            boxes.forEach(function (box, index) {
                box.addEventListener('input', function () {
                    box.value = box.value.replace(/\D/g, '').slice(-1);
                    sync();
                    error.classList.add('d-none');
                    box.parentElement.classList.remove('is-invalid');
                    if (box.value && boxes[index + 1]) {
                        boxes[index + 1].focus();
                    }
                    if (hidden.value.length === 6) {
                        form.requestSubmit();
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
                    (boxes[digits.length] || boxes[5]).focus();
                    if (digits.length === 6) {
                        form.requestSubmit();
                    }
                });
            });
            boxes[0].focus();

            form.addEventListener('submit', function (event) {
                sync();
                if (hidden.value.length !== 6) {
                    event.preventDefault();
                    error.querySelector('span').textContent = 'Masukkan 6 angka kode dari email.';
                    error.classList.remove('d-none');
                    boxes[0].parentElement.classList.add('is-invalid');
                    (boxes.find(function (box) { return !box.value; }) || boxes[0]).focus();
                }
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

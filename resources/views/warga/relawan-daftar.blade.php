{{-- Formulir daftar relawan: wilayah, alasan, foto KTP, dan swafoto memegang KTP.
     Data dari VolunteerApplicationController::create. --}}
@extends('layouts.warga', ['title' => 'Formulir relawan - Tuntas'])

@section('content')
    <div class="app-content" style="max-width: 44rem;">
        <header class="page-head mb-3 mb-lg-4">
            <a href="{{ route('warga.relawan') }}" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 mb-2"><i class="ph-bold ph-arrow-left"></i>Jadi relawan</a>
            <h1 class="page-title mb-1">Formulir relawan</h1>
            <p class="text-secondary mb-0">Anda sudah memenuhi syarat pelapor aktif. Lengkapi verifikasi KTP dan wajah.</p>
        </header>

        <form method="POST" action="{{ route('warga.relawan.store') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3" data-validate novalidate>
            @csrf

            {{-- 1. Wilayah --}}
            <section class="dash-card">
                <div class="form-step-head"><span class="step-number">1</span><h2 class="dash-title mb-0">Wilayah bantuan</h2></div>
                <div class="mb-3">
                    <label for="district" class="form-label fw-semibold">Kecamatan</label>
                    <select id="district" name="district" class="form-select @error('district') is-invalid @enderror" required data-msg="Pilih kecamatan tempat Anda ingin membantu.">
                        <option value="">Pilih kecamatan</option>
                        @foreach ($districts as $name)
                            <option value="{{ $name }}" @selected(old('district', $lastDistrict) === $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="motivation" class="form-label fw-semibold">Alasan ingin menjadi relawan <span class="fw-normal text-secondary">(opsional)</span></label>
                    <textarea id="motivation" name="motivation" class="form-control @error('motivation') is-invalid @enderror" rows="2" maxlength="280" placeholder="Contoh: Saya sering melihat sampah di sekitar pasar dekat rumah.">{{ old('motivation') }}</textarea>
                    @error('motivation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </section>

            {{-- 2. KTP --}}
            <section class="dash-card">
                <div class="form-step-head"><span class="step-number">2</span><h2 class="dash-title mb-0">Foto KTP</h2></div>
                @if ($maskedNik)
                    <p class="small text-secondary mb-3"><i class="ph ph-identification-card"></i> NIK akun Anda: <strong style="color: var(--tn-ink);">{{ $maskedNik }}</strong>. Pastikan sama dengan KTP yang difoto.</p>
                @endif
                <label class="id-upload @error('ktp_photo') is-invalid @enderror" for="ktp_photo" id="ktpBox" data-upload>
                    <img alt="" class="d-none" data-upload-preview>
                    <span class="id-upload-empty" data-upload-empty>
                        <i class="ph ph-identification-card"></i>
                        <strong>Pilih foto KTP</strong>
                        <span>JPG, PNG, atau WEBP, maksimal 5 MB</span>
                    </span>
                </label>
                <input type="file" id="ktp_photo" name="ktp_photo" accept="image/*" class="visually-hidden" required data-msg="Unggah foto KTP Anda." data-anchor="ktpBox">
                @error('ktp_photo')<div class="small fw-semibold mt-2" style="color: var(--tn-danger);">{{ $message }}</div>@enderror
                <ul class="id-tips mt-3">
                    <li><i class="ph-bold ph-check"></i>KTP utuh, keempat sudutnya terlihat</li>
                    <li><i class="ph-bold ph-check"></i>Tulisan terbaca, tidak silau atau buram</li>
                </ul>
            </section>

            {{-- 3. Swafoto --}}
            <section class="dash-card">
                <div class="form-step-head"><span class="step-number">3</span><h2 class="dash-title mb-0">Swafoto memegang KTP</h2></div>
                <label class="id-upload is-selfie @error('selfie_photo') is-invalid @enderror" for="selfie_photo" id="selfieBox" data-upload>
                    <img alt="" class="d-none" data-upload-preview>
                    <span class="id-upload-empty" data-upload-empty>
                        <i class="ph ph-user-focus"></i>
                        <strong>Ambil swafoto</strong>
                        <span>Wajah dan KTP terlihat dalam satu foto</span>
                    </span>
                </label>
                <input type="file" id="selfie_photo" name="selfie_photo" accept="image/*" capture="user" class="visually-hidden" required data-msg="Unggah swafoto Anda sambil memegang KTP." data-anchor="selfieBox">
                @error('selfie_photo')<div class="small fw-semibold mt-2" style="color: var(--tn-danger);">{{ $message }}</div>@enderror
                <ul class="id-tips mt-3">
                    <li><i class="ph-bold ph-check"></i>Wajah menghadap kamera, tanpa masker atau kacamata hitam</li>
                    <li><i class="ph-bold ph-check"></i>Pegang KTP di samping wajah</li>
                </ul>
            </section>

            {{-- Persetujuan + kirim --}}
            <section class="dash-card">
                <div class="form-check mb-3">
                    <input class="form-check-input @error('agree') is-invalid @enderror" type="checkbox" value="1" id="agree" name="agree" @checked(old('agree')) required data-msg="Centang persetujuan untuk melanjutkan.">
                    <label class="form-check-label small" for="agree">
                        Saya setuju foto KTP dan swafoto hanya dipakai petugas untuk memverifikasi pendaftaran relawan, dan tidak ditampilkan kepada warga lain.
                    </label>
                    @error('agree')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary w-100" id="volunteerSubmit" disabled><i class="ph-bold ph-paper-plane-tilt"></i>Kirim pengajuan</button>
                <p class="text-caption text-secondary text-center mt-2 mb-0" id="volunteerHint">Centang persetujuan di atas untuk mengirim.</p>
            </section>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        // Tombol kirim abu-abu sampai persetujuan dicentang
        (function () {
            const agree = document.getElementById('agree');
            const submit = document.getElementById('volunteerSubmit');
            const hint = document.getElementById('volunteerHint');
            function sync() {
                submit.disabled = !agree.checked;
                hint.classList.toggle('d-none', agree.checked);
            }
            agree.addEventListener('change', sync);
            sync();
        })();

        // Pratinjau foto yang dipilih
        document.querySelectorAll('[data-upload]').forEach(function (box) {
            const input = document.getElementById(box.getAttribute('for'));
            input.addEventListener('change', function () {
                const file = input.files[0];
                const preview = box.querySelector('[data-upload-preview]');
                if (!file) { return; }
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
                box.querySelector('[data-upload-empty]').classList.add('d-none');
                box.classList.add('has-photo');
                box.classList.remove('is-invalid');
            });
        });
    </script>
@endpush

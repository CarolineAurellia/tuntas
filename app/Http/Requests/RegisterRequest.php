<?php

namespace App\Http\Requests;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi registrasi warga dengan NIK (PRD bagian 4, verifikasi dasar).
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'username' => ['required', 'string', 'min:4', 'max:20', 'regex:/^[a-z0-9._]+$/', 'unique:users,username'],
            'nik' => ['required', 'digits:16'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:L,P'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
            'agree_nik' => ['accepted'],
            'agree_honest' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'name.regex' => 'Nama hanya boleh huruf, spasi, titik, petik, atau tanda hubung.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.max' => 'Username maksimal 20 karakter.',
            'username.regex' => 'Username hanya huruf kecil, angka, titik, atau garis bawah.',
            'username.unique' => 'Username ini sudah dipakai. Coba yang lain.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus 16 angka sesuai KTP.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before' => 'Tanggal lahir belum benar.',
            'gender.required' => 'Pilih jenis kelamin.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar, contoh: nama@email.com',
            'email.unique' => 'Email ini sudah terdaftar. Coba masuk saja.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.regex' => 'Password harus gabungan huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
            'agree_nik.accepted' => 'Setujui dulu penggunaan NIK untuk verifikasi akun.',
            'agree_honest.accepted' => 'Centang persetujuan ini dulu sebelum mendaftar.',
        ];
    }

    /**
     * Cek NIK terhadap tanggal lahir, jenis kelamin, dan keunikan.
     * Digit 7-12 NIK = DDMMYY; untuk perempuan DD ditambah 40.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['nik', 'birth_date', 'gender'])) {
                    return;
                }

                $nik = (string) $this->input('nik');
                $nikDay = (int) substr($nik, 6, 2);
                $nikMonth = substr($nik, 8, 2);
                $nikYear = substr($nik, 10, 2);
                $gender = $this->input('gender');
                $birthDate = Carbon::parse($this->input('birth_date'));

                $nikSaysFemale = $nikDay > 40;
                if (($gender === 'P') !== $nikSaysFemale) {
                    $validator->errors()->add('gender', 'Jenis kelamin tidak cocok dengan NIK.');

                    return;
                }

                $day = $nikSaysFemale ? $nikDay - 40 : $nikDay;
                $matchesBirthDate = $day === (int) $birthDate->format('d')
                    && $nikMonth === $birthDate->format('m')
                    && $nikYear === $birthDate->format('y');

                if (! $matchesBirthDate) {
                    $validator->errors()->add('birth_date', 'Tanggal lahir tidak cocok dengan NIK.');

                    return;
                }

                if (User::where('nik_hash', hash('sha256', $nik))->exists()) {
                    $validator->errors()->add('nik', 'NIK ini sudah terdaftar. Satu NIK hanya untuk satu akun.');
                }
            },
        ];
    }
}

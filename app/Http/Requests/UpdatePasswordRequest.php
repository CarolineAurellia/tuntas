<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ganti password: wajib password lama, aturan password baru sama dengan saat registrasi.
 */
class UpdatePasswordRequest extends FormRequest
{
    /**
     * Pesan kesalahan masuk ke "bag" terpisah supaya tidak bercampur dengan form ubah profil.
     */
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.regex' => 'Password baru harus gabungan huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ];
    }
}

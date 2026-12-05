<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Ganti foto profil warga. Jenis file dicek dari isi gambarnya (getimagesize),
 * bukan dari ekstensi saja, dan tidak bergantung pada ekstensi PHP fileinfo.
 */
class UpdatePhotoRequest extends FormRequest
{
    /** Jenis gambar yang diterima beserta ekstensi simpannya. */
    public const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    protected $errorBag = 'photo';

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
            'photo' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('photo')) {
                    return;
                }

                if (! isset(self::ALLOWED_TYPES[$this->imageMime()])) {
                    $validator->errors()->add('photo', 'File ini bukan foto. Pilih foto JPG, PNG, atau WEBP.');
                }
            },
        ];
    }

    /**
     * Jenis gambar sebenarnya dari isi file, null jika bukan gambar.
     */
    public function imageMime(): ?string
    {
        $info = @getimagesize($this->file('photo')->getRealPath());

        return $info['mime'] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Pilih foto terlebih dahulu.',
            'photo.file' => 'Foto gagal diunggah. Coba lagi.',
            'photo.extensions' => 'Pilih foto JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}

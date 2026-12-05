<?php

namespace App\Rules;

use App\Http\Requests\UpdatePhotoRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Memastikan file benar-benar foto JPG, PNG, atau WEBP dengan membaca isinya (getimagesize),
 * tanpa ekstensi PHP fileinfo yang diblokir di komputer pengembang.
 */
class RealImage implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! isset(UpdatePhotoRequest::ALLOWED_TYPES[self::mimeOf($value) ?? ''])) {
            $fail('File ini bukan foto. Pilih foto JPG, PNG, atau WEBP.');
        }
    }

    /**
     * Jenis gambar sebenarnya dari isi file, null jika bukan gambar.
     */
    public static function mimeOf(UploadedFile $file): ?string
    {
        $info = @getimagesize($file->getRealPath());

        return $info['mime'] ?? null;
    }
}

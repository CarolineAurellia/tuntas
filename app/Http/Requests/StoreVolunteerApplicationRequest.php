<?php

namespace App\Http\Requests;

use App\Models\Report;
use App\Rules\RealImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Formulir daftar relawan: kecamatan bertugas, alasan singkat, foto KTP, dan swafoto memegang KTP.
 * Hanya pelapor aktif yang belum relawan dan tidak punya pengajuan yang sedang diperiksa.
 */
class StoreVolunteerApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ! $user->isVolunteer()
            && $user->volunteerEligibility()['eligible']
            && $user->latestVolunteerApplication()?->status !== 'menunggu';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'district' => ['required', Rule::in(Report::DISTRICTS)],
            'motivation' => ['nullable', 'string', 'max:280'],
            'ktp_photo' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'max:5120', new RealImage],
            'selfie_photo' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'max:5120', new RealImage],
            'agree' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'district.required' => 'Pilih kecamatan tempat Anda ingin membantu.',
            'district.in' => 'Kecamatan tidak dikenal.',
            'motivation.max' => 'Alasan maksimal 280 karakter.',
            'ktp_photo.required' => 'Unggah foto KTP Anda.',
            'ktp_photo.extensions' => 'Pilih foto JPG, PNG, atau WEBP.',
            'ktp_photo.max' => 'Ukuran foto KTP maksimal 5 MB.',
            'selfie_photo.required' => 'Unggah swafoto Anda sambil memegang KTP.',
            'selfie_photo.extensions' => 'Pilih foto JPG, PNG, atau WEBP.',
            'selfie_photo.max' => 'Ukuran swafoto maksimal 5 MB.',
            'agree.accepted' => 'Centang persetujuan untuk melanjutkan.',
        ];
    }
}

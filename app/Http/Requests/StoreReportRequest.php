<?php

namespace App\Http\Requests;

use App\Http\Controllers\ReportAnalysisController;
use App\Models\Report;
use App\Rules\RealImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Kirim laporan baru (PRD bagian 7). Maksimal 10 laporan per hari per akun.
 */
class StoreReportRequest extends FormRequest
{
    public const DAILY_LIMIT = 10;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'max:5120', new RealImage],
            'context_photo' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp', 'max:5120', new RealImage],
            'category' => ['required', Rule::in(array_keys(ReportAnalysisController::CATEGORIES))],
            'ai_category' => ['nullable', Rule::in(array_keys(ReportAnalysisController::CATEGORIES))],
            'ai_confidence' => ['nullable', 'integer', 'between:0,100'],
            'latitude' => ['required', 'numeric', 'between:-7.25,-6.85'],
            'longitude' => ['required', 'numeric', 'between:110.25,110.55'],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['required', Rule::in(Report::DISTRICTS)],
            'landmark' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:280'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $sentToday = $this->user()->reports()->withTrashed()->where('created_at', '>=', today())->count();

                if ($sentToday >= self::DAILY_LIMIT) {
                    $validator->errors()->add('photo', 'Anda sudah mengirim '.self::DAILY_LIMIT.' laporan hari ini. Silakan coba lagi besok.');
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Laporan sendiri yang masih berjalan di titik/foto yang sama tidak boleh dikirim ulang
                $ownDuplicate = Report::nearbyDuplicates(
                    (float) $this->input('latitude'),
                    (float) $this->input('longitude'),
                    (string) $this->input('category'),
                    sha1_file($this->file('photo')->getRealPath()) ?: null,
                )->firstWhere('user_id', $this->user()->id);

                if ($ownDuplicate) {
                    $validator->errors()->add('photo', 'Anda sudah melaporkan titik ini ('.$ownDuplicate->code.'). Pantau perkembangannya di Laporan Saya.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Foto wajib dilampirkan.',
            'photo.extensions' => 'Pilih foto JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'context_photo.max' => 'Ukuran foto sekitar maksimal 5 MB.',
            'category.required' => 'Pilih kategori sampahnya.',
            'latitude.required' => 'Tandai lokasi sampah di peta.',
            'longitude.required' => 'Tandai lokasi sampah di peta.',
            'latitude.between' => 'Lokasi harus di dalam Kota Semarang.',
            'longitude.between' => 'Lokasi harus di dalam Kota Semarang.',
            'district.required' => 'Pilih kecamatan.',
            'landmark.required' => 'Patokan wajib diisi supaya petugas mudah menemukan titiknya.',
        ];
    }
}

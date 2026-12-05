<?php

namespace App\Http\Requests;

use App\Http\Controllers\PetugasReportController;
use App\Http\Controllers\ReportAnalysisController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Penilaian awal relawan: Layak / Tidak layak + alasan, koreksi kategori, tanda duplikat (PRD bagian 6).
 */
class StoreVolunteerReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isVolunteer() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'verdict' => ['required', Rule::in(['layak', 'tidak_layak'])],
            'reason' => ['nullable', 'required_if:verdict,tidak_layak', Rule::in(array_keys(PetugasReportController::REJECT_REASONS))],
            'duplicate_code' => ['nullable', 'required_if:reason,duplikat', 'string', 'max:20', Rule::exists('reports', 'code')],
            'suggested_category' => ['nullable', Rule::in(array_keys(ReportAnalysisController::CATEGORIES))],
            'note' => ['nullable', 'string', 'max:280'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verdict.required' => 'Pilih penilaian: layak atau tidak layak.',
            'reason.required_if' => 'Pilih alasan kenapa laporan ini tidak layak.',
            'duplicate_code.required_if' => 'Pilih laporan yang sama dengan laporan ini.',
            'duplicate_code.exists' => 'Nomor laporan itu tidak ditemukan.',
        ];
    }
}

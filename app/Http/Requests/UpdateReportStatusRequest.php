<?php

namespace App\Http\Requests;

use App\Http\Controllers\PetugasReportController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aksi petugas pada satu laporan (PRD bagian 6 nomor 6-7 dan bagian 7).
 * - verify: tanpa isian tambahan
 * - reject: wajib alasan; duplikat wajib nomor laporan asli; alasan lain wajib catatan
 * - complete: wajib foto bukti dan keterangan penyelesaian
 */
class UpdateReportStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'petugas';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $action = $this->input('action');

        return [
            'action' => ['required', Rule::in(['verify', 'reject', 'complete'])],
            'reason' => [Rule::requiredIf($action === 'reject'), 'nullable', Rule::in(array_keys(PetugasReportController::REJECT_REASONS))],
            'original_code' => [Rule::requiredIf($action === 'reject' && $this->input('reason') === 'duplikat'), 'nullable', 'string', 'max:20'],
            'note' => [Rule::requiredIf($action === 'reject' && $this->input('reason') === 'lainnya'), 'nullable', 'string', 'max:500'],
            'completion_type' => [Rule::requiredIf($action === 'complete'), 'nullable', Rule::in(array_keys(PetugasReportController::COMPLETION_TYPES))],
            'proof' => [Rule::requiredIf($action === 'complete'), 'nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Pilih alasan penolakan.',
            'original_code.required' => 'Tulis nomor laporan aslinya, contoh TN-20261203-0011.',
            'note.required' => 'Tulis catatan untuk alasan lain.',
            'completion_type.required' => 'Pilih keterangan penyelesaian.',
            'proof.required' => 'Foto bukti wajib dilampirkan.',
            'proof.image' => 'File bukti harus berupa foto.',
            'proof.mimes' => 'Foto bukti harus JPG, PNG, atau WebP.',
            'proof.max' => 'Foto bukti maksimal 5 MB.',
        ];
    }
}

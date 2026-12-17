<?php

namespace App\Http\Requests;

use App\Http\Controllers\PetugasReportController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aksi petugas pada satu laporan:
 * - verify: validasi laporan (menunggu -> diverifikasi)
 * - reject: wajib alasan; duplikat wajib nomor laporan asli; alasan lain wajib catatan
 * - process: mulai penanganan di lapangan (diverifikasi -> diproses)
 * - complete: wajib foto bukti (validasi via getimagesize tanpa perlu fileinfo) dan keterangan penyelesaian (diproses -> tuntas)
 */
class UpdateReportStatusRequest extends FormRequest
{
    /**
     * Jenis gambar yang diterima beserta ekstensi simpannya. Diperiksa dari isi file, bukan nama file,
     * jadi .jfif, .jpe, atau nama tanpa ekstensi tetap diterima selama isinya foto.
     * Di browser, foto sudah diubah jadi JPG lebih dulu (public/js/proof-photo.js).
     */
    public const ALLOWED_PROOF_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/avif' => 'avif',
    ];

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
            'action' => ['required', Rule::in(['verify', 'reject', 'process', 'complete'])],
            'reason' => [Rule::requiredIf($action === 'reject'), 'nullable', Rule::in(array_keys(PetugasReportController::REJECT_REASONS))],
            'original_code' => [Rule::requiredIf($action === 'reject' && $this->input('reason') === 'duplikat'), 'nullable', 'string', 'max:20'],
            'note' => [Rule::requiredIf($action === 'reject' && $this->input('reason') === 'lainnya'), 'nullable', 'string', 'max:500'],
            'completion_type' => [Rule::requiredIf($action === 'complete'), 'nullable', Rule::in(array_keys(PetugasReportController::COMPLETION_TYPES))],
            'proof' => [Rule::requiredIf($action === 'complete'), 'nullable', 'file', 'max:10240'],
        ];
    }

    /**
     * Pastikan file bukti benar-benar berisi gambar valid (tanpa bergantung pada ekstensi PHP fileinfo).
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('action') !== 'complete' || $validator->errors()->has('proof') || ! $this->hasFile('proof')) {
                    return;
                }

                if (! isset(self::ALLOWED_PROOF_TYPES[$this->proofMime() ?? ''])) {
                    $validator->errors()->add('proof', 'File bukti harus berupa foto (JPG, PNG, WebP, GIF, BMP, atau AVIF).');
                }
            },
        ];
    }

    /** Jenis gambar sebenarnya dari isi file, null jika bukan gambar. */
    public function proofMime(): ?string
    {
        $file = $this->file('proof');
        if (! $file) {
            return null;
        }

        $info = @getimagesize($file->getRealPath());

        return $info['mime'] ?? null;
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
            'proof.required' => 'Foto bukti wajib dilampirkan sebelum menyelesaikan laporan.',
            'proof.file' => 'Foto bukti gagal diunggah. Coba lagi.',
            // Ditolak server sebelum sampai ke aplikasi, biasanya karena file melebihi batas unggah PHP
            'proof.uploaded' => 'Foto bukti gagal terkirim, kemungkinan ukurannya terlalu besar. Ambil ulang foto atau pilih foto lain.',
            'proof.max' => 'Foto bukti maksimal 10 MB.',
        ];
    }
}

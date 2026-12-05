<?php

namespace App\Http\Controllers;

use App\Rules\RealImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menganalisis foto laporan dengan Gemini (PRD bagian 7, "AI identifikasi").
 * Hasil AI hanya saran: pengguna tetap bisa mengganti kategori.
 * Jika AI gagal (belum dikonfigurasi, error, timeout, kuota habis) balasannya ok=false
 * dan halaman menampilkan "Kategori belum terdeteksi, pilih manual".
 */
class ReportAnalysisController extends Controller
{
    /** Kategori resmi (PRD bagian 7). Kunci = nilai yang disimpan, isi = label tampilan. */
    public const CATEGORIES = [
        'tumpukan_liar' => 'Tumpukan sampah liar',
        'saluran_air' => 'Sampah di saluran air/sungai',
        'fasilitas_umum' => 'Sampah berserakan di fasilitas umum',
        'tempat_sampah_rusak' => 'Tempat sampah umum rusak atau kurang',
    ];

    private const SEVERITIES = ['ringan', 'sedang', 'berat'];

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'max:5120', new RealImage],
        ]);

        $key = config('services.gemini.key');
        if (! $key) {
            return $this->failed('AI belum dikonfigurasi.', 503);
        }

        $photo = $request->file('photo');

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $key,
                'Api-Revision' => config('services.gemini.api_revision'),
            ])
                ->timeout(config('services.gemini.timeout', 15))
                ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                    'model' => config('services.gemini.model'),
                    'input' => [
                        ['type' => 'text', 'text' => $this->prompt()],
                        ['type' => 'image', 'data' => base64_encode($photo->get()), 'mime_type' => RealImage::mimeOf($photo)],
                    ],
                    'response_format' => [
                        'type' => 'text',
                        'mime_type' => 'application/json',
                        'schema' => $this->schema(),
                    ],
                ]);
        } catch (Throwable $exception) {
            Log::warning('Analisis foto gagal dihubungi', ['error' => $exception->getMessage()]);

            return $this->failed('AI sedang tidak bisa dihubungi.');
        }

        if (! $response->successful()) {
            Log::warning('Analisis foto ditolak Gemini', ['status' => $response->status(), 'body' => $response->body()]);

            return $this->failed($response->status() === 429 ? 'Kuota AI sedang habis.' : 'AI sedang bermasalah.');
        }

        $result = $this->extractResult($response->json() ?? []);
        if (! $result || ! array_key_exists($result['category'] ?? '', self::CATEGORIES)) {
            Log::warning('Jawaban Gemini tidak terbaca', ['body' => $response->body()]);

            return $this->failed('Jawaban AI tidak terbaca.');
        }

        $severity = in_array($result['severity'] ?? null, self::SEVERITIES, true) ? $result['severity'] : null;

        return response()->json([
            'ok' => true,
            'category' => $result['category'],
            'label' => self::CATEGORIES[$result['category']],
            'confidence' => max(0, min(100, (int) round((float) ($result['confidence'] ?? 0)))),
            'is_trash' => (bool) ($result['is_trash'] ?? true),
            'severity' => $severity,
            'description' => isset($result['description']) ? mb_substr(trim((string) $result['description']), 0, 280) : null,
        ]);
    }

    private function prompt(): string
    {
        $options = collect(self::CATEGORIES)->map(fn (string $label, string $key): string => "- {$key}: {$label}")->implode("\n");

        return <<<PROMPT
        Kamu membantu aplikasi pelaporan sampah di ruang publik Kota Semarang.
        Lihat foto ini dan tentukan kategori masalah sampahnya, pilih SATU kunci dari daftar:
        {$options}

        Isi:
        - category: salah satu kunci di atas
        - confidence: keyakinanmu 0-100
        - is_trash: true jika foto benar-benar memperlihatkan masalah sampah di ruang publik, false jika tidak
        - severity: ringan, sedang, atau berat
        - description: satu kalimat singkat bahasa Indonesia yang menggambarkan kondisi sampahnya (maksimal 140 karakter, tanpa menyebut orang atau plat nomor)
        PROMPT;
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'category' => ['type' => 'string', 'enum' => array_keys(self::CATEGORIES)],
                'confidence' => ['type' => 'number'],
                'is_trash' => ['type' => 'boolean'],
                'severity' => ['type' => 'string', 'enum' => self::SEVERITIES],
                'description' => ['type' => 'string'],
            ],
            'required' => ['category', 'confidence', 'is_trash', 'severity', 'description'],
        ];
    }

    /**
     * Cari objek hasil analisis di dalam respons. Letak teks jawaban di API Interactions
     * belum terdokumentasi pasti, jadi semua string ditelusuri dan yang berupa JSON
     * dengan kunci "category" dipakai.
     *
     * @param  array<mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function extractResult(array $payload): ?array
    {
        if (isset($payload['category'])) {
            return $payload;
        }

        foreach ($payload as $value) {
            if (is_array($value)) {
                $found = $this->extractResult($value);
                if ($found) {
                    return $found;
                }
            } elseif (is_string($value) && str_contains($value, 'category')) {
                $json = trim(preg_replace('/^```(?:json)?|```$/m', '', $value));
                $decoded = json_decode($json, true);
                if (is_array($decoded) && isset($decoded['category'])) {
                    return $decoded;
                }
            }
        }

        return null;
    }

    private function failed(string $reason, int $status = 502): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => 'Kategori belum terdeteksi, pilih manual.', 'reason' => $reason], $status);
    }
}

<?php
/**
 * NAMA FILE: app/Services/AsistenKosService.php
 * FUNGSI: Menghubungkan Laravel dengan layanan eksternal Asisten Kos API (FastAPI) untuk chat, cek kesehatan, dan sinkronisasi pengetahuan.
 * HALAMAN: Tanya Asisten (/tanya-asisten) & Perintah Sinkronisasi/Uji Artisan.
 * CARA MENGUBAH:
 * - Sesuaikan konstanta pemetaan field & header pada blok "UBAH DI SINI" bila skema API berubah.
 */

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AsistenKosService
{
    /* ===== UBAH DI SINI: PEMETAAN FIELD & HEADER API (SESUAI OPENAPI) ===== */
    private const HEADER_API_KEY = 'x-api-key';
    private const HEADER_NGROK_SKIP = 'ngrok-skip-browser-warning';
    private const USER_AGENT = 'KosAzeliaWeb/1.0';

    private const REQ_QUESTION = 'question';
    private const REQ_USE_HYDE = 'use_hyde';
    private const REQ_TOP_K = 'top_k';

    private const RES_ANSWER = 'answer';
    private const RES_SOURCES = 'sources';
    private const SRC_TITLE = 'title';
    private const SRC_KEY = 'key';

    private const ENTRY_TITLE = 'title';
    private const ENTRY_CONTENT = 'content';
    private const OUT_KEY = 'key';
    /* ===== AKHIR UBAH DI SINI ===== */

    /**
     * Mengirim pertanyaan ke endpoint POST /chat dan mengembalikan hasil ternormalisasi.
     * Alasan: Memproses jawaban chatbot dari sisi server dengan validasi skema, timeout, dan retry koneksi.
     */
    public function tanya(string $pertanyaan, string $sesiId): ?array
    {
        if (!$this->aktif() || !$this->punyaUrl()) {
            return null;
        }

        $pertanyaanBersih = mb_substr(trim($pertanyaan), 0, 300);
        if ($pertanyaanBersih === '') {
            return null;
        }

        try {
            $payload = [
                self::REQ_QUESTION => $pertanyaanBersih,
                self::REQ_USE_HYDE => (bool) config('kos.asisten.use_hyde', false),
                self::REQ_TOP_K => (int) config('kos.asisten.top_k', 3),
            ];

            $response = $this->klienHttp()->post($this->url('/chat'), $payload);

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();
            if (!is_array($data)) {
                return null;
            }

            // Pastikan field utama ChatResponse sesuai openapi.json (answer adalah string)
            if (!array_key_exists(self::RES_ANSWER, $data) || !is_string($data[self::RES_ANSWER])) {
                return null;
            }

            $jawaban = trim($this->bersihkanTeksBiasa($data[self::RES_ANSWER]));
            if ($jawaban === '') {
                return null;
            }

            $sumber = [];
            if (isset($data[self::RES_SOURCES]) && is_array($data[self::RES_SOURCES])) {
                foreach ($data[self::RES_SOURCES] as $itemSumber) {
                    if (!is_array($itemSumber)) {
                        continue;
                    }
                    $judulSumber = isset($itemSumber[self::SRC_TITLE]) && is_string($itemSumber[self::SRC_TITLE])
                        ? trim($itemSumber[self::SRC_TITLE])
                        : '';
                    $kunciSumber = isset($itemSumber[self::SRC_KEY]) && is_string($itemSumber[self::SRC_KEY])
                        ? trim($itemSumber[self::SRC_KEY])
                        : '';

                    $label = $judulSumber !== '' ? $judulSumber : $kunciSumber;
                    if ($label !== '') {
                        $sumber[] = mb_substr($this->bersihkanTeksBiasa($label), 0, 100);
                    }
                }
            }

            return [
                'jawaban' => $jawaban,
                'sumber' => array_values(array_unique($sumber)),
            ];
        } catch (Throwable $e) {
            // Laporkan kegagalan tanpa menyertakan isi pertanyaan pengguna atau kunci API
            report($e);
            return null;
        }
    }

    /**
     * Memeriksa status kesehatan endpoint GET /health dengan cache selama 30 detik.
     * Alasan: Mengurangi beban pengecekan berulang ke server FastAPI.
     */
    public function sehat(): bool
    {
        if (!$this->punyaUrl()) {
            return false;
        }

        $detikCache = max(1, (int) config('kos.asisten.cache_health_detik', 30));

        return (bool) Cache::remember('asisten_kos_health_status', $detikCache, function () {
            try {
                $response = $this->klienHttp()->get($this->url('/health'));
                return $response->successful();
            } catch (Throwable $e) {
                report($e);
                return false;
            }
        });
    }

    /**
     * Mengambil daftar pengetahuan dari GET /admin/knowledge.
     * Alasan: Mengetahui entri pengetahuan yang sudah tersimpan di API sebelum sinkronisasi.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function daftarPengetahuan(): ?array
    {
        if (!$this->punyaUrl()) {
            return null;
        }

        try {
            $response = $this->klienHttp()->get($this->url('/admin/knowledge'));
            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();
            if (!is_array($data)) {
                return null;
            }

            $hasil = [];
            foreach ($data as $entri) {
                if (is_array($entri) && isset($entri[self::OUT_KEY]) && is_string($entri[self::OUT_KEY])) {
                    $hasil[] = $entri;
                }
            }

            return $hasil;
        } catch (Throwable $e) {
            report($e);
            return null;
        }
    }

    /**
     * Menyimpan atau memperbarui satu entri pengetahuan lewat PUT /admin/knowledge/{key}.
     * Alasan: Menyamakan informasi publik kos pada penyimpanan pengetahuan chatbot.
     */
    public function simpanPengetahuan(string $key, string $title, string $content): bool
    {
        if (!$this->punyaUrl()) {
            return false;
        }

        $keyBersih = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim($key)));
        $keyBersih = mb_substr((string) $keyBersih, 0, 50);

        $titleBersih = mb_substr(trim($this->bersihkanTeksBiasa($title)), 0, 100);
        $contentBersih = mb_substr(trim($this->bersihkanTeksBiasa($content)), 0, 2000);

        if ($keyBersih === '' || $titleBersih === '' || $contentBersih === '') {
            return false;
        }

        try {
            $response = $this->klienHttp()->put($this->url('/admin/knowledge/' . $keyBersih), [
                self::ENTRY_TITLE => $titleBersih,
                self::ENTRY_CONTENT => $contentBersih,
            ]);

            return $response->successful();
        } catch (Throwable $e) {
            report($e);
            return false;
        }
    }

    /**
     * Menghapus entri pengetahuan lewat DELETE /admin/knowledge/{key}.
     * Alasan: Membersihkan data pengetahuan lama yang sudah dihapus di database Laravel.
     */
    public function hapusPengetahuan(string $key): bool
    {
        if (!$this->punyaUrl()) {
            return false;
        }

        $keyBersih = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim($key)));
        $keyBersih = mb_substr((string) $keyBersih, 0, 50);
        if ($keyBersih === '') {
            return false;
        }

        try {
            $response = $this->klienHttp()->delete($this->url('/admin/knowledge/' . $keyBersih));
            return $response->successful();
        } catch (Throwable $e) {
            report($e);
            return false;
        }
    }

    /**
     * Mengecek apakah fitur asisten diaktifkan pada konfigurasi.
     * Alasan: Memungkinkan mematikan pemanggilan API eksternal secara instan lewat .env.
     */
    public function aktif(): bool
    {
        return (bool) config('kos.asisten.aktif', false);
    }

    /**
     * Mengecek apakah URL dasar API telah dikonfigurasi.
     * Alasan: Menghindari request ke alamat kosong.
     */
    public function punyaUrl(): bool
    {
        return $this->baseUrl() !== '';
    }

    /**
     * Membangun instance HTTP client dengan header standar, timeout, dan retry koneksi.
     * Alasan: Melewati halaman peringatan ngrok gratis, menyertakan API key bila ada, dan mencoba ulang saat gagal koneksi jaringan.
     */
    private function klienHttp(): PendingRequest
    {
        $timeout = max(1, (int) config('kos.asisten.timeout', 8));
        $retryTimes = max(0, (int) config('kos.asisten.retry_times', 1));
        $retrySleep = max(50, (int) config('kos.asisten.retry_sleep_ms', 150));

        $headers = [
            self::HEADER_NGROK_SKIP => '1',
            'User-Agent' => self::USER_AGENT,
            'Accept' => 'application/json',
        ];

        $apiKey = trim((string) config('kos.asisten.api_key', ''));
        if ($apiKey !== '') {
            $headers[self::HEADER_API_KEY] = $apiKey;
        }

        return Http::withHeaders($headers)
            ->timeout($timeout)
            ->retry($retryTimes, $retrySleep, function (Throwable $exception) {
                // Retry hanya untuk kegagalan koneksi jaringan/timeout, bukan respons 4xx/5xx HTTP
                return !($exception instanceof \Illuminate\Http\Client\RequestException);
            }, throw: false);
    }

    /**
     * Mengambil URL dasar API tanpa garis miring di akhir.
     * Alasan: Menjaga penggabungan path endpoint tetap konsisten.
     */
    private function baseUrl(): string
    {
        return rtrim(trim((string) config('kos.asisten.url', '')), '/');
    }

    /**
     * Menggabungkan base URL dengan path endpoint.
     * Alasan: Menghindari duplikasi atau kehilangan garis miring antar bagian URL.
     */
    private function url(string $path): string
    {
        return $this->baseUrl() . '/' . ltrim($path, '/');
    }

    /**
     * Membersihkan tag HTML agar hasil tampil sebagai teks biasa yang aman.
     * Alasan: Jawaban dari API eksternal tidak boleh diperlakukan sebagai HTML mentah.
     */
    private function bersihkanTeksBiasa(string $teks): string
    {
        return strip_tags($teks);
    }
}
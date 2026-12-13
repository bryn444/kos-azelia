<?php
/**
 * NAMA FILE: app/Console/Commands/TesAsistenCommand.php
 * FUNGSI: Perintah artisan `kos:tes-asisten "pertanyaan"` untuk menguji alur jawaban asisten (database, asisten API, atau cadangan) beserta waktu respons.
 * HALAMAN: CLI / Terminal Artisan.
 * CARA MENGUBAH: Sesuaikan format keluaran pada method handle().
 */

namespace App\Console\Commands;

use App\Models\InformasiKos;
use App\Services\AsistenKetersediaan;
use App\Services\AsistenKosService;
use Illuminate\Console\Command;

/**
 * Perintah CLI untuk menguji jawaban Asisten Kos dari database, API, atau fallback.
 * Alasan: Waktu respons dan mode jawaban ditampilkan agar alur dapat diperiksa tanpa browser.
 */
class TesAsistenCommand extends Command
{
    protected $signature = 'kos:tes-asisten {pertanyaan : Teks pertanyaan yang ingin diuji}';

    protected $description = 'Uji respons asisten kos (mode database, asisten API, atau cadangan) beserta waktu respons';

    /**
     * Menjalankan pengujian pertanyaan dan mencetak mode, jawaban, sumber, serta durasi ms.
     * Alasan: Memudahkan pengujian alur jawaban tanpa harus membuka browser atau menyalakan API eksternal.
     */
    public function handle(
        AsistenKetersediaan $asistenKetersediaan,
        AsistenKosService $asistenKosService
    ): int {
        $mulai = microtime(true);
        $pertanyaan = trim((string) $this->argument('pertanyaan'));

        if ($pertanyaan === '') {
            $this->error('Pertanyaan tidak boleh kosong.');
            return self::FAILURE;
        }

        // Pertanyaan dibatasi agar sesuai batas validasi pada alur web.
        $pertanyaanBatas = mb_substr($pertanyaan, 0, 200);

        if ($asistenKetersediaan->cocokPertanyaanKetersediaan($pertanyaanBatas)) {
            $hasil = $asistenKetersediaan->jawab();
            $mode = 'database';
        } elseif ($asistenKosService->aktif() && ($responApi = $asistenKosService->tanya($pertanyaanBatas, 'cli-test')) !== null) {
            $hasil = [
                'jawaban' => $responApi['jawaban'],
                'sumber' => $responApi['sumber'] ?? [],
            ];
            $mode = 'asisten';
        } else {
            $hasil = $this->jawabanCadangan($pertanyaanBatas);
            $mode = 'cadangan';
        }

        $elapsedMs = (int) round((microtime(true) - $mulai) * 1000);

        $this->info("Mode       : {$mode}");
        $this->info("Waktu      : {$elapsedMs} ms");
        $this->line('Jawaban    : ' . $hasil['jawaban']);
        $this->line('Sumber     : ' . (!empty($hasil['sumber']) ? implode(', ', $hasil['sumber']) : '-'));

        return self::SUCCESS;
    }

    /**
     * Menghasilkan jawaban cadangan berbasis pencocokan kata kunci terhadap informasi_kos.
     * Alasan: Memastikan pengujian CLI menampilkan hasil fallback yang sama dengan controller.
     */
    private function jawabanCadangan(string $pertanyaan): array
    {
        // Pencocokan dibuat huruf kecil agar kata kunci tidak bergantung pada kapitalisasi.
        $keyword = strtolower(trim($pertanyaan));
        $informasis = InformasiKos::all();

        foreach ($informasis as $info) {
            $judulLower = strtolower((string) $info->judul);
            $deskripsiLower = strtolower((string) $info->deskripsi);
            $kategoriLower = strtolower((string) $info->kategori);

            if (
                ($kategoriLower !== '' && str_contains($keyword, $kategoriLower)) ||
                ($judulLower !== '' && str_contains($keyword, $judulLower)) ||
                ($judulLower !== '' && str_contains($judulLower, $keyword)) ||
                (str_contains($keyword, 'harga') && str_contains($kategoriLower, 'harga')) ||
                (str_contains($keyword, 'fasilitas') && str_contains($kategoriLower, 'fasilitas')) ||
                (str_contains($keyword, 'aturan') && str_contains($kategoriLower, 'aturan')) ||
                (str_contains($keyword, 'hewan') && str_contains($deskripsiLower, 'hewan'))
            ) {
                return [
                    'jawaban' => $info->judul . ': ' . $info->deskripsi,
                    'sumber' => [$info->judul],
                ];
            }
        }

        $nomorWa = preg_replace('/[^0-9]/', '', (string) config('kos.whatsapp', ''));
        $pesan = 'Halo, saya ingin menanyakan informasi mengenai Kos Azelia.';

        return [
            'jawaban' => 'Maaf, informasi tersebut tidak ditemukan dalam sistem. Silakan hubungi pengelola langsung untuk bantuan lebih lanjut.',
            'sumber' => [],
            'wa_url' => 'https://wa.me/' . $nomorWa . '?text=' . urlencode($pesan),
        ];
    }
}
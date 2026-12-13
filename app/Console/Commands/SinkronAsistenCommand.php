<?php
/**
 * NAMA FILE: app/Console/Commands/SinkronAsistenCommand.php
 * FUNGSI: Perintah artisan `kos:sinkron-asisten` untuk menyinkronkan data pengetahuan publik (informasi_kos, rentang tarif, dan fasilitas per lantai) ke Asisten Kos API.
 * HALAMAN: CLI / Terminal Artisan.
 * CARA MENGUBAH: Sesuaikan kunci pengetahuan atau ringkasan konten pada method susunEntriPengetahuan().
 */

namespace App\Console\Commands;

use App\Models\InformasiKos;
use App\Models\Kamar;
use App\Services\AsistenKosService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Perintah CLI untuk menyinkronkan pengetahuan publik ke Asisten Kos API.
 * Alasan: Data aman dikirim per kunci, sedangkan entri lama yang tidak lagi dipakai dapat dihapus.
 */
class SinkronAsistenCommand extends Command
{
    protected $signature = 'kos:sinkron-asisten {--dry-run : Tampilkan data yang akan dikirim/dihapus tanpa mengubah data di API}';

    protected $description = 'Sinkronkan informasi publik kos, rentang tarif, dan fasilitas per lantai ke Asisten Kos API';

    /**
     * Menjalankan proses sinkronisasi pengetahuan publik ke endpoint admin knowledge API.
     * Alasan: Menjaga basis pengetahuan chatbot tetap mutakhir tanpa mengirim status kamar atau data penghuni.
     */
    public function handle(AsistenKosService $asistenKosService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (!$dryRun && !$asistenKosService->punyaUrl()) {
            $this->error('ASISTEN_API_URL belum diatur di konfigurasi/environment.');
            return self::FAILURE;
        }

        $entriTarget = $this->susunEntriPengetahuan();
        $kunciTarget = array_keys($entriTarget);

        $dikirim = 0;
        $dihapus = 0;
        $gagal = 0;

        // Setiap entri target dikirim dengan kunci yang sama agar pembaruan tidak membuat duplikat.
        foreach ($entriTarget as $key => $item) {
            if ($dryRun) {
                $this->line("[DRY-RUN] PUT /admin/knowledge/{$key} | Judul: {$item['title']}");
                $dikirim++;
                continue;
            }

            try {
                $berhasil = $asistenKosService->simpanPengetahuan($key, $item['title'], $item['content']);
                if ($berhasil) {
                    $dikirim++;
                } else {
                    $gagal++;
                    $this->warn("Gagal mengirim entri: {$key}");
                }
            } catch (Throwable $e) {
                report($e);
                $gagal++;
                $this->warn("Terjadi kesalahan saat mengirim entri: {$key}");
            }
        }

        // Entri info lama yang tidak lagi ada di tabel dihapus agar chatbot tidak memakai data usang.
        $entriEksisting = null;
        if (!$dryRun) {
            $entriEksisting = $asistenKosService->daftarPengetahuan();
            if ($entriEksisting === null) {
                $gagal++;
                $this->warn('Gagal membaca daftar pengetahuan yang ada di API.');
            }
        }

        if (is_array($entriEksisting)) {
            foreach ($entriEksisting as $entri) {
                $keyLama = (string) ($entri['key'] ?? '');
                if (str_starts_with($keyLama, 'info-') && !in_array($keyLama, $kunciTarget, true)) {
                    try {
                        if ($asistenKosService->hapusPengetahuan($keyLama)) {
                            $dihapus++;
                        } else {
                            $gagal++;
                            $this->warn("Gagal menghapus entri lama: {$keyLama}");
                        }
                    } catch (Throwable $e) {
                        report($e);
                        $gagal++;
                        $this->warn("Terjadi kesalahan saat menghapus entri lama: {$keyLama}");
                    }
                }
            }
        }

        $this->newLine();
        $this->info("Ringkasan sinkronisasi: dikirim={$dikirim}, dihapus={$dihapus}, gagal={$gagal}" . ($dryRun ? ' (mode dry-run)' : ''));

        return $gagal > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Menyusun daftar entri pengetahuan publik yang aman dikirim ke API.
     * Alasan: Hanya mengirim informasi umum yang jarang berubah (informasi_kos, rentang tarif, fasilitas lantai).
     *
     * @return array<string, array{title: string, content: string}>
     */
    private function susunEntriPengetahuan(): array
    {
        $entri = [];

        // Kunci info-{id} menghubungkan satu baris informasi dengan satu entri API.
        $informasis = InformasiKos::query()->orderBy('id', 'asc')->get();
        foreach ($informasis as $info) {
            $key = 'info-' . $info->id;
            $kategori = trim((string) $info->kategori);
            $judul = trim((string) $info->judul);
            $deskripsi = trim((string) $info->deskripsi);

            $title = $kategori !== '' ? "[{$kategori}] {$judul}" : $judul;
            $content = $kategori !== ''
                ? "Kategori: {$kategori}\nJudul: {$judul}\n{$deskripsi}"
                : "{$judul}\n{$deskripsi}";

            $entri[$key] = [
                'title' => mb_substr($title, 0, 100),
                'content' => mb_substr($content, 0, 2000),
            ];
        }

        // Tarif hanya mengirim nilai minimum dan maksimum, tanpa status kamar atau data penghuni.
        if (Schema::hasTable('kamar')) {
            $tarifMin = Kamar::query()->min('tarif');
            $tarifMax = Kamar::query()->max('tarif');

            if ($tarifMin !== null && $tarifMax !== null) {
                $minFormatted = 'Rp' . number_format((int) $tarifMin, 0, ',', '.');
                $maxFormatted = 'Rp' . number_format((int) $tarifMax, 0, ',', '.');

                $teksTarif = (int) $tarifMin === (int) $tarifMax
                    ? "Tarif sewa kamar kos per bulan adalah {$minFormatted}."
                    : "Rentang tarif sewa kamar kos per bulan mulai dari {$minFormatted} sampai {$maxFormatted}.";

                $entri['tarif-kos'] = [
                    'title' => 'Rentang Tarif Sewa Kamar',
                    'content' => $teksTarif,
                ];
            }
        }

        // Fasilitas lantai dibentuk dari konfigurasi agar tidak perlu membaca data kamar satu per satu.
        $lantaiConfig = config('denah.lantai', []);
        if (is_array($lantaiConfig)) {
            foreach ($lantaiConfig as $noLantai => $infoLantai) {
                if (!is_array($infoLantai)) {
                    continue;
                }
                $no = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $noLantai));
                if ($no === '') {
                    continue;
                }

                $namaLantai = (string) ($infoLantai['nama'] ?? "Lantai {$noLantai}");
                $termasuk = (string) ($infoLantai['termasuk'] ?? '-');
                $dekat = (string) ($infoLantai['dekat'] ?? '-');
                $fasilitasDefault = is_array($infoLantai['fasilitas_default'] ?? null)
                    ? implode(', ', $infoLantai['fasilitas_default'])
                    : '-';

                $entri["fasilitas-lantai-{$no}"] = [
                    'title' => mb_substr("Fasilitas {$namaLantai}", 0, 100),
                    'content' => mb_substr(
                        "{$namaLantai}. Fasilitas bawaan kamar: {$fasilitasDefault}. Termasuk: {$termasuk}. Dekat dengan: {$dekat}.",
                        0,
                        2000
                    ),
                ];
            }
        }

        return $entri;
    }
}
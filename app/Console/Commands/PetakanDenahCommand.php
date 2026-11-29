<?php
/**
 * NAMA FILE: app/Console/Commands/PetakanDenahCommand.php (DITAMBAHKAN REVISI KAMAR 1)
 * FUNGSI: Perintah Artisan untuk memetakan nomor kamar (K01..K15) ke slot denah (K-1..K-15) secara otomatis.
 * HALAMAN: CLI / Terminal (php artisan kos:petakan-denah).
 * CARA MENGUBAH: Sesuaikan pola nomor kamar atau rentang slot pada method handle().
 */

namespace App\Console\Commands;

use App\Models\Kamar;
use Illuminate\Console\Command;

class PetakanDenahCommand extends Command
{
    /**
     * Nama dan parameter perintah Artisan.
     */
    protected $signature = 'kos:petakan-denah {--dry-run : Simulasi pemetaan tanpa menyimpan perubahan ke database}';

    /**
     * Deskripsi perintah pada daftar artisan.
     */
    protected $description = 'Memetakan kamar yang belum punya denah_slot ke slot K-1 sampai K-15 berdasarkan nomor kamar';

    /**
     * Menjalankan proses pemetaan denah kamar dan mencetak tabel hasilnya.
     * Alasan: Mempercepat pengisian awal slot denah untuk kamar bernomor K01-K15 tanpa menimpa kamar bernama bebas.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($isDryRun) {
            $this->info('Mode simulasi (--dry-run): tidak ada data yang diubah di database.');
        }

        // Ambil daftar seluruh slot valid dari config/denah.php
        $slotValid = [];
        foreach (config('denah.layout', []) as $dataLantai) {
            $slotValid = array_merge($slotValid, array_keys($dataLantai['rooms'] ?? []));
        }

        // Catat slot yang sudah terpakai agar tidak terjadi bentrok
        $slotTerpakai = Kamar::whereNotNull('denah_slot')
            ->pluck('denah_slot')
            ->flip()
            ->all();

        $kamars = Kamar::orderBy('id')->get();
        $barisTabel = [];
        $jumlahDipetakan = 0;

        foreach ($kamars as $kamar) {
            if (!empty($kamar->denah_slot)) {
                $barisTabel[] = [
                    $kamar->nomor_kamar,
                    $kamar->denah_slot,
                    'Dilewati (sudah memiliki slot denah)',
                ];
                continue;
            }

            // Cocokkan pola K01, K1, K-01, K 15, dst.
            if (!preg_match('/^K[-\s]?0*(\d{1,2})$/i', trim($kamar->nomor_kamar), $cocok)) {
                $barisTabel[] = [
                    $kamar->nomor_kamar,
                    '-',
                    'Dilewati (nama kamar bebas / tidak berpola K1..K15)',
                ];
                continue;
            }

            $angka = (int) $cocok[1];
            if ($angka < 1 || $angka > 15) {
                $barisTabel[] = [
                    $kamar->nomor_kamar,
                    '-',
                    "Dilewati (angka {$angka} di luar rentang 1 sampai 15)",
                ];
                continue;
            }

            $targetSlot = 'K-' . $angka;

            if (!in_array($targetSlot, $slotValid, true)) {
                $barisTabel[] = [
                    $kamar->nomor_kamar,
                    $targetSlot,
                    'Dilewati (slot tidak ditemukan di config/denah.php)',
                ];
                continue;
            }

            if (isset($slotTerpakai[$targetSlot])) {
                $barisTabel[] = [
                    $kamar->nomor_kamar,
                    $targetSlot,
                    "Dilewati (slot {$targetSlot} sudah dipakai kamar lain)",
                ];
                continue;
            }

            // Tandai slot sudah dipakai agar tidak dipakai kamar berikutnya dalam run yang sama
            $slotTerpakai[$targetSlot] = true;
            $jumlahDipetakan++;

            if (!$isDryRun) {
                $kamar->update(['denah_slot' => $targetSlot]);
            }

            $barisTabel[] = [
                $kamar->nomor_kamar,
                $targetSlot,
                $isDryRun ? 'Akan dipetakan (simulasi)' : 'Dipetakan',
            ];
        }

        $this->table(['Kamar', 'Slot', 'Status / Alasan'], $barisTabel);

        $ringkasan = $isDryRun
            ? "Selesai simulasi: {$jumlahDipetakan} kamar siap dipetakan."
            : "Selesai: {$jumlahDipetakan} kamar berhasil dipetakan ke denah.";
        $this->info($ringkasan);

        return self::SUCCESS;
    }
}
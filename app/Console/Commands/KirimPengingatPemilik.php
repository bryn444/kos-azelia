<?php
/**
 * NAMA FILE: KirimPengingatPemilik.php (DIPERBARUI TAHAP 10 & TAHAP 10B)
 * FUNGSI: Perintah artisan `kos:pengingat` untuk mengirim pengingat rekap bulanan, tunggakan mingguan, dan pengingat harian pengelola.
 * HALAMAN: Dijadwalkan via routes/console.php atau dijalankan manual lewat terminal.
 * CARA MENGUBAH: Gunakan opsi `--paksa` saat pengujian manual tanpa menunggu jam/tanggal jadwal.
 */

namespace App\Console\Commands;

use App\Services\PengingatPemilikService;
use App\Services\PengingatPengelolaService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Perintah CLI untuk menjalankan pengingat pemilik dan pengelola sesuai jadwal.
 * Alasan: Opsi --paksa memungkinkan pengujian tanpa menunggu jam atau tanggal tertentu.
 */
class KirimPengingatPemilik extends Command
{
    protected $signature = 'kos:pengingat {--paksa : Buat pengingat langsung tanpa menunggu jam, tanggal rekap, atau hari tunggakan}';

    protected $description = 'Memeriksa dan membuat notifikasi pengingat untuk pemilik dan pengelola kos';

    /**
     * Menjalankan proses pembuatan pengingat untuk akun pemilik dan pengelola.
     * Alasan: Dipanggil terjadwal atau manual saat pengujian dengan dukungan opsi --paksa.
     */
    public function handle(
        PengingatPemilikService $servicePemilik,
        PengingatPengelolaService $servicePengelola
    ): int {
        $paksa = (bool) $this->option('paksa');

        // Saat tidak dipaksa, perintah menunggu jam pengingat yang ditetapkan di konfigurasi.
        if (!$paksa) {
            $jamTarget = (string) config('kos.notifikasi.jam_pengingat', '07:00');
            $waktuSekarang = Carbon::now('Asia/Jakarta')->format('H:i');
            if ($waktuSekarang < $jamTarget) {
                $this->info("Belum mencapai jam pengingat ({$jamTarget} WIB). Gunakan --paksa untuk menjalankan sekarang.");
                return self::SUCCESS;
            }
        }

        // Kedua service dijalankan terpisah agar jumlah notifikasi baru dapat dilaporkan per peran.
        $jumlahPemilik = $servicePemilik->jalankanUntukSemuaPemilik($paksa);
        $jumlahPengelola = $servicePengelola->jalankanUntukSemuaPengelola($paksa);
        $total = $jumlahPemilik + $jumlahPengelola;

        $this->info("Pengecekan pengingat selesai. Pemilik: {$jumlahPemilik}, Pengelola: {$jumlahPengelola}, Total baru: {$total}.");

        return self::SUCCESS;
    }
}
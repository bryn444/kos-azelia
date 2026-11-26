<?php
/**
 * NAMA FILE: KirimPengingatPemilik.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Perintah artisan `kos:pengingat` untuk mengirim pengingat rekap bulanan dan tunggakan mingguan.
 * HALAMAN: Dijadwalkan via routes/console.php atau dijalankan manual lewat terminal.
 * CARA MENGUBAH: Gunakan opsi `--paksa` saat pengujian manual tanpa menunggu tanggal/hari jadwal.
 */

namespace App\Console\Commands;

use App\Services\PengingatPemilikService;
use Illuminate\Console\Command;

class KirimPengingatPemilik extends Command
{
    protected $signature = 'kos:pengingat {--paksa : Buat pengingat langsung tanpa menunggu tanggal rekap atau hari tunggakan}';

    protected $description = 'Memeriksa dan membuat notifikasi pengingat rekap bulanan dan tunggakan mingguan untuk pemilik kos';

    /**
     * Menjalankan proses pembuatan pengingat untuk seluruh akun pemilik.
     * Alasan: Dipanggil otomatis setiap hari pukul 07:00 atau secara manual saat pengujian.
     */
    public function handle(PengingatPemilikService $service): int
    {
        $paksa = (bool) $this->option('paksa');
        $jumlah = $service->jalankanUntukSemuaPemilik($paksa);

        $this->info("Pengecekan pengingat selesai. Notifikasi baru dibuat: {$jumlah}.");

        return self::SUCCESS;
    }
}
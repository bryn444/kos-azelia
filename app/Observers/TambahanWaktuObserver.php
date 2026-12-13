<?php
/**
 * NAMA FILE: TambahanWaktuObserver.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Mengirim notifikasi ke pemilik saat pengelola memberikan tambahan waktu bayar.
 * HALAMAN: Proses latar belakang model TambahanWaktu.
 * CARA MENGUBAH: Sesuaikan kondisi pemicu pada method created().
 */

namespace App\Observers;

use App\Models\Pengguna;
use App\Models\TambahanWaktu;
use App\Notifications\TambahanWaktuDiberikan;
use Throwable;

/**
 * Observer untuk memberi tahu pemilik saat pengelola memberikan tambahan waktu bayar.
 * Alasan: Perubahan tenggat perlu tercatat sebagai kejadian yang dapat diawasi pemilik.
 */
class TambahanWaktuObserver
{
    /**
     * Mengirim notifikasi TambahanWaktuDiberikan saat keringanan tenggat baru dibuat.
     * Alasan: Pemilik mengetahui adanya penundaan jatuh tempo dan alasannya.
     */
    public function created(TambahanWaktu $tambahanWaktu): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        try {
            $penerima = Pengguna::where('role', 'pemilik')->get();
            foreach ($penerima as $pemilik) {
                if ($pemilik->notifikasiAktif('tambahan_waktu')) {
                    $pemilik->notify(new TambahanWaktuDiberikan($tambahanWaktu));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
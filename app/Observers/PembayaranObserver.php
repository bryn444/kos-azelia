<?php
/**
 * NAMA FILE: PembayaranObserver.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Mengirim notifikasi ke pemilik saat pembayaran dicatat atau dibatalkan tanpa mengubah controller.
 * HALAMAN: Proses latar belakang model Pembayaran.
 * CARA MENGUBAH: Sesuaikan kondisi pemicu notifikasi pada method created() dan updated().
 */

namespace App\Observers;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Notifications\PembayaranDibatalkan;
use App\Notifications\PembayaranTercatat;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Observer untuk mengirim notifikasi pemilik saat pembayaran dicatat atau dibatalkan.
 * Alasan: Perubahan transaksi dapat berasal dari berbagai alur dan perlu selalu diawasi.
 */
class PembayaranObserver
{
    /**
     * Mengirim notifikasi PembayaranTercatat saat transaksi pembayaran baru disimpan (bukan batal).
     * Alasan: Pemilik langsung mengetahui setiap pemasukan tunai yang dicatat pengelola.
     */
    public function created(Pembayaran $pembayaran): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        // Pembayaran yang sudah dibatalkan saat dibuat tidak boleh memicu notifikasi tercatat.
        if ($pembayaran->dibatalkan_pada !== null) {
            return;
        }

        try {
            $pembayaran->loadMissing('pencatat');
            $namaPencatat = $pembayaran->pencatat->nama_lengkap
                ?? (Auth::user()->nama_lengkap ?? 'Pengelola');

            $penerima = Pengguna::where('role', 'pemilik')->get();
            foreach ($penerima as $pemilik) {
                if ($pemilik->notifikasiAktif('pembayaran_tercatat')) {
                    $pemilik->notify(new PembayaranTercatat($pembayaran, $namaPencatat));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Mengirim notifikasi PembayaranDibatalkan saat dibatalkan_pada berubah dari kosong menjadi terisi.
     * Alasan: Pengawasan ketat agar pembatalan transaksi selalu terpantau oleh pemilik.
     */
    public function updated(Pembayaran $pembayaran): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        // Hanya perubahan pada tanggal pembatalan yang boleh memicu notifikasi pembatalan.
        if (!$pembayaran->wasChanged('dibatalkan_pada')) {
            return;
        }

        $sebelumnya = $pembayaran->getOriginal('dibatalkan_pada');
        if ($sebelumnya !== null || $pembayaran->dibatalkan_pada === null) {
            return;
        }

        try {
            $namaPembatal = Auth::user()->nama_lengkap
                ?? ($pembayaran->pencatat->nama_lengkap ?? 'Pengelola');

            $penerima = Pengguna::where('role', 'pemilik')->get();
            foreach ($penerima as $pemilik) {
                if ($pemilik->notifikasiAktif('pembayaran_dibatalkan')) {
                    $pemilik->notify(new PembayaranDibatalkan($pembayaran, $namaPembatal));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
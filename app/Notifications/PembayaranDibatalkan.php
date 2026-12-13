<?php
/**
 * NAMA FILE: PembayaranDibatalkan.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Notifikasi untuk pemilik saat catatan pembayaran dibatalkan.
 * HALAMAN: Panel Pemilik - Notifikasi.
 * CARA MENGUBAH: Sesuaikan bunyi judul atau pesan pada method toDatabase().
 */

namespace App\Notifications;

use App\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk memberi tahu pemilik bahwa pembayaran telah dibatalkan.
 * Alasan: Pesan menyimpan nama pembatal, alasan, waktu, dan identitas pembayaran.
 */
class PembayaranDibatalkan extends Notification
{
    /**
     * Menerima pembayaran yang dibatalkan beserta nama pengguna yang membatalkan.
     * Alasan: Kedua data diperlukan untuk menjelaskan kejadian secara lengkap.
     */
    public function __construct(
        private readonly Pembayaran $pembayaran,
        private readonly string $namaPembatal
    ) {
    }

    /**
     * Menentukan kanal pengiriman notifikasi dari konfigurasi kos.
     * Alasan: Kanal dikendalikan terpusat dari config/kos.php.
     */
    public function via(object $notifiable): array
    {
        return (array) config('kos.notifikasi.kanal', ['database']);
    }

    /**
     * Menyusun struktur data JSON pembatalan pembayaran.
     * Alasan: Memberi informasi pengawasan lengkap beserta alasan pembatalan dan pelakunya.
     */
    public function toDatabase(object $notifiable): array
    {
        $this->pembayaran->loadMissing('penghuni.kamar');

        $penghuni = $this->pembayaran->penghuni;
        $namaPenghuni = $penghuni->nama_lengkap ?? 'Penghuni';
        $nomorKamar = $penghuni->kamar->nomor_kamar ?? '-';
        $jumlahFormat = 'Rp' . number_format((int) $this->pembayaran->jumlah, 0, ',', '.');
        $alasan = trim((string) ($this->pembayaran->alasan_batal ?? '-'));

        $waktuBatal = ($this->pembayaran->dibatalkan_pada ? Carbon::parse($this->pembayaran->dibatalkan_pada) : Carbon::now())
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d M H:i');

        $pesan = "Pembayaran {$namaPenghuni} ({$nomorKamar}) sebesar {$jumlahFormat} dibatalkan oleh {$this->namaPembatal} ({$waktuBatal}). Alasan: {$alasan}.";

        return [
            'kategori' => 'pembayaran_dibatalkan',
            'judul' => 'Pembayaran Dibatalkan',
            'pesan' => $pesan,
            'tujuan_route' => 'pemilik.riwayat_pembayaran',
            'tujuan_param' => [],
            'pembayaran_id' => (int) $this->pembayaran->id,
            'penghuni_id' => (int) ($this->pembayaran->penghuni_id ?? 0),
        ];
    }
}
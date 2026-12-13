<?php
/**
 * NAMA FILE: app/Notifications/PengingatPenghuniBelumBayar.php
 * FUNGSI: Notifikasi untuk pengelola jika penghuni baru sudah beberapa hari masuk namun belum memiliki pembayaran tercatat.
 * HALAMAN: Panel Pengelola - Notifikasi & Riwayat Pembayaran Penghuni.
 * CARA MENGUBAH: Sesuaikan judul, pesan, atau rute tujuan pada toDatabase().
 */

namespace App\Notifications;

use App\Models\Penghuni;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk mengingatkan pengelola tentang penghuni baru yang belum membayar.
 * Alasan: Pengingat dibuat sekali per penghuni agar tidak berulang tanpa perlu.
 */
class PengingatPenghuniBelumBayar extends Notification
{
    /**
     * Menerima penghuni yang belum memiliki pembayaran tercatat.
     * Alasan: Nama, kamar, dan id penghuni diperlukan untuk menyusun pesan serta tujuan.
     */
    public function __construct(
        private readonly Penghuni $penghuni
    ) {
    }

    /**
     * Menentukan kanal pengiriman notifikasi dari konfigurasi kos.
     * Alasan: Menjaga keseragaman kanal database.
     */
    public function via(object $notifiable): array
    {
        return (array) config('kos.notifikasi.kanal', ['database']);
    }

    /**
     * Menyusun payload notifikasi penghuni baru belum bayar dengan kunci unik per penghuni.
     * Alasan: Mengingatkan pengelola sekali per penghuni agar pembayaran awal tidak terlewat.
     */
    public function toDatabase(object $notifiable): array
    {
        $this->penghuni->loadMissing('kamar');

        $nama = trim((string) ($this->penghuni->nama_lengkap ?? 'Penghuni'));
        $kamar = trim((string) ($this->penghuni->kamar->nomor_kamar ?? '-'));
        $pesan = "Penghuni baru {$nama} ({$kamar}) belum ada pembayaran tercatat.";

        return [
            'kategori' => 'penghuni_belum_bayar',
            'prioritas' => 'normal',
            'judul' => mb_substr('Penghuni Baru Belum Bayar', 0, 60),
            'pesan' => mb_substr($pesan, 0, 200),
            'tujuan_route' => 'pengelola.pembayaran.riwayat',
            'tujuan_param' => ['penghuni' => (int) $this->penghuni->id],
            'aksi_kedua' => null,
            'kunci_unik' => 'penghuni-belum-bayar:' . (int) $this->penghuni->id,
        ];
    }
}
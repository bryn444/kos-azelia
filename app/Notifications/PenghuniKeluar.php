<?php
/**
 * NAMA FILE: PenghuniKeluar.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Notifikasi untuk pemilik saat penghuni ditandai keluar dari kos.
 * HALAMAN: Panel Pemilik - Notifikasi.
 * CARA MENGUBAH: Sesuaikan bunyi judul atau pesan pada method toDatabase().
 */

namespace App\Notifications;

use App\Models\Penghuni;
use Carbon\Carbon;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk memberi tahu pemilik bahwa penghuni telah keluar.
 * Alasan: Pesan mencatat kamar, tanggal keluar, dan perkiraan tunggakan.
 */
class PenghuniKeluar extends Notification
{
    /**
     * Menerima data penghuni yang keluar dan jumlah bulan tunggakan.
     * Alasan: Nilai ini dipakai untuk menjelaskan status akhir penghuni.
     */
    public function __construct(
        private readonly Penghuni $penghuni,
        private readonly int $jumlahBulanTunggakan = 0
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
     * Menyusun struktur data JSON notifikasi penghuni keluar beserta catatan tunggakan bila ada.
     * Alasan: Memberi tahu pemilik jika kamar kosong kembali dan apakah penghuni keluar dalam keadaan menunggak.
     */
    public function toDatabase(object $notifiable): array
    {
        $this->penghuni->loadMissing('kamar');

        $namaPenghuni = $this->penghuni->nama_lengkap ?? 'Penghuni';
        $nomorKamar = $this->penghuni->kamar->nomor_kamar ?? '-';
        $tglKeluar = $this->penghuni->tanggal_keluar
            ? Carbon::parse($this->penghuni->tanggal_keluar)->locale('id')->translatedFormat('d M Y')
            : '-';

        $infoTunggakan = $this->jumlahBulanTunggakan > 0
            ? " (Catatan: masih menunggak {$this->jumlahBulanTunggakan} bulan)."
            : ' tanpa tunggakan.';

        $pesan = "{$namaPenghuni} keluar dari kamar {$nomorKamar} pada {$tglKeluar}{$infoTunggakan}";

        return [
            'kategori' => 'penghuni_masuk_keluar',
            'judul' => 'Penghuni Keluar Kos',
            'pesan' => $pesan,
            'tujuan_route' => 'pemilik.rekap',
            'tujuan_param' => [],
            'penghuni_id' => (int) $this->penghuni->id,
            'bulan_tunggakan' => $this->jumlahBulanTunggakan,
        ];
    }
}
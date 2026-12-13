<?php
/**
 * NAMA FILE: PenghuniMasuk.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Notifikasi untuk pemilik saat penghuni baru didaftarkan masuk ke kamar.
 * HALAMAN: Panel Pemilik - Notifikasi.
 * CARA MENGUBAH: Sesuaikan bunyi judul atau pesan pada method toDatabase().
 */

namespace App\Notifications;

use App\Models\Penghuni;
use Carbon\Carbon;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk memberi tahu pemilik bahwa penghuni baru telah masuk.
 * Alasan: Pesan mencatat kamar dan tanggal mulai menghuni untuk pengawasan.
 */
class PenghuniMasuk extends Notification
{
    /**
     * Menerima data penghuni yang baru masuk untuk dibuatkan pesan notifikasi.
     * Alasan: Nama, kamar, dan tanggal masuk dibaca dari model tersebut.
     */
    public function __construct(
        private readonly Penghuni $penghuni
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
     * Menyusun struktur data JSON notifikasi penghuni masuk.
     * Alasan: Menginformasikan kamar yang terisi dan tanggal mulai menghuni.
     */
    public function toDatabase(object $notifiable): array
    {
        $this->penghuni->loadMissing('kamar');

        $namaPenghuni = $this->penghuni->nama_lengkap ?? 'Penghuni';
        $nomorKamar = $this->penghuni->kamar->nomor_kamar ?? '-';
        $tglMasuk = $this->penghuni->tanggal_masuk
            ? Carbon::parse($this->penghuni->tanggal_masuk)->locale('id')->translatedFormat('d M Y')
            : '-';

        $pesan = "{$namaPenghuni} mulai menempati kamar {$nomorKamar} per tanggal {$tglMasuk}.";

        return [
            'kategori' => 'penghuni_masuk_keluar',
            'judul' => 'Penghuni Baru Masuk',
            'pesan' => $pesan,
            'tujuan_route' => 'pemilik.rekap',
            'tujuan_param' => [],
            'penghuni_id' => (int) $this->penghuni->id,
        ];
    }
}
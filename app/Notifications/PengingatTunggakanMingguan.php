<?php
/**
 * NAMA FILE: PengingatTunggakanMingguan.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Pengingat mingguan untuk pemilik jika masih ada penghuni yang menunggak.
 * HALAMAN: Panel Pemilik - Notifikasi & Belum Bayar.
 * CARA MENGUBAH: Sesuaikan bunyi pesan pada toDatabase().
 */

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk mengingatkan pemilik tentang jumlah tunggakan mingguan.
 * Alasan: Kunci minggu digunakan untuk mencegah pengingat periode yang sama dibuat dua kali.
 */
class PengingatTunggakanMingguan extends Notification
{
    /**
     * Menerima jumlah penghuni menunggak dan kunci minggu ISO.
     * Alasan: Kedua nilai diperlukan untuk pesan dan pencegahan duplikasi.
     */
    public function __construct(
        private readonly int $jumlahMenunggak,
        private readonly string $kunciMinggu // Format ISO week (contoh: 2026-W48)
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
     * Menyusun struktur data JSON pengingat tunggakan mingguan dengan kunci minggu anti-duplikasi.
     * Alasan: Mengarahkan pemilik ke daftar penghuni belum bayar untuk dipantau.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'kategori' => 'pengingat_tunggakan',
            'judul' => 'Pengingat Tunggakan Mingguan',
            'pesan' => "Ada {$this->jumlahMenunggak} penghuni menunggak",
            'tujuan_route' => 'pemilik.belum_bayar',
            'tujuan_param' => [],
            'jumlah_menunggak' => $this->jumlahMenunggak,
            'kunci_periode' => 'tunggakan:' . $this->kunciMinggu,
        ];
    }
}
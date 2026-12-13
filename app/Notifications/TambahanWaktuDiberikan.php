<?php
/**
 * NAMA FILE: TambahanWaktuDiberikan.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Notifikasi untuk pemilik saat pengelola memberikan keringanan tambahan waktu bayar.
 * HALAMAN: Panel Pemilik - Notifikasi.
 * CARA MENGUBAH: Sesuaikan bunyi judul atau pesan pada method toDatabase().
 */

namespace App\Notifications;

use App\Models\TambahanWaktu;
use Carbon\Carbon;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk memberi tahu pemilik bahwa tenggat bayar diperpanjang.
 * Alasan: Pesan menyimpan penghuni, kamar, tenggat baru, dan alasan keringanan.
 */
class TambahanWaktuDiberikan extends Notification
{
    /**
     * Menerima catatan tambahan waktu yang baru dibuat.
     * Alasan: Relasi penghuni dan kamar dibaca dari model ini untuk menyusun pesan.
     */
    public function __construct(
        private readonly TambahanWaktu $tambahanWaktu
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
     * Menyusun struktur data JSON pemberian tambahan waktu bayar.
     * Alasan: Menampilkan nama penghuni, kamar, tenggat baru, dan alasan keringanan.
     */
    public function toDatabase(object $notifiable): array
    {
        $this->tambahanWaktu->loadMissing('penghuni.kamar');

        $penghuni = $this->tambahanWaktu->penghuni;
        $namaPenghuni = $penghuni->nama_lengkap ?? 'Penghuni';
        $nomorKamar = $penghuni->kamar->nomor_kamar ?? '-';
        $tenggatBaru = $this->tambahanWaktu->tanggal_jatuh_tempo_baru
            ? Carbon::parse($this->tambahanWaktu->tanggal_jatuh_tempo_baru)->locale('id')->translatedFormat('d M Y')
            : '-';
        $alasan = trim((string) ($this->tambahanWaktu->alasan ?? '-'));

        $pesan = "{$namaPenghuni} ({$nomorKamar}) diberi tambahan waktu bayar hingga {$tenggatBaru}. Alasan: {$alasan}.";

        return [
            'kategori' => 'tambahan_waktu',
            'judul' => 'Tambahan Waktu Bayar Diberikan',
            'pesan' => $pesan,
            'tujuan_route' => 'pemilik.riwayat_tambahan_waktu',
            'tujuan_param' => [],
            'tambahan_waktu_id' => (int) $this->tambahanWaktu->id,
            'penghuni_id' => (int) ($this->tambahanWaktu->penghuni_id ?? 0),
        ];
    }
}
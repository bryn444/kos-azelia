<?php
/**
 * NAMA FILE: PembayaranTercatat.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Notifikasi untuk pemilik saat pengelola mencatat pembayaran tunai baru.
 * HALAMAN: Panel Pemilik - Notifikasi.
 * CARA MENGUBAH: Sesuaikan bunyi judul atau pesan pada method toDatabase().
 */

namespace App\Notifications;

use App\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk memberi tahu pemilik bahwa pembayaran tunai telah dicatat.
 * Alasan: Pesan memuat periode, nominal, pencatat, dan waktu agar mudah diaudit.
 */
class PembayaranTercatat extends Notification
{
    /**
     * Menerima pembayaran baru beserta nama pengelola yang mencatatnya.
     * Alasan: Keduanya dipakai untuk menyusun pesan notifikasi yang informatif.
     */
    public function __construct(
        private readonly Pembayaran $pembayaran,
        private readonly string $namaPencatat
    ) {
    }

    /**
     * Menentukan kanal pengiriman notifikasi dari konfigurasi kos.
     * Alasan: Memudahkan penambahan kanal lain (seperti FCM Android) di masa depan tanpa mengubah class notifikasi.
     */
    public function via(object $notifiable): array
    {
        return (array) config('kos.notifikasi.kanal', ['database']);
    }

    /**
     * Menyusun struktur data JSON notifikasi yang disimpan ke tabel notifications.
     * Alasan: Menyimpan teks siap tampil dan nama route tujuan internal tanpa URL penuh.
     */
    public function toDatabase(object $notifiable): array
    {
        $this->pembayaran->loadMissing('penghuni.kamar');

        $penghuni = $this->pembayaran->penghuni;
        $namaPenghuni = $penghuni->nama_lengkap ?? 'Penghuni';
        $nomorKamar = $penghuni->kamar->nomor_kamar ?? '-';
        $jumlahFormat = 'Rp' . number_format((int) $this->pembayaran->jumlah, 0, ',', '.');

        // Hitung periode ke-N berdasarkan tanggal masuk dan tanggal jatuh tempo pembayaran
        $periodeKe = 1;
        if ($penghuni && $penghuni->tanggal_masuk && $this->pembayaran->tanggal_jatuh_tempo) {
            $masuk = Carbon::parse($penghuni->tanggal_masuk)->startOfDay();
            $jatuhTempo = Carbon::parse($this->pembayaran->tanggal_jatuh_tempo)->startOfDay();
            $periodeKe = max(1, (int) ceil($masuk->diffInDays($jatuhTempo) / 30));
        }

        $waktuCatat = ($this->pembayaran->created_at ?? Carbon::now())
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d M H:i');

        $pesan = "{$namaPenghuni} ({$nomorKamar}) membayar {$jumlahFormat} untuk periode ke-{$periodeKe}. Dicatat oleh {$this->namaPencatat}, {$waktuCatat}.";

        return [
            'kategori' => 'pembayaran_tercatat',
            'judul' => 'Pembayaran Tunai Tercatat',
            'pesan' => $pesan,
            'tujuan_route' => 'pemilik.riwayat_pembayaran',
            'tujuan_param' => [],
            'pembayaran_id' => (int) $this->pembayaran->id,
            'penghuni_id' => (int) ($this->pembayaran->penghuni_id ?? 0),
        ];
    }
} 
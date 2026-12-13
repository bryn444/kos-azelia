<?php
/**
 * NAMA FILE: app/Notifications/PengingatCatatBayar.php
 * FUNGSI: Notifikasi ringkasan harian jatuh tempo & tunggakan untuk pengelola.
 * HALAMAN: Panel Pengelola - Notifikasi & Pembayaran.
 * CARA MENGUBAH: Sesuaikan batas nama/kamar yang ditampilkan atau kalimat pengingat pada toDatabase().
 */

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi database yang menggabungkan pengingat jatuh tempo dan tunggakan harian.
 * Alasan: Satu kartu ringkas mengurangi jumlah notifikasi yang harus dibaca pengelola.
 */
class PengingatCatatBayar extends Notification
{
    /**
     * @param array<int, string> $daftarHariIni
     * @param array<int, string> $daftarBesok
     * @param array<int, string> $daftarMenunggak
     */
    public function __construct(
        private readonly array $daftarHariIni,
        private readonly array $daftarBesok,
        private readonly array $daftarMenunggak,
        private readonly string $tanggalHariIni // Format Y-m-d
    ) {
    }

    /**
     * Menentukan kanal pengiriman notifikasi dari konfigurasi kos.
     * Alasan: Menjaga keseragaman kanal database untuk kesiapan notifikasi eksternal.
     */
    public function via(object $notifiable): array
    {
        return (array) config('kos.notifikasi.kanal', ['database']);
    }

    /**
     * Menyusun payload notifikasi ringkas harian dengan format standar siap-push.
     * Alasan: Menghindari notifikasi berlebih dengan menggabungkan hari ini, besok, dan menunggak dalam satu kartu.
     */
    public function toDatabase(object $notifiable): array
    {
        // Ringkasan dipotong agar pesan tidak terlalu panjang pada layar kecil.
        $ringkasHariIni =$this->formatDaftarRingkas($this->daftarHariIni);$ringkasBesok = $this->formatDaftarRingkas($this->daftarBesok);
        $jumlahMenunggak = count($this->daftarMenunggak);

        $pesan = "Jatuh tempo hari ini: {$ringkasHariIni}, besok: {$ringkasBesok}, menunggak: {$jumlahMenunggak}. Bila uang sudah diterima, catat pembayarannya sekarang.";

        return [
            'kategori' => 'pengingat_bayar',
            'prioritas' => 'tinggi',
            'judul' => mb_substr('Pengingat Catat Pembayaran', 0, 60),
            'pesan' => mb_substr($pesan, 0, 200),
            'tujuan_route' => 'pengelola.pembayaran',
            'tujuan_param' => [],
            'aksi_kedua' => null,
            'kunci_unik' => 'catat-bayar:' . $this->tanggalHariIni,
        ];
    }

    /**
     * Memformat maksimal 5 item nama & kamar lalu menambahkan "dan N lainnya" bila lebih.
     * Alasan: Menjaga teks tetap ringkas dan mudah dibaca di layar besar maupun HP.
     *
     * @param array<int, string> $item
     */
    private function formatDaftarRingkas(array $item): string
    {
        $total = count($item);
        if ($total === 0) {
            return '-';
        }

        $maksTampil = 5;
        // Item kelebihan dijumlahkan agar nama penghuni tidak membanjiri pesan.
        $potongan = array_slice($item, 0, $maksTampil);$sisa = $total - count($potongan);

        if ($sisa > 0) {
            return implode(', ', $potongan) . " dan {$sisa} lainnya";
        }

        return implode(', ', $potongan);
    }
}
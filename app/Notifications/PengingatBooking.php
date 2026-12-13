<?php
/**
 * NAMA FILE: app/Notifications/PengingatBooking.php
 * FUNGSI: Notifikasi untuk pengelola mengenai booking kamar yang berakhir besok, hari ini, atau sudah lewat.
 * HALAMAN: Panel Pengelola - Notifikasi, Edit Kamar & Tambah Penghuni.
 * CARA MENGUBAH: Sesuaikan teks pesan atau aksi kedua pada toDatabase().
 */

namespace App\Notifications;

use App\Models\Kamar;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk mengingatkan pengelola tentang batas booking kamar.
 * Alasan: Tahap waktu menentukan teks dan prioritas yang ditampilkan pada kartu.
 */
class PengingatBooking extends Notification
{
    /**
     * Menerima kamar, tahap pengingat, dan tanggal booking yang dijadikan kunci unik.
     * Alasan: Ketiganya dibutuhkan untuk membentuk pesan dan mencegah notifikasi duplikat.
     */
    public function __construct(
        private readonly Kamar $kamar,
        private readonly string $tahap, // 'besok' | 'hari_ini' | 'lewat'
        private readonly string $tanggalBooking // Format Y-m-d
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
     * Menyusun payload pengingat booking kamar beserta aksi kedua "Catat Penghuni".
     * Alasan: Memudahkan pengelola menindaklanjuti booking yang mendekati atau melewati batas waktu.
     */
    public function toDatabase(object $notifiable): array
    {
        $kodeKamar = trim((string) ($this->kamar->denah_slot ?: $this->kamar->nomor_kamar));

        // Match dipakai agar teks mengikuti tahap besok, hari ini, atau sudah lewat.
        $frasaWaktu = match ($this->tahap) {
            'besok' => 'berakhir besok',
            'hari_ini' => 'berakhir hari ini',
            default => 'sudah lewat tanggal berakhir',
        };

        $pesan = "Booking Kamar {$kodeKamar} {$frasaWaktu}. Bila penghuninya sudah masuk, catat sebagai penghuni. Bila batal, matikan booking.";
        // Booking yang jatuh hari ini atau sudah lewat perlu perhatian lebih cepat.
        $prioritas = in_array($this->tahap, ['hari_ini', 'lewat'], true) ? 'tinggi' : 'normal';

        return [
            'kategori' => 'booking',
            'prioritas' => $prioritas,
            'judul' => mb_substr("Booking Kamar {$kodeKamar}", 0, 60),
            'pesan' => mb_substr($pesan, 0, 200),
            'tujuan_route' => 'pengelola.kamar.edit',
            'tujuan_param' => ['kamar' => (int) $this->kamar->id],
            'aksi_kedua' => [
                'label' => 'Catat Penghuni',
                'route' => 'pengelola.penghuni.create',
                'param' => ['kamar_id' => (int) $this->kamar->id],
            ],
            'kunci_unik' => 'booking:' . (int) $this->kamar->id . ':' . $this->tanggalBooking . ':' .$this->tahap,
        ];
    }
}
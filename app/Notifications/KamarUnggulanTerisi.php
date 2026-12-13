<?php
/**
 * NAMA FILE: app/Notifications/KamarUnggulanTerisi.php
 * FUNGSI: Notifikasi untuk pengelola saat kamar unggulan berubah menjadi terisi.
 * HALAMAN: Panel Pengelola - Notifikasi & Edit Kamar.
 * CARA MENGUBAH: Sesuaikan judul atau pesan pada toDatabase().
 */

namespace App\Notifications;

use App\Models\Kamar;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk mengingatkan pengelola bahwa kamar unggulan sudah terisi.
 * Alasan: Payload disusun dalam satu class agar pesan dan tujuan halaman tetap konsisten.
 */
class KamarUnggulanTerisi extends Notification
{
    /**
     * Menerima kamar yang berubah status dan menyimpannya untuk dibuatkan payload.
     * Alasan: Data kamar dibutuhkan untuk nomor kamar, id, dan tujuan halaman edit.
     */
    public function __construct(
        private readonly Kamar $kamar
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
     * Menyusun payload notifikasi saat kamar unggulan berubah menjadi terisi.
     * Alasan: Mengingatkan pengelola untuk memindahkan penanda unggulan ke kamar kosong bila diperlukan.
     */
    public function toDatabase(object $notifiable): array
    {
        $kodeKamar = trim((string) ($this->kamar->nomor_kamar ?: $this->kamar->denah_slot));
        $pesan = "Kamar {$kodeKamar} (unggulan) sekarang terisi. Pindahkan penanda unggulan?";

        return [
            'kategori' => 'unggulan_terisi',
            'prioritas' => 'normal',
            'judul' => mb_substr("Kamar {$kodeKamar} Terisi", 0, 60),
            'pesan' => mb_substr($pesan, 0, 200),
            'tujuan_route' => 'pengelola.kamar.edit',
            'tujuan_param' => ['kamar' => (int) $this->kamar->id],
            'aksi_kedua' => null,
            'kunci_unik' => 'unggulan-terisi:' . (int) $this->kamar->id . ':' . now()->toDateString(),
        ];
    }
}
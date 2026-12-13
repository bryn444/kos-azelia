<?php
/**
 * NAMA FILE: PenghuniObserver.php (DITAMBAHKAN TAHAP 10 & REVISI KAMAR 1)
 * FUNGSI: Mematikan status booking kamar saat penghuni aktif masuk, serta mengirim notifikasi ke pemilik.
 * HALAMAN: Proses latar belakang model Penghuni.
 * CARA MENGUBAH: Sesuaikan kondisi pemicu pada method created() dan updated().
 */

namespace App\Observers;

use App\Models\Kamar;
use App\Models\Pengguna;
use App\Models\Penghuni;
use App\Notifications\PenghuniKeluar;
use App\Notifications\PenghuniMasuk;
use App\Services\JatuhTempoService;
use Throwable;

/**
 * Observer untuk menutup booking, mengirim notifikasi penghuni, dan menghitung tunggakan keluar.
 * Alasan: Perubahan penghuni harus menjaga status kamar dan memberi tahu pemilik secara otomatis.
 */
class PenghuniObserver
{
    /**
     * Mematikan status booking kamar jika penghuni baru berstatus aktif dibuat,
     * lalu mengirim notifikasi PenghuniMasuk ke pemilik.
     * Alasan: Kamar yang sudah terisi tidak boleh lagi berstatus booking, dan pencatatan penghuni tidak boleh gagal.
     */
    public function created(Penghuni $penghuni): void
    {
        // DITAMBAHKAN REVISI KAMAR 1: Matikan booking kamar saat penghuni aktif masuk (dibungkus try-catch)
        // Penghuni aktif menandakan kamar sudah terisi, sehingga booking lama harus dinonaktifkan.
        if ($penghuni->status === 'aktif' && !empty($penghuni->kamar_id)) {
            try {
                Kamar::where('id', $penghuni->kamar_id)->update([
                    'booking_aktif' => false,
                    'booking_sampai' => null,
                    'booking_catatan' => null,
                ]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        if (app()->runningInConsole()) {
            return;
        }

        try {
            $penerima = Pengguna::where('role', 'pemilik')->get();
            foreach ($penerima as $pemilik) {
                if ($pemilik->notifikasiAktif('penghuni_masuk_keluar')) {
                    $pemilik->notify(new PenghuniMasuk($penghuni));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Mengirim notifikasi PenghuniKeluar saat status penghuni berubah menjadi 'keluar'.
     * Alasan: Pemilik mengetahui kamar kembali kosong serta apakah penghuni masih memiliki tunggakan.
     */
    public function updated(Penghuni $penghuni): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        if (!$penghuni->wasChanged('status') || $penghuni->status !== 'keluar') {
            return;
        }

        try {
            $jumlahBulanTunggakan = $this->hitungBulanMenunggak($penghuni);

            $penerima = Pengguna::where('role', 'pemilik')->get();
            foreach ($penerima as $pemilik) {
                if ($pemilik->notifikasiAktif('penghuni_masuk_keluar')) {
                    $pemilik->notify(new PenghuniKeluar($penghuni, $jumlahBulanTunggakan));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Menghitung perkiraan jumlah bulan tunggakan saat penghuni keluar.
     * Alasan: Menyertakan informasi tunggakan pada pesan notifikasi keluar bila ada.
     */
    private function hitungBulanMenunggak(Penghuni $penghuni): int
    {
        $st = app(JatuhTempoService::class)->hitungStatusPenghuni($penghuni);
        if (($st['kode'] ?? '') !== 'menunggak') {
            return 0;
        }

        // Pembulatan ke atas mengubah jumlah hari terlambat menjadi perkiraan bulan tunggakan.
        $hariTerlambat = max(1, (int) ($st['hari_terlambat'] ?? 1));
        return max(1, (int) ceil($hariTerlambat / 30));
    }
}
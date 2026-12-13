<?php
/**
 * NAMA FILE: PengingatRekapBulanan.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Pengingat bulanan untuk pemilik agar mengecek rekap pemasukan bulan sebelumnya.
 * HALAMAN: Panel Pemilik - Notifikasi & Rekap.
 * CARA MENGUBAH: Sesuaikan bunyi pesan atau parameter bulan pada toDatabase().
 */

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk mengingatkan pemilik mengecek rekap bulan sebelumnya.
 * Alasan: Periode bulan disimpan dalam kunci agar pengingat tidak dibuat berulang.
 */
class PengingatRekapBulanan extends Notification
{
    /**
     * Menerima periode bulan dalam format Y-m untuk dibuatkan pesan dan parameter halaman.
     * Alasan: Periode dipakai untuk menampilkan nama bulan dan membuka rekap yang tepat.
     */
    public function __construct(
        private readonly string $periodeBulan // Format Y-m (contoh: 2026-10)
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
     * Menyusun struktur data JSON pengingat rekap bulanan dengan kunci periode anti-duplikasi.
     * Alasan: Mengarahkan pemilik langsung ke halaman rekap bulan sebelumnya.
     */
    public function toDatabase(object $notifiable): array
    {
        // Format ini mengubah periode Y-m menjadi nama bulan dan tahun dalam bahasa Indonesia.
        $namaBulanTahun = Carbon::createFromFormat('Y-m', $this->periodeBulan)
            ->locale('id')
            ->translatedFormat('F Y');

        return [
            'kategori' => 'pengingat_rekap',
            'judul' => 'Pengingat Rekap Bulanan',
            'pesan' => "Rekap bulan {$namaBulanTahun} sudah siap dicek",
            'tujuan_route' => 'pemilik.rekap',
            'tujuan_param' => ['bulan' => $this->periodeBulan],
            'kunci_periode' => 'rekap:' . $this->periodeBulan,
        ];
    }
}
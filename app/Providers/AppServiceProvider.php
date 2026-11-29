<?php
/**
 * NAMA FILE: AppServiceProvider.php (DIPERBARUI TAHAP 10 & REVISI KAMAR 1)
 * FUNGSI: Mendaftarkan observer model agar berjalan otomatis saat data dibuat atau diperbarui.
 * HALAMAN: Bootstrapping aplikasi Laravel.
 * CARA MENGUBAH: Daftarkan observer baru di dalam method boot().
 */

namespace App\Providers;

use App\Models\Penghuni;
use App\Observers\PenghuniObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan binding layanan ke container aplikasi.
     * Alasan: Disediakan oleh Laravel untuk registrasi service sebelum boot().
     */
    public function register(): void
    {
        //
    }

    /**
     * Menjalankan inisialisasi aplikasi dan mendaftarkan PenghuniObserver.
     * Alasan: Memastikan pembuatan penghuni aktif mematikan booking kamar dan mengirim notifikasi.
     */
    public function boot(): void
    {
        // DITAMBAHKAN REVISI KAMAR 1: Daftarkan PenghuniObserver
        Penghuni::observe(PenghuniObserver::class);
    }
}
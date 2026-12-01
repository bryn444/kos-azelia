<?php
/**
 * NAMA FILE: app/Providers/AppServiceProvider.php
 * FUNGSI: Mendaftarkan layanan aplikasi, konfigurasi global, dan model observer.
 * HALAMAN: Seluruh aplikasi Laravel.
 * CARA MENGUBAH: Tambahkan pendaftaran observer atau binding layanan di dalam method boot().
 */

namespace App\Providers;

use App\Models\InformasiKos;
use App\Observers\InformasiKosObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan layanan ke service container.
     * Alasan: Menyiapkan dependensi aplikasi sebelum booting.
     */
    public function register(): void
    {
        //
    }

    /**
     * Menjalankan inisialisasi saat aplikasi booting.
     * Alasan: Mendaftarkan InformasiKosObserver untuk menyinkronkan perubahan data informasi kos.
     */
    public function boot(): void
    {
        // DITAMBAHKAN TAHAP 11: Mendaftarkan observer InformasiKos secara eksplisit
        InformasiKos::observe(InformasiKosObserver::class);
    }
}
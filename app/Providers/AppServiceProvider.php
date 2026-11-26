<?php
/**
 * NAMA FILE: AppServiceProvider.php (DIPERBARUI TAHAP 10)
 * FUNGSI: Mendaftarkan observer notifikasi pemilik dan view composer untuk lencana & pemicu cadangan pengingat.
 * HALAMAN: Seluruh panel pemilik.
 * CARA MENGUBAH: Tambahkan observer baru pada method boot().
 */

namespace App\Providers;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Penghuni;
use App\Models\TambahanWaktu;
use App\Observers\PembayaranObserver;
use App\Observers\PenghuniObserver;
use App\Observers\TambahanWaktuObserver;
use App\Services\PengingatPemilikService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan layanan aplikasi.
     * Alasan: Hook bawaan service provider Laravel.
     */
    public function register(): void
    {
        //
    }

    /**
     * Mendaftarkan observer model dan menyiapkan data notifikasi pemilik pada layout panel.
     * Alasan: Memicu notifikasi otomatis tanpa mengubah controller yang sudah ada.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // DITAMBAHKAN TAHAP 10: Daftarkan observer untuk mengirim notifikasi ke pemilik
        Pembayaran::observe(PembayaranObserver::class);
        Penghuni::observe(PenghuniObserver::class);
        TambahanWaktu::observe(TambahanWaktuObserver::class);

        // DITAMBAHKAN TAHAP 10: Pemicu cadangan pengingat harian & hitung lencana notifikasi pemilik
        // Pengingat dibuat otomatis 1x sehari saat pemilik membuka halaman panel apa pun (jika scheduler tidak aktif)
        View::composer('layouts.panel.*', function ($view): void {
            $user = Auth::user();
            if (!$user instanceof Pengguna || $user->role !== 'pemilik') {
                return;
            }

            // Jalankan pengecekan pengingat cadangan (dibatasi cache 1x per hari per pemilik)
            app(PengingatPemilikService::class)->picuCadanganHarian($user);

            $jumlahNotifBelumDibaca = $user->unreadNotifications()->count();
            $view->with('jumlahNotifBelumDibaca', $jumlahNotifBelumDibaca);
        });
    }
}
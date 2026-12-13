<?php
/**
 * NAMA FILE: app/Providers/AppServiceProvider.php
 * FUNGSI: Mendaftarkan layanan aplikasi, konfigurasi global, view composer, dan model observer.
 * HALAMAN: Seluruh aplikasi Laravel.
 * CARA MENGUBAH: Tambahkan pendaftaran observer atau view composer di dalam method boot().
 */

namespace App\Providers;

use App\Models\InformasiKos;
use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\TambahanWaktu;
use App\Observers\InformasiKosObserver;
use App\Observers\KamarUnggulanObserver;
use App\Observers\PembayaranObserver;
use App\Observers\PenghuniObserver;
use App\Observers\TambahanWaktuObserver;
use App\Services\PengingatPemilikService;
use App\Services\PengingatPengelolaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Service provider untuk mendaftarkan observer dan composer notifikasi aplikasi.
 * Alasan: Inisialisasi ini dijalankan sekali saat Laravel boot agar semua alur memakai observer yang sama.
 */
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
     * Alasan: Mendaftarkan observer serta view composer cadangan pengingat dan jumlah notifikasi belum dibaca.
     */
    public function boot(): void
    {
        // Observer InformasiKos menjaga data pengetahuan asisten tetap sinkron saat informasi berubah.
        InformasiKos::observe(InformasiKosObserver::class);

        // Observer kamar mengirim pengingat unggulan hanya saat perubahan status memenuhi syarat.
        Kamar::observe(KamarUnggulanObserver::class);

        // Ketiga observer ini membuat notifikasi pemilik untuk pembayaran, penghuni, dan tambahan waktu.
        Penghuni::observe(PenghuniObserver::class);
        Pembayaran::observe(PembayaranObserver::class);
        TambahanWaktu::observe(TambahanWaktuObserver::class);

        // Composer panel memuat jumlah belum dibaca dan menjalankan pengingat harian sebagai cadangan.
        View::composer('layouts.panel.main', function ($view) {
            if (!Auth::check()) {
                return;
            }

            $pengguna = Auth::user();
            $jumlahBelumDibaca = method_exists($pengguna, 'unreadNotifications')
                ? (int) $pengguna->unreadNotifications()->count()
                : 0;
            $view->with('jumlahNotifBelumDibaca', $jumlahBelumDibaca);

            try {
                $sekarang = Carbon::now('Asia/Jakarta');
                $jamTarget = (string) config('kos.notifikasi.jam_pengingat', '07:00');
                $tanggalKey = $sekarang->toDateString();

                if ($sekarang->format('H:i') >= $jamTarget) {
                    $cacheKey = 'kos_pengingat_harian_cek_' . $pengguna->id . '_' . $tanggalKey;
                    if (!Cache::has($cacheKey)) {
                        // Cache per pengguna dan tanggal mencegah pengecekan pengingat dijalankan berulang.
                        Cache::put($cacheKey, true, $sekarang->copy()->endOfDay());

                        if (method_exists($pengguna, 'isPengelola') && $pengguna->isPengelola()) {
                            app(PengingatPengelolaService::class)->jalankanUntukSemuaPengelola(false);
                        } elseif (method_exists($pengguna, 'isPemilik') && $pengguna->isPemilik()) {
                            app(PengingatPemilikService::class)->jalankanUntukSemuaPemilik(false);
                        }
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        });
    }
}
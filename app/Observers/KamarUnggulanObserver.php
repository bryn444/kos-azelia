<?php
/**
 * NAMA FILE: app/Observers/KamarUnggulanObserver.php
 * FUNGSI: Mengirim notifikasi KamarUnggulanTerisi ke pengelola saat kamar unggulan berubah menjadi terisi.
 * HALAMAN: Proses latar belakang model Kamar.
 * CARA MENGUBAH: Sesuaikan kondisi deteksi perubahan status kamar pada method updated().
 */

namespace App\Observers;

use App\Models\Kamar;
use App\Models\Pengguna;
use App\Notifications\KamarUnggulanTerisi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Observer untuk mengirim pengingat saat kamar unggulan berubah menjadi terisi.
 * Alasan: Deteksi perubahan status dijalankan otomatis dan tidak bergantung pada satu controller.
 */
class KamarUnggulanObserver
{
    /**
     * Memeriksa apakah kamar unggulan baru saja berubah menjadi berstatus terisi.
     * Alasan: Dibungkus try-catch dan tidak mengubah controller agar alur pengelola tetap aman.
     */
    public function updated(Kamar $kamar): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        try {
            if (!Schema::hasTable('kamar') || !Schema::hasColumn('kamar', 'unggulan')) {
                return;
            }

            if (!(bool) $kamar->unggulan) {
                return;
            }

            // Database lama tidak memiliki denah, sehingga status lama dibaca langsung dari kolom status.
            $adaKolomDenah = Schema::hasColumn('kamar', 'denah_slot');
            $statusBaru = $adaKolomDenah ? (string) $kamar->status_tampil : (string) $kamar->status;

            $statusLamaAsli = (string) $kamar->getOriginal('status');
            $bookingAktifLama = $adaKolomDenah ? (bool) $kamar->getOriginal('booking_aktif') : false;
            $bookingSampaiLama = $adaKolomDenah ? $kamar->getOriginal('booking_sampai') : null;

            $statusLama = $statusLamaAsli;
            if ($adaKolomDenah && $statusLamaAsli !== 'terisi' && $bookingAktifLama) {
                $belumLewat = empty($bookingSampaiLama) || Carbon::parse($bookingSampaiLama)->endOfDay()->gte(now());
                if ($belumLewat) {
                    $statusLama = 'booking';
                }
            }

            if ($statusLama === 'terisi' || $statusBaru !== 'terisi') {
                return;
            }

            // Kunci harian mencegah notifikasi yang sama dibuat berulang dalam satu hari.
            $kunciUnik = 'unggulan-terisi:' . (int) $kamar->id . ':' . now()->toDateString();
            $pengelolas = Pengguna::where('role', 'pengelola')->get();

            foreach ($pengelolas as $pengelola) {
                if (!$pengelola->notifikasiAktif('unggulan_terisi')) {
                    continue;
                }

                $sudahAda = $pengelola->notifications()
                    ->where('data->kunci_unik', $kunciUnik)
                    ->exists();

                if (!$sudahAda) {
                    $pengelola->notify(new KamarUnggulanTerisi($kamar));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
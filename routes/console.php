/**
 * NAMA FILE: routes/console.php
 * FUNGSI: Mendefinisikan perintah artisan kustom dan penjadwalan tugas latar belakang (Scheduler).
 * HALAMAN: Konsol Artisan & Penjadwal Sistem.
 * CARA MENGUBAH: Tambahkan perintah Artisan atau penjadwalan task baru sesuai kebutuhan.
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

// Perintah inspire digunakan sebagai contoh command Artisan bawaan Laravel.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal ini menjalankan pengingat harian pada pukul 07:00 waktu Asia/Jakarta.
\Illuminate\Support\Facades\Schedule::command('kos:pengingat')->dailyAt('07:00')->timezone('Asia/Jakarta');
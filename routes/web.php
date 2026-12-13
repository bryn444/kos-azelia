<?php
/**
 * NAMA FILE: routes/web.php
 * FUNGSI: Mendefinisikan seluruh rute aplikasi (Publik, Auth, Pengelola, Pemilik).
 * CARA MENGUBAH: Tambahkan rute baru di dalam grup middleware yang sesuai.
 */

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\Pengelola\BerandaController;
use App\Http\Controllers\Pengelola\KamarController;
use App\Http\Controllers\Pengelola\LatarBerandaController;
use App\Http\Controllers\Pengelola\PenghuniController;
use App\Http\Controllers\Pengelola\PembayaranController;
use App\Http\Controllers\Pengelola\TambahanWaktuController;
use App\Http\Controllers\Pengelola\InformasiKosController;
use App\Http\Controllers\Pemilik\RekapController;
use App\Http\Controllers\Pemilik\BelumBayarController;
use App\Http\Controllers\Pemilik\RiwayatController;
use App\Http\Controllers\Pemilik\LainnyaController;
use App\Http\Controllers\Publik\PublikController;

// Rute publik dapat dibuka tanpa login dan menjadi pintu masuk calon penghuni.
// 1. Rute Publik (Calon Penghuni)
Route::get('/', [PublikController::class, 'index'])->name('publik.index');
Route::get('/kamar/{kamar}', [PublikController::class, 'showKamar'])->name('publik.kamar.show');
Route::get('/tanya-asisten', [PublikController::class, 'tanyaAsistenForm'])->name('publik.tanya');
Route::post('/tanya-asisten', [PublikController::class, 'tanyaAsistenProcess'])->name('publik.tanya.process')->middleware('throttle:20,1');
Route::get('/hubungi-pengelola', [PublikController::class, 'hubungi'])->name('publik.hubungi');

// Rute autentikasi mengarahkan pengguna ke login, logout, atau perubahan kata sandi.
// 2. Rute Auth (Login & Logout)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute ganti kata sandi hanya dapat dibuka setelah pengguna login.
// Rute Ganti Password (untuk yang sudah login)
Route::middleware(['auth'])->group(function () {
    Route::get('/ganti-password', [AuthController::class, 'showGantiPassword'])->name('password.change');
    Route::post('/ganti-password', [AuthController::class, 'updatePassword']);
});

// Grup ini membatasi akses pengelola dan mewajibkan penggantian kata sandi bila ditandai.
// 3. Rute Panel Pengelola (Kakek)
// DITAMBAHKAN TAHAP 9B: Middleware wajibGantiPassword setelah auth dan sebelum isPengelola
Route::middleware(['auth', 'wajibGantiPassword', 'isPengelola'])->prefix('pengelola')->name('pengelola.')->group(function () {
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');

    // Sinkronisasi status kamar dipisah menjadi halaman konfirmasi dan proses POST.
    Route::get('/kamar/sinkron-status', [KamarController::class, 'konfirmasiSinkron'])->name('kamar.sinkron');
    Route::post('/kamar/sinkron-status', [KamarController::class, 'prosesSinkron'])->name('kamar.sinkron.proses');

    // Rute latar mengatur unggah, posisi, hapus, reset, dan pratinjau halaman publik.
    Route::get('/latar-beranda', [LatarBerandaController::class, 'index'])->name('latar');
    Route::post('/latar-beranda/unggah', [LatarBerandaController::class, 'unggah'])->name('latar.unggah');
    Route::post('/latar-beranda/simpan', [LatarBerandaController::class, 'simpan'])->name('latar.simpan');
    Route::delete('/latar-beranda/{foto}/hapus', [LatarBerandaController::class, 'hapus'])->name('latar.hapus');
    Route::post('/latar-beranda/reset', [LatarBerandaController::class, 'reset'])->name('latar.reset');

    // Konfirmasi hapus dipisah dari proses hapus agar pengguna memeriksa dampaknya dulu.
    Route::get('/kamar/{kamar}/hapus', [KamarController::class, 'konfirmasiHapus'])->name('kamar.hapus');
    Route::post('/kamar/{kamar}/hapus', [KamarController::class, 'destroy'])->name('kamar.destroy');

    // Halaman pratinjau publik khusus di dalam iframe editor pengelola
    Route::get('/latar-beranda/pratinjau', [LatarBerandaController::class, 'pratinjau'])->name('latar.pratinjau');

    // Modul kamar mencakup daftar, tambah, ubah, foto, dan penetapan sampul.
    Route::get('/kamar', [KamarController::class, 'index'])->name('kamar');
    Route::get('/kamar/tambah', [KamarController::class, 'create'])->name('kamar.create');
    Route::post('/kamar/tambah', [KamarController::class, 'store'])->name('kamar.store');
    Route::get('/kamar/{kamar}/ubah', [KamarController::class, 'edit'])->name('kamar.edit');
    Route::post('/kamar/{kamar}/ubah', [KamarController::class, 'update'])->name('kamar.update');

    // Rute manajemen foto kamar
    Route::post('/kamar/{kamar}/foto/{foto}/hapus', [KamarController::class, 'hapusFoto'])->name('kamar.foto.hapus');
    Route::post('/kamar/{kamar}/foto/{foto}/sampul', [KamarController::class, 'jadikanSampul'])->name('kamar.foto.sampul');

    // Modul penghuni mencakup pencatatan, perubahan, dan proses keluar.
    Route::get('/penghuni', [PenghuniController::class, 'index'])->name('penghuni');
    Route::get('/penghuni/tambah', [PenghuniController::class, 'create'])->name('penghuni.create');
    Route::post('/penghuni/tambah', [PenghuniController::class, 'store'])->name('penghuni.store');
    Route::get('/penghuni/{penghuni}/ubah', [PenghuniController::class, 'edit'])->name('penghuni.edit');
    Route::post('/penghuni/{penghuni}/ubah', [PenghuniController::class, 'update'])->name('penghuni.update');
    Route::get('/penghuni/{penghuni}/keluar', [PenghuniController::class, 'confirmKeluar'])->name('penghuni.keluar');
    Route::post('/penghuni/{penghuni}/keluar', [PenghuniController::class, 'processKeluar'])->name('penghuni.keluar.process');

    // Modul pembayaran memisahkan pilihan penghuni, konfirmasi, simpan, riwayat, dan batal.
    Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran');
    Route::get('/pembayaran/konfirmasi', function () {
        return redirect()->route('pengelola.pembayaran');
    });
    Route::post('/pembayaran/konfirmasi', [PembayaranController::class, 'konfirmasi'])->name('pembayaran.konfirmasi');
    Route::post('/pembayaran/simpan', [PembayaranController::class, 'store'])->name('pembayaran.store');
    Route::get('/pembayaran/riwayat/{penghuni}', [PembayaranController::class, 'riwayat'])->name('pembayaran.riwayat');
    Route::post('/pembayaran/{pembayaran}/batalkan', [PembayaranController::class, 'batalkan'])->name('pembayaran.batalkan');

    // Modul tambahan waktu memisahkan form, konfirmasi, penyimpanan, dan riwayat.
    Route::get('/tambahan-waktu', [TambahanWaktuController::class, 'index'])->name('tambahan_waktu.index');
    Route::get('/tambahan-waktu/tambah/{penghuni}', [TambahanWaktuController::class, 'create'])->name('tambahan_waktu.create');
    Route::post('/tambahan-waktu/konfirmasi/{penghuni}', [TambahanWaktuController::class, 'konfirmasi'])->name('tambahan_waktu.konfirmasi');
    Route::post('/tambahan-waktu/simpan/{penghuni}', [TambahanWaktuController::class, 'store'])->name('tambahan_waktu.store');

    // Modul lainnya mengelola informasi dan aturan kos yang ditampilkan publik.
    Route::get('/lainnya', [InformasiKosController::class, 'index'])->name('lainnya');
    Route::get('/lainnya/tambah', [InformasiKosController::class, 'create'])->name('lainnya.create');
    Route::post('/lainnya/tambah', [InformasiKosController::class, 'store'])->name('lainnya.store');
    Route::get('/lainnya/{informasiKos}/ubah', [InformasiKosController::class, 'edit'])->name('lainnya.edit');
    Route::post('/lainnya/{informasiKos}/ubah', [InformasiKosController::class, 'update'])->name('lainnya.update');
    Route::post('/lainnya/{informasiKos}/hapus', [InformasiKosController::class, 'destroy'])->name('lainnya.destroy');

    // Rute laporan menyediakan tampilan web, PDF, dan Excel untuk bulan pilihan.
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::get('/laporan/pdf', [LaporanController::class, 'downloadPdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'downloadExcel'])->name('laporan.excel');

    // Log aktivitas bersifat hanya baca dan memakai filter pada controller.
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log');

    // Notifikasi pengelola memakai controller bersama tetapi route dan view disesuaikan peran.
    Route::get('/notifikasi', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'index'])->name('notifikasi');
    Route::get('/notifikasi/{id}/buka', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca_semua');
    Route::get('/notifikasi/hitung', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'hitung'])->name('notifikasi.hitung')->middleware(['throttle:60,1', 'cache.headers:no_store,no_cache,must_revalidate,max_age=0']);
    Route::get('/notifikasi/pengaturan', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'pengaturan'])->name('notifikasi.pengaturan');
    Route::post('/notifikasi/pengaturan', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'simpanPengaturan'])->name('notifikasi.pengaturan.simpan');
});

// Grup ini membatasi akses pemilik dan mewajibkan penggantian kata sandi bila ditandai.
// 4. Rute Panel Pemilik (Ibu Endang Supriyatin)
// DITAMBAHKAN TAHAP 9B: Middleware wajibGantiPassword setelah auth dan sebelum isPemilik
Route::middleware(['auth', 'wajibGantiPassword', 'isPemilik'])->prefix('pemilik')->name('pemilik.')->group(function () {
    Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
    Route::get('/belum-bayar', [BelumBayarController::class, 'index'])->name('belum_bayar');
    Route::get('/riwayat-pembayaran', [RiwayatController::class, 'pembayaran'])->name('riwayat_pembayaran');
    Route::get('/riwayat-tambahan-waktu', [RiwayatController::class, 'riwayatTambahanWaktu'])->name('riwayat_tambahan_waktu');
    Route::get('/lainnya', [LainnyaController::class, 'index'])->name('lainnya');

    // Notifikasi pemilik memakai endpoint daftar, buka, baca semua, hitung, dan pengaturan.
    Route::get('/notifikasi', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'index'])->name('notifikasi');
    Route::get('/notifikasi/{id}/buka', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca_semua');
    Route::get('/notifikasi/hitung', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'hitung'])->name('notifikasi.hitung');
    Route::get('/notifikasi/pengaturan', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'pengaturan'])->name('notifikasi.pengaturan');
    Route::post('/notifikasi/pengaturan', [\App\Http\Controllers\Pemilik\NotifikasiController::class, 'simpanPengaturan'])->name('notifikasi.pengaturan.simpan');

    // Rute laporan pemilik memakai controller yang sama dengan pengelola tetapi route berbeda.
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::get('/laporan/pdf', [LaporanController::class, 'downloadPdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'downloadExcel'])->name('laporan.excel');

    // Log aktivitas pemilik menggunakan controller yang sama dengan pengelola.
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log');
});
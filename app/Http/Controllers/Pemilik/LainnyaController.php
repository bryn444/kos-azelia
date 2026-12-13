<?php
/**
 * NAMA FILE: app/Http/Controllers/Pemilik/LainnyaController.php
 * FUNGSI: Mengelola halaman menu tambahan atau informasi lain di panel pemilik.
 * HALAMAN: Panel Pemilik - Menu Lainnya.
 * CARA MENGUBAH: Ubah tampilan view yang dirender jika ada penambahan menu baru.
 */

namespace App\Http\Controllers\Pemilik;

    /**
     * Menampilkan halaman menu lainnya untuk pemilik.
     * Alasan: Menyediakan akses ke pengaturan tambahan atau profil akun pemilik.
     */
use App\Http\Controllers\Controller;

/**
 * Controller untuk menampilkan halaman menu tambahan panel pemilik.
 * Alasan: Halaman ini menjadi titik masuk bagi menu lain yang belum memiliki controller khusus.
 */
class LainnyaController extends Controller
{
    /**
     * Merender halaman menu lainnya untuk akun pemilik.
     * Alasan: Controller hanya memilih view yang sesuai tanpa memproses data tambahan.
     */
    public function index()
    {
        return view('pemilik.lainnya');
    }
}
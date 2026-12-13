<?php
/**
 * NAMA FILE: app/Http/Middleware/NoCache.php
 * FUNGSI: Middleware untuk menambahkan header penonaktifan cache pada respons HTTP.
 * HALAMAN: Seluruh halaman Panel Pengelola dan Pemilik.
 * CARA MENGUBAH: Ubah parameter header Cache-Control jika diperlukan kebijakan singgah yang berbeda.
 */

namespace App\Http\Middleware;

    /**
     * Menambahkan header HTTP agar browser tidak menyimpan cache halaman sensitif setelah keluar.
     * Alasan: Mencegah pengguna kembali melihat halaman rahasia melalui tombol Back setelah logout.
     */
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware yang memaksa respons halaman tidak disimpan oleh browser.
 * Alasan: Mencegah halaman panel sensitif tampil kembali lewat cache setelah logout.
 */
class NoCache
{
    /**
     * Menjalankan permintaan, lalu menambahkan header anti-cache pada respons.
     * Alasan: Header harus dipasang setelah alur request selesai agar semua respons terpengaruh.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Cegah browser menampilkan halaman panel dari cache saat tombol Back
        // ditekan setelah logout.
        $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');

        return $response;
    }
}
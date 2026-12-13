<?php
/**
 * NAMA FILE: app/Http/Middleware/IsPengelola.php
 * FUNGSI: Middleware untuk membatasi akses rute agar hanya dapat diakses oleh pengguna dengan peran pengelola kos.
 * HALAMAN: Seluruh halaman Panel Pengelola.
 * CARA MENGUBAH: Ubah pengecekan role jika nama peran pengelola di database berubah.
 */

namespace App\Http\Middleware;

    /**
     * Menangani permintaan HTTP dan memastikan pengguna yang masuk memiliki peran pengelola.
     * Alasan: Melindungi rute panel pengelola dari akses tidak sah.
     */
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsPengelola
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->role === 'pengelola') {
            return $next($request);
        }

        abort(403, 'Akses ditolak. Halaman ini khusus untuk Pengelola Kos.');
    }
}
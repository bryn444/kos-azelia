<?php
/**
 * NAMA FILE: app/Http/Middleware/IsPemilik.php
 * FUNGSI: Middleware untuk membatasi akses rute agar hanya dapat diakses oleh pengguna dengan peran pemilik kos.
 * HALAMAN: Seluruh halaman Panel Pemilik.
 * CARA MENGUBAH: Ubah pengecekan role jika nama peran pemilik di database berubah.
 */

namespace App\Http\Middleware;

    /**
     * Menangani permintaan HTTP dan memastikan pengguna yang masuk memiliki peran pemilik.
     * Alasan: Melindungi rute panel pemilik dari akses tidak sah.
     */
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsPemilik
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->role === 'pemilik') {
            return $next($request);
        }

        abort(403, 'Akses ditolak. Halaman ini khusus untuk Pemilik Kos.');
    }
}
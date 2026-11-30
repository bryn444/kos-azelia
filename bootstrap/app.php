<?php
/**
 * NAMA FILE: bootstrap/app.php (DIPERBARUI: trustProxies dikembalikan)
 * FUNGSI: Mendaftarkan alias middleware dan mempercayai proxy (ngrok) pada Laravel 13.
 * CARA MENGUBAH: Tambahkan alias middleware baru di bagian $middleware->alias([...]).
 *
 * PENTING: baris trustProxies JANGAN dihapus. Tanpa baris itu, di belakang ngrok
 * alamat CSS dan JS dibuat berawalan http:// sehingga diblokir browser (tampilan polos).
 */

use App\Http\Middleware\IsPemilik;
use App\Http\Middleware\IsPengelola;
use App\Http\Middleware\NoCache;
use App\Http\Middleware\WajibGantiPassword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Percayai proxy (ngrok) supaya Laravel tahu pengunjung memakai HTTPS,
        // sehingga asset() dan route() menghasilkan alamat https://.
        // Untuk demo ngrok cukup '*'. Saat hosting sungguhan, ganti dengan IP proxy server.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'isPengelola' => IsPengelola::class,
            'isPemilik' => IsPemilik::class,
            'noCache' => NoCache::class,
            'wajibGantiPassword' => WajibGantiPassword::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
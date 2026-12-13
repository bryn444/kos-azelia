<?php
/**
 * NAMA FILE: app/Http/Controllers/Pemilik/BelumBayarController.php
 * FUNGSI: Menampilkan daftar penghuni yang status pembayarannya belum lunas untuk dipantau oleh pemilik.
 * HALAMAN: Panel Pemilik - Belum Bayar.
 * CARA MENGUBAH: Sesuaikan pemanggilan status pembayaran melalui JatuhTempoService jika ada aturan baru.
 */

namespace App\Http\Controllers\Pemilik;

    /**
     * Menampilkan halaman daftar penghuni yang belum lunas.
     * Alasan: Menyediakan informasi transparan bagi pemilik mengenai penghuni yang menunggak atau segera jatuh tempo.
     */
use App\Http\Controllers\Controller;
use App\Models\Penghuni;
use App\Services\JatuhTempoService;

/**
 * Controller untuk menampilkan penghuni aktif yang belum lunas kepada pemilik.
 * Alasan: Status dihitung dari service agar daftar pemilik memakai aturan yang sama dengan pengelola.
 */
class BelumBayarController extends Controller
{
    /**
     * Mengambil penghuni aktif, menghitung status pembayaran, dan menyaring yang belum lunas.
     * Alasan: Pemilik hanya perlu melihat penghuni yang menunggak atau belum mencapai status lunas.
     */
    public function index(JatuhTempoService $service)
    {
        $penghuniAktif = Penghuni::with(['kamar', 'pembayaran', 'tambahanWaktu'])
            ->where('status', 'aktif')
            ->get();

        $daftarBelumBayar = [];
        foreach ($penghuniAktif as $p) {
            $st = $service->hitungStatusPenghuni($p);
            if ($st['kode'] !== 'lunas') {
                $p->status_detail = $st;
                $p->tambahan_waktu_aktif = $p->tambahanWaktu->where('is_aktif', true)->last();
                $daftarBelumBayar[] = $p;
            }
        }

        return view('pemilik.belum_bayar', compact('daftarBelumBayar'));
    }
}
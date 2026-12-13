<?php
/**
 * NAMA FILE: app/Http/Controllers/Pemilik/RekapController.php
 * FUNGSI: Mengelola rekapitulasi pemasukan bulanan, statistik kamar terisi, penghuni belum bayar, dan grafik 6 bulan terakhir.
 * HALAMAN: Panel Pemilik - Rekap Keuangan.
 * CARA MENGUBAH: Sesuaikan rentang bulan grafik atau perhitungan total pendapatan pada method index().
 */

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Services\JatuhTempoService;
use Carbon\Carbon;
    /**
     * Menampilkan ringkasan rekap keuangan dan statistik kos untuk pemilik.
     * Alasan: Membantu pemilik memantau kesehatan finansial kos secara berkala.
     */
use Illuminate\Http\Request;

/**
 * Controller untuk menyiapkan rekap keuangan, jumlah kamar, tunggakan, dan grafik enam bulan.
 * Alasan: Pemilik membutuhkan ringkasan finansial dan operasional dari data yang sama.
 */
class RekapController extends Controller
{
    /**
     * Mengambil pemasukan bulan pilihan dan statistik kos untuk ditampilkan pada halaman rekap.
     * Alasan: Grafik enam bulan dibuat berurutan agar tren pemasukan mudah dibaca.
     */
    public function index(Request $request, JatuhTempoService $service)
    {
        $bulanSelected = $request->input('bulan', date('Y-m'));

        // Pembayaran dibatalkan dikeluarkan agar rekap hanya menghitung pemasukan aktif.
        $totalPemasukanBulanIni = Pembayaran::where('periode_bulan', $bulanSelected)
            ->whereNull('dibatalkan_pada')
            ->sum('jumlah');

        // Jumlah kamar terisi diambil langsung dari status kamar yang tersimpan.
        $totalKamarTerisi = Kamar::where('status', 'terisi')->count();

        // Status setiap penghuni dihitung dari service agar aturan tunggakan konsisten.
        $penghuniAktif = Penghuni::with(['kamar', 'pembayaran', 'tambahanWaktu'])
            ->where('status', 'aktif')
            ->get();

        $jumlahBelumBayar = 0;
        foreach ($penghuniAktif as $p) {
            $st = $service->hitungStatusPenghuni($p);
            if ($st['kode'] !== 'lunas') {
                $jumlahBelumBayar++;
            }
        }

        // Loop mundur dibuat berurutan dari bulan paling lama ke bulan terbaru.
        $labels6Bulan = [];
        $dataPemasukan6Bulan = [];

        for ($i = 5; $i >= 0; $i--) {
            // startOfMonth menjaga pergeseran bulan tetap akurat meski tanggal saat ini berbeda.
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $keyBulan = $date->format('Y-m');
            
            // Label memakai bahasa Indonesia untuk mudah dibaca pada grafik.
            $labels6Bulan[] = $date->locale('id')->translatedFormat('F Y');

            $total = Pembayaran::where('periode_bulan', $keyBulan)
                ->whereNull('dibatalkan_pada')
                ->sum('jumlah');

            $dataPemasukan6Bulan[] = $total;
        }

        return view('pemilik.rekap', compact(
            'bulanSelected',
            'totalPemasukanBulanIni',
            'totalKamarTerisi',
            'jumlahBelumBayar',
            'labels6Bulan',
            'dataPemasukan6Bulan'
        ));
    }
}
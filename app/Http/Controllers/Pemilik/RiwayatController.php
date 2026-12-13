<?php
/**
 * NAMA FILE: app/Http/Controllers/Pemilik/RiwayatController.php
 * FUNGSI: Mengelola tampilan riwayat transaksi pembayaran dan riwayat tambahan waktu bayar untuk pemilik.
 * HALAMAN: Panel Pemilik - Riwayat Pembayaran & Riwayat Tambahan Waktu.
 * CARA MENGUBAH: Sesuaikan filter pencarian atau relasi model pada method pembayaran() dan tambahanWaktu().
 */

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\TambahanWaktu;
    /**
     * Menampilkan riwayat seluruh transaksi pembayaran dengan filter opsional.
     * Alasan: Memudahkan pemilik memeriksa jejak audit pemasukan sewa.
     */
use Illuminate\Http\Request;

/**
 * Controller untuk menampilkan riwayat pembayaran dan pemberian tambahan waktu pemilik.
 * Alasan: Data riwayat dibaca dari relasi model agar pemilik melihat konteks penghuni dan kamar.
 */
class RiwayatController extends Controller
{
    /**
     * Menampilkan pembayaran dengan filter bulan dan penghuni bila parameter tersedia.
     * Alasan: Filter opsional membantu pemilik menelusuri transaksi tertentu tanpa mengubah data.
     */
    public function pembayaran(Request $request)
    {
        $bulan = $request->input('bulan');
        $penghuniId = $request->input('penghuni_id');

        $query = Pembayaran::with(['penghuni.kamar', 'pencatat']);

        if ($bulan) {
            $query->where('periode_bulan', $bulan);
        }

        if ($penghuniId) {
            $query->where('penghuni_id', $penghuniId);
        }

    /**
     * Menampilkan riwayat pemberian tambahan waktu jatuh tempo.
     * Alasan: Memantau riwayat dispensasi tenggat waktu yang diberikan pengelola kepada penghuni.
     */
        $pembayarans = $query->orderBy('tanggal_bayar', 'desc')->get();
        $semuaPenghuni = Penghuni::orderBy('nama_lengkap')->get();

        return view('pemilik.riwayat_pembayaran', compact('pembayarans', 'semuaPenghuni', 'bulan', 'penghuniId'));
    }

    /**
     * Menampilkan riwayat tambahan waktu yang diberikan pengelola kepada penghuni.
     * Alasan: Pemilik dapat memantau alasan dan tenggat baru dari setiap keringanan.
     */
    public function tambahanWaktu()
    {
        $riwayats = TambahanWaktu::with(['penghuni.kamar', 'pembuat'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pemilik.riwayat_tambahan_waktu', compact('riwayats'));
    }
}
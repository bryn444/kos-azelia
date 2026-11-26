<?php
/**
 * NAMA FILE: PengingatPemilikService.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Menjalankan pengecekan dan pengiriman pengingat rekap bulanan & tunggakan mingguan secara idempoten.
 * HALAMAN: Dipanggil oleh command `kos:pengingat` dan pemicu cadangan saat pemilik membuka panel.
 * CARA MENGUBAH: Ubah jadwal hari pada config/kos.php bagian 'notifikasi'.
 */

namespace App\Services;

use App\Models\Pengguna;
use App\Models\Penghuni;
use App\Notifications\PengingatRekapBulanan;
use App\Notifications\PengingatTunggakanMingguan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

class PengingatPemilikService
{
    public function __construct(
        private readonly JatuhTempoService $jatuhTempoService
    ) {
    }

    /**
     * Memeriksa dan mengirim pengingat untuk semua pemilik (dipanggil dari scheduler / command).
     * Alasan: Menjalankan pembuatan pengingat berkala dengan pengaman anti-duplikasi.
     */
    public function jalankanUntukSemuaPemilik(bool $paksa = false): int
    {
        $pemilikList = Pengguna::where('role', 'pemilik')->get();
        $totalTerkirim = 0;

        foreach ($pemilikList as $pemilik) {
            $totalTerkirim += $this->jalankanUntukSatuPemilik($pemilik, $paksa);
        }

        return $totalTerkirim;
    }

    /**
     * Pemicu cadangan ketika pemilik membuka halaman panel di browser (maksimal 1x per hari per pengguna).
     * Alasan: Menjamin pengingat tetap dibuat meski `php artisan schedule:work` tidak dijalankan di laptop.
     */
    public function picuCadanganHarian(Pengguna $pemilik): void
    {
        if ($pemilik->role !== 'pemilik') {
            return;
        }

        $tanggalHariIni = Carbon::now('Asia/Jakarta')->toDateString();
        $kunciCache = "pengingat_pemilik_harian:{$pemilik->id}:{$tanggalHariIni}";

        // Hanya jalankan sekali per hari per pemilik agar tidak membebani setiap klik halaman
        if (!Cache::add($kunciCache, true, Carbon::now('Asia/Jakarta')->endOfDay())) {
            return;
        }

        try {
            $this->jalankanUntukSatuPemilik($pemilik, false);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Mengecek syarat tanggal/hari dan membuat pengingat untuk satu akun pemilik bila belum pernah dikirim.
     * Alasan: Memastikan maksimal satu pengingat per jenis per periode untuk setiap pemilik.
     */
    public function jalankanUntukSatuPemilik(Pengguna $pemilik, bool $paksa = false): int
    {
        $sekarang = Carbon::now('Asia/Jakarta');
        $terkirim = 0;

        // 1. PENGINGAT REKAP BULANAN
        // Dibuat pada atau setelah tanggal `hari_rekap` (bawaan: tanggal 1) setiap bulan untuk BULAN SEBELUMNYA.
        $hariRekap = (int) config('kos.notifikasi.hari_rekap', 1);
        if (($paksa || $sekarang->day >= $hariRekap) && $pemilik->notifikasiAktif('pengingat_rekap')) {
            $bulanSebelumnya = $sekarang->copy()->subMonthNoOverflow()->format('Y-m');
            $kunciRekap = 'rekap:' . $bulanSebelumnya;

            if (!$this->sudahAdaPengingat($pemilik, PengingatRekapBulanan::class, $kunciRekap)) {
                $pemilik->notify(new PengingatRekapBulanan($bulanSebelumnya));
                $terkirim++;
            }
        }

        // 2. PENGINGAT TUNGGAKAN MINGGUAN
        // Dibuat pada hari `hari_tunggakan` (1 = Senin .. 7 = Minggu), hanya jika jumlah menunggak > 0.
        $hariTunggakan = (int) config('kos.notifikasi.hari_tunggakan', 1);
        if (($paksa || $sekarang->isoWeekday() === $hariTunggakan) && $pemilik->notifikasiAktif('pengingat_tunggakan')) {
            $kunciMinggu = 'tunggakan:' . $sekarang->format('o-\WW');

            if (!$this->sudahAdaPengingat($pemilik, PengingatTunggakanMingguan::class, $kunciMinggu)) {
                $jumlahMenunggak = $this->hitungJumlahPenghuniMenunggak();
                if ($jumlahMenunggak > 0) {
                    $pemilik->notify(new PengingatTunggakanMingguan($jumlahMenunggak, $sekarang->format('o-\WW')));
                    $terkirim++;
                }
            }
        }

        return $terkirim;
    }

    /**
     * Memeriksa apakah pengingat dengan jenis dan kunci periode tertentu sudah pernah dibuat untuk pemilik.
     * Alasan: Pengaman ganda agar tidak terjadi pengingat duplikat di tabel notifications.
     */
    private function sudahAdaPengingat(Pengguna $pemilik, string $classNotifikasi, string $kunciPeriode): bool
    {
        return $pemilik->notifications()
            ->where('type', $classNotifikasi)
            ->where('data->kunci_periode', $kunciPeriode)
            ->exists();
    }

    /**
     * Menghitung jumlah penghuni aktif yang status pembayarannya sedang menunggak.
     * Alasan: Menentukan nilai N pada pesan "Ada N penghuni menunggak".
     */
    private function hitungJumlahPenghuniMenunggak(): int
    {
        $penghuniAktif = Penghuni::with(['pembayaran', 'tambahanWaktu'])
            ->where('status', 'aktif')
            ->get();

        $jumlah = 0;
        foreach ($penghuniAktif as $penghuni) {
            $status = $this->jatuhTempoService->hitungStatusPenghuni($penghuni);
            if (($status['kode'] ?? '') === 'menunggak') {
                $jumlah++;
            }
        }

        return $jumlah;
    }
}
<?php
/**
 * NAMA FILE: app/Services/JatuhTempoService.php
 * FUNGSI: Layanan untuk menghitung tanggal jatuh tempo sewa kos, memperhitungkan dispensasi tambahan waktu, dan menentukan status pembayaran penghuni.
 * HALAMAN: Panel Pengelola, Detail Penghuni, dan Laporan.
 * CARA MENGUBAH: Ubah aturan perhitungan hari atau status pada method hitungStatusPenghuni().
 */

namespace App\Services;

use App\Models\Penghuni;
use Carbon\Carbon;

class JatuhTempoService
    /**
     * Menghitung tanggal jatuh tempo sewa berdasarkan tanggal masuk dan periode ke-N.
     * Alasan: Menentukan tenggat waktu bulanan sewa kos secara konsisten.
     */
{
    /**
     * Hitung tanggal jatuh tempo berdasarkan tanggal masuk dan indeks bulan (periode ke-N).
     * Aturan: Tanggal Masuk + N bulan - 1 hari.
     */
    public function hitungJatuhTempo(string $tanggalMasuk, int $periodeKe = 1): Carbon
    /**
     * Menghitung status pembayaran penghuni secara lengkap (lunas, jatuh tempo, menunggak, atau tambahan waktu).
     * Alasan: Menjadi sumber kebenaran tunggal untuk memantau kedisiplinan pembayaran penghuni.
     */
    {
        $masuk = Carbon::parse($tanggalMasuk, 'Asia/Jakarta')->startOfDay();
        return $masuk->copy()->addMonths($periodeKe)->subDay();
    }

    /**
     * Menghitung status pembayaran penghuni saat ini.
     */
    public function hitungStatusPenghuni(Penghuni $penghuni): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $tanggalMasuk = Carbon::parse($penghuni->tanggal_masuk, 'Asia/Jakarta')->startOfDay();

        $periodeKe = max(1, (int) ceil($tanggalMasuk->diffInDays($today) / 30));

        // Cek apakah ada tambahan waktu yang aktif
        $tambahanWaktu = $penghuni->tambahanWaktu()
            ->where('is_aktif', true)
            ->latest()
            ->first();

        // Hitung jatuh tempo normal terdekat
        $jatuhTempo = $this->hitungJatuhTempo($penghuni->tanggal_masuk, $periodeKe);

        // Cek pembayaran aktif (tidak dibatalkan) pada jatuh tempo periode saat ini maupun periode sebelumnya
        $jatuhTempoPeriodeLalu = $periodeKe > 1
            ? $this->hitungJatuhTempo($penghuni->tanggal_masuk, $periodeKe - 1)
            : null;

        $pembayaranLunas = $penghuni->pembayaran()
            ->whereNull('dibatalkan_pada')
            ->whereIn('tanggal_jatuh_tempo', array_filter([
                $jatuhTempo->toDateString(),
                $jatuhTempoPeriodeLalu?->toDateString(),
            ]))
            ->exists();

        if ($pembayaranLunas) {
            $jatuhTempoBerikutnya = $this->hitungJatuhTempo($penghuni->tanggal_masuk, $periodeKe + 1);
            return [
                'kode' => 'lunas',
                'label' => 'Lunas',
                'warna' => 'hijau',
                'jatuh_tempo' => $jatuhTempoBerikutnya->format('d-m-Y'),
                'keterangan' => 'Pembayaran bulan ini telah lunas.'
            ];
        }

        if ($tambahanWaktu && Carbon::parse($tambahanWaktu->tanggal_jatuh_tempo_baru, 'Asia/Jakarta')->gte($today)) {
            $effectiveJatuhTempo = Carbon::parse($tambahanWaktu->tanggal_jatuh_tempo_baru, 'Asia/Jakarta')->startOfDay();
        } else {
            $effectiveJatuhTempo = $jatuhTempo;
        }

        if ($tambahanWaktu && $tambahanWaktu->is_aktif) {
            return [
                'kode' => 'tambahan_waktu',
                'label' => 'Diberi Tambahan Waktu',
                'warna' => 'kuning',
                'jatuh_tempo' => Carbon::parse($tambahanWaktu->tanggal_jatuh_tempo_baru, 'Asia/Jakarta')->format('d-m-Y'),
                'keterangan' => 'Tambahan waktu hingga ' . Carbon::parse($tambahanWaktu->tanggal_jatuh_tempo_baru, 'Asia/Jakarta')->format('d M Y') . ' (' . $tambahanWaktu->alasan . ')'
            ];
        }

        $selisihHari = $today->diffInDays($effectiveJatuhTempo, false);

        if ($selisihHari < 0) {
            return [
                'kode' => 'menunggak',
                'label' => 'Menunggak',
                'warna' => 'merah',
                'jatuh_tempo' => $effectiveJatuhTempo->format('d-m-Y'),
                'hari_terlambat' => abs((int) $selisihHari),
                'keterangan' => 'Terlambat ' . abs((int) $selisihHari) . ' hari'
            ];
        } elseif ($selisihHari <= 7) {
            return [
                'kode' => 'jatuh_tempo',
                'label' => 'Segera Jatuh Tempo',
                'warna' => 'kuning',
                'jatuh_tempo' => $effectiveJatuhTempo->format('d-m-Y'),
                'sisa_hari' => (int) $selisihHari,
                'keterangan' => 'Jatuh tempo dalam ' . (int) $selisihHari . ' hari'
            ];
        } else {
            return [
                'kode' => 'belum_bayar',
                'label' => 'Belum Dibayar',
                'warna' => 'kuning',
                'jatuh_tempo' => $effectiveJatuhTempo->format('d-m-Y'),
                'keterangan' => 'Jatuh tempo pada ' . $effectiveJatuhTempo->format('d M Y')
            ];
        }
    }
}
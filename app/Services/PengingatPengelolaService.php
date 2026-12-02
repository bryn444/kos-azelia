<?php
/**
 * NAMA FILE: app/Services/PengingatPengelolaService.php
 * FUNGSI: Menyusun dan mengirim pengingat ringkas untuk akun pengelola (jatuh tempo/tunggakan, penghuni baru belum bayar, dan booking kamar).
 * HALAMAN: Perintah kos:pengingat & Pemicu Cadangan Panel.
 * CARA MENGUBAH: Sesuaikan batas hari atau logika pengelompokan pada method jalankanUntukSemuaPengelola().
 */

namespace App\Services;

use App\Models\Kamar;
use App\Models\Pengguna;
use App\Models\Penghuni;
use App\Notifications\PengingatBooking;
use App\Notifications\PengingatCatatBayar;
use App\Notifications\PengingatPenghuniBelumBayar;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PengingatPengelolaService
{
    public function __construct(
        private readonly JatuhTempoService $jatuhTempoService
    ) {
    }

    /**
     * Menjalankan seluruh pengecekan pengingat untuk semua akun pengelola.
     * Alasan: Mengelompokkan pengingat secara aman dengan kunci_unik agar tidak ganda dan tidak membebani pengelola.
     */
    public function jalankanUntukSemuaPengelola(bool $paksa = false): int
    {
        $dibuat = 0;

        try {
            $pengelolas = Pengguna::where('role', 'pengelola')->get();
            if ($pengelolas->isEmpty()) {
                return 0;
            }

            $hariIni = Carbon::today();
            $besok = $hariIni->copy()->addDay();
            $tanggalHariIni = $hariIni->toDateString();

            // 1. Siapkan ringkasan jatuh tempo hari ini, besok, dan menunggak lewat JatuhTempoService
            $daftarHariIni = [];
            $daftarBesok = [];
            $daftarMenunggak = [];

            $penghuniAktifs = Penghuni::with('kamar')
                ->where('status', 'aktif')
                ->get();

            foreach ($penghuniAktifs as $penghuni) {
                $status = $this->jatuhTempoService->hitungStatusPenghuni($penghuni);
                $labelItem = trim((string) $penghuni->nama_lengkap) . ' (' . trim((string) ($penghuni->kamar->nomor_kamar ?? '-')) . ')';

                $kodeStatus = (string) ($status['kode'] ?? '');
                if ($kodeStatus === 'menunggak') {
                    $daftarMenunggak[] = $labelItem;
                }

                $tglJt = !empty($status['jatuh_tempo'])
                    ? Carbon::createFromFormat('d-m-Y', (string) $status['jatuh_tempo'])->startOfDay()
                    : null;

                if ($tglJt !== null) {
                    if ($tglJt->equalTo($hariIni)) {
                        $daftarHariIni[] = $labelItem;
                    } elseif ($tglJt->equalTo($besok)) {
                        $daftarBesok[] = $labelItem;
                    }
                }
            }

            $adaRingkasanBayar = count($daftarHariIni) > 0 || count($daftarBesok) > 0 || count($daftarMenunggak) > 0;
            $kunciBayar = 'catat-bayar:' . $tanggalHariIni;

            // 2. Siapkan daftar penghuni baru yang sudah masuk >= N hari dan belum punya pembayaran aktif
            $batasHariBaru = max(1, (int) config('kos.notifikasi.penghuni_baru_hari', 3));
            $penghuniBaruBelumBayar = [];

            foreach ($penghuniAktifs as $penghuni) {
                if (!$penghuni->tanggal_masuk) {
                    continue;
                }
                $tglMasuk = Carbon::parse($penghuni->tanggal_masuk)->startOfDay();
                $lamaHari = $tglMasuk->diffInDays($hariIni, false);

                if ($lamaHari >= $batasHariBaru) {
                    $punyaPembayaranAktif = $penghuni->pembayaran()
                        ->whereNull('dibatalkan_pada')
                        ->exists();

                    if (!$punyaPembayaranAktif) {
                        $penghuniBaruBelumBayar[] = $penghuni;
                    }
                }
            }

            // 3. Siapkan daftar pengingat booking bila kolom booking_aktif dan booking_sampai tersedia
            $pengingatBookingList = [];
            if (
                Schema::hasTable('kamar')
                && Schema::hasColumn('kamar', 'booking_aktif')
                && Schema::hasColumn('kamar', 'booking_sampai')
            ) {
                $kamarsBooking = Kamar::where('booking_aktif', true)
                    ->whereNotNull('booking_sampai')
                    ->get();

                foreach ($kamarsBooking as $kamar) {
                    $tglBooking = Carbon::parse($kamar->booking_sampai)->startOfDay();
                    $strTgl = $tglBooking->toDateString();

                    if ($tglBooking->equalTo($besok)) {
                        $pengingatBookingList[] = ['kamar' => $kamar, 'tahap' => 'besok', 'tanggal' => $strTgl];
                    } elseif ($tglBooking->equalTo($hariIni)) {
                        $pengingatBookingList[] = ['kamar' => $kamar, 'tahap' => 'hari_ini', 'tanggal' => $strTgl];
                    } elseif ($tglBooking->lt($hariIni)) {
                        $pengingatBookingList[] = ['kamar' => $kamar, 'tahap' => 'lewat', 'tanggal' => $strTgl];
                    }
                }
            }

            // Kirimkan notifikasi ke tiap akun pengelola yang mengaktifkan jenis terkait
            foreach ($pengelolas as $pengelola) {
                if ($adaRingkasanBayar && $pengelola->notifikasiAktif('pengingat_bayar')) {
                    if ($paksa || !$this->sudahAdaKunci($pengelola, $kunciBayar)) {
                        $pengelola->notify(new PengingatCatatBayar(
                            $daftarHariIni,
                            $daftarBesok,
                            $daftarMenunggak,
                            $tanggalHariIni
                        ));
                        $dibuat++;
                    }
                }

                if ($pengelola->notifikasiAktif('penghuni_belum_bayar')) {
                    foreach ($penghuniBaruBelumBayar as $penghuni) {
                        $kunciPenghuni = 'penghuni-belum-bayar:' . (int) $penghuni->id;
                        if ($paksa || !$this->sudahAdaKunci($pengelola, $kunciPenghuni)) {
                            $pengelola->notify(new PengingatPenghuniBelumBayar($penghuni));
                            $dibuat++;
                        }
                    }
                }

                if ($pengelola->notifikasiAktif('booking')) {
                    foreach ($pengingatBookingList as $itemBooking) {
                        $kunciBooking = 'booking:' . (int) $itemBooking['kamar']->id . ':' . $itemBooking['tanggal'] . ':' . $itemBooking['tahap'];
                        if ($paksa || !$this->sudahAdaKunci($pengelola, $kunciBooking)) {
                            $pengelola->notify(new PengingatBooking(
                                $itemBooking['kamar'],
                                $itemBooking['tahap'],
                                $itemBooking['tanggal']
                            ));
                            $dibuat++;
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $dibuat;
    }

    /**
     * Memeriksa apakah notifikasi dengan kunci_unik tertentu sudah pernah dibuat untuk pengguna ini.
     * Alasan: Mencegah pembuatan notifikasi pengingat ganda.
     */
    private function sudahAdaKunci(Pengguna $pengguna, string $kunciUnik): bool
    {
        return $pengguna->notifications()
            ->where('data->kunci_unik', $kunciUnik)
            ->exists();
    }
}
<?php
/**
 * NAMA FILE: app/Services/AsistenKetersediaan.php
 * FUNGSI: Menjawab pertanyaan ketersediaan kamar langsung dari database Laravel secara aman (tanpa data penghuni atau catatan booking).
 * HALAMAN: Tanya Asisten (/tanya-asisten).
 * CARA MENGUBAH:
 * - Ubah daftar kata kunci ketersediaan pada method cocokPertanyaanKetersediaan().
 * - Ubah susunan kalimat jawaban pada method jawab().
 */

namespace App\Services;

use App\Models\Kamar;
use Illuminate\Support\Facades\Schema;

/**
 * Service untuk menjawab pertanyaan ketersediaan kamar dengan data terbaru dari database.
 * Alasan: Jawaban lokal dapat dibuat cepat dan aman tanpa mengirim data privat ke layanan eksternal.
 */
class AsistenKetersediaan
{
    /**
     * Mengecek apakah pertanyaan berkaitan dengan ketersediaan kamar.
     * Alasan: Pertanyaan ketersediaan cepat berubah sehingga harus dijawab langsung dari database sebelum memanggil API chatbot.
     */
    public function cocokPertanyaanKetersediaan(string $pertanyaan): bool
    {
        $teks = strtolower(trim($pertanyaan));
        if ($teks === '') {
            return false;
        }

        $kataKunci = [
            'kosong',
            'tersedia',
            'ketersediaan',
            'masih ada kamar',
            'booking',
            'dipesan',
            'sisa kamar',
            'kamar kosong',
            'kamar tersedia',
        ];

        foreach ($kataKunci as $kata) {
            if (str_contains($teks, $kata)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menyusun jawaban ketersediaan kamar dari database (hanya data publik: kode kamar & tarif).
     * Alasan: Memberikan informasi akurat terkini tanpa membocorkan nama penghuni, nomor HP, atau data booking privat.
     */
    public function jawab(): array
    {
        // Kolom denah mungkin belum tersedia pada database lama, sehingga status dihitung dengan cara berbeda.
        $adaKolomDenah = Schema::hasTable('kamar') && Schema::hasColumn('kamar', 'denah_slot');

        $query = Kamar::query();
        if ($adaKolomDenah) {
            $query->with('penghuniAktif');
        }

        $kamars = $query->orderBy('nomor_kamar', 'asc')->get();
        $totalKamar = $kamars->count();

        $semuaTarif = [];
        // Daftar kamar kosong dipisah per lantai agar jawaban mudah dibaca calon penghuni.
        $kosongPerLantai = [
            1 => [],
            2 => [],
            0 => [], // Untuk kamar tanpa lantai denah atau di luar lantai 1 & 2
        ];
        $jumlahKosong = 0;

        foreach ($kamars as $kamar) {
            $tarif = (int) ($kamar->tarif ?? 0);
            if ($tarif > 0) {
                $semuaTarif[] = $tarif;
            }

            // Database baru memakai status_tampil; database lama hanya memakai kolom status.
            $status = $adaKolomDenah
                ? (string) $kamar->status_tampil
                : ((string) $kamar->status === 'terisi' ? 'terisi' : 'kosong');

            if ($status === 'kosong') {
                $jumlahKosong++;
                $kodeKamar = !empty($kamar->denah_slot)
                    ? (string) $kamar->denah_slot
                    : (string) $kamar->nomor_kamar;
                $tarifLabel = $this->formatRupiah($tarif);

                // Kamar di luar lantai 1 dan 2 dimasukkan ke kelompok lainnya agar tidak hilang.
                $lantai = $adaKolomDenah ? (int) ($kamar->lantai_denah ?? 0) : 0;
                if (!isset($kosongPerLantai[$lantai])) {
                    $lantai = 0;
                }
                $kosongPerLantai[$lantai][] = "Kamar {$kodeKamar} ({$tarifLabel}/bln)";
            }
        }

        $rentangTarifText = $this->formatRentangTarif($semuaTarif);

        $baris = [];
        $baris[] = "Saat ini ada {$jumlahKosong} dari {$totalKamar} kamar yang kosong.";

        if (!empty($kosongPerLantai[1])) {
            $baris[] = 'Kamar kosong Lantai 1: ' . implode(', ', $kosongPerLantai[1]) . '.';
        }
        if (!empty($kosongPerLantai[2])) {
            $baris[] = 'Kamar kosong Lantai 2: ' . implode(', ', $kosongPerLantai[2]) . '.';
        }
        if (!empty($kosongPerLantai[0])) {
            $baris[] = 'Kamar kosong lainnya: ' . implode(', ', $kosongPerLantai[0]) . '.';
        }

        // Rentang tarif hanya ditampilkan bila sekurang-kurangnya ada satu tarif yang valid.
        if ($rentangTarifText !== null) {
            $baris[] = "Kisaran tarif kamar: {$rentangTarifText} per bulan.";
        }

        $baris[] = 'Karena ketersediaan dapat berubah sewaktu-waktu, silakan pastikan langsung ke pengelola lewat WhatsApp.';

        return [
            'jawaban' => implode(' ', $baris),
            'sumber' => ['Data Kamar Terbaru'],
            'mode' => 'database',
            'wa_url' => $this->buatUrlWhatsApp(),
        ];
    }

    /**
     * Membuat tautan WhatsApp dari konfigurasi nomor kos.
     * Alasan: Memudahkan calon penghuni memastikan ketersediaan kamar langsung ke pengelola.
     */
    private function buatUrlWhatsApp(): string
    {
        $nomorWa = preg_replace('/[^0-9]/', '', (string) config('kos.whatsapp', ''));
        $pesan = 'Halo, saya ingin memastikan ketersediaan kamar kosong di Kos Azelia.';

        return 'https://wa.me/' . $nomorWa . '?text=' . urlencode($pesan);
    }

    /**
     * Memformat rentang tarif terendah hingga tertinggi dari daftar tarif kamar.
     * Alasan: Menampilkan informasi harga yang jelas berdasarkan data database.
     */
    private function formatRentangTarif(array $daftarTarif): ?string
    {
        if (empty($daftarTarif)) {
            return null;
        }

        $min = min($daftarTarif);
        $max = max($daftarTarif);

        if ($min === $max) {
            return $this->formatRupiah($min);
        }

        return $this->formatRupiah($min) . ' - ' . $this->formatRupiah($max);
    }

    /**
     * Memformat angka ke format Rupiah Indonesia.
     * Alasan: Menjaga konsistensi penulisan nominal tarif.
     */
    private function formatRupiah(int $nominal): string
    {
        return 'Rp' . number_format($nominal, 0, ',', '.');
    }
}
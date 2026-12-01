<?php
/**
 * NAMA FILE: app/Services/DenahPublikService.php
 * FUNGSI: Menyiapkan data denah kamar khusus halaman publik secara aman (daftar putih tanpa data sensitif)
 *         beserta ringkasan ketersediaan dan rentang tarif per lantai dari database.
 * HALAMAN: Beranda Publik Calon Penghuni (/).
 * CARA MENGUBAH:
 * - Ubah kunci daftar putih di dalam method susunKamarPublik() bila ada kolom publik tambahan yang disetujui.
 * - Ubah format pesan WhatsApp pada method buatUrlWhatsApp() bila diperlukan.
 */

namespace App\Services;

use App\Models\Kamar;

class DenahPublikService
{
    /**
     * Mengambil data kamar ber-slot denah dan menyusun paket data untuk tampilan publik.
     * Alasan: Memisahkan logika pengambilan & penyaringan privasi dari controller serta menghindari query N+1.
     */
    public function data(): array
    {
        $layoutConfig = config('denah.layout', []);
        $lantaiConfig = config('denah.lantai', []);
        $viewbox = config('denah.viewbox', '0 0 560 670');

        // Ambil hanya kamar yang memiliki denah_slot terisi dan eager load fotos serta penghuniAktif (tanpa N+1)
        $kamarsModel = Kamar::with(['fotos', 'penghuniAktif'])
            ->whereNotNull('denah_slot')
            ->where('denah_slot', '!=', '')
            ->orderBy('nomor_kamar', 'asc')
            ->get()
            ->filter(function (Kamar $kamar) {
                $lantai = $kamar->lantai_denah;
                return $lantai === 1 || $lantai === 2;
            })
            ->values();

        $daftarKamar = [];
        $jumlahKosong = 0;
        $tarifPerLantai = [
            1 => [],
            2 => [],
        ];

        foreach ($kamarsModel as $kamar) {
            $itemPublik = $this->susunKamarPublik($kamar, $lantaiConfig);
            $daftarKamar[] = $itemPublik;

            if ($itemPublik['status'] === 'kosong') {
                $jumlahKosong++;
            }

            $lantai = $itemPublik['lantai'];
            if (isset($tarifPerLantai[$lantai]) && is_numeric($itemPublik['tarif'])) {
                $tarifPerLantai[$lantai][] = (int) $itemPublik['tarif'];
            }
        }

        $rentangTarifLantai = [];
        foreach ([1, 2] as $noLantai) {
            $daftarTarif = $tarifPerLantai[$noLantai];
            if (!empty($daftarTarif)) {
                $minTarif = min($daftarTarif);
                $maxTarif = max($daftarTarif);
                $rentangTarifLantai[$noLantai] = [
                    'min' => $minTarif,
                    'max' => $maxTarif,
                    'teks' => $this->formatRentangTarif($minTarif, $maxTarif),
                ];
            } else {
                $rentangTarifLantai[$noLantai] = [
                    'min' => null,
                    'max' => null,
                    'teks' => '-',
                ];
            }
        }

        $totalKamar = count($daftarKamar);
        $subjudul = sprintf(
            '%d dari %d kamar kosong · Lantai 1 %s , Lantai 2 %s',
            $jumlahKosong,
            $totalKamar,
            $rentangTarifLantai[1]['teks'],
            $rentangTarifLantai[2]['teks']
        );

        return [
            'ada_kamar' => $totalKamar > 0,
            // Kunci 'kamar' sesuai spesifikasi serta 'kamars' agar konsisten dengan struktur payload denah
            'kamar' => $daftarKamar,
            'kamars' => $daftarKamar,
            'layout' => $layoutConfig,
            'lantai' => $lantaiConfig,
            'viewbox' => $viewbox,
            'ringkasan' => [
                'kosong' => $jumlahKosong,
                'total' => $totalKamar,
                'rentang_tarif_lantai' => $rentangTarifLantai,
                'subjudul' => $subjudul,
            ],
        ];
    }

    /**
     * Menyusun satu data kamar dengan DAFTAR PUTIH eksplisit khusus halaman publik.
     * Alasan: Mencegah kebocoran nama penghuni, nomor HP, catatan/tanggal booking, id, atau URL edit ke browser.
     */
    private function susunKamarPublik(Kamar $kamar, array $lantaiConfig): array
    {
        $lantai = (int) $kamar->lantai_denah;
        $slot = (string) $kamar->denah_slot;
        $nomor = (string) $kamar->nomor_kamar;
        $status = (string) $kamar->status_tampil; // 'kosong', 'booking', atau 'terisi'

        // Fasilitas kamar memakai fasilitas bawaan lantai bila kolom fasilitas kosong
        $fasilitasKamar = is_array($kamar->fasilitas) ? array_values(array_filter($kamar->fasilitas)) : [];
        if (empty($fasilitasKamar)) {
            $fasilitasDefault = $lantaiConfig[$lantai]['fasilitas_default'] ?? [];
            $fasilitasKamar = is_array($fasilitasDefault) ? array_values($fasilitasDefault) : [];
        }

        // Susun daftar URL foto dari relasi yang sudah di-eager load
        $urlsFoto = [];
        if ($kamar->relationLoaded('fotos')) {
            foreach ($kamar->fotos as $foto) {
                if (!empty($foto->url)) {
                    $urlsFoto[] = (string) $foto->url;
                }
            }
        }

        // DAFTAR PUTIH EKSPLISIT: hanya kolom yang diizinkan untuk calon penghuni
        return [
            'nomor' => $nomor,
            'slot' => $slot,
            'lantai' => $lantai,
            'status' => $status,
            'tarif' => (int) $kamar->tarif,
            'fasilitas' => $fasilitasKamar,
            'ukuran' => $kamar->ukuran ? (string) $kamar->ukuran : null,
            'deskripsi' => $kamar->deskripsi ? (string) $kamar->deskripsi : null,
            'unggulan' => (bool) $kamar->unggulan,
            'foto' => $urlsFoto,
            'wa_url' => $this->buatUrlWhatsApp($nomor, $lantai),
            'detail_url' => route('publik.kamar.show', $kamar),
        ];
    }

    /**
     * Membuat tautan WhatsApp dengan pesan terformat dari nomor konfigurasi kos.
     * Alasan: Memudahkan calon penghuni menanyakan ketersediaan kamar tertentu secara langsung.
     */
    private function buatUrlWhatsApp(string $nomorKamar, int $lantai): string
    {
        $nomorWa = preg_replace('/[^0-9]/', '', (string) config('kos.whatsapp', ''));
        $pesan = "Halo, saya ingin menanyakan ketersediaan Kamar {$nomorKamar} (Lantai {$lantai}).";

        return 'https://wa.me/' . $nomorWa . '?text=' . urlencode($pesan);
    }

    /**
     * Memformat nilai minimum dan maksimum tarif lantai menjadi teks rentang Rupiah.
     * Alasan: Menampilkan rentang tarif asli dari database tanpa angka tulisan tangan.
     */
    private function formatRentangTarif(int $minTarif, int $maxTarif): string
    {
        $teksMin = 'Rp' . number_format($minTarif, 0, ',', '.');
        if ($minTarif === $maxTarif) {
            return $teksMin;
        }

        $teksMax = 'Rp' . number_format($maxTarif, 0, ',', '.');
        return $teksMin . ' - ' . $teksMax;
    }
}
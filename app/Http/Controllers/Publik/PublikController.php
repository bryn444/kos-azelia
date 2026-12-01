<?php
/**
 * NAMA FILE: app/Http/Controllers/Publik/PublikController.php
 * FUNGSI: Mengelola data beranda, detail kamar, dan logika pencocokan Tanya Asisten.
 * HALAMAN: Beranda, Detail Kamar, Tanya Asisten, Kontak.
 * CARA MENGUBAH: Sesuaikan logika pencocokan kata kunci pada method tanyaAsistenProcess dan jawabanCadanganKataKunci.
 */

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\InformasiKos;
use App\Models\Kamar;
use App\Services\AsistenKetersediaan;
use App\Services\AsistenKosService;
use App\Services\DenahPublikService;
use App\Services\LatarBerandaService;
use Illuminate\Http\Request;

class PublikController extends Controller
{
    /**
     * Menampilkan beranda publik dengan satu kamar unggulan (beserta daftar fotonya),
     * data denah kamar publik, dan informasi kos.
     * Alasan: Slider hero menggeser foto kamar unggulan, sementara bagian denah menampilkan ketersediaan kamar per lantai.
     */
    public function index(LatarBerandaService $latarBerandaService, DenahPublikService $denahPublikService)
    {
        // DITAMBAHKAN TAHAP 7: Batas maksimal foto pada slider hero kamar unggulan
        $maksFotoHero = 6;

        // DITAMBAHKAN TAHAP 7: Mengambil kamar unggulan pertama (urut nomor_kamar naik) yang punya minimal 1 foto
        $kamarHero = Kamar::with(['fotos', 'sampul'])
            ->unggulan()
            ->has('fotos')
            ->orderBy('nomor_kamar', 'asc')
            ->first();

        // DITAMBAHKAN TAHAP 7: Menyiapkan maksimal 6 foto (url & teks alt) untuk slider hero kanan
        $fotoHero = [];
        if ($kamarHero) {
            foreach ($kamarHero->fotos->take($maksFotoHero) as $idx => $foto) {
                $keterangan = $foto->keterangan ?: ('Kamar ' . $kamarHero->nomor_kamar);
                $fotoHero[] = [
                    'url' => $foto->url,
                    'alt' => $keterangan . ' - Foto ' . ($idx + 1),
                ];
            }
        }

        // Mengambil kamar lainnya (non-unggulan, atau semua jika unggulan kosong)
        $kamarLainnyas = Kamar::with(['fotos', 'sampul'])
            ->where('unggulan', false)
            ->get();

        if ($kamarLainnyas->isEmpty()) {
            $kamarLainnyas = Kamar::with(['fotos', 'sampul'])->get();
        }

        $informasis = InformasiKos::all();
        $tarifTermurah = Kamar::min('tarif') ?? 550000;

        // DITAMBAHKAN TAHAP 6A: Mengambil susunan foto latar aktif untuk halaman calon penghuni
        $latarUtama = $latarBerandaService->untukPublik('utama');

        // DITAMBAHKAN REVISI KAMAR 3: Mengambil data denah publik yang sudah disaring daftar putihnya
        $denahPublik = $denahPublikService->data();

        return view('publik.index', compact(
            'kamarHero',
            'fotoHero',
            'kamarLainnyas',
            'informasis',
            'tarifTermurah',
            'latarUtama',
            'denahPublik'
        ));
    }

    /**
     * Menampilkan halaman detail spesifik kamar (Privasi terjaga tanpa data penghuni).
     * Alasan: Calon penghuni dapat melihat rincian kamar yang dipilih dari beranda.
     */
    public function showKamar(Kamar $kamar)
    {
        $kamar->load('fotos');
        return view('publik.kamar_detail', compact('kamar'));
    }

    /**
     * Menampilkan halaman Tanya Asisten.
     * Alasan: Merender form interaktif agar pengguna dapat mengajukan pertanyaan seputar kos.
     */
    public function tanyaAsistenForm()
    {
        return view('publik.tanya_asisten');
    }

    /**
     * Memproses pertanyaan pengguna pada halaman Tanya Asisten (ketersediaan database, API asisten, atau cadangan kata kunci).
     * Alasan: Menjaga privasi & akurasi data ketersediaan langsung dari database, memakai API asisten bila aktif, dan tetap berfungsi jika API gagal.
     */
    public function tanyaAsistenProcess(
        Request $request,
        AsistenKetersediaan $asistenKetersediaan,
        AsistenKosService $asistenKosService
    ) {
        // DITAMBAHKAN TAHAP 11: Validasi input tetap (wajib, string, maksimal 200 karakter)
        $request->validate([
            'pertanyaan' => 'required|string|max:200',
        ], [
            'pertanyaan.required' => 'Pertanyaan tidak boleh kosong.',
            'pertanyaan.max' => 'Pertanyaan maksimal 200 karakter.',
        ]);

        $pertanyaan = trim((string) $request->input('pertanyaan'));

        // DITAMBAHKAN TAHAP 11: Ambil atau buat ID sesi acak di sesi Laravel untuk percakapan lanjutan
        $sesiId = (string) $request->session()->get('asisten_sesi_id', '');
        if ($sesiId === '') {
            $sesiId = bin2hex(random_bytes(16));
            $request->session()->put('asisten_sesi_id', $sesiId);
        }

        // DITAMBAHKAN TAHAP 11: Cek pertanyaan ketersediaan langsung dari database sebelum panggil API chatbot
        if ($asistenKetersediaan->cocokPertanyaanKetersediaan($pertanyaan)) {
            $hasil = $asistenKetersediaan->jawab();
            $payload = [
                'jawaban' => $hasil['jawaban'],
                'sumber' => $hasil['sumber'] ?? [],
                'mode' => 'database',
                'wa_url' => $hasil['wa_url'] ?? null,
            ];
        } else {
            // DITAMBAHKAN TAHAP 11: Panggil API chatbot bila aktif; bila gagal, gunakan jawaban cadangan
            $responApi = null;
            if ($asistenKosService->aktif()) {
                $responApi = $asistenKosService->tanya($pertanyaan, $sesiId);
            }

            if ($responApi !== null) {
                $payload = [
                    'jawaban' => $responApi['jawaban'],
                    'sumber' => $responApi['sumber'] ?? [],
                    'mode' => 'asisten',
                ];
            } else {
                $cadangan = $this->jawabanCadanganKataKunci($pertanyaan);
                $payload = [
                    'jawaban' => $cadangan['jawaban'],
                    'sumber' => $cadangan['sumber'] ?? [],
                    'mode' => 'cadangan',
                ];
                if (!empty($cadangan['wa_url'])) {
                    $payload['wa_url'] = $cadangan['wa_url'];
                }
            }
        }

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return back()
            ->with('jawaban_hasil', $payload['jawaban'])
            ->with('jawaban_sumber', $payload['sumber'] ?? [])
            ->with('jawaban_wa_url', $payload['wa_url'] ?? null)
            ->withInput();
    }

    /**
     * Menampilkan halaman Hubungi Pengelola.
     * Alasan: Menyediakan akses kontak langsung ke pengelola kos.
     */
    public function hubungi()
    {
        return view('publik.hubungi');
    }

    /**
     * Mencari jawaban cadangan berdasarkan pencocokan kata kunci pada tabel informasi_kos.
     * Alasan: Menyediakan jawaban cadangan berupa teks biasa tanpa HTML saat API tidak aktif atau gagal.
     */
    private function jawabanCadanganKataKunci(string $pertanyaan): array
    {
        $keyword = strtolower(trim($pertanyaan));
        $informasis = InformasiKos::all();

        foreach ($informasis as $info) {
            $judulLower = strtolower((string) $info->judul);
            $deskripsiLower = strtolower((string) $info->deskripsi);
            $kategoriLower = strtolower((string) $info->kategori);

            if (
                ($kategoriLower !== '' && str_contains($keyword, $kategoriLower)) ||
                ($judulLower !== '' && str_contains($keyword, $judulLower)) ||
                ($judulLower !== '' && str_contains($judulLower, $keyword)) ||
                (str_contains($keyword, 'harga') && str_contains($kategoriLower, 'harga')) ||
                (str_contains($keyword, 'fasilitas') && str_contains($kategoriLower, 'fasilitas')) ||
                (str_contains($keyword, 'aturan') && str_contains($kategoriLower, 'aturan')) ||
                (str_contains($keyword, 'hewan') && str_contains($deskripsiLower, 'hewan'))
            ) {
                return [
                    'jawaban' => $info->judul . ': ' . $info->deskripsi,
                    'sumber' => [$info->judul],
                ];
            }
        }

        $nomorWa = preg_replace('/[^0-9]/', '', (string) config('kos.whatsapp', ''));
        $pesan = 'Halo, saya ingin menanyakan informasi mengenai Kos Azelia.';

        return [
            'jawaban' => 'Maaf, informasi tersebut tidak ditemukan dalam sistem. Silakan hubungi pengelola langsung untuk bantuan lebih lanjut.',
            'sumber' => [],
            'wa_url' => 'https://wa.me/' . $nomorWa . '?text=' . urlencode($pesan),
        ];
    }
}
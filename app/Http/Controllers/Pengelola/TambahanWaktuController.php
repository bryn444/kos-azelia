<?php
/**
 * NAMA FILE: app/Http/Controllers/Pengelola/TambahanWaktuController.php
 * FUNGSI: Mengelola pemberian tambahan waktu bayar (form, konfirmasi, simpan, riwayat)
 *         dengan validasi rentang hari dan konfirmasi bila sudah ada tambahan waktu aktif.
 * HALAMAN: Panel Pengelola - Modul Tambahan Waktu.
 * CARA MENGUBAH: Batas hari ada di config/kos.php (aturan.tambahan_waktu_maks_hari).
 *
 * YANG DIPERBAIKI:
 * 1. Bila validasi gagal saat menyimpan, pesan alasannya sekarang tampil jelas
 *    (banner di halaman form + pesan flash) dan dicatat di storage/logs/laravel.log.
 * 2. "Jatuh tempo semula" selalu jatuh tempo NORMAL periode berjalan, bukan tenggat
 *    tambahan waktu sebelumnya (supaya batas maksimal hari tidak bergeser).
 * 3. Penyimpanan memakai DB transaction agar tidak setengah jadi.
 */

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Penghuni;
use App\Models\TambahanWaktu;
use App\Services\JatuhTempoService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Controller untuk memvalidasi, mengonfirmasi, menyimpan, dan menampilkan riwayat tambahan waktu.
 * Alasan: Aturan batas tenggat dan perubahan status aktif harus dijaga di server agar konsisten.
 */
class TambahanWaktuController extends Controller
{
    /**
     * Menampilkan form tambahan waktu untuk satu penghuni.
     * Data ke view: penghuni, status pembayaran saat ini ($st), dan batas hari.
     */
    public function create(Penghuni $penghuni, JatuhTempoService $service)
    {
        $st = $service->hitungStatusPenghuni($penghuni);
        $maksHari = (int) config('kos.aturan.tambahan_waktu_maks_hari', 30);

        return view('pengelola.tambahan_waktu.create', compact('penghuni', 'st', 'maksHari'));
    }

    /**
     * Memvalidasi isian form lalu menampilkan halaman konfirmasi (belum menyimpan apa pun).
     * Alasan: pengelola melihat ringkasan dulu sebelum data disimpan.
     */
    public function konfirmasi(Request $request, Penghuni $penghuni, JatuhTempoService $service)
    {
        $maksHari = (int) config('kos.aturan.tambahan_waktu_maks_hari', 30);

        $jatuhTempoSemula = $this->jatuhTempoSemula($penghuni, $service);
        $tanggalMinimal = $jatuhTempoSemula->copy()->addDay()->toDateString();
        $tanggalMaksimal = $jatuhTempoSemula->copy()->addDays($maksHari)->toDateString();

        $validated = $request->validate([
            'tanggal_jatuh_tempo_baru' => "required|date|after_or_equal:{$tanggalMinimal}|before_or_equal:{$tanggalMaksimal}",
            'alasan' => 'required|string|max:500',
        ], [
            'tanggal_jatuh_tempo_baru.required' => 'Tanggal tenggat baru wajib diisi.',
            'tanggal_jatuh_tempo_baru.after_or_equal' => 'Tenggat baru harus setelah jatuh tempo semula (' . $jatuhTempoSemula->format('d-m-Y') . ').',
            'tanggal_jatuh_tempo_baru.before_or_equal' => "Tenggat baru maksimal {$maksHari} hari setelah jatuh tempo semula (" . Carbon::parse($tanggalMaksimal)->format('d-m-Y') . ').',
            'alasan.required' => 'Alasan pemberian tambahan waktu wajib diisi.',
        ]);

        $tenggatBaruCarbon = Carbon::parse($validated['tanggal_jatuh_tempo_baru'], 'Asia/Jakarta')->startOfDay();
        $selisihHari = (int) $jatuhTempoSemula->diffInDays($tenggatBaruCarbon);

        $tambahanAktif = TambahanWaktu::where('penghuni_id', $penghuni->id)
            ->where('is_aktif', true)
            ->orderBy('id', 'desc')
            ->first();

        return view('pengelola.tambahan_waktu.konfirmasi', [
            'penghuni' => $penghuni,
            'jatuhTempoSemula' => $jatuhTempoSemula,
            'tenggatBaru' => $tenggatBaruCarbon->toDateString(),
            'selisihHari' => $selisihHari,
            'alasan' => $validated['alasan'],
            'tambahanAktif' => $tambahanAktif,
            'maksHari' => $maksHari,
        ]);
    }

    /**
     * Menyimpan tambahan waktu (dipanggil dari tombol "Ya, Simpan Keringanan").
     * Alasan: validasi diulang di server karena data dikirim ulang lewat input tersembunyi.
     */
    public function store(Request $request, Penghuni $penghuni, JatuhTempoService $service)
    {
        $maksHari = (int) config('kos.aturan.tambahan_waktu_maks_hari', 30);

        $jatuhTempoSemula = $this->jatuhTempoSemula($penghuni, $service);
        $tanggalMinimal = $jatuhTempoSemula->copy()->addDay()->toDateString();
        $tanggalMaksimal = $jatuhTempoSemula->copy()->addDays($maksHari)->toDateString();

        $validator = Validator::make($request->all(), [
            'tanggal_jatuh_tempo_baru' => "required|date|after_or_equal:{$tanggalMinimal}|before_or_equal:{$tanggalMaksimal}",
            'alasan' => 'required|string|max:500',
            // PERBAIKAN: sebelumnya 'nullable|accepted'. Aturan 'accepted' selalu dianggap WAJIB oleh Laravel
            // (nullable tidak membantu), sehingga SETIAP simpan tanpa centang selalu ditolak.
            // Centang hanya muncul bila sudah ada tambahan waktu aktif, dan itu dicek manual di bawah.
            'konfirmasi_duplikat_aktif' => 'nullable|boolean',
        ], [
            'tanggal_jatuh_tempo_baru.required' => 'Tanggal tenggat baru wajib diisi.',
            'tanggal_jatuh_tempo_baru.after_or_equal' => 'Tenggat baru harus setelah jatuh tempo semula (' . $jatuhTempoSemula->format('d-m-Y') . ').',
            'tanggal_jatuh_tempo_baru.before_or_equal' => "Tenggat baru maksimal {$maksHari} hari setelah jatuh tempo semula (" . Carbon::parse($tanggalMaksimal)->format('d-m-Y') . ').',
            'alasan.required' => 'Alasan pemberian tambahan waktu wajib diisi.',
        ]);

        if ($validator->fails()) {
            // Dicatat di log agar penyebabnya bisa dilacak bila terulang.
            Log::warning('Tambahan waktu ditolak validasi', [
                'penghuni_id' => $penghuni->id,
                'galat' => $validator->errors()->toArray(),
            ]);

            return redirect()
                ->route('pengelola.tambahan_waktu.create', $penghuni->id)
                ->withInput()
                ->withErrors($validator)
                ->with('error', 'Tambahan waktu BELUM tersimpan. ' . $validator->errors()->first());
        }

        $validated = $validator->validated();

        $adaAktif = TambahanWaktu::where('penghuni_id', $penghuni->id)
            ->where('is_aktif', true)
            ->exists();

        if ($adaAktif && !$request->boolean('konfirmasi_duplikat_aktif')) {
            Log::warning('Tambahan waktu ditolak: tambahan aktif belum dikonfirmasi', ['penghuni_id' => $penghuni->id]);

            return redirect()
                ->route('pengelola.tambahan_waktu.create', $penghuni->id)
                ->withInput()
                ->withErrors(['konfirmasi_duplikat_aktif' => 'Penghuni sudah memiliki tambahan waktu aktif. Ulangi dari awal lalu centang persetujuan di halaman konfirmasi.'])
                ->with('error', 'Tambahan waktu BELUM tersimpan: penghuni sudah memiliki tambahan waktu aktif. Ulangi dan centang persetujuan di halaman konfirmasi.');
        }

        $tenggat = Carbon::parse($validated['tanggal_jatuh_tempo_baru'], 'Asia/Jakarta')->toDateString();

        try {
            // Transaksi: menonaktifkan yang lama dan membuat yang baru harus berhasil bersama-sama.
            DB::transaction(function () use ($penghuni, $validated, $tenggat) {
                TambahanWaktu::where('penghuni_id', $penghuni->id)
                    ->where('is_aktif', true)
                    ->update(['is_aktif' => false]);

                TambahanWaktu::create([
                    'penghuni_id' => $penghuni->id,
                    'tanggal_jatuh_tempo_baru' => $tenggat,
                    'alasan' => $validated['alasan'],
                    'is_aktif' => true,
                    'dibuat_oleh' => auth()->id(),
                ]);
            });
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('pengelola.tambahan_waktu.create', $penghuni->id)
                ->withInput()
                ->with('error', 'Tambahan waktu gagal disimpan karena kesalahan sistem. Coba lagi; bila berulang, hubungi pengembang.');
        }

        return redirect()
            ->route('pengelola.penghuni')
            ->with('sukses', 'Tambahan waktu untuk ' . $penghuni->nama_lengkap . ' berhasil disimpan sampai ' . Carbon::parse($tenggat)->format('d-m-Y') . '.');
    }

    /**
     * Daftar riwayat semua tambahan waktu (halaman "Riwayat Tambahan Waktu").
     */
    public function index()
    {
        $riwayats = TambahanWaktu::with(['penghuni.kamar', 'pembuat'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pengelola.tambahan_waktu.index', compact('riwayats'));
    }

    /**
     * Jatuh tempo NORMAL periode berjalan (tidak terpengaruh tambahan waktu sebelumnya).
     * Alasan: batas "maksimal N hari" harus dihitung dari jatuh tempo asli, bukan dari
     * tenggat tambahan waktu lama, supaya keringanan tidak bisa memanjang tanpa batas.
     * Rumus periode sama dengan JatuhTempoService::hitungStatusPenghuni().
     */
    private function jatuhTempoSemula(Penghuni $penghuni, JatuhTempoService $service): Carbon
    {
        $st = $service->hitungStatusPenghuni($penghuni);

        if (($st['kode'] ?? null) === 'tambahan_waktu') {
            $hariIni = Carbon::today('Asia/Jakarta');
            $masuk = Carbon::parse($penghuni->tanggal_masuk, 'Asia/Jakarta')->startOfDay();
            $periodeKe = max(1, (int) ceil($masuk->diffInDays($hariIni) / 30));

            return $service->hitungJatuhTempo($penghuni->tanggal_masuk, $periodeKe)->startOfDay();
        }

        return $this->parseTanggalJatuhTempo($st['jatuh_tempo'] ?? null);
    }

    /**
     * Mengubah teks tanggal (d-m-Y atau format lain) menjadi Carbon awal hari.
     */
    private function parseTanggalJatuhTempo(?string $tanggal): Carbon
    {
        if (!empty($tanggal)) {
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $tanggal)) {
                return Carbon::createFromFormat('d-m-Y', $tanggal, 'Asia/Jakarta')->startOfDay();
            }

            return Carbon::parse($tanggal, 'Asia/Jakarta')->startOfDay();
        }

        return Carbon::today('Asia/Jakarta');
    }
}
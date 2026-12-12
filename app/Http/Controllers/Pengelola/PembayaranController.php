<?php
/**
<<<<<<< HEAD
 * NAMA FILE: PembayaranController.php (DIPERBARUI: perbaikan centang konfirmasi (accepted) dan tampilan ulang konfirmasi)
=======
 * NAMA FILE: PembayaranController.php (DIPERBARUI TAHAP 9A & PERBAIKAN TANGGAL/RUTE/SESSION)
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
 * FUNGSI: Mengelola pencatatan pembayaran tunai dengan konfirmasi detail, validasi ketat, dan anti-ganda.
 * HALAMAN: Panel Pengelola - Modul Pembayaran.
 * CARA MENGUBAH: Sesuaikan batas hari pembayaran lama pada config/kos.php bagian 'aturan'.
 */

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Services\JatuhTempoService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
<<<<<<< HEAD
use Illuminate\Support\Facades\Validator;
=======
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
use Illuminate\Support\Str;
use Throwable;

class PembayaranController extends Controller
{
    /**
     * Menampilkan daftar penghuni aktif untuk dipilih saat mencatat pembayaran tunai.
     * Alasan: Pengelola memilih penghuni yang menyerahkan pembayaran tunai.
     */
    public function index()
    {
        $penghuniAktif = Penghuni::with('kamar')
            ->where('status', 'aktif')
            ->orderBy('kamar_id')
            ->get();

        return view('pengelola.pembayaran.index', compact('penghuniAktif'));
    }

    /**
     * Menerima pilihan penghuni dari halaman "Pilih Penghuni", lalu menampilkan halaman konfirmasi.
     * Alasan: pengelola melihat ringkasan periode dan riwayat bayar sebelum menyimpan.
     */
    public function konfirmasi(Request $request, JatuhTempoService $service)
    {
        $request->validate([
            'penghuni_id' => 'required|exists:penghuni,id',
        ]);

        $penghuni = Penghuni::with('kamar')->findOrFail($request->penghuni_id);

        return $this->tampilkanKonfirmasi($request, $penghuni, $service);
    }

    /**
     * Membangun halaman konfirmasi pembayaran (dipakai oleh konfirmasi() dan saat simpan ditolak).
     * Alasan: halaman konfirmasi hanya bisa dibuka lewat POST, jadi bila ada isian yang perlu diperbaiki
     * kita menampilkan halaman ini LANGSUNG (bukan back()) agar pengelola tidak terlempar ke "Pilih Penghuni".
     * Token idempotensi: bila $token sah dipakai ulang, bila tidak ada dibuatkan yang baru.
     */
    private function tampilkanKonfirmasi(Request $request, Penghuni $penghuni, JatuhTempoService $service, ?string $token = null): View|RedirectResponse
    {
        $tanggalMasuk = Carbon::parse($penghuni->tanggal_masuk, 'Asia/Jakarta')->startOfDay();
        $today = Carbon::today('Asia/Jakarta');
        $periodeKe = max(1, (int) ceil($tanggalMasuk->diffInDays($today) / 30));

        $jatuhTempo = Carbon::parse($service->hitungJatuhTempo($penghuni->tanggal_masuk, $periodeKe), 'Asia/Jakarta')->startOfDay();
        $awalPeriode = $jatuhTempo->copy()->subDays(30);
        $rentangPeriode = 'Bulan ke-' . $periodeKe . ': ' . $awalPeriode->format('d M') . ' sampai ' . $jatuhTempo->format('d M');

<<<<<<< HEAD
        // Cek apakah pembayaran untuk periode ini sudah tercatat aktif
=======
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
        $pembayaranSudahAda = Pembayaran::where('penghuni_id', $penghuni->id)
            ->whereNull('dibatalkan_pada')
            ->where('tanggal_jatuh_tempo', $jatuhTempo->toDateString())
            ->first();

        if ($pembayaranSudahAda) {
            return redirect()->route('pengelola.pembayaran.riwayat', $penghuni->id)
                ->with('error', 'Pembayaran periode ini sudah tercatat');
        }

<<<<<<< HEAD
        // Pembayaran terakhir (aktif) milik penghuni, ditampilkan agar salah orang atau salah bulan mudah terlihat
=======
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
        $pembayaranTerakhir = Pembayaran::where('penghuni_id', $penghuni->id)
            ->whereNull('dibatalkan_pada')
            ->orderBy('tanggal_bayar', 'desc')
            ->orderBy('id', 'desc')
            ->first();

<<<<<<< HEAD
        // Token idempotensi sekali pakai di sesi (mencegah simpan ganda). Dipakai ulang bila masih sah.
        $tokens = $request->session()->get('pembayaran_idempotency_tokens', []);
        if ($token === null || $token === '' || !array_key_exists($token, $tokens)) {
            $token = (string) Str::uuid();
            $tokens[$token] = true;
            $request->session()->put('pembayaran_idempotency_tokens', $tokens);
        }
=======
        // Buat token idempotensi sekali pakai di sesi dan pastikan sesi tersimpan
        $tokenIdempoten = (string) Str::uuid();
        $tokens = $request->session()->get('pembayaran_idempotency_tokens', []);
        if (!is_array($tokens)) {
            $tokens = [];
        }
        $tokens[$tokenIdempoten] = now()->timestamp;
        $request->session()->put('pembayaran_idempotency_tokens', $tokens);
        $request->session()->save();
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860

        $tarifKamar = (int) ($penghuni->kamar->tarif ?? 550000);
        $bayarLamaHari = (int) config('kos.aturan.bayar_lama_hari', 30);

        return view('pengelola.pembayaran.konfirmasi', [
            'penghuni' => $penghuni,
            'periodeKe' => $periodeKe,
            'rentangPeriode' => $rentangPeriode,
            'jatuhTempo' => $jatuhTempo,
            'tarifKamar' => $tarifKamar,
            'jumlahDefault' => $tarifKamar,
            'tanggalBayarDefault' => $today->toDateString(),
            'pembayaranTerakhir' => $pembayaranTerakhir,
            'tokenIdempoten' => $token,
            'bayarLamaHari' => $bayarLamaHari,
        ]);
    }

    /**
     * Menampilkan kembali halaman konfirmasi lengkap dengan pesan galat dan isian terakhir.
     * Alasan: pengelola langsung melihat apa yang harus diperbaiki, tanpa kehilangan isian.
     */
    private function kembaliKeKonfirmasi(Request $request, Penghuni $penghuni, JatuhTempoService $service, ?string $token, array $galat): View|RedirectResponse
    {
        $tampilan = $this->tampilkanKonfirmasi($request, $penghuni, $service, $token);
        if ($tampilan instanceof RedirectResponse) {
            return $tampilan;
        }

        // now(): berlaku hanya untuk permintaan ini. Isian lama dipakai old() di view, pesan galat dipakai pop up.
        $request->session()->now('_old_input', $request->except(['_token', 'idempotency_token']));
        $request->session()->now('error', 'Pembayaran BELUM tersimpan. ' . collect($galat)->flatten()->first());

        return $tampilan->withErrors($galat);
    }

    /**
     * Memvalidasi dan menyimpan pembayaran tunai secara aman dengan lockForUpdate dan idempotensi.
     * Alasan: mencegah duplikasi data, salah nominal atau tanggal, dan penyimpanan ulang saat refresh.
     */
    public function store(Request $request, JatuhTempoService $service)
    {
        $bayarLamaHari = (int) config('kos.aturan.bayar_lama_hari', 30);
        $today = Carbon::today('Asia/Jakarta');
        $hariIni = $today->toDateString(); // tanggal hari ini menurut WIB (bukan zona waktu server)

        $validator = Validator::make($request->all(), [
            'penghuni_id' => 'required|exists:penghuni,id',
            'tanggal_bayar' => "required|date|before_or_equal:{$hariIni}",
            'jumlah' => 'required|integer|min:1',
            'tanggal_jatuh_tempo' => 'required|date',
            'periode_bulan' => 'required|string',
            'catatan' => 'nullable|string|max:200',
            // PERBAIKAN: sebelumnya 'nullable|accepted'. Aturan 'accepted' selalu dianggap WAJIB oleh Laravel
            // (nullable tidak membantu), sehingga setiap pembayaran tanpa centang ditolak. Centang hanya
            // diperlukan bila nominal berbeda atau tanggal lama, dan itu dicek manual di bawah.
            'konfirmasi_nominal_beda' => 'nullable|boolean',
            'konfirmasi_tanggal_lama' => 'nullable|boolean',
            'idempotency_token' => 'required|string',
        ], [
            'penghuni_id.required' => 'Data penghuni wajib dipilih.',
            'tanggal_bayar.required' => 'Tanggal terima uang tunai wajib diisi.',
            'tanggal_bayar.before_or_equal' => 'Tanggal bayar tidak boleh di masa depan.',
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.integer' => 'Jumlah pembayaran harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah pembayaran harus lebih dari 0.',
            'catatan.max' => 'Catatan maksimal 200 karakter.',
        ]);

<<<<<<< HEAD
        if ($validator->fails()) {
            Log::warning('Pembayaran ditolak validasi', [
                'penghuni_id' => $request->input('penghuni_id'),
                'galat' => $validator->errors()->toArray(),
            ]);

            $penghuniGagal = Penghuni::with('kamar')->find($request->input('penghuni_id'));
            if (!$penghuniGagal) {
                return redirect()->route('pengelola.pembayaran')
                    ->with('error', 'Data penghuni tidak ditemukan. Silakan ulangi dari awal.');
            }

            return $this->kembaliKeKonfirmasi($request, $penghuniGagal, $service, (string) $request->input('idempotency_token'), $validator->errors()->toArray());
        }

        $validated = $validator->validated();

        // Periksa token (BELUM dihapus, supaya perbaikan isian di bawah tidak menghanguskannya)
=======
        // Validasi & konsumsi token sekali pakai (idempotensi)
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
        $tokens = $request->session()->get('pembayaran_idempotency_tokens', []);
        if (!is_array($tokens)) {
            $tokens = [];
        }
<<<<<<< HEAD
=======
        $token = $validated['idempotency_token'];

        if (!array_key_exists($token, $tokens)) {
            Log::warning('Token idempotensi pembayaran tidak ditemukan di session', [
                'penghuni_id' => $validated['penghuni_id'],
                'session_id' => $request->session()->getId(),
                'has_token_key' => $request->session()->has('pembayaran_idempotency_tokens'),
            ]);

            return redirect()->route('pengelola.pembayaran')
                ->with('error', 'Sesi konfirmasi tidak ditemukan atau sudah diproses. Silakan pilih penghuni dan ulangi konfirmasi pembayaran.');
        }

        unset($tokens[$token]);
        $request->session()->put('pembayaran_idempotency_tokens', $tokens);
        $request->session()->save();
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860

        $penghuni = Penghuni::with('kamar')->findOrFail($validated['penghuni_id']);
        $tarifKamar = (int) ($penghuni->kamar->tarif ?? 0);
        $jumlahBayar = (int) $validated['jumlah'];

<<<<<<< HEAD
        // Bila nominal berbeda dari tarif kamar: wajib centang dan isi catatan
=======
        // Jika nominal berbeda dari tarif kamar, wajib centang & isi catatan
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
        if ($jumlahBayar !== $tarifKamar) {
            if (!$request->boolean('konfirmasi_nominal_beda')) {
                return $this->kembaliKeKonfirmasi($request, $penghuni, $service, $token, [
                    'konfirmasi_nominal_beda' => 'Nominal berbeda dari tarif (Rp' . number_format($tarifKamar, 0, ',', '.') . '). Centang persetujuan terlebih dahulu.',
                ]);
            }
            if (empty(trim((string) ($validated['catatan'] ?? '')))) {
                return $this->kembaliKeKonfirmasi($request, $penghuni, $service, $token, [
                    'catatan' => 'Catatan wajib diisi jika nominal pembayaran berbeda dari tarif kamar.',
                ]);
            }
        }

<<<<<<< HEAD
        // Bila tanggal bayar lebih lama dari batas hari: wajib centang konfirmasi
=======
        // Jika tanggal bayar lebih lama dari batas hari, wajib centang konfirmasi
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
        $tglBayar = Carbon::parse($validated['tanggal_bayar'], 'Asia/Jakarta')->startOfDay();
        $selisihHariLalu = $tglBayar->isBefore($today) ? $tglBayar->diffInDays($today) : 0;
        if ($selisihHariLalu > $bayarLamaHari && !$request->boolean('konfirmasi_tanggal_lama')) {
            return $this->kembaliKeKonfirmasi($request, $penghuni, $service, $token, [
                'konfirmasi_tanggal_lama' => "Tanggal bayar lebih lama dari {$bayarLamaHari} hari. Centang konfirmasi tanggal lama terlebih dahulu.",
            ]);
        }

        // Semua pemeriksaan lolos: sekarang token dihanguskan (sekali pakai)
        unset($tokens[$token]);
        $request->session()->put('pembayaran_idempotency_tokens', $tokens);

        $duplikat = false;
        $pembayaran = null;

<<<<<<< HEAD
        DB::transaction(function () use ($validated, $jumlahBayar, &$duplikat, &$pembayaran) {
            // Kunci baris penghuni lalu periksa duplikat periode di dalam transaksi
            $penghuniTerkunci = Penghuni::where('id', $validated['penghuni_id'])->lockForUpdate()->firstOrFail();
=======
        try {
            DB::transaction(function () use ($validated, $jumlahBayar, &$duplikat, &$pembayaran) {
                $penghuniTerkunci = Penghuni::where('id', $validated['penghuni_id'])->lockForUpdate()->firstOrFail();
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860

                $tanggalJatuhTempo = Carbon::parse($validated['tanggal_jatuh_tempo'])->toDateString();

                $sudahAda = Pembayaran::where('penghuni_id', $penghuniTerkunci->id)
                    ->whereNull('dibatalkan_pada')
                    ->where('tanggal_jatuh_tempo', $tanggalJatuhTempo)
                    ->exists();

                if ($sudahAda) {
                    $duplikat = true;
                    return;
                }

                $pembayaran = Pembayaran::create([
                    'penghuni_id' => $penghuniTerkunci->id,
                    'tanggal_bayar' => $validated['tanggal_bayar'],
                    'jumlah' => $jumlahBayar,
                    'periode_bulan' => $validated['periode_bulan'],
                    'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                    'catatan' => isset($validated['catatan']) && trim($validated['catatan']) !== '' ? trim($validated['catatan']) : null,
                    'dicatat_oleh' => auth()->id(),
                ]);

                $penghuniTerkunci->tambahanWaktu()->where('is_aktif', true)->update(['is_aktif' => false]);
            });
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan pembayaran tunai', [
                'penghuni_id' => $validated['penghuni_id'],
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Terjadi kendala saat menyimpan pembayaran: ' . $e->getMessage());
        }

        if ($duplikat) {
            return redirect()->route('pengelola.pembayaran.riwayat', $penghuni->id)
                ->with('error', 'Pembayaran periode ini sudah tercatat');
        }

<<<<<<< HEAD
        // Redirect setelah POST agar refresh browser tidak menyimpan ulang
=======
>>>>>>> 5128e30b5af3970ea0f47c7be97953b376701860
        return redirect()->route('pengelola.pembayaran.riwayat', $penghuni->id)
            ->with('sukses', 'Pembayaran tunai sebesar Rp' . number_format($pembayaran->jumlah, 0, ',', '.') . ' berhasil dicatat.');
    }

    /**
     * Menampilkan riwayat pembayaran seorang penghuni.
     * Alasan: Pengelola dapat memeriksa catatan pembayaran aktif maupun yang dibatalkan.
     */
    public function riwayat(Penghuni $penghuni)
    {
        $penghuni->load('kamar');
        $riwayats = Pembayaran::with('pencatat')
            ->where('penghuni_id', $penghuni->id)
            ->orderBy('id', 'desc')
            ->get();

        return view('pengelola.pembayaran.riwayat', compact('penghuni', 'riwayats'));
    }

    /**
     * Membatalkan catatan pembayaran dengan alasan wajib.
     * Alasan: Menjaga jejak audit bila terjadi kesalahan input pembayaran tunai.
     */
    public function batalkan(Request $request, Pembayaran $pembayaran)
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:500',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $pembayaran->update([
            'dibatalkan_pada' => Carbon::now('Asia/Jakarta'),
            'alasan_batal' => $request->alasan_batal,
        ]);

        return back()->with('sukses', 'Pembayaran berhasil dibatalkan.');
    }
}
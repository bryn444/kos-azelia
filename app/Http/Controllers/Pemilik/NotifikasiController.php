<?php
/**
 * NAMA FILE: NotifikasiController.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Mengelola daftar notifikasi pemilik, penandaan dibaca, hitung belum dibaca (JSON), dan pengaturan jenis notifikasi.
 * HALAMAN: Panel Pemilik - Notifikasi & Pengaturan Notifikasi.
 * CARA MENGUBAH: Sesuaikan jumlah per halaman atau daftar jenis notifikasi pada config/kos.php.
 */

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * Menampilkan daftar notifikasi milik pemilik dengan tab Semua dan Belum dibaca.
     * Alasan: Memudahkan pemilik meninjau seluruh pemberitahuan dengan paginasi.
     */
    public function index(Request $request): View
    {
        /** @var Pengguna $pemilik */
        $pemilik = Auth::user();
        $tab = $request->input('tab') === 'belum_dibaca' ? 'belum_dibaca' : 'semua';
        $perHalaman = (int) config('kos.notifikasi.jumlah_per_halaman', 20);

        $query = $tab === 'belum_dibaca'
            ? $pemilik->unreadNotifications()
            : $pemilik->notifications();

        $notifikasis = $query->orderByDesc('created_at')
            ->paginate($perHalaman)
            ->withQueryString();

        $jumlahBelumDibaca = $pemilik->unreadNotifications()->count();

        return view('pemilik.notifikasi.index', compact('notifikasis', 'tab', 'jumlahBelumDibaca'));
    }

    /**
     * Menandai satu notifikasi milik pemilik sebagai sudah dibaca lalu mengarahkan ke halaman tujuan.
     * Alasan: Memastikan notifikasi hanya bisa diakses oleh pemiliknya dan mengarahkan secara aman via nama route.
     */
    public function buka(string $id): RedirectResponse
    {
        /** @var Pengguna $pemilik */
        $pemilik = Auth::user();

        // Pastikan notifikasi benar-benar milik pemilik yang sedang login
        $notifikasi = $pemilik->notifications()->where('id', $id)->first();

        if (!$notifikasi) {
            return redirect()->route('pemilik.notifikasi')
                ->with('error', 'Notifikasi tidak ditemukan atau bukan milik akun Anda.');
        }

        if ($notifikasi->read_at === null) {
            $notifikasi->markAsRead();
        }

        $data = (array) $notifikasi->data;
        $tujuanRoute = (string) ($data['tujuan_route'] ?? '');
        $tujuanParam = is_array($data['tujuan_param'] ?? null) ? $data['tujuan_param'] : [];

        if ($tujuanRoute !== '' && Route::has($tujuanRoute)) {
            return redirect()->route($tujuanRoute, $tujuanParam);
        }

        return redirect()->route('pemilik.notifikasi')
            ->with('sukses', 'Notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Menandai seluruh notifikasi belum dibaca milik pemilik menjadi sudah dibaca.
     * Alasan: Memudahkan pemilik membersihkan tanda belum dibaca sekaligus.
     */
    public function bacaSemua(): RedirectResponse
    {
        /** @var Pengguna $pemilik */
        $pemilik = Auth::user();
        $pemilik->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('pemilik.notifikasi')
            ->with('sukses', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Mengembalikan jumlah notifikasi belum dibaca milik pemilik dalam format JSON.
     * Alasan: Dipanggil oleh JavaScript setiap 60 detik untuk memperbarui lencana angka secara otomatis.
     */
    public function hitung(): JsonResponse
    {
        /** @var Pengguna $pemilik */
        $pemilik = Auth::user();
        $jumlah = $pemilik->unreadNotifications()->count();

        return response()->json([
            'jumlah' => $jumlah,
            'label' => $jumlah > 9 ? '9+' : (string) $jumlah,
        ]);
    }

    /**
     * Menampilkan halaman pengaturan jenis notifikasi untuk pemilik.
     * Alasan: Memberi kendali bagi pemilik untuk memilih notifikasi apa saja yang ingin diterima.
     */
    public function pengaturan(): View
    {
        /** @var Pengguna $pemilik */
        $pemilik = Auth::user();
        $daftarJenis = Pengguna::daftarJenisNotifikasi();
        $statusAktif = [];

        foreach (array_keys($daftarJenis) as $kode) {
            $statusAktif[$kode] = $pemilik->notifikasiAktif($kode);
        }

        return view('pemilik.notifikasi.pengaturan', compact('daftarJenis', 'statusAktif'));
    }

    /**
     * Menyimpan perubahan preferensi notifikasi pemilik setelah validasi di server.
     * Alasan: Memastikan pembatalan pembayaran tetap terkunci aktif demi pengawasan.
     */
    public function simpanPengaturan(Request $request): RedirectResponse
    {
        /** @var Pengguna $pemilik */
        $pemilik = Auth::user();
        $daftarJenis = Pengguna::daftarJenisNotifikasi();

        $validated = $request->validate([
            'jenis' => 'nullable|array',
            'jenis.*' => 'in:' . implode(',', array_keys($daftarJenis)),
        ], [
            'jenis.array' => 'Format pengaturan notifikasi tidak valid.',
            'jenis.*.in' => 'Terdapat jenis notifikasi yang tidak dikenali.',
        ]);

        $dipilih = (array) ($validated['jenis'] ?? []);
        $pengaturanBaru = [];

        foreach ($daftarJenis as $kode => $info) {
            if (!empty($info['terkunci'])) {
                // Wajib aktif untuk pengawasan dan tidak bisa dimatikan
                $pengaturanBaru[$kode] = true;
            } else {
                $pengaturanBaru[$kode] = in_array($kode, $dipilih, true);
            }
        }

        $pemilik->update([
            'pengaturan_notifikasi' => $pengaturanBaru,
        ]);

        return redirect()->route('pemilik.notifikasi.pengaturan')
            ->with('sukses', 'Pengaturan notifikasi berhasil disimpan.');
    }
}
<?php
/**
 * NAMA FILE: NotifikasiController.php (DIPERBARUI TAHAP 10 & TAHAP 10B)
 * FUNGSI: Mengelola daftar notifikasi pemilik & pengelola, penandaan dibaca, hitung belum dibaca (JSON), dan pengaturan jenis notifikasi.
 * HALAMAN: Panel Pemilik & Panel Pengelola - Notifikasi & Pengaturan Notifikasi.
 * CARA MENGUBAH: Sesuaikan jumlah per halaman atau daftar jenis notifikasi pada config/kos.php.
 */

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Controller untuk mengelola daftar, pembacaan, polling, dan pengaturan notifikasi akun.
 * Alasan: Pemilik dan pengelola memakai alur yang sama tetapi view serta route disesuaikan peran.
 */
class NotifikasiController extends Controller
{
    /**
     * Mengembalikan nama route notifikasi sesuai peran pengguna yang sedang login.
     * Alasan: Menjaga rute pemilik.* tetap sama sekaligus mendukung rute pengelola.notifikasi*.
     */
    private function namaRouteNotif(string $akhiran, Pengguna $pengguna): string
    {
        $prefix = $pengguna->isPengelola() ? 'pengelola.notifikasi' : 'pemilik.notifikasi';
        return $akhiran === '' ? $prefix : $prefix . '.' . $akhiran;
    }

    /**
     * Mengembalikan nama view daftar atau pengaturan sesuai peran pengguna.
     * Alasan: Memisahkan tampilan khusus pengelola dengan teks besar (>=18px) dan tombol >=60px tanpa mengubah view pemilik.
     */
    private function namaViewNotif(string $halaman, Pengguna $pengguna): string
    {
        if ($pengguna->isPengelola()) {
            return 'pengelola.notifikasi.' . $halaman;
        }
        return 'pemilik.notifikasi.' . $halaman;
    }

    /**
     * Menampilkan daftar notifikasi milik pengguna (pemilik/pengelola) dengan tab Semua dan Belum dibaca.
     * Alasan: Memudahkan pengguna meninjau seluruh pemberitahuan dengan paginasi.
     */
    public function index(Request $request): View
    {
        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();
        $tab = $request->input('tab') === 'belum_dibaca' ? 'belum_dibaca' : 'semua';
        $perHalaman = (int) config('kos.notifikasi.jumlah_per_halaman', 20);

        $query = $tab === 'belum_dibaca'
            ? $pengguna->unreadNotifications()
            : $pengguna->notifications();

        $notifikasis = $query->orderByDesc('created_at')
            ->paginate($perHalaman)
            ->withQueryString();

        $jumlahBelumDibaca = $pengguna->unreadNotifications()->count();

        return view($this->namaViewNotif('index', $pengguna), compact('notifikasis', 'tab', 'jumlahBelumDibaca'));
    }

    /**
     * Menandai satu notifikasi milik pengguna sebagai sudah dibaca lalu mengarahkan ke halaman tujuan.
     * Alasan: Memastikan notifikasi hanya bisa diakses pemiliknya dan mengarahkan secara aman via nama route internal.
     */
    public function buka(Request $request, string $id): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();
        $routeDaftar = $this->namaRouteNotif('', $pengguna);

        // Pastikan notifikasi benar-benar milik pengguna yang sedang login
        $notifikasi = $pengguna->notifications()->where('id', $id)->first();

        if (!$notifikasi) {
            return redirect()->route($routeDaftar)
                ->with('error', 'Notifikasi tidak ditemukan atau bukan milik akun Anda.');
        }

        if ($notifikasi->read_at === null) {
            $notifikasi->markAsRead();
        }

        $data = (array) $notifikasi->data;

        // DITAMBAHKAN TAHAP 10B: Dukungan aksi kedua bila diminta lewat query ?aksi=kedua
        if ($request->query('aksi') === 'kedua' && is_array($data['aksi_kedua'] ?? null)) {
            $aksiKedua = $data['aksi_kedua'];
            $routeKedua = (string) ($aksiKedua['route'] ?? '');
            $paramKedua = is_array($aksiKedua['param'] ?? null) ? $aksiKedua['param'] : [];
            if ($routeKedua !== '' && Route::has($routeKedua)) {
                return redirect()->route($routeKedua, $paramKedua);
            }
        }

        $tujuanRoute = (string) ($data['tujuan_route'] ?? '');
        $tujuanParam = is_array($data['tujuan_param'] ?? null) ? $data['tujuan_param'] : [];

        if ($tujuanRoute !== '' && Route::has($tujuanRoute)) {
            return redirect()->route($tujuanRoute, $tujuanParam);
        }

        return redirect()->route($routeDaftar)
            ->with('sukses', 'Notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Menandai seluruh notifikasi belum dibaca milik pengguna menjadi sudah dibaca.
     * Alasan: Memudahkan membersihkan tanda belum dibaca sekaligus.
     */
    public function bacaSemua(): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();
        $pengguna->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route($this->namaRouteNotif('', $pengguna))
            ->with('sukses', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Mengembalikan jumlah belum dibaca, waktu server, dan daftar pop up notifikasi baru (maks 3).
     * Alasan: Menyatukan polling lencana dan pop up notifikasi tersimpan dalam satu endpoint JSON.
     */
    public function hitung(Request $request): JsonResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();
        $jumlah = $pengguna->unreadNotifications()->count();
        $waktuServer = Carbon::now('Asia/Jakarta')->toIso8601String();
        $sejakParam = trim((string) $request->query('sejak', ''));

        $baru = [];
        if ($sejakParam !== '') {
            try {
                $batasWaktu = Carbon::parse($sejakParam);
                $routeBuka = $this->namaRouteNotif('buka', $pengguna);

                $items = $pengguna->unreadNotifications()
                    ->where('created_at', '>', $batasWaktu)
                    ->orderByDesc('created_at')
                    ->limit(3)
                    ->get();

                foreach ($items as $item) {
                    $data = (array) $item->data;
                    $baru[] = [
                        'id' => (string) $item->id,
                        'kategori' => (string) ($data['kategori'] ?? 'umum'),
                        'prioritas' => (string) ($data['prioritas'] ?? 'normal'),
                        'judul' => mb_substr(strip_tags((string) ($data['judul'] ?? 'Pemberitahuan')), 0, 60),
                        'pesan' => mb_substr(strip_tags((string) ($data['pesan'] ?? '')), 0, 200),
                        'url_buka' => route($routeBuka, ['id' => $item->id]),
                    ];
                }
            } catch (\Throwable) {
                // Jika format parameter sejak tidak valid, kembalikan daftar baru kosong dengan aman
                $baru = [];
            }
        }

        return response()->json([
            'belum_dibaca' => $jumlah,
            'waktu_server' => $waktuServer,
            'baru' => $baru,
            // Pertahankan kompatibilitas kunci lama bila ada pemanggil lama
            'jumlah' => $jumlah,
            'label' => $jumlah > 9 ? '9+' : (string) $jumlah,
        ]);
    }

    /**
     * Menampilkan halaman pengaturan jenis notifikasi sesuai peran pengguna.
     * Alasan: Memberi kendali pengaturan notifikasi yang sesuai peran akun.
     */
    public function pengaturan(): View
    {
        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();
        $peran = $pengguna->isPengelola() ? 'pengelola' : 'pemilik';
        $daftarJenis = Pengguna::daftarJenisNotifikasi($peran);
        $statusAktif = [];

        foreach (array_keys($daftarJenis) as $kode) {
            $statusAktif[$kode] = $pengguna->notifikasiAktif($kode);
        }

        return view($this->namaViewNotif('pengaturan', $pengguna), compact('daftarJenis', 'statusAktif'));
    }

    /**
     * Menyimpan perubahan preferensi notifikasi pengguna setelah validasi di server.
     * Alasan: Memastikan jenis notifikasi terkunci tetap aktif dan hanya jenis valid yang disimpan.
     */
    public function simpanPengaturan(Request $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();
        $peran = $pengguna->isPengelola() ? 'pengelola' : 'pemilik';
        $daftarJenis = Pengguna::daftarJenisNotifikasi($peran);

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
                $pengaturanBaru[$kode] = true;
            } else {
                $pengaturanBaru[$kode] = in_array($kode, $dipilih, true);
            }
        }

        $pengguna->update([
            'pengaturan_notifikasi' => $pengaturanBaru,
        ]);

        return redirect()->route($this->namaRouteNotif('pengaturan', $pengguna))
            ->with('sukses', 'Pengaturan notifikasi berhasil disimpan.');
    }
}
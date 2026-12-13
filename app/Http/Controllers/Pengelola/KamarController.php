<?php
/**
 * NAMA FILE: app/Http/Controllers/Pengelola/KamarController.php
 * FUNGSI: Mengelola CRUD kamar, penempatan denah, fasilitas, status booking, foto, dan log aktivitas.
 * HALAMAN: Panel Pengelola - Modul Kamar.
 * CARA MENGUBAH: Sesuaikan batas aturan pada config/kos.php dan config/denah.php.
 */

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\KamarFoto;
use App\Services\LogAktivitasService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Controller untuk mengelola kamar, denah, foto, booking, fasilitas, dan sinkronisasi status.
 * Alasan: Semua aturan kamar dikumpulkan di satu alur agar form dan data database tetap konsisten.
 */
class KamarController extends Controller
{
    /**
     * Menampilkan halaman denah interaktif & daftar kamar beserta informasi ketidaksesuaian status bila ada.
     * Alasan: Pengelola dapat memantau status kamar secara visual di denah maupun daftar tanpa N+1 query.
     */
    public function index(Request $request)
    {
        $kamars = Kamar::with(['penghuniAktif', 'fotos', 'sampul'])->orderBy('nomor_kamar')->get();

        $jumlahTidakSesuai = $kamars->filter(function (Kamar $k) {
            return $k->status !== $k->statusSeharusnya();
        })->count();

        // DITAMBAHKAN REVISI KAMAR 2: Siapkan data kamar untuk JSON denah interaktif dan info config denah
        $layoutDenah = config('denah.layout', []);
        $infoLantaiDenah = config('denah.lantai', []);
        $viewboxDenah = config('denah.viewbox', '0 0 560 670');
        $pilihId = $request->query('pilih');

        $dataKamarDenah = $kamars->map(function (Kamar $k) use ($infoLantaiDenah) {
            $lantai = $k->lantai_denah;
            $infoLantai = $lantai && isset($infoLantaiDenah[$lantai]) ? $infoLantaiDenah[$lantai] : [];
            $fasilitasKamar = is_array($k->fasilitas) && count($k->fasilitas) > 0
                ? $k->fasilitas
                : ($infoLantai['fasilitas_default'] ?? []);

            $urlsFoto = $k->fotos
                ? $k->fotos->map(function (KamarFoto $foto) {
                    return $foto->url;
                })->filter()->values()->all()
                : [];

            if (empty($urlsFoto)) {
                $urlsFoto = [$k->sampul_url];
            }

            return [
                'id' => $k->id,
                'nomor' => $k->nomor_kamar,
                'slot' => $k->denah_slot,
                'lantai' => $lantai,
                'status' => $k->status_tampil,
                'tarif' => (int) $k->tarif,
                'fasilitas' => $fasilitasKamar,
                'ukuran' => $k->ukuran,
                'deskripsi' => $k->deskripsi,
                'unggulan' => (bool) $k->unggulan,
                'foto' => $urlsFoto,
                'penghuni' => $k->penghuniAktif ? $k->penghuniAktif->nama_lengkap : null,
                'booking_sampai' => $k->booking_sampai ? $k->booking_sampai->format('d-m-Y') : null,
                'booking_catatan' => $k->booking_catatan,
                'booking_kedaluwarsa' => (bool) $k->booking_kedaluwarsa,
                'edit_url' => route('pengelola.kamar.edit', $k->id),
            ];
        })->values()->all();

        return view('pengelola.kamar.index', compact(
            'kamars',
            'jumlahTidakSesuai',
            'dataKamarDenah',
            'layoutDenah',
            'infoLantaiDenah',
            'viewboxDenah',
            'pilihId'
        ));
    }

    /**
     * Menampilkan form tambah kamar baru beserta opsi denah, fasilitas, dan aturan booking.
     * Alasan: Menyediakan halaman tambah kamar dengan batas tarif dan slot denah yang masih bebas.
     */
    public function create()
    {
        $tarifMin = (int) config('kos.aturan.tarif_min', 100000);
        $tarifMaks = (int) config('kos.aturan.tarif_maks', 5000000);

        // DITAMBAHKAN REVISI KAMAR 1: Data slot bebas per lantai, fasilitas pilihan, dan aturan booking
        $slotTersediaPerLantai = [
            1 => Kamar::slotTersedia(1),
            2 => Kamar::slotTersedia(2),
        ];
        $fasilitasPilihan = config('denah.fasilitas_pilihan', []);
        $bookingBawaanHari = (int) config('denah.booking.bawaan_hari', 7);
        $bookingMaksHari = (int) config('denah.booking.maks_hari', 60);

        return view('pengelola.kamar.create', compact(
            'tarifMin',
            'tarifMaks',
            'slotTersediaPerLantai',
            'fasilitasPilihan',
            'bookingBawaanHari',
            'bookingMaksHari'
        ));
    }

    /**
     * Menyimpan data kamar baru; status awal selalu 'kosong' dan tarif/denah/booking divalidasi di server.
     * Alasan: Mencegah input tarif tidak wajar, slot denah ganda, fasilitas berlebih, atau booking tidak valid.
     */
    public function store(Request $request)
    {
        $tarifMin = (int) config('kos.aturan.tarif_min', 100000);
        $tarifMaks = (int) config('kos.aturan.tarif_maks', 5000000);
        $bookingMaksHari = (int) config('denah.booking.maks_hari', 60);
        $semuaSlotValid = $this->semuaSlotDenahValid();
        $hariIni = Carbon::today()->toDateString();
        $batasMaksBooking = Carbon::today()->addDays($bookingMaksHari)->toDateString();

        $validated = $request->validate([
            'nomor_kamar' => 'required|string|unique:kamar,nomor_kamar|max:10',
            // DITAMBAHKAN REVISI KAMAR 1: Validasi lantai, slot denah, ukuran, fasilitas, dan booking
            'lantai_denah' => 'nullable|in:1,2',
            'denah_slot' => [
                'nullable',
                'string',
                'max:10',
                Rule::in($semuaSlotValid),
                'unique:kamar,denah_slot',
            ],
            'tarif' => "required|integer|min:{$tarifMin}|max:{$tarifMaks}",
            'deskripsi' => 'nullable|string|max:300',
            'ukuran' => 'nullable|string|max:30',
            'fasilitas_pilihan' => 'nullable|array',
            'fasilitas_pilihan.*' => 'string|max:40',
            'fasilitas_lain' => 'nullable|string|max:500',
            'booking_aktif' => 'nullable|boolean',
            'booking_sampai' => "nullable|date|after_or_equal:{$hariIni}|before_or_equal:{$batasMaksBooking}",
            'booking_catatan' => 'nullable|string|max:150',
            'unggulan' => 'nullable|boolean',
            'fotos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nomor_kamar.required' => 'Nomor kamar wajib diisi.',
            'nomor_kamar.unique' => 'Nomor kamar sudah terdaftar.',
            'lantai_denah.in' => 'Pilihan lantai denah tidak valid.',
            'denah_slot.in' => 'Posisi slot denah yang dipilih tidak tersedia di konfigurasi denah.',
            'denah_slot.unique' => 'Posisi slot denah tersebut sudah dipakai kamar lain.',
            'tarif.required' => 'Tarif sewa wajib diisi.',
            'tarif.integer' => 'Tarif sewa harus berupa bilangan bulat.',
            'tarif.min' => 'Tarif sewa minimal Rp' . number_format($tarifMin, 0, ',', '.') . '.',
            'tarif.max' => 'Tarif sewa maksimal Rp' . number_format($tarifMaks, 0, ',', '.') . '.',
            'deskripsi.max' => 'Deskripsi maksimal 300 karakter.',
            'ukuran.max' => 'Ukuran kamar maksimal 30 karakter.',
            'booking_sampai.date' => 'Tanggal batas booking tidak valid.',
            'booking_sampai.after_or_equal' => 'Tanggal batas booking minimal hari ini.',
            'booking_sampai.before_or_equal' => "Tanggal batas booking maksimal {$bookingMaksHari} hari dari hari ini.",
            'booking_catatan.max' => 'Catatan booking maksimal 150 karakter.',
            'fotos.*.image' => 'File yang diunggah harus berupa gambar.',
            'fotos.*.max' => 'Setiap foto maksimal berukuran 2 MB.',
        ]);

        // DITAMBAHKAN REVISI KAMAR 1: Validasi kecocokan lantai dan slot denah di server
        $lantaiDipilih = $request->input('lantai_denah');
        $slotDipilih = $validated['denah_slot'] ?? null;
        if (!empty($lantaiDipilih) && empty($slotDipilih)) {
            return back()->withInput()->withErrors([
                'denah_slot' => 'Pilih posisi kamar di denah untuk Lantai ' . $lantaiDipilih . ', atau pilih "Belum ditempatkan di denah".',
            ]);
        }
        if (!empty($slotDipilih)) {
            if (empty($lantaiDipilih)) {
                return back()->withInput()->withErrors([
                    'lantai_denah' => 'Pilih lantai denah yang sesuai dengan posisi kamar.',
                ]);
            }
            $slotDiLantai = array_keys(config("denah.layout.{$lantaiDipilih}.rooms", []));
            if (!in_array($slotDipilih, $slotDiLantai, true)) {
                return back()->withInput()->withErrors([
                    'denah_slot' => "Posisi {$slotDipilih} tidak berada di Lantai {$lantaiDipilih}.",
                ]);
            }
        } else {
            $slotDipilih = null;
        }

        // DITAMBAHKAN REVISI KAMAR 1: Gabungkan & validasi batas fasilitas (maks 12 item, maks 40 karakter/item)
        $hasilFasilitas = $this->prosesFasilitasInput(
            $request->input('fasilitas_pilihan', []),
            $request->input('fasilitas_lain')
        );
        if ($hasilFasilitas['error'] !== null) {
            return back()->withInput()->withErrors([
                'fasilitas_lain' => $hasilFasilitas['error'],
            ]);
        }

        // DITAMBAHKAN REVISI KAMAR 1: Validasi aturan status booking
        $bookingAktif = $request->boolean('booking_aktif');
        $bookingSampai = null;
        $bookingCatatan = null;
        if ($bookingAktif) {
            if (empty($validated['booking_sampai'])) {
                return back()->withInput()->withErrors([
                    'booking_sampai' => 'Tanggal batas booking wajib diisi saat status booking diaktifkan.',
                ]);
            }
            $bookingSampai = $validated['booking_sampai'];
            $bookingCatatan = isset($validated['booking_catatan']) && trim($validated['booking_catatan']) !== ''
                ? trim($validated['booking_catatan'])
                : null;
        }

        $isUnggulan = $request->has('unggulan') && $request->input('unggulan') == '1';
        $uploadedFiles = $request->file('fotos', []);

        if (count($uploadedFiles) > 6) {
            return back()->withInput()->with('error', 'Maksimal Anda hanya dapat mengunggah 6 foto dalam satu waktu.');
        }

        if ($isUnggulan && count($uploadedFiles) === 0) {
            return back()->withInput()->with('error', 'Kamar unggulan harus memiliki minimal 1 foto.');
        }

        if ($isUnggulan) {
            $totalUnggulan = Kamar::where('unggulan', true)->count();
            if ($totalUnggulan >= 5) {
                return back()->withInput()->with('error', 'Batas maksimal kamar unggulan adalah 5 kamar. Nonaktifkan salah satu kamar unggulan terlebih dahulu.');
            }
        }

        $kamarBaru = null;

        DB::transaction(function () use (
            $validated,
            $slotDipilih,
            $hasilFasilitas,
            $bookingAktif,
            $bookingSampai,
            $bookingCatatan,
            $isUnggulan,
            $uploadedFiles,
            &$kamarBaru
        ) {
            $kamar = Kamar::create([
                'nomor_kamar' => $validated['nomor_kamar'],
                'denah_slot' => $slotDipilih,
                'tarif' => (int) $validated['tarif'],
                'status' => 'kosong',
                'booking_aktif' => $bookingAktif,
                'booking_sampai' => $bookingSampai,
                'booking_catatan' => $bookingCatatan,
                'deskripsi' => $validated['deskripsi'] ?? null,
                'fasilitas' => $hasilFasilitas['items'],
                'ukuran' => isset($validated['ukuran']) && trim($validated['ukuran']) !== '' ? trim($validated['ukuran']) : null,
                'unggulan' => $isUnggulan,
            ]);

            foreach ($uploadedFiles as $index => $file) {
                $path = $file->store('kamar', 'public');
                $kamar->fotos()->create([
                    'path' => $path,
                    'urutan' => $index,
                    'is_sampul' => ($index === 0),
                ]);
            }

            $kamarBaru = $kamar;
        });

        // DITAMBAHKAN TAHAP 9B: Catat penambahan kamar baru
        if ($kamarBaru) {
            $pelaku = auth()->user()->nama_lengkap ?? 'Pengelola';
            LogAktivitasService::catat(
                'kamar_tambah',
                "{$pelaku} menambah kamar {$kamarBaru->nomor_kamar} dengan tarif Rp" . number_format($kamarBaru->tarif, 0, ',', '.'),
                $kamarBaru,
                null,
                $kamarBaru->toArray()
            );
        }

        // DITAMBAHKAN REVISI KAMAR 2: Arahkan ke halaman denah dengan parameter pilih ID kamar baru
        return redirect()->route('pengelola.kamar', ['pilih' => $kamarBaru->id])
            ->with('sukses', 'Data kamar baru berhasil ditambahkan.');
    }

    /**
     * Menampilkan form ubah kamar beserta galeri foto, batas tarif, denah, fasilitas, dan status booking.
     * Alasan: Pengelola dapat mengubah detail kamar dengan slot bebas dan aturan booking yang aman.
     */
    public function edit(Kamar $kamar)
    {
        $kamar->load(['fotos', 'penghuniAktif']);
        $tarifMin = (int) config('kos.aturan.tarif_min', 100000);
        $tarifMaks = (int) config('kos.aturan.tarif_maks', 5000000);
        $tarifUbahPersen = (float) config('kos.aturan.tarif_ubah_persen', 30);

        // DITAMBAHKAN REVISI KAMAR 1: Data slot bebas (slot kamar ini tetap ikut), fasilitas pilihan, dan aturan booking
        $slotTersediaPerLantai = [
            1 => Kamar::slotTersedia(1, $kamar->id),
            2 => Kamar::slotTersedia(2, $kamar->id),
        ];
        $fasilitasPilihan = config('denah.fasilitas_pilihan', []);
        $bookingBawaanHari = (int) config('denah.booking.bawaan_hari', 7);
        $bookingMaksHari = (int) config('denah.booking.maks_hari', 60);

        return view('pengelola.kamar.edit', compact(
            'kamar',
            'tarifMin',
            'tarifMaks',
            'tarifUbahPersen',
            'slotTersediaPerLantai',
            'fasilitasPilihan',
            'bookingBawaanHari',
            'bookingMaksHari'
        ));
    }

    /**
     * Memperbarui data kamar (tanpa mengubah status manual) serta memvalidasi tarif, denah, fasilitas, dan booking.
     * Alasan: Mencegah salah ketik tarif besar, tabrakan slot denah, dan booking pada kamar yang sudah dihuni.
     */
    public function update(Request $request, Kamar $kamar)
    {
        $tarifMin = (int) config('kos.aturan.tarif_min', 100000);
        $tarifMaks = (int) config('kos.aturan.tarif_maks', 5000000);
        $tarifUbahPersen = (float) config('kos.aturan.tarif_ubah_persen', 30);
        $bookingMaksHari = (int) config('denah.booking.maks_hari', 60);
        $semuaSlotValid = $this->semuaSlotDenahValid();
        $hariIni = Carbon::today()->toDateString();
        $batasMaksBooking = Carbon::today()->addDays($bookingMaksHari)->toDateString();

        $validated = $request->validate([
            'nomor_kamar' => 'required|string|max:10|unique:kamar,nomor_kamar,' . $kamar->id,
            // DITAMBAHKAN REVISI KAMAR 1: Validasi lantai, slot denah, ukuran, fasilitas, dan booking
            'lantai_denah' => 'nullable|in:1,2',
            'denah_slot' => [
                'nullable',
                'string',
                'max:10',
                Rule::in($semuaSlotValid),
                Rule::unique('kamar', 'denah_slot')->ignore($kamar->id),
            ],
            'tarif' => "required|integer|min:{$tarifMin}|max:{$tarifMaks}",
            'deskripsi' => 'nullable|string|max:300',
            'ukuran' => 'nullable|string|max:30',
            'fasilitas_pilihan' => 'nullable|array',
            'fasilitas_pilihan.*' => 'string|max:40',
            'fasilitas_lain' => 'nullable|string|max:500',
            'booking_aktif' => 'nullable|boolean',
            'booking_sampai' => "nullable|date|after_or_equal:{$hariIni}|before_or_equal:{$batasMaksBooking}",
            'booking_catatan' => 'nullable|string|max:150',
            'unggulan' => 'nullable|boolean',
            // PERBAIKAN: sebelumnya 'nullable|accepted'. Aturan 'accepted' selalu dianggap WAJIB oleh Laravel,
            // sehingga simpan tanpa centang selalu ditolak. Pengecekan 'yakin tarif' dilakukan manual di bawah.
            'yakin_tarif_berubah' => 'nullable|boolean',
            'fotos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nomor_kamar.required' => 'Nomor kamar wajib diisi.',
            'lantai_denah.in' => 'Pilihan lantai denah tidak valid.',
            'denah_slot.in' => 'Posisi slot denah yang dipilih tidak tersedia di konfigurasi denah.',
            'denah_slot.unique' => 'Posisi slot denah tersebut sudah dipakai kamar lain.',
            'tarif.required' => 'Tarif sewa wajib diisi.',
            'tarif.integer' => 'Tarif sewa harus berupa bilangan bulat.',
            'tarif.min' => 'Tarif sewa minimal Rp' . number_format($tarifMin, 0, ',', '.') . '.',
            'tarif.max' => 'Tarif sewa maksimal Rp' . number_format($tarifMaks, 0, ',', '.') . '.',
            'deskripsi.max' => 'Deskripsi maksimal 300 karakter.',
            'ukuran.max' => 'Ukuran kamar maksimal 30 karakter.',
            'booking_sampai.date' => 'Tanggal batas booking tidak valid.',
            'booking_sampai.after_or_equal' => 'Tanggal batas booking minimal hari ini.',
            'booking_sampai.before_or_equal' => "Tanggal batas booking maksimal {$bookingMaksHari} hari dari hari ini.",
            'booking_catatan.max' => 'Catatan booking maksimal 150 karakter.',
            'fotos.*.max' => 'Setiap foto maksimal berukuran 2 MB.',
        ]);

        // DITAMBAHKAN REVISI KAMAR 1: Validasi kecocokan lantai dan slot denah di server
        $lantaiDipilih = $request->input('lantai_denah');
        $slotDipilih = $validated['denah_slot'] ?? null;
        if (!empty($lantaiDipilih) && empty($slotDipilih)) {
            return back()->withInput()->withErrors([
                'denah_slot' => 'Pilih posisi kamar di denah untuk Lantai ' . $lantaiDipilih . ', atau pilih "Belum ditempatkan di denah".',
            ]);
        }
        if (!empty($slotDipilih)) {
            if (empty($lantaiDipilih)) {
                return back()->withInput()->withErrors([
                    'lantai_denah' => 'Pilih lantai denah yang sesuai dengan posisi kamar.',
                ]);
            }
            $slotDiLantai = array_keys(config("denah.layout.{$lantaiDipilih}.rooms", []));
            if (!in_array($slotDipilih, $slotDiLantai, true)) {
                return back()->withInput()->withErrors([
                    'denah_slot' => "Posisi {$slotDipilih} tidak berada di Lantai {$lantaiDipilih}.",
                ]);
            }
        } else {
            $slotDipilih = null;
        }

        // DITAMBAHKAN REVISI KAMAR 1: Gabungkan & validasi batas fasilitas (maks 12 item, maks 40 karakter/item)
        $hasilFasilitas = $this->prosesFasilitasInput(
            $request->input('fasilitas_pilihan', []),
            $request->input('fasilitas_lain')
        );
        if ($hasilFasilitas['error'] !== null) {
            return back()->withInput()->withErrors([
                'fasilitas_lain' => $hasilFasilitas['error'],
            ]);
        }

        // DITAMBAHKAN REVISI KAMAR 1: Validasi status booking (ditolak jika kamar sedang dihuni penghuni aktif)
        $sedangTerisi = $kamar->status === 'terisi' || $kamar->penghuniAktif()->exists();
        $bookingAktif = $request->boolean('booking_aktif');
        $bookingSampai = null;
        $bookingCatatan = null;

        if ($bookingAktif) {
            if ($sedangTerisi) {
                return back()->withInput()->withErrors([
                    'booking_aktif' => 'Kamar yang sedang dihuni tidak dapat diatur menjadi booking.',
                ]);
            }
            if (empty($validated['booking_sampai'])) {
                return back()->withInput()->withErrors([
                    'booking_sampai' => 'Tanggal batas booking wajib diisi saat status booking diaktifkan.',
                ]);
            }
            $bookingSampai = $validated['booking_sampai'];
            $bookingCatatan = isset($validated['booking_catatan']) && trim($validated['booking_catatan']) !== ''
                ? trim($validated['booking_catatan'])
                : null;
        }

        $tarifLama = (int) $kamar->tarif;
        $tarifBaru = (int) $validated['tarif'];
        if ($tarifLama > 0 && $tarifBaru !== $tarifLama) {
            $persenPerubahan = (abs($tarifBaru - $tarifLama) / $tarifLama) * 100;
            if ($persenPerubahan > $tarifUbahPersen && !$request->boolean('yakin_tarif_berubah')) {
                $pesanTarif = 'Tarif berubah dari Rp' . number_format($tarifLama, 0, ',', '.')
                    . ' menjadi Rp' . number_format($tarifBaru, 0, ',', '.')
                    . '. Periksa kembali.';

                return back()
                    ->withInput()
                    ->with('perlu_konfirmasi_tarif', $pesanTarif)
                    ->withErrors(['yakin_tarif_berubah' => $pesanTarif]);
            }
        }

        $isUnggulan = $request->has('unggulan') && $request->input('unggulan') == '1';
        $newFiles = $request->file('fotos', []);

        $jumlahFotoAktif = $kamar->fotos()->count();
        $totalSetelahTambah = $jumlahFotoAktif + count($newFiles);

        if ($totalSetelahTambah > 6) {
            return back()->withInput()->with('error', 'Total foto kamar tidak boleh melebihi 6 buah.');
        }

        if ($isUnggulan && $totalSetelahTambah === 0) {
            return back()->withInput()->with('error', 'Kamar unggulan harus memiliki minimal 1 foto.');
        }

        if ($isUnggulan && !$kamar->unggulan) {
            $totalUnggulan = Kamar::where('unggulan', true)->count();
            if ($totalUnggulan >= 5) {
                return back()->withInput()->with('error', 'Batas maksimal kamar unggulan adalah 5 kamar.');
            }
        }

        $dataLama = $kamar->toArray();
        $jumlahFotoDitambah = count($newFiles);

        DB::transaction(function () use (
            $kamar,
            $validated,
            $slotDipilih,
            $hasilFasilitas,
            $bookingAktif,
            $bookingSampai,
            $bookingCatatan,
            $tarifBaru,
            $isUnggulan,
            $newFiles
        ) {
            $kamar->update([
                'nomor_kamar' => $validated['nomor_kamar'],
                'denah_slot' => $slotDipilih,
                'tarif' => $tarifBaru,
                'booking_aktif' => $bookingAktif,
                'booking_sampai' => $bookingSampai,
                'booking_catatan' => $bookingCatatan,
                'deskripsi' => $validated['deskripsi'] ?? null,
                'fasilitas' => $hasilFasilitas['items'],
                'ukuran' => isset($validated['ukuran']) && trim($validated['ukuran']) !== '' ? trim($validated['ukuran']) : null,
                'unggulan' => $isUnggulan,
            ]);

            $lastUrutan = $kamar->fotos()->max('urutan') ?? -1;
            $adaSampul = $kamar->fotos()->where('is_sampul', true)->exists();

            foreach ($newFiles as $index => $file) {
                $path = $file->store('kamar', 'public');
                $isSampulBaru = (!$adaSampul && $index === 0);
                if ($isSampulBaru) {
                    $adaSampul = true;
                }

                $kamar->fotos()->create([
                    'path' => $path,
                    'urutan' => ++$lastUrutan,
                    'is_sampul' => $isSampulBaru,
                ]);
            }
        });

        $kamar->refresh();
        $pelaku = auth()->user()->nama_lengkap ?? 'Pengelola';

        // DITAMBAHKAN TAHAP 9B: Catat penambahan foto kamar jika ada foto baru diunggah
        if ($jumlahFotoDitambah > 0) {
            LogAktivitasService::catat(
                'kamar_foto_tambah',
                "{$pelaku} menambah {$jumlahFotoDitambah} foto untuk kamar {$kamar->nomor_kamar}",
                $kamar,
                ['jumlah_foto' => $jumlahFotoAktif],
                ['jumlah_foto' => $jumlahFotoAktif + $jumlahFotoDitambah]
            );
        }

        // DITAMBAHKAN TAHAP 9B: Catat perubahan data kamar
        LogAktivitasService::catat(
            'kamar_ubah',
            "{$pelaku} mengubah data kamar {$kamar->nomor_kamar}",
            $kamar,
            $dataLama,
            $kamar->toArray()
        );

        // DITAMBAHKAN REVISI KAMAR 2: Arahkan ke halaman denah dengan parameter pilih ID kamar yang diubah
        return redirect()->route('pengelola.kamar', ['pilih' => $kamar->id])
            ->with('sukses', 'Data kamar berhasil diperbarui.');
    }

    /**
     * Menampilkan halaman konfirmasi sinkronisasi status kamar.
     * Alasan: Pengelola dapat memeriksa daftar kamar yang statusnya berbeda dengan penghuni aktif sebelum diperbaiki.
     */
    public function konfirmasiSinkron()
    {
        $kamarBermasalah = Kamar::with('penghuniAktif')
            ->orderBy('nomor_kamar')
            ->get()
            ->filter(function (Kamar $k) {
                return $k->status !== $k->statusSeharusnya();
            })
            ->values();

        return view('pengelola.kamar.sinkron_status', compact('kamarBermasalah'));
    }

    /**
     * Memperbaiki status kamar yang tidak sesuai dengan penghuni aktif.
     * Alasan: Menyamakan status kamar di database dengan kondisi penghuni aktif secara atomik.
     */
    public function prosesSinkron()
    {
        $diperbaiki = 0;
        $detailPerubahan = [];

        DB::transaction(function () use (&$diperbaiki, &$detailPerubahan) {
            $kamars = Kamar::with('penghuniAktif')->lockForUpdate()->get();
            foreach ($kamars as $kamar) {
                $statusLama = $kamar->status;
                if ($kamar->sinkronStatus()) {
                    $diperbaiki++;
                    $detailPerubahan[] = [
                        'kamar' => $kamar->nomor_kamar,
                        'dari' => $statusLama,
                        'menjadi' => $kamar->status,
                    ];
                }
            }
        });

        if ($diperbaiki > 0) {
            $pelaku = auth()->user()->nama_lengkap ?? 'Pengelola';
            // DITAMBAHKAN TAHAP 9B: Catat sinkronisasi status kamar
            LogAktivitasService::catat(
                'kamar_sinkron_status',
                "{$pelaku} menyinkronkan status {$diperbaiki} kamar dengan penghuni aktif",
                null,
                null,
                ['diperbaiki' => $diperbaiki, 'rincian' => $detailPerubahan]
            );
        }

        $pesan = $diperbaiki > 0
            ? "Status {$diperbaiki} kamar berhasil disinkronkan dengan penghuni aktif."
            : 'Tidak ada status kamar yang perlu diperbaiki.';

        return redirect()->route('pengelola.kamar')->with('sukses', $pesan);
    }

    /**
     * Menghapus foto spesifik dari suatu kamar.
     * Alasan: Membersihkan file fisik dan baris foto kamar yang tidak lagi diperlukan.
     */
    public function hapusFoto(Kamar $kamar, KamarFoto $foto)
    {
        if ($foto->kamar_id !== $kamar->id) {
            abort(403, 'Aksi tidak sah.');
        }

        $dataFotoLama = $foto->toArray();

        DB::transaction(function () use ($kamar, $foto) {
            if (Storage::disk('public')->exists($foto->path)) {
                Storage::disk('public')->delete($foto->path);
            }

            $wasSampul = $foto->is_sampul;
            $foto->delete();

            if ($wasSampul) {
                $fotoPengganti = $kamar->fotos()->first();
                if ($fotoPengganti) {
                    $fotoPengganti->update(['is_sampul' => true]);
                }
            }

            if ($kamar->fotos()->count() === 0 && $kamar->unggulan) {
                $kamar->update(['unggulan' => false]);
                session()->flash('sukses', 'Foto dihapus. Kamar tidak lagi unggulan karena tidak punya foto.');
            }
        });

        // DITAMBAHKAN TAHAP 9B: Catat penghapusan foto kamar
        $pelaku = auth()->user()->nama_lengkap ?? 'Pengelola';
        LogAktivitasService::catat(
            'kamar_foto_hapus',
            "{$pelaku} menghapus foto kamar {$kamar->nomor_kamar}",
            $kamar,
            $dataFotoLama,
            null
        );

        return back()->with('sukses', 'Foto kamar berhasil dihapus.');
    }

    /**
     * Menetapkan foto tertentu sebagai sampul utama kamar.
     * Alasan: Menentukan gambar utama kamar yang tampil di daftar maupun halaman publik.
     */
    public function jadikanSampul(Kamar $kamar, KamarFoto $foto)
    {
        if ($foto->kamar_id !== $kamar->id) {
            abort(403, 'Aksi tidak sah.');
        }

        DB::transaction(function () use ($kamar, $foto) {
            $kamar->fotos()->update(['is_sampul' => false]);
            $foto->update(['is_sampul' => true]);
        });

        return back()->with('sukses', 'Foto sampul kamar berhasil diperbarui.');
    }

    /**
     * Menampilkan halaman konfirmasi hapus kamar setelah memeriksa syarat kelayakan hapus.
     * Alasan: Mencegah penghapusan kamar yang sedang terisi atau pernah dihuni.
     */
    public function konfirmasiHapus(Kamar $kamar)
    {
        $alasanTolak = $this->alasanTidakBisaDihapus($kamar);
        if ($alasanTolak !== null) {
            return redirect()->route('pengelola.kamar.edit', $kamar->id)->with('error', $alasanTolak);
        }

        $kamar->loadCount('fotos');
        return view('pengelola.kamar.konfirmasi_hapus', compact('kamar'));
    }

    /**
     * Menghapus data kamar dalam transaksi DB lalu menghapus file fotonya dari disk public.
     * Alasan: Menjaga konsistensi database dan membersihkan file fisik setelah transaksi sukses.
     */
    public function destroy(Kamar $kamar)
    {
        $alasanTolak = $this->alasanTidakBisaDihapus($kamar);
        if ($alasanTolak !== null) {
            return redirect()->route('pengelola.kamar.edit', $kamar->id)->with('error', $alasanTolak);
        }

        $nomorKamar = $kamar->nomor_kamar;
        $sedangUnggulan = (bool) $kamar->unggulan;
        $dataKamarLama = $kamar->toArray();

        $pathFotoList = $kamar->fotos()->pluck('path')->filter()->values()->all();

        DB::transaction(function () use ($kamar) {
            $kamar->delete();
        });

        foreach ($pathFotoList as $pathFoto) {
            if (Storage::disk('public')->exists($pathFoto)) {
                Storage::disk('public')->delete($pathFoto);
            }
        }

        // DITAMBAHKAN TAHAP 9B: Catat penghapusan kamar
        $pelaku = auth()->user()->nama_lengkap ?? 'Pengelola';
        LogAktivitasService::catat(
            'kamar_hapus',
            "{$pelaku} menghapus kamar {$nomorKamar}",
            ['tipe' => Kamar::class, 'id' => $kamar->id],
            $dataKamarLama,
            null
        );

        $pesanSukses = "Kamar {$nomorKamar} berhasil dihapus.";
        if ($sedangUnggulan) {
            $pesanSukses .= ' (Catatan: kamar ini sebelumnya berstatus unggulan.)';
        }

        return redirect()->route('pengelola.kamar')->with('sukses', $pesanSukses);
    }

    /**
     * Memeriksa apakah kamar boleh dihapus berdasarkan status dan riwayat penghuni.
     * Alasan: Aturan bisnis di server bahwa kamar terisi atau pernah/sedang dihuni tidak boleh dihapus.
     */
    private function alasanTidakBisaDihapus(Kamar $kamar): ?string
    {
        $adaPenghuni = $kamar->penghuni()->exists();
        if ($adaPenghuni) {
            return "Kamar {$kamar->nomor_kamar} tidak bisa dihapus karena pernah atau sedang dihuni (riwayat pembayaran harus tetap tersimpan).";
        }

        if ($kamar->status === 'terisi') {
            return "Kamar {$kamar->nomor_kamar} tidak bisa dihapus karena statusnya sedang terisi.";
        }

        return null;
    }

    /**
     * DITAMBAHKAN REVISI KAMAR 1: Mengambil seluruh daftar kode slot yang terdaftar di config/denah.php.
     * Alasan: Digunakan untuk validasi server agar hanya slot yang sah yang dapat disimpan.
     */
    private function semuaSlotDenahValid(): array
    {
        $semuaSlot = [];
        foreach (config('denah.layout', []) as $dataLantai) {
            $semuaSlot = array_merge($semuaSlot, array_keys($dataLantai['rooms'] ?? []));
        }

        return $semuaSlot;
    }

    /**
     * DITAMBAHKAN REVISI KAMAR 1: Menggabungkan checkbox fasilitas dan teks fasilitas tambahan yang dipisah koma.
     * Alasan: Menyimpan daftar fasilitas unik maksimal 12 item dengan panjang tiap item maksimal 40 karakter.
     */
    private function prosesFasilitasInput(array $pilihanCheckbox, ?string $teksTambahan): array
    {
        $gabungan = [];

        foreach ($pilihanCheckbox as $item) {
            $bersih = trim((string) $item);
            if ($bersih !== '') {
                $gabungan[] = $bersih;
            }
        }

        if ($teksTambahan !== null && trim($teksTambahan) !== '') {
            $pecahan = explode(',', $teksTambahan);
            foreach ($pecahan as $bagian) {
                $bersih = trim($bagian);
                if ($bersih !== '') {
                    $gabungan[] = $bersih;
                }
            }
        }

        // Hapus duplikat tanpa membedakan huruf besar/kecil
        $unik = [];
        $sudahAda = [];
        foreach ($gabungan as $item) {
            $kunci = mb_strtolower($item);
            if (!isset($sudahAda[$kunci])) {
                if (mb_strlen($item) > 40) {
                    return [
                        'items' => null,
                        'error' => "Nama fasilitas \"{$item}\" melebihi batas maksimal 40 karakter.",
                    ];
                }
                $sudahAda[$kunci] = true;
                $unik[] = $item;
            }
        }

        if (count($unik) > 12) {
            return [
                'items' => null,
                'error' => 'Total fasilitas kamar maksimal 12 item.',
            ];
        }

        return [
            'items' => empty($unik) ? null : $unik,
            'error' => null,
        ];
    }
}
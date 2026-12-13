<?php
/**
 * NAMA FILE: app/Http/Controllers/Pengelola/InformasiKosController.php
 * FUNGSI: Mengelola manajemen informasi dan aturan kos (CRUD) di panel pengelola.
 * HALAMAN: Panel Pengelola - Modul Informasi & Aturan Kos.
 * CARA MENGUBAH: Ubah validasi input atau view yang dirender pada setiap aksi.
 */

namespace App\Http\Controllers\Pengelola;

    /**
     * Menampilkan daftar informasi kos.
     * Alasan: Memungkinkan pengelola melihat seluruh pengumuman dan aturan kos yang aktif.
     */
use App\Http\Controllers\Controller;
use App\Models\InformasiKos;
use Illuminate\Http\Request;

/**
 * Controller untuk menampilkan dan mengelola informasi serta aturan kos.
 * Alasan: CRUD dipusatkan agar setiap perubahan informasi mengikuti alur validasi yang sama.
 */
    /**
     * Menampilkan form tambah informasi kos baru.
     * Alasan: Menyediakan antarmuka untuk mencatat aturan atau pengumuman baru.
     */
class InformasiKosController extends Controller
{
    /**
     * Mengambil seluruh informasi kos dan mengirimnya ke halaman daftar pengelola.
     * Alasan: Daftar diurutkan berdasarkan kategori agar pengelola mudah menelusuri isi.
     */
    /**
     * Menyimpan informasi kos baru ke database.
     * Alasan: Memastikan data terisi lengkap sebelum disimpan.
     */
    public function index()
    {
        $informasis = InformasiKos::orderBy('kategori')->get();
        return view('pengelola.lainnya.index', compact('informasis'));
    }

    public function create()
    {
        return view('pengelola.lainnya.create');
    }
    /**
     * Menampilkan form ubah informasi kos.
     * Alasan: Memungkinkan pengelola memperbarui informasi atau aturan yang ada.
     */

    /**
     * Memvalidasi input form lalu menyimpan informasi kos baru.
     * Alasan: Kategori, judul, dan deskripsi wajib tersedia agar data publik tetap lengkap.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
    /**
     * Memperbarui data informasi kos di database.
     * Alasan: Menyimpan perubahan data yang dimasukkan pengelola.
     */
            'kategori' => 'required|string|max:50',
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string',
        ]);

        InformasiKos::create($validated);

        return redirect()->route('pengelola.lainnya')->with('sukses', 'Informasi kos berhasil ditambahkan.');
    /**
     * Menghapus data informasi kos.
     * Alasan: Menghilangkan pengumuman atau aturan yang sudah tidak berlaku.
     */
    }

    /**
     * Menampilkan form ubah untuk satu informasi kos yang dipilih.
     * Alasan: Model binding menyediakan data lama langsung ke view editor.
     */
    public function edit(InformasiKos $informasiKos)
    {
        return view('pengelola.lainnya.edit', compact('informasiKos'));
    }

    /**
     * Memvalidasi input lalu memperbarui satu informasi kos.
     * Alasan: Aturan yang sama dengan pembuatan dipakai agar data tetap lengkap.
     */
    public function update(Request $request, InformasiKos $informasiKos)
    {
        $validated = $request->validate([
            'kategori' => 'required|string|max:50',
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string',
        ]);

        $informasiKos->update($validated);

        return redirect()->route('pengelola.lainnya')->with('sukses', 'Informasi kos berhasil diperbarui.');
    }

    /**
     * Menghapus satu informasi kos yang dipilih.
     * Alasan: Penghapusan menghilangkan pengumuman atau aturan yang sudah tidak berlaku.
     */
    public function destroy(InformasiKos $informasiKos)
    {
        $informasiKos->delete();
        return redirect()->route('pengelola.lainnya')->with('sukses', 'Informasi kos berhasil dihapus.');
    }
}
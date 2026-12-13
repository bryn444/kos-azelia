/**
 * NAMA FILE: database/migrations/2026_01_01_000006_create_informasi_kos_table.php
 * FUNGSI: Migrasi tabel 'informasi_kos' untuk menyimpan pengumuman, tarif, dan aturan umum kos.
 * HALAMAN: Beranda Publik, Tanya Asisten, & Panel Pengelola.
 * CARA MENGUBAH: Tambahkan kolom baru pada Blueprint tabel informasi_kos di dalam method up().
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel informasi kos yang dipakai publik dan asisten.
 * Alasan: Kategori, judul, dan deskripsi disimpan terpisah agar mudah dicari dan ditampilkan.
 */
return new class extends Migration
{
    /**
     * Membuat tabel informasi_kos beserta kategori, judul, deskripsi, dan timestamp.
     * Alasan: Struktur ini mendukung pengumuman serta aturan yang dikelola pengelola.
     */
    public function up(): void
    {
        Schema::create('informasi_kos', function (Blueprint $table) {
            $table->id();
            $table->string('kategori'); // e.g., 'harga', 'fasilitas', 'aturan', 'umum'
            $table->string('judul');
            $table->text('deskripsi');
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel informasi_kos saat rollback.
     * Alasan: Rollback mengembalikan database ke keadaan sebelum tabel dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('informasi_kos');
    }
};
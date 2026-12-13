/**
 * NAMA FILE: database/migrations/0001_01_01_000000_create_pengguna_table.php
 * FUNGSI: Migrasi tabel 'pengguna' untuk menyimpan akun pengelola dan pemilik kos.
 * HALAMAN: Halaman Login & Manajemen Pengguna.
 * CARA MENGUBAH: Tambahkan kolom baru pada Blueprint tabel pengguna di dalam method up().
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel akun pengguna pengelola dan pemilik.
 * Alasan: Username, kata sandi, peran, dan nama lengkap menjadi data autentikasi utama.
 */
return new class extends Migration
{
    /**
     * Membuat tabel pengguna dengan username unik dan peran terbatas.
     * Alasan: Role enum mencegah akun dibuat dengan peran yang tidak dikenal aplikasi.
     */
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('password');
            $table->enum('role', ['pengelola', 'pemilik']);
            $table->string('nama_lengkap');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel pengguna saat rollback.
     * Alasan: Rollback mengembalikan skema ke sebelum tabel akun dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};
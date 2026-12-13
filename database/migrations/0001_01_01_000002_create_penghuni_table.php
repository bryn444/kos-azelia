/**
 * NAMA FILE: database/migrations/0001_01_01_000002_create_penghuni_table.php
 * FUNGSI: Migrasi tabel 'penghuni' untuk mencatat identitas, nomor HP, tanggal masuk, dan status penghuni kos.
 * HALAMAN: Panel Pengelola - Modul Penghuni.
 * CARA MENGUBAH: Tambahkan kolom baru pada Blueprint tabel penghuni di dalam method up().
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel penghuni beserta relasi ke kamar.
 * Alasan: Data identitas, tanggal masuk, dan status penghuni disimpan dalam satu tabel.
 */
return new class extends Migration
{
    /**
     * Membuat tabel penghuni dengan foreign key kamar dan status aktif atau keluar.
     * Alasan: Cascade delete menjaga data penghuni tidak tersisa saat kamar dihapus.
     */
    public function up(): void
    {
        Schema::create('penghuni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kamar_id')->constrained('kamar')->onDelete('cascade');
            $table->string('nama_lengkap');
            $table->string('nomor_hp', 20);
            $table->date('tanggal_masuk');
            $table->enum('status', ['aktif', 'keluar'])->default('aktif');
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel penghuni saat rollback.
     * Alasan: Rollback mengembalikan skema ke sebelum tabel penghuni dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('penghuni');
    }
};
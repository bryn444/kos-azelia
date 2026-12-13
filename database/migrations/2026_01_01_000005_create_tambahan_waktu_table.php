/**
 * NAMA FILE: database/migrations/2026_01_01_000005_create_tambahan_waktu_table.php
 * FUNGSI: Migrasi tabel 'tambahan_waktu' untuk mencatat dispensasi perpanjangan jatuh tempo pembayaran.
 * HALAMAN: Panel Pengelola - Modul Pembayaran & Tambahan Waktu.
 * CARA MENGUBAH: Tambahkan kolom baru pada Blueprint tabel tambahan_waktu di dalam method up().
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel tambahan waktu pembayaran penghuni.
 * Alasan: Setiap perpanjangan tenggat perlu disimpan beserta alasan dan status aktif.
 */
return new class extends Migration
{
    /**
     * Membuat tabel tambahan_waktu dengan relasi penghuni dan tanggal tenggat baru.
     * Alasan: Cascade delete menjaga riwayat tambahan waktu ikut terhapus saat penghuni dihapus.
     */
    public function up(): void
    {
        Schema::create('tambahan_waktu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penghuni_id')->constrained('penghuni')->onDelete('cascade');
            $table->date('tanggal_jatuh_tempo_baru');
            $table->text('alasan');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel tambahan_waktu saat rollback.
     * Alasan: Rollback mengembalikan skema ke sebelum tabel dispensasi dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('tambahan_waktu');
    }
};
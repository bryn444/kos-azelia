/**
 * NAMA FILE: database/migrations/0001_01_01_000001_create_kamar_table.php
 * FUNGSI: Migrasi tabel 'kamar' untuk menyimpan data nomor kamar, tarif, dan status okupansi.
 * HALAMAN: Panel Pengelola - Modul Kamar & Beranda.
 * CARA MENGUBAH: Tambahkan kolom baru pada Blueprint tabel kamar di dalam method up().
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel kamar dasar.
 * Alasan: Nomor kamar, tarif, dan status okupansi menjadi fondasi data kos.
 */
return new class extends Migration
{
    /**
     * Membuat tabel kamar dengan nomor unik, tarif, dan status kosong atau terisi.
     * Alasan: Nilai default memastikan kamar baru langsung punya status dan tarif yang aman.
     */
    public function up(): void
    {
        Schema::create('kamar', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kamar', 10)->unique();
            $table->unsignedInteger('tarif')->default(550000);
            $table->enum('status', ['kosong', 'terisi'])->default('kosong');
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel kamar saat rollback.
     * Alasan: Rollback mengembalikan skema ke sebelum tabel kamar dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('kamar');
    }
};
<?php
/**
 * NAMA FILE: 2026_01_01_000010_create_kamar_foto_table.php
 * FUNGSI: Membuat tabel relasi 'kamar_foto' untuk menyimpan banyak foto per kamar.
 * HALAMAN: Pengelola Kelola Kamar.
 * CARA MENGUBAH: Ubah struktur kolom lalu jalankan 'php artisan migrate:fresh' atau rollback.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel foto kamar dan relasi ke kamar.
 * Alasan: Satu kamar dapat memiliki beberapa foto dengan urutan dan satu foto sampul.
 */
return new class extends Migration
{
    /**
     * Membuat tabel kamar_foto dengan foreign key yang menghapus foto saat kamar dihapus.
     * Alasan: Relasi cascade menjaga tidak ada foto yatim setelah kamar dihapus.
     */
    public function up(): void
    {
        Schema::create('kamar_foto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kamar_id')->constrained('kamar')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_sampul')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel kamar_foto saat migration dibatalkan.
     * Alasan: Rollback mengembalikan skema ke sebelum tabel foto kamar dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('kamar_foto');
    }
};
<?php
/**
 * NAMA FILE: 2026_01_01_000009_add_unggulan_deskripsi_to_kamar_table.php
 * FUNGSI: Menambahkan kolom 'unggulan' dan 'deskripsi' ke tabel kamar yang sudah ada.
 * HALAMAN: Pengelola Kelola Kamar (Tambah & Ubah Kamar).
 * CARA MENGUBAH: Jalankan 'php artisan migrate' setelah mengubah file migrasi ini.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menambah penanda unggulan dan deskripsi kamar.
 * Alasan: Kedua kolom mendukung kartu kamar unggulan dan informasi detail publik.
 */
return new class extends Migration
{
    /**
     * Menambah kolom unggulan dan deskripsi pada tabel kamar.
     * Alasan: Nilai unggulan default false agar kamar lama tidak otomatis ditandai.
     */
    public function up(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            $table->boolean('unggulan')->default(false)->after('status');
            $table->text('deskripsi')->nullable()->after('unggulan');
        });
    }

    /**
     * Menghapus kolom unggulan dan deskripsi saat rollback.
     * Alasan: Skema kamar dikembalikan ke struktur sebelum kedua kolom ditambahkan.
     */
    public function down(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            $table->dropColumn(['unggulan', 'deskripsi']);
        });
    }
};
<?php
/**
 * NAMA FILE: 2026_11_26_000001_tambah_pengaturan_notifikasi_ke_pengguna_table.php (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Menambahkan kolom JSON pengaturan_notifikasi pada tabel pengguna.
 * CARA MENGUBAH: Jalankan via `php artisan migrate`.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menambah preferensi notifikasi pada akun pengguna.
 * Alasan: Preferensi disimpan sebagai JSON agar jenis notifikasi dapat bertambah tanpa ubah skema.
 */
return new class extends Migration
{
    /**
     * Menambahkan kolom pengaturan_notifikasi ke tabel pengguna.
     * Alasan: Menyimpan preferensi jenis notifikasi yang diaktifkan masing-masing pemilik.
     */
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->json('pengaturan_notifikasi')->nullable();
        });
    }

    /**
     * Menghapus kolom pengaturan_notifikasi saat rollback.
     * Alasan: Mengembalikan skema tabel pengguna ke kondisi semula.
     */
    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropColumn('pengaturan_notifikasi');
        });
    }
};
<?php
/**
 * NAMA FILE: 2026_11_29_235000_add_denah_fasilitas_booking_to_kamar_table.php (DITAMBAHKAN REVISI KAMAR 1)
 * FUNGSI: Menambahkan kolom denah_slot, fasilitas, ukuran, dan status booking ke tabel 'kamar'.
 * HALAMAN: Database Schema (Tabel kamar).
 * CARA MENGUBAH: Jangan ubah migration yang sudah dijalankan; buat migration baru jika perlu perubahan struktur.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menambah atribut denah, fasilitas, ukuran, dan booking pada kamar.
 * Alasan: Kolom ini mendukung tampilan denah serta pengaturan kamar yang lebih lengkap.
 */
return new class extends Migration
{
    /**
     * Menjalankan penambahan kolom baru pada tabel kamar.
     * Alasan: Menyimpan posisi slot denah, daftar fasilitas, ukuran kamar, dan informasi booking sementara.
     */
    public function up(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            // Slot posisi di denah SVG (contoh: K-1 sampai K-15), unik agar 1 posisi hanya untuk 1 kamar
            $table->string('denah_slot', 10)->nullable()->unique()->after('nomor_kamar');

            // Daftar fasilitas kamar dalam format JSON array
            $table->json('fasilitas')->nullable()->after('deskripsi');

            // Ukuran kamar opsional (contoh: 3 x 4 m)
            $table->string('ukuran', 30)->nullable()->after('fasilitas');

            // Informasi booking sementara sebelum penghuni resmi masuk
            $table->boolean('booking_aktif')->default(false)->after('status');
            $table->date('booking_sampai')->nullable()->after('booking_aktif');
            $table->string('booking_catatan', 150)->nullable()->after('booking_sampai');
        });
    }

    /**
     * Menghapus kolom tambahan apabila migration di-rollback.
     * Alasan: Menjaga agar perubahan skema dapat dibatalkan dengan aman.
     */
    public function down(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            $table->dropUnique(['denah_slot']);
            $table->dropColumn([
                'denah_slot',
                'fasilitas',
                'ukuran',
                'booking_aktif',
                'booking_sampai',
                'booking_catatan',
            ]);
        });
    }
};
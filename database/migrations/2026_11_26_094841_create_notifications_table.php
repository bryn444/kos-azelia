/**
 * NAMA FILE: database/migrations/2026_11_26_094841_create_notifications_table.php
 * FUNGSI: Migrasi tabel bawaan Laravel untuk menyimpan notifikasi database.
 * HALAMAN: Panel Pengelola & Pemilik - Notifikasi.
 * CARA MENGUBAH: Gunakan struktur default tabel notifications Laravel.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel notifications bawaan Laravel.
 * Alasan: Tabel ini menyimpan payload notifikasi database dan waktu dibaca.
 */
return new class extends Migration
{
    /**
     * Membuat tabel notifications beserta id UUID, tipe, penerima, payload, dan waktu baca.
     * Alasan: Struktur bawaan memungkinkan notifikasi disimpan dan ditandai per pengguna.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel notifications saat migration dibatalkan.
     * Alasan: Rollback harus mengembalikan skema ke kondisi sebelum tabel dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

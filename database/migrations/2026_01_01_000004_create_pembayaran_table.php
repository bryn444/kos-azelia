/**
 * NAMA FILE: database/migrations/2026_01_01_000004_create_pembayaran_table.php
 * FUNGSI: Migrasi tabel 'pembayaran' untuk mencatat transaksi sewa bulanan dan riwayat pembatalan.
 * HALAMAN: Panel Pengelola & Pemilik - Modul Pembayaran & Laporan.
 * CARA MENGUBAH: Tambahkan kolom baru pada Blueprint tabel pembayaran di dalam method up().
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk membuat tabel pembayaran bulanan penghuni.
 * Alasan: Tabel menyimpan periode, nominal, tenggat, dan status pembatalan transaksi.
 */
return new class extends Migration
{
    /**
     * Membuat tabel pembayaran dengan relasi penghuni dan data transaksi.
     * Alasan: Cascade delete menjaga pembayaran tidak tersisa bila penghuni dihapus.
     */
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penghuni_id')->constrained('penghuni')->onDelete('cascade');
            $table->date('tanggal_bayar');
            $table->unsignedInteger('jumlah')->default(550000);
            $table->string('periode_bulan', 20); // format: YYYY-MM
            $table->date('tanggal_jatuh_tempo');
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel pembayaran saat rollback.
     * Alasan: Rollback mengembalikan skema ke sebelum tabel transaksi dibuat.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
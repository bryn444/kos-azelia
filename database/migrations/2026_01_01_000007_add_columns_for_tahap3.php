/**
 * NAMA FILE: database/migrations/2026_01_01_000007_add_columns_for_tahap3.php
 * FUNGSI: Menambahkan kolom tambahan seperti tanggal keluar penghuni dan pencatat transaksi ke tabel terkait.
 * HALAMAN: Panel Pengelola - Modul Penghuni, Pembayaran, dan Tambahan Waktu.
 * CARA MENGUBAH: Ubah atau tambahkan kolom migrasi tambahan pada method up() dan down().
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menambah tanggal keluar dan identitas pembuat pada data terkait.
 * Alasan: Kolom ini melengkapi riwayat penghuni, pembayaran, dan tambahan waktu.
 */
return new class extends Migration
{
    /**
     * Menambah tanggal keluar serta foreign key pembuat pada tabel terkait.
     * Alasan: Riwayat perlu mengetahui kapan penghuni keluar dan siapa mencatat tindakan.
     */
    public function up(): void
    {
        Schema::table('penghuni', function (Blueprint $table) {
            $table->date('tanggal_keluar')->nullable()->after('status');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->foreignId('dicatat_oleh')->nullable()->after('alasan_batal')->constrained('pengguna')->onDelete('set null');
        });

        Schema::table('tambahan_waktu', function (Blueprint $table) {
            $table->foreignId('dibuat_oleh')->nullable()->after('is_aktif')->constrained('pengguna')->onDelete('set null');
        });
    }

    /**
     * Menghapus foreign key dan kolom tambahan saat rollback.
     * Alasan: Urutan drop foreign key dilakukan sebelum kolom agar database tetap konsisten.
     */
    public function down(): void
    {
        Schema::table('penghuni', function (Blueprint $table) {
            $table->dropColumn('tanggal_keluar');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropForeign(['dicatat_oleh']);
            $table->dropColumn('dicatat_oleh');
        });

        Schema::table('tambahan_waktu', function (Blueprint $table) {
            $table->dropForeign(['dibuat_oleh']);
            $table->dropColumn('dibuat_oleh');
        });
    }
};
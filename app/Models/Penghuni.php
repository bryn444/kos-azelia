<?php
/**
 * NAMA FILE: app/Models/Penghuni.php
 * FUNGSI: Model Eloquent untuk tabel 'penghuni' (penghuni kos, relasi kamar, pembayaran, tambahan waktu, dan status pembayaran).
 * HALAMAN: Modul Penghuni, Panel Pengelola, dan Laporan.
 * CARA MENGUBAH: Tambahkan kolom baru pada $fillable atau sesuaikan relasi/accessor status pembayaran.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Services\JatuhTempoService;

/**
 * Model untuk data penghuni, kamar yang ditempati, pembayaran, dan tambahan waktu.
 * Alasan: Mengumpulkan hubungan penghuni dengan semua data yang menentukan status sewa dan pembayaran.
 */
class Penghuni extends Model
{
    protected $table = 'penghuni';

    protected $fillable = [
        'kamar_id',
        'nama_lengkap',
    /**
     * Relasi ke model Kamar tempat penghuni tinggal.
     * Alasan: Menghubungkan data penghuni dengan kamar yang disewanya.
     */
        'nomor_hp',
        'tanggal_masuk',
        'status',
        'tanggal_keluar',
    ];

    /**
     * Relasi ke seluruh riwayat pembayaran penghuni.
     * Alasan: Melacak transaksi sewa bulanan penghuni.
     */
    /**
     * Mengambil kamar yang ditempati penghuni.
     * Alasan: Relasi ini dipakai untuk menampilkan nomor kamar dan data tarif terkait.
     */
    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id');
    }
    /**
     * Relasi ke riwayat perpanjangan tenggat waktu pembayaran penghuni.
     * Alasan: Mengetahui catatan dispensasi tenggat waktu tambahan pembayaran.
     */

    /**
     * Mengambil seluruh riwayat pembayaran milik penghuni.
     * Alasan: Riwayat ini dipakai untuk menghitung status pembayaran dan menampilkan laporan.
     */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'penghuni_id');
    /**
     * Accessor untuk mendapatkan status pembayaran terkini (lancar, jatuh tempo, menunggak).
     * Alasan: Memanggil service perhitungan jatuh tempo secara otomatis pada instance penghuni.
     */
    }

    /**
     * Mengambil seluruh catatan tambahan waktu pembayaran penghuni.
     * Alasan: Catatan ini menentukan apakah tenggat pembayaran mendapat perpanjangan.
     */
    public function tambahanWaktu(): HasMany
    {
        return $this->hasMany(TambahanWaktu::class, 'penghuni_id');
    }

    /**
     * Menghitung status pembayaran penghuni secara otomatis dari data pembayaran dan tanggal.
     * Alasan: Setiap pemanggilan status_pembayaran mendapatkan hasil terkini dari service jatuh tempo.
     */
    public function getStatusPembayaranAttribute(): array
    {
        return app(JatuhTempoService::class)->hitungStatusPenghuni($this);
    }
}
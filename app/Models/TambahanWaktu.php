<?php
/**
 * NAMA FILE: app/Models/TambahanWaktu.php
 * FUNGSI: Model Eloquent tabel 'tambahan_waktu' untuk mengelola perpanjangan tenggat jatuh tempo pembayaran penghuni.
 * HALAMAN: Modul Manajemen Pembayaran & Penundaan Tenggat Pengelola.
 * CARA MENGUBAH: Tambahkan kolom baru pada $fillable atau ubah relasi model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk mencatat perpanjangan tenggat pembayaran beserta pengguna yang membuatnya.
 * Alasan: Menyimpan riwayat dispensasi waktu agar dapat diperiksa dan dipakai saat menghitung status.
 */
class TambahanWaktu extends Model
{
    protected $table = 'tambahan_waktu';

    protected $fillable = [
        'penghuni_id',
        'tanggal_jatuh_tempo_baru',
        'alasan',
        'is_aktif',
        'dibuat_oleh',
    ];
    /**
     * Relasi ke model Penghuni yang mendapat tambahan waktu.
     * Alasan: Menghubungkan dispensasi tenggat dengan data penghuni terkait.
     */

    /**
     * Mengambil penghuni yang menerima tambahan waktu.
     * Alasan: Relasi ini menghubungkan dispensasi dengan data penghuni yang bersangkutan.
     */
    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(Penghuni::class, 'penghuni_id');
    /**
     * Relasi ke model Pengguna yang memberikan tambahan waktu.
     * Alasan: Mengetahui pengelola yang menyetujui dispensasi tenggat pembayaran.
     */
    }

    /**
     * Mengambil pengguna yang membuat tambahan waktu.
     * Alasan: Relasi ini mencatat siapa pengelola yang menyetujui perpanjangan tenggat.
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
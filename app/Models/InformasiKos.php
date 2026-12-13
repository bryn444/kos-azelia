<?php
/**
 * NAMA FILE: app/Models/InformasiKos.php
 * FUNGSI: Model Eloquent tabel 'informasi_kos' untuk menyimpan informasi dan aturan publik kos.
 * HALAMAN: Beranda Publik, Tanya Asisten, dan Panel Pengelola.
 * CARA MENGUBAH: Tambahkan kolom baru pada $fillable bila struktur tabel berubah.
 */

namespace App\Models;

use App\Observers\InformasiKosObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

// DITAMBAHKAN TAHAP 11: Mendaftarkan observer agar perubahan informasi_kos tersinkron ke Asisten Kos API
#[ObservedBy([InformasiKosObserver::class])]
/**
 * Model untuk menyimpan informasi kos yang ditampilkan pada halaman publik dan dikelola pengelola.
 * Alasan: Menghubungkan data informasi_kos dengan observer supaya perubahan dapat disinkronkan.
 */
class InformasiKos extends Model
{
    protected $table = 'informasi_kos';

    protected $fillable = [
        'kategori',
        'judul',
        'deskripsi',
    ];
}
<?php
/**
 * NAMA FILE: Pengguna.php (DIPERBARUI TAHAP 9B & TAHAP 10)
 * FUNGSI: Model autentikasi tabel 'pengguna' dengan dukungan status wajib_ganti_password dan pengaturan notifikasi pemilik.
 * HALAMAN: Autentikasi, Panel Pengelola & Panel Pemilik.
 * CARA MENGUBAH: Tambahkan atribut baru ke $fillable atau $casts bila diperlukan.
 */

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'nama_lengkap',
        'username',
        'password',
        'role',
        'peran',
        'wajib_ganti_password', // DITAMBAHKAN TAHAP 9B
        'pengaturan_notifikasi', // DITAMBAHKAN TAHAP 10: Preferensi jenis notifikasi pemilik
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            // DITAMBAHKAN TAHAP 9B: Casting wajib_ganti_password menjadi boolean
            'wajib_ganti_password' => 'boolean',
            // DITAMBAHKAN TAHAP 10: Casting pengaturan_notifikasi menjadi array
            'pengaturan_notifikasi' => 'array',
        ];
    }

    /**
     * Mengecek apakah pengguna memiliki peran pengelola.
     * Alasan: Memudahkan pengecekan hak akses panel pengelola.
     */
    public function isPengelola(): bool
    {
        return ($this->role ?? $this->peran) === 'pengelola';
    }

    /**
     * Mengecek apakah pengguna memiliki peran pemilik.
     * Alasan: Memudahkan pengecekan hak akses panel pemilik.
     */
    public function isPemilik(): bool
    {
        return ($this->role ?? $this->peran) === 'pemilik';
    }

    /**
     * Mengembalikan daftar jenis notifikasi pemilik beserta label, keterangan, dan status kunci.
     * Alasan: Menjadi sumber tunggal definisi jenis notifikasi untuk halaman pengaturan dan validasi server.
     */
    public static function daftarJenisNotifikasi(): array
    {
        return [
            'pembayaran_tercatat' => [
                'label' => 'Pembayaran Tunai Tercatat',
                'keterangan' => 'Memberi tahu setiap kali pengelola mencatat pembayaran sewa dari penghuni.',
                'terkunci' => false,
            ],
            'pembayaran_dibatalkan' => [
                'label' => 'Pembayaran Dibatalkan',
                'keterangan' => 'Memberi tahu setiap kali catatan pembayaran dibatalkan beserta alasannya.',
                'terkunci' => true,
            ],
            'penghuni_masuk_keluar' => [
                'label' => 'Penghuni Masuk & Keluar',
                'keterangan' => 'Memberi tahu saat penghuni baru masuk atau penghuni lama keluar kos.',
                'terkunci' => false,
            ],
            'tambahan_waktu' => [
                'label' => 'Tambahan Waktu Bayar',
                'keterangan' => 'Memberi tahu saat penghuni diberi perpanjangan tenggat pembayaran.',
                'terkunci' => false,
            ],
            'pengingat_rekap' => [
                'label' => 'Pengingat Rekap Bulanan',
                'keterangan' => 'Mengingatkan setiap awal bulan bahwa rekap bulan sebelumnya siap diperiksa.',
                'terkunci' => false,
            ],
            'pengingat_tunggakan' => [
                'label' => 'Pengingat Tunggakan Mingguan',
                'keterangan' => 'Mengingatkan setiap awal minggu jika masih ada penghuni yang menunggak.',
                'terkunci' => false,
            ],
        ];
    }

    /**
     * Mengecek apakah jenis notifikasi tertentu aktif untuk akun pemilik ini.
     * Alasan: Semua jenis bawaannya aktif bila pengaturan_notifikasi masih kosong, dan jenis terkunci selalu aktif.
     */
    public function notifikasiAktif(string $jenis): bool
    {
        $daftar = self::daftarJenisNotifikasi();
        if (!empty($daftar[$jenis]['terkunci'])) {
            return true;
        }

        $pengaturan = $this->pengaturan_notifikasi;
        if (!is_array($pengaturan) || !array_key_exists($jenis, $pengaturan)) {
            return true;
        }

        return (bool) $pengaturan[$jenis];
    }
}
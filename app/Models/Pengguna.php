<?php
/**
 * NAMA FILE: Pengguna.php (DIPERBARUI TAHAP 9B, TAHAP 10 & TAHAP 10B)
 * FUNGSI: Model autentikasi tabel 'pengguna' dengan dukungan status wajib_ganti_password dan pengaturan notifikasi pemilik & pengelola.
 * HALAMAN: Autentikasi, Panel Pengelola & Panel Pemilik.
 * CARA MENGUBAH: Tambahkan atribut baru ke $fillable atau sesuaikan daftar jenis notifikasi pada daftarJenisNotifikasi().
 */

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Model autentikasi pengguna dengan peran, preferensi notifikasi, dan status wajib ganti kata sandi.
 * Alasan: Menjadi sumber data login serta aturan akses dan notifikasi untuk pengelola maupun pemilik.
 */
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
        'pengaturan_notifikasi', // DITAMBAHKAN TAHAP 10: Preferensi jenis notifikasi pemilik & pengelola
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Menentukan tipe data otomatis untuk atribut wajib_ganti_password dan pengaturan_notifikasi.
     * Alasan: Nilai boolean dan array harus langsung siap dipakai tanpa konversi manual.
     */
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
     * Alasan: Memudahkan pengecekan hak akses dan preferensi notifikasi panel pengelola.
     */
    public function isPengelola(): bool
    {
        return ($this->role ?? $this->peran) === 'pengelola';
    }

    /**
     * Mengecek apakah pengguna memiliki peran pemilik.
     * Alasan: Memudahkan pengecekan hak akses dan preferensi notifikasi panel pemilik.
     */
    public function isPemilik(): bool
    {
        return ($this->role ?? $this->peran) === 'pemilik';
    }

    /**
     * Mengembalikan daftar jenis notifikasi sesuai peran pengguna (pengelola atau pemilik).
     * Alasan: Menjadi sumber tunggal definisi jenis notifikasi untuk halaman pengaturan dan validasi server.
     */
    public static function daftarJenisNotifikasi(?string $role = null): array
    {
        // DITAMBAHKAN TAHAP 10B: Daftar jenis notifikasi khusus pengelola (ringkas dan tidak membanjiri)
        if ($role === 'pengelola') {
            return [
                'pengingat_bayar' => [
                    'label' => 'Ringkasan Jatuh Tempo & Tunggakan',
                    'keterangan' => 'Satu ringkasan harian bila ada penghuni jatuh tempo hari ini, besok, atau menunggak.',
                    'terkunci' => false,
                ],
                'penghuni_belum_bayar' => [
                    'label' => 'Penghuni Baru Belum Bayar',
                    'keterangan' => 'Mengingatkan sekali jika penghuni baru sudah masuk beberapa hari dan belum ada pembayaran tercatat.',
                    'terkunci' => false,
                ],
                'booking' => [
                    'label' => 'Pengingat Masa Booking Kamar',
                    'keterangan' => 'Mengingatkan booking kamar yang akan berakhir besok, hari ini, atau sudah lewat.',
                    'terkunci' => false,
                ],
                'unggulan_terisi' => [
                    'label' => 'Kamar Unggulan Terisi',
                    'keterangan' => 'Memberi tahu saat kamar berpenanda unggulan berubah menjadi terisi agar penanda bisa dipindahkan.',
                    'terkunci' => false,
                ],
            ];
        }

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
     * Mengecek apakah jenis notifikasi tertentu aktif untuk akun ini.
     * Alasan: Semua jenis bawaannya aktif bila pengaturan_notifikasi masih kosong, dan jenis terkunci selalu aktif.
     */
    public function notifikasiAktif(string $jenis): bool
    {
        $peranAkun = $this->isPengelola() ? 'pengelola' : ($this->isPemilik() ? 'pemilik' : null);
        $daftar = self::daftarJenisNotifikasi($peranAkun);
        if (!empty($daftar[$jenis]['terkunci'])) {
            return true;
        }

        $pengaturan =$this->pengaturan_notifikasi;
        if (!is_array($pengaturan) || !array_key_exists($jenis,$pengaturan)) {
            return true;
        }

        return (bool) $pengaturan[$jenis];
    }
}
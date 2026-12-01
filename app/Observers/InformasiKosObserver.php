<?php
/**
 * NAMA FILE: app/Observers/InformasiKosObserver.php
 * FUNGSI: Menyinkronkan perubahan data InformasiKos (created, updated, deleted) ke Asisten Kos API secara aman.
 * HALAMAN: Panel Pengelola - Modul Informasi Kos.
 * CARA MENGUBAH: Sesuaikan format key atau isi pengetahuan pada method sinkronEntri().
 */

namespace App\Observers;

use App\Models\InformasiKos;
use App\Services\AsistenKosService;
use Throwable;

class InformasiKosObserver
{
    public function __construct(
        private readonly AsistenKosService $asistenKosService
    ) {}

    /**
     * Menjalankan sinkronisasi saat baris InformasiKos baru dibuat.
     * Alasan: Menambahkan pengetahuan baru ke Asisten Kos API tanpa mengganggu proses simpan pengelola.
     */
    public function created(InformasiKos $informasiKos): void
    {
        $this->sinkronEntri($informasiKos);
    }

    /**
     * Menjalankan sinkronisasi saat baris InformasiKos diperbarui.
     * Alasan: Menjaga jawaban asisten tetap selaras dengan perubahan informasi kos.
     */
    public function updated(InformasiKos $informasiKos): void
    {
        $this->sinkronEntri($informasiKos);
    }

    /**
     * Menghapus entri pengetahuan di API saat baris InformasiKos dihapus.
     * Alasan: Mencegah asisten memberikan informasi lama yang sudah dihapus pengelola.
     */
    public function deleted(InformasiKos $informasiKos): void
    {
        try {
            if (!$this->asistenKosService->aktif() || !$this->asistenKosService->punyaUrl()) {
                return;
            }

            $key = 'info-' . $informasiKos->id;
            $this->asistenKosService->hapusPengetahuan($key);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Mengirim satu entri publik InformasiKos ke endpoint PUT /admin/knowledge/{key}.
     * Alasan: Dibungkus try-catch agar aksi pengelola tidak pernah gagal bila API sedang mati.
     */
    private function sinkronEntri(InformasiKos $informasiKos): void
    {
        try {
            if (!$this->asistenKosService->aktif() || !$this->asistenKosService->punyaUrl()) {
                return;
            }

            $key = 'info-' . $informasiKos->id;
            $kategori = trim((string) $informasiKos->kategori);
            $judul = trim((string) $informasiKos->judul);
            $deskripsi = trim((string) $informasiKos->deskripsi);

            $title = $kategori !== '' ? "[{$kategori}] {$judul}" : $judul;
            $content = $kategori !== ''
                ? "Kategori: {$kategori}\nJudul: {$judul}\n{$deskripsi}"
                : "{$judul}\n{$deskripsi}";

            $this->asistenKosService->simpanPengetahuan($key, $title, $content);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
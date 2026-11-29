<?php
/**
 * NAMA FILE: Kamar.php (DITAMBAHKAN TAHAP 5A, TAHAP 8, TAHAP 9A & REVISI KAMAR 1)
 * FUNGSI: Model Eloquent tabel 'kamar' dengan relasi, status seharusnya, status tampil denah, dan slot tersedia.
 * HALAMAN: Seluruh modul Kamar, Denah & Beranda Pengelola.
 * CARA MENGUBAH: Sesuaikan logika penentuan status pada statusSeharusnya() dan getStatusTampilAttribute().
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kamar extends Model
{
    protected $table = 'kamar';

    protected $fillable = [
        'nomor_kamar',
        // DITAMBAHKAN REVISI KAMAR 1: Kolom denah, fasilitas, ukuran, dan status booking
        'denah_slot',
        'tarif',
        'status',
        'booking_aktif',
        'booking_sampai',
        'booking_catatan',
        'unggulan',
        'deskripsi',
        'fasilitas',
        'ukuran',
    ];

    protected $casts = [
        'unggulan' => 'boolean',
        // DITAMBAHKAN REVISI KAMAR 1: Casting tipe data JSON dan booking
        'fasilitas' => 'array',
        'booking_aktif' => 'boolean',
        'booking_sampai' => 'date',
    ];

    /**
     * Relasi ke penghuni aktif.
     * Alasan: Mengetahui penghuni yang sedang menempati kamar saat ini.
     */
    public function penghuniAktif(): HasOne
    {
        return $this->hasOne(Penghuni::class, 'kamar_id')->where('status', 'aktif');
    }

    /**
     * Relasi ke seluruh penghuni (aktif maupun keluar) yang pernah memakai kamar ini.
     * Alasan: Riwayat penghuni dan pembayaran harus tetap tersimpan.
     */
    public function penghuni(): HasMany
    {
        return $this->hasMany(Penghuni::class, 'kamar_id');
    }

    /**
     * Relasi ke seluruh foto kamar diurutkan dari urutan terkecil.
     * Alasan: Menampilkan galeri foto kamar secara konsisten.
     */
    public function fotos(): HasMany
    {
        return $this->hasMany(KamarFoto::class, 'kamar_id')->orderBy('urutan')->orderBy('id');
    }

    /**
     * Relasi untuk mengambil foto sampul utama.
     * Alasan: Mengambil foto utama kamar bila tersedia.
     */
    public function sampul(): HasOne
    {
        return $this->hasOne(KamarFoto::class, 'kamar_id')->where('is_sampul', true);
    }

    /**
     * Accessor untuk mendapatkan URL sampul atau placeholder.
     * Alasan: Menghindari gambar rusak bila kamar belum memiliki foto.
     */
    public function getSampulUrlAttribute(): string
    {
        // DITAMBAHKAN REVISI KAMAR 1: Gunakan relasi yang sudah di-load bila ada untuk mencegah query N+1
        if ($this->relationLoaded('sampul') && $this->sampul) {
            return $this->sampul->url;
        }
        if ($this->relationLoaded('fotos')) {
            $fotoPertama = $this->fotos->first();
            return $fotoPertama ? $fotoPertama->url : asset('img/kamar-placeholder.svg');
        }

        $fotoSampul = $this->sampul()->first() ?? $this->fotos()->first();
        return $fotoSampul ? $fotoSampul->url : asset('img/kamar-placeholder.svg');
    }

    /**
     * DITAMBAHKAN REVISI KAMAR 1: Menentukan nomor lantai (1 atau 2) berdasarkan denah_slot di config/denah.php.
     * Alasan: Mengetahui kamar berada di lantai berapa tanpa perlu kolom lantai terpisah.
     */
    public function getLantaiDenahAttribute(): ?int
    {
        if (empty($this->denah_slot)) {
            return null;
        }

        $layouts = config('denah.layout', []);
        foreach ($layouts as $lantai => $dataLantai) {
            $rooms = $dataLantai['rooms'] ?? [];
            if (array_key_exists($this->denah_slot, $rooms)) {
                return (int) $lantai;
            }
        }

        return null;
    }

    /**
     * DITAMBAHKAN REVISI KAMAR 1: Menentukan status tampilan kamar ('terisi', 'booking', atau 'kosong').
     * Alasan: Menggabungkan status penghuni aktif dan status booking aktif yang belum melewati batas tanggal.
     */
    public function getStatusTampilAttribute(): string
    {
        $adaPenghuniAktif = $this->relationLoaded('penghuniAktif')
            ? $this->penghuniAktif !== null
            : ($this->status === 'terisi' || $this->penghuniAktif()->exists());

        if ($adaPenghuniAktif || $this->status === 'terisi') {
            return 'terisi';
        }

        if ($this->booking_aktif && $this->booking_sampai !== null) {
            $hariIni = Carbon::today();
            $batasBooking = $this->booking_sampai instanceof Carbon
                ? $this->booking_sampai->copy()->startOfDay()
                : Carbon::parse($this->booking_sampai)->startOfDay();

            if ($batasBooking->greaterThanOrEqualTo($hariIni)) {
                return 'booking';
            }
        }

        return 'kosong';
    }

    /**
     * DITAMBAHKAN REVISI KAMAR 1: Mengecek apakah status booking sudah melewati tanggal sampai yang ditentukan.
     * Alasan: Memberi tanda pada pengelola bahwa booking sudah kedaluwarsa dan perlu ditindaklanjuti.
     */
    public function getBookingKedaluwarsaAttribute(): bool
    {
        if (!$this->booking_aktif || $this->booking_sampai === null) {
            return false;
        }

        $hariIni = Carbon::today();
        $batasBooking = $this->booking_sampai instanceof Carbon
            ? $this->booking_sampai->copy()->startOfDay()
            : Carbon::parse($this->booking_sampai)->startOfDay();

        return $batasBooking->lt($hariIni);
    }

    /**
     * DITAMBAHKAN REVISI KAMAR 1: Mengambil daftar slot denah yang masih bebas pada lantai tertentu.
     * Alasan: Dropdown posisi pada form kamar hanya menampilkan slot kosong (ditambah slot milik kamar itu sendiri).
     */
    public static function slotTersedia(int $lantai, ?int $kecualiKamarId = null): array
    {
        $semuaSlotLantai = array_keys(config("denah.layout.{$lantai}.rooms", []));
        if (empty($semuaSlotLantai)) {
            return [];
        }

        $queryTerpakai = static::query()
            ->whereNotNull('denah_slot')
            ->whereIn('denah_slot', $semuaSlotLantai);

        if ($kecualiKamarId !== null) {
            $queryTerpakai->where('id', '!=', $kecualiKamarId);
        }

        $slotTerpakai = $queryTerpakai->pluck('denah_slot')->all();

        return array_values(array_diff($semuaSlotLantai, $slotTerpakai));
    }

    /**
     * Scope query untuk menyaring kamar yang berstatus unggulan.
     * Alasan: Memudahkan pengambilan daftar kamar unggulan.
     */
    public function scopeUnggulan($query)
    {
        return $query->where('unggulan', true);
    }

    /**
     * DITAMBAHKAN TAHAP 9A: Menentukan status kamar ('terisi' atau 'kosong') berdasarkan penghuni aktif.
     * Alasan: Sumber kebenaran status kamar adalah ada tidaknya penghuni berstatus aktif.
     */
    public function statusSeharusnya(): string
    {
        $adaPenghuniAktif = $this->relationLoaded('penghuniAktif')
            ? $this->penghuniAktif !== null
            : $this->penghuniAktif()->exists();

        return $adaPenghuniAktif ? 'terisi' : 'kosong';
    }

    /**
     * DITAMBAHKAN TAHAP 9A: Menyamakan kolom status kamar dengan statusSeharusnya() bila berbeda.
     * Alasan: Memperbaiki ketidaksinkronan status kamar secara aman.
     */
    public function sinkronStatus(): bool
    {
        $seharusnya = $this->statusSeharusnya();
        if ($this->status !== $seharusnya) {
            return $this->update(['status' => $seharusnya]);
        }

        return false;
    }
}
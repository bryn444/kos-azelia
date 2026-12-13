<?php
/**
 * NAMA FILE: config/kos.php
 * FUNGSI: Menyimpan data kontak, nomor WhatsApp, telepon, jam operasional, aturan bisnis, keamanan, log aktivitas, notifikasi pemilik, dan konfigurasi Asisten Kos API.
 * HALAMAN: Seluruh halaman publik, panel admin, dan perintah artisan asisten.
 * CARA MENGUBAH: Ubah nilai konfigurasi pada array di bawah ini atau isi variabel terkait di file .env.
 */

return [
    'nama' => 'Kos Azelia',
    'whatsapp' => '6287766630267', // Format internasional tanpa tanda +
    'telepon' => '0877-6663-0267',
    'jam_operasional' => '08:00 - 20:00 WIB',
    'tarif_default' => '550.000',

    // DITAMBAHKAN TAHAP 11: Konfigurasi integrasi layanan eksternal Asisten Kos API (FastAPI)
    // Nilai ini mengatur koneksi ke layanan Asisten Kos API dan perilaku pencobaannya.
    'asisten' => [
        'aktif' => filter_var(env('ASISTEN_AKTIF', false), FILTER_VALIDATE_BOOL),
        'url' => rtrim((string) env('ASISTEN_API_URL', ''), '/'),
        'api_key' => (string) env('ASISTEN_API_KEY', ''),
        'timeout' => (int) env('ASISTEN_TIMEOUT', 8),
        'retry_times' => 1,
        'retry_sleep_ms' => 150,
        'cache_health_detik' => 30,
        'top_k' => 3,
        'use_hyde' => false,
    ],

    // DITAMBAHKAN TAHAP 9A: Batas aturan bisnis untuk mencegah salah input pengelola
    // Batas ini membantu mencegah pengelola menyimpan tarif atau tanggal yang tidak wajar.
    'aturan' => [
        'tarif_min' => 100000,               // Tarif kamar minimum (Rp100.000)
        'tarif_maks' => 5000000,             // Tarif kamar maksimum (Rp5.000.000)
        'tarif_ubah_persen' => 30,           // Perubahan tarif > 30% wajib centang konfirmasi ekstra
        'bayar_lama_hari' => 30,             // Tanggal bayar lebih lama dari 30 hari wajib centang konfirmasi
        'tambahan_waktu_maks_hari' => 30,    // Tenggat tambahan waktu maksimal 30 hari setelah jatuh tempo
        'tunggakan_periksa_hari' => 45,      // Menunggak > 45 hari memunculkan peringatan "sudah pindah?"
    ],

    /*
    |--------------------------------------------------------------------------
    | DITAMBAHKAN TAHAP 9B: Masa Sesi, Keamanan Akun & Log Aktivitas
    |--------------------------------------------------------------------------
    | Masa sesi tidak aktif diatur lewat variabel SESSION_LIFETIME di file .env
    | (bawaan: 60 menit). Ubah nilai SESSION_LIFETIME di .env lalu jalankan
    | `php artisan config:clear` jika konfigurasi sudah di-cache.
    */
    // Pengaturan ini membatasi percobaan login dan memastikan kata sandi baru cukup aman.
    'keamanan' => [
        // Maksimal percobaan login gagal per menit untuk kombinasi username + IP
        'login_maks_percobaan' => 5,
        'login_jendela_detik' => 60,

        // Panjang minimal kata sandi baru
        'password_min_panjang' => 8,

        // Daftar kata sandi terlarang (huruf kecil)
        'password_terlarang' => [
            'kos12345',
            '12345678',
            'password',
            'azelia',
            'kosazelia',
            'admin123',
            'pengelola123',
            'pemilik123',
        ],
    ],

    'log_aktivitas' => [
        // Jumlah baris log yang ditampilkan per halaman
        'per_halaman' => 25,
    ],

    /*
    |--------------------------------------------------------------------------
    | DITAMBAHKAN TAHAP 10 & 10B: Notifikasi Pemilik, Pengelola & Pop Up
    |--------------------------------------------------------------------------
    | Mengatur kanal pengiriman notifikasi, jadwal pengingat, batas hari,
    | paginasi, serta pengaturan polling dan durasi pop up (toast).
    */
    // Jadwal dan batas ini menentukan kapan pengingat otomatis dibuat serta ditampilkan.
    'notifikasi' => [
        // Kanal pengiriman notifikasi bawaan (dapat ditambah kanal lain di masa depan, mis. FCM)
        'kanal' => ['database'],

        // Tanggal setiap bulan untuk membuat pengingat rekap bulan sebelumnya (1 = tanggal 1)
        'hari_rekap' => 1,

        // Hari dalam seminggu untuk pengingat tunggakan (1 = Senin, 2 = Selasa, ..., 7 = Minggu)
        'hari_tunggakan' => 1,

        // Jam harian pembuatan pengingat otomatis (format HH:MM, zona waktu Asia/Jakarta)
        'jam_pengingat' => '07:00',

        // Jumlah hari penghuni aktif masuk sebelum diingatkan bila belum ada pembayaran tercatat
        'penghuni_baru_hari' => 3,

        // Acuan hari pengingat booking sebelum berakhir (1 = H-1 / besok)
        'booking_ingatkan_hari' => 1,

        // Jumlah kartu notifikasi yang ditampilkan per halaman
        'jumlah_per_halaman' => 20,

        // Interval pembaruan otomatis angka lencana notifikasi (dalam detik)
        'interval_polling_detik' => 60,

        // Interval polling pop up notifikasi baru (dalam detik)
        'interval_popup_detik' => 30,

        // Lama tampil otomatis toast hasil aksi bertipe sukses (dalam detik)
        'lama_toast_detik' => 8,

        // Lama tampil otomatis pop up notifikasi tersimpan untuk pengelola (dalam detik)
        'lama_popup_detik_pengelola' => 20,

        // Lama tampil otomatis pop up notifikasi tersimpan untuk pemilik (dalam detik)
        'lama_popup_detik_pemilik' => 12,

        // Jumlah maksimal kartu pop up yang tampil bertumpuk bersamaan
        'maks_popup' => 3,
    
    ],
];
# Peta Proyek Sistem Informasi Kos Azelia

Dokumen ini menjelaskan fungsi folder dan file utama tanpa memuat isi `.env` atau data rahasia.

## `app/`

- `app/`: berisi logika aplikasi Laravel, model data, layanan, controller, observer, notifikasi, command, dan provider.
- `app/Console/`: berisi perintah Artisan untuk sinkronisasi, pengingat, pengujian, dan pemetaan denah.
- `app/Console/Commands/KirimPengingatPemilik.php`: menjalankan pengingat pemilik dan pengelola sesuai jadwal atau opsi paksa.
- `app/Console/Commands/PetakanDenahCommand.php`: memetakan nomor kamar berpolakan ke slot denah melalui CLI.
- `app/Console/Commands/SinkronAsistenCommand.php`: menyinkronkan informasi publik ke API Asisten Kos.
- `app/Console/Commands/SinkronStatusKamarCommand.php`: menyamakan status kamar dengan penghuni aktif.
- `app/Console/Commands/TesAsistenCommand.php`: menguji jawaban Asisten Kos dari database, API, atau fallback.
- `app/Exports/`: berisi kelas ekspor laporan.
- `app/Exports/LaporanBulananExport.php`: membentuk isi dan format laporan bulanan Excel.
- `app/Http/`: berisi controller dan middleware request.
- `app/Http/Controllers/`: berisi controller umum untuk autentikasi, laporan, dan log aktivitas.
- `app/Http/Controllers/AuthController.php`: mengelola login, logout, dan penggantian kata sandi.
- `app/Http/Controllers/Controller.php`: kelas dasar abstrak untuk seluruh controller.
- `app/Http/Controllers/LaporanController.php`: menampilkan dan mengunduh laporan bulanan PDF/Excel.
- `app/Http/Controllers/LogAktivitasController.php`: menampilkan log aktivitas hanya baca dengan filter.
- `app/Http/Controllers/Pemilik/`: berisi controller panel pemilik.
- `app/Http/Controllers/Pemilik/BelumBayarController.php`: menampilkan penghuni aktif yang belum lunas.
- `app/Http/Controllers/Pemilik/LainnyaController.php`: menampilkan menu tambahan pemilik.
- `app/Http/Controllers/Pemilik/NotifikasiController.php`: mengelola daftar, pembacaan, polling, dan pengaturan notifikasi.
- `app/Http/Controllers/Pemilik/RekapController.php`: menyiapkan rekap pemasukan dan statistik kos.
- `app/Http/Controllers/Pemilik/RiwayatController.php`: menampilkan riwayat pembayaran dan tambahan waktu.
- `app/Http/Controllers/Pengelola/`: berisi controller panel pengelola.
- `app/Http/Controllers/Pengelola/BerandaController.php`: menyiapkan ringkasan dan item perlu dicek.
- `app/Http/Controllers/Pengelola/InformasiKosController.php`: mengelola informasi kos publik.
- `app/Http/Controllers/Pengelola/KamarController.php`: mengelola kamar, denah, foto, booking, dan sinkronisasi status.
- `app/Http/Controllers/Pengelola/LatarBerandaController.php`: mengelola foto dan posisi latar beranda.
- `app/Http/Controllers/Pengelola/PembayaranController.php`: mencatat, mengonfirmasi, menampilkan, dan membatalkan pembayaran.
- `app/Http/Controllers/Pengelola/PenghuniController.php`: mengelola data penghuni dan proses keluar.
- `app/Http/Controllers/Pengelola/TambahanWaktuController.php`: mengelola pemberian dan riwayat tambahan waktu.
- `app/Http/Controllers/Publik/`: berisi controller halaman calon penghuni.
- `app/Http/Controllers/Publik/PublikController.php`: menyiapkan beranda, detail kamar, kontak, dan Tanya Asisten.
- `app/Http/Middleware/`: berisi pemeriksaan akses dan kebijakan respons.
- `app/Http/Middleware/IsPemilik.php`: membatasi route khusus akun pemilik.
- `app/Http/Middleware/IsPengelola.php`: membatasi route khusus akun pengelola.
- `app/Http/Middleware/NoCache.php`: menambahkan header anti-cache pada respons panel.
- `app/Http/Middleware/WajibGantiPassword.php`: mengarahkan akun yang wajib mengganti kata sandi.
- `app/Models/`: berisi model Eloquent dan relasi database.
- `app/Models/InformasiKos.php`: menyimpan informasi dan aturan kos publik.
- `app/Models/Kamar.php`: menyimpan kamar, relasi penghuni/foto, status, dan slot denah.
- `app/Models/KamarFoto.php`: menyimpan foto kamar beserta urutan dan penanda sampul.
- `app/Models/LatarFoto.php`: menyimpan foto latar dan posisi laptop/HP.
- `app/Models/LogAktivitas.php`: menyimpan jejak aktivitas sistem hanya baca.
- `app/Models/Pembayaran.php`: menyimpan transaksi pembayaran dan pencatatnya.
- `app/Models/Pengguna.php`: menyimpan akun autentikasi, peran, dan preferensi notifikasi.
- `app/Models/Penghuni.php`: menyimpan penghuni, kamar, pembayaran, dan tambahan waktu.
- `app/Models/TambahanWaktu.php`: menyimpan perpanjangan tenggat pembayaran.
- `app/Notifications/`: berisi payload notifikasi database.
- `app/Notifications/KamarUnggulanTerisi.php`: memberi tahu pengelola saat kamar unggulan terisi.
- `app/Notifications/PembayaranDibatalkan.php`: memberi tahu pemilik saat pembayaran dibatalkan.
- `app/Notifications/PembayaranTercatat.php`: memberi tahu pemilik saat pembayaran dicatat.
- `app/Notifications/PenghuniKeluar.php`: memberi tahu pemilik saat penghuni keluar.
- `app/Notifications/PenghuniMasuk.php`: memberi tahu pemilik saat penghuni masuk.
- `app/Notifications/PengingatBooking.php`: mengingatkan pengelola tentang batas booking.
- `app/Notifications/PengingatCatatBayar.php`: menggabungkan pengingat jatuh tempo dan tunggakan harian.
- `app/Notifications/PengingatPenghuniBelumBayar.php`: mengingatkan penghuni baru yang belum membayar.
- `app/Notifications/PengingatRekapBulanan.php`: mengingatkan pemilik mengecek rekap bulanan.
- `app/Notifications/PengingatTunggakanMingguan.php`: mengingatkan pemilik tentang tunggakan mingguan.
- `app/Notifications/TambahanWaktuDiberikan.php`: memberi tahu pemilik saat tenggat diperpanjang.
- `app/Observers/`: berisi observer perubahan model.
- `app/Observers/InformasiKosObserver.php`: menyinkronkan informasi kos ke Asisten API.
- `app/Observers/KamarUnggulanObserver.php`: mengirim notifikasi saat kamar unggulan menjadi terisi.
- `app/Observers/PembayaranObserver.php`: mengirim notifikasi pencatatan atau pembatalan pembayaran.
- `app/Observers/PenghuniObserver.php`: menutup booking dan mengirim notifikasi perubahan penghuni.
- `app/Observers/TambahanWaktuObserver.php`: mengirim notifikasi pemberian tambahan waktu.
- `app/Providers/`: berisi pendaftaran layanan aplikasi.
- `app/Providers/AppServiceProvider.php`: mendaftarkan observer dan composer notifikasi.
- `app/Services/`: berisi logika bisnis yang dipakai controller dan command.
- `app/Services/AsistenKetersediaan.php`: menjawab pertanyaan ketersediaan langsung dari database.
- `app/Services/AsistenKosService.php`: berkomunikasi dengan API Asisten Kos.
- `app/Services/DenahPublikService.php`: menyiapkan data denah aman untuk halaman publik.
- `app/Services/JatuhTempoService.php`: menghitung status pembayaran dan jatuh tempo penghuni.
- `app/Services/LatarBerandaService.php`: mengambil susunan foto latar aktif.
- `app/Services/LogAktivitasService.php`: mencatat aktivitas pengguna ke tabel log.
- `app/Services/PengingatPemilikService.php`: membuat pengingat bulanan dan mingguan pemilik.
- `app/Services/PengingatPengelolaService.php`: membuat pengingat harian pengelola.

## `routes/`

- `routes/`: berisi definisi endpoint web dan jadwal Artisan.
- `routes/web.php`: mendefinisikan route publik, autentikasi, pengelola, dan pemilik.
- `routes/console.php`: mendefinisikan command contoh dan jadwal pengingat harian.

## `config/`

- `config/`: berisi konfigurasi Laravel dan aturan khusus Kos Azelia.
- `config/app.php`: mengatur nama, lingkungan, URL, zona waktu, bahasa, dan maintenance.
- `config/auth.php`: mengatur guard, provider pengguna, dan reset kata sandi.
- `config/cache.php`: mengatur driver cache dan penyimpanan sementara.
- `config/database.php`: mengatur koneksi database dan Redis.
- `config/denah.php`: menyimpan layout denah, slot kamar, fasilitas, dan aturan booking.
- `config/filesystems.php`: mengatur disk lokal, publik, dan S3.
- `config/kos.php`: menyimpan kontak, aturan bisnis, keamanan, notifikasi, dan Asisten API.
- `config/logging.php`: mengatur kanal dan penyimpanan log aplikasi.
- `config/mail.php`: mengatur mailer dan alamat pengirim.
- `config/queue.php`: mengatur antrean pekerjaan dan job gagal.
- `config/services.php`: menyimpan kredensial layanan eksternal.
- `config/session.php`: mengatur driver, masa berlaku, dan keamanan sesi.

## `database/`

- `database/`: berisi struktur database, data awal, factory, dan file SQLite.
- `database/database.sqlite`: basis data SQLite lokal aplikasi.
- `database/factories/`: berisi factory data contoh untuk pengujian.
- `database/factories/UserFactory.php`: membuat pengguna contoh dengan password terenkripsi.
- `database/migrations/`: berisi perubahan struktur tabel database.
- `database/migrations/0001_01_01_000000_create_pengguna_table.php`: membuat tabel akun pengguna.
- `database/migrations/0001_01_01_000001_create_kamar_table.php`: membuat tabel kamar dasar.
- `database/migrations/0001_01_01_000002_create_penghuni_table.php`: membuat tabel penghuni.
- `database/migrations/2026_01_01_000004_create_pembayaran_table.php`: membuat tabel pembayaran.
- `database/migrations/2026_01_01_000005_create_tambahan_waktu_table.php`: membuat tabel tambahan waktu.
- `database/migrations/2026_01_01_000006_create_informasi_kos_table.php`: membuat tabel informasi kos.
- `database/migrations/2026_01_01_000007_add_columns_for_tahap3.php`: menambah tanggal keluar dan pencatat.
- `database/migrations/2026_01_01_000009_add_unggulan_deskripsi_to_kamar_table.php`: menambah unggulan dan deskripsi kamar.
- `database/migrations/2026_01_01_000010_create_kamar_foto_table.php`: membuat tabel foto kamar.
- `database/migrations/2026_11_17_000001_create_latar_foto_table.php`: membuat tabel foto latar.
- `database/migrations/2026_11_25_000001_tambah_catatan_ke_pembayaran_table.php`: menambah catatan pembayaran.
- `database/migrations/2026_11_25_000002_tambah_wajib_ganti_password_ke_pengguna_table.php`: menambah kewajiban ganti password.
- `database/migrations/2026_11_25_000003_buat_tabel_log_aktivitas_table.php`: membuat tabel log aktivitas.
- `database/migrations/2026_11_26_000001_tambah_pengaturan_notifikasi_ke_pengguna_table.php`: menambah preferensi notifikasi.
- `database/migrations/2026_11_26_094841_create_notifications_table.php`: membuat tabel notifikasi Laravel.
- `database/migrations/2026_11_29_235000_add_denah_fasilitas_booking_to_kamar_table.php`: menambah denah, fasilitas, ukuran, dan booking.
- `database/seeders/`: berisi data awal aplikasi.
- `database/seeders/DatabaseSeeder.php`: membuat akun, kamar, penghuni, pembayaran, dan informasi contoh.

## `resources/views/`

- `resources/views/`: berisi template Blade untuk semua halaman.
- `resources/views/auth/`: berisi halaman autentikasi.
- `resources/views/auth/ganti_password.blade.php`: form penggantian kata sandi.
- `resources/views/auth/login.blade.php`: form login pengguna.
- `resources/views/laporan/`: berisi tampilan laporan.
- `resources/views/laporan/index.blade.php`: menampilkan laporan bulanan web.
- `resources/views/laporan/pdf.blade.php`: template laporan PDF.
- `resources/views/layouts/`: berisi kerangka halaman publik dan panel.
- `resources/views/layouts/panel/footer.blade.php`: footer panel.
- `resources/views/layouts/panel/main.blade.php`: kerangka utama panel dan pop-up notifikasi.
- `resources/views/layouts/panel/mobile_nav.blade.php`: navigasi bawah perangkat mobile.
- `resources/views/layouts/panel/navbar.blade.php`: navbar atas panel.
- `resources/views/layouts/panel/sidebar.blade.php`: sidebar desktop panel.
- `resources/views/layouts/publik.blade.php`: kerangka halaman publik.
- `resources/views/panel/`: berisi komponen panel umum.
- `resources/views/panel/log_aktivitas/index.blade.php`: tabel log aktivitas hanya baca.
- `resources/views/pemilik/`: berisi halaman panel pemilik.
- `resources/views/pemilik/belum_bayar.blade.php`: daftar penghuni belum bayar.
- `resources/views/pemilik/lainnya.blade.php`: menu tambahan pemilik.
- `resources/views/pemilik/notifikasi/index.blade.php`: daftar notifikasi pemilik.
- `resources/views/pemilik/notifikasi/pengaturan.blade.php`: pengaturan notifikasi pemilik.
- `resources/views/pemilik/rekap.blade.php`: rekap pemasukan dan grafik.
- `resources/views/pemilik/riwayat_pembayaran.blade.php`: riwayat pembayaran pemilik.
- `resources/views/pemilik/riwayat_tambahan_waktu.blade.php`: riwayat tambahan waktu pemilik.
- `resources/views/pengelola/`: berisi halaman panel pengelola.
- `resources/views/pengelola/beranda.blade.php`: ringkasan dan peringatan pengelola.
- `resources/views/pengelola/kamar/create.blade.php`: form tambah kamar.
- `resources/views/pengelola/kamar/edit.blade.php`: form ubah kamar dan foto.
- `resources/views/pengelola/kamar/index.blade.php`: denah dan daftar kamar.
- `resources/views/pengelola/kamar/konfirmasi_hapus.blade.php`: konfirmasi hapus kamar.
- `resources/views/pengelola/kamar/partials/denah.blade.php`: partial komponen denah.
- `resources/views/pengelola/kamar/sinkron_status.blade.php`: konfirmasi sinkronisasi status kamar.
- `resources/views/pengelola/lainnya/create.blade.php`: form tambah informasi kos.
- `resources/views/pengelola/lainnya/edit.blade.php`: form ubah informasi kos.
- `resources/views/pengelola/lainnya/index.blade.php`: menu lainnya dan daftar informasi kos.
- `resources/views/pengelola/latar/index.blade.php`: editor interaktif latar beranda.
- `resources/views/pengelola/notifikasi/index.blade.php`: daftar notifikasi pengelola.
- `resources/views/pengelola/notifikasi/pengaturan.blade.php`: pengaturan notifikasi pengelola.
- `resources/views/pengelola/pembayaran/index.blade.php`: pilihan penghuni untuk pencatatan pembayaran.
- `resources/views/pengelola/pembayaran/konfirmasi.blade.php`: konfirmasi pembayaran tunai.
- `resources/views/pengelola/pembayaran/riwayat.blade.php`: riwayat pembayaran penghuni.
- `resources/views/pengelola/pembayaran/sukses.blade.php`: hasil pembayaran dan teks WhatsApp.
- `resources/views/pengelola/penghuni/confirm_keluar.blade.php`: konfirmasi penghuni keluar.
- `resources/views/pengelola/penghuni/create.blade.php`: form tambah penghuni.
- `resources/views/pengelola/penghuni/edit.blade.php`: form ubah penghuni.
- `resources/views/pengelola/penghuni/index.blade.php`: daftar penghuni dan status pembayaran.
- `resources/views/pengelola/tambahan_waktu/create.blade.php`: form tambahan waktu.
- `resources/views/pengelola/tambahan_waktu/index.blade.php`: riwayat tambahan waktu pengelola.
- `resources/views/pengelola/tambahan_waktu/konfirmasi.blade.php`: konfirmasi tambahan waktu.
- `resources/views/publik/`: berisi halaman calon penghuni.
- `resources/views/publik/hubungi.blade.php`: informasi kontak pengelola.
- `resources/views/publik/index.blade.php`: beranda publik dan denah kamar.
- `resources/views/publik/kamar_detail.blade.php`: detail kamar publik.
- `resources/views/publik/partials/latar-kanvas.blade.php`: kanvas foto latar publik.
- `resources/views/publik/tanya_asisten.blade.php`: antarmuka Tanya Asisten.
- `resources/views/welcome.blade.php`: halaman bawaan Laravel yang tidak menjadi halaman utama.

## `public/css/`

- `public/css/`: berisi stylesheet yang dimuat langsung oleh browser.
- `public/css/denah-kamar.css`: gaya denah interaktif untuk pengelola dan publik.
- `public/css/latar-editor.css`: gaya editor latar belakang ala Canva.
- `public/css/notifikasi-popup.css`: gaya kartu pop-up dan notifikasi panel.
- `public/css/panel.css`: gaya dasar panel pengelola dan pemilik.
- `public/css/publik.css`: gaya halaman publik dan kanvas latar.

## `public/js/`

- `public/js/`: berisi JavaScript interaktif yang dimuat langsung oleh browser.
- `public/js/denah-kamar.js`: menggambar denah SVG, detail kamar, dan slider foto.
- `public/js/latar-editor.js`: mengelola edit, undo/redo, upload, dan simpan latar.
- `public/js/latar-kanvas.js`: merender draf latar di iframe dan melaporkan tinggi.
- `public/js/notifikasi-popup.js`: menampilkan toast, pop-up, dan polling notifikasi.
- `public/js/notifikasi.js`: memperbarui lencana notifikasi pemilik secara berkala.
- `public/js/publik.js`: mengelola Tanya Asisten AJAX dan slider foto hero.

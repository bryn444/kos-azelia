<?php
/**
 * NAMA FILE: config/denah.php (DITAMBAHKAN REVISI KAMAR 1)
 * FUNGSI: Menyimpan koordinat denah lantai 1 & 2, informasi tiap lantai, aturan booking, dan daftar fasilitas kamar.
 * HALAMAN: Form Tambah/Ubah Kamar, Perintah Petakan Denah, dan Tampilan Denah (Bagian 2).
 * CARA MENGUBAH: Ubah nilai array pada bagian 'lantai', 'booking', atau 'fasilitas_pilihan' sesuai kebutuhan kos.
 */

return [
    // Ukuran viewBox SVG denah (disalin persis dari prototipe HTML tanpa mengubah koordinat)
    // Angka viewBox menentukan area gambar SVG yang terlihat tanpa mengubah ukuran koordinat.
    'viewbox' => '0 0 560 670',

    // Koordinat struktur bangunan dan posisi slot kamar per lantai
    // Format elemen rooms: [x, y, lebar, tinggi, sisi_pintu ('left' atau 'right')]
    'layout' => [
        1 => [
            // Garis dinding luar lantai 1
            'outer' => 'M120 640 V500 H540 V20 H20 V640',

            // Posisi slot kamar lantai 1 (K-1 sampai K-10)
            'rooms' => [
                'K-10' => [20, 20, 200, 72, 'right'],
                'K-9'  => [20, 92, 200, 72, 'right'],
                'K-8'  => [20, 164, 200, 72, 'right'],
                'K-7'  => [20, 236, 200, 72, 'right'],
                'K-6'  => [20, 308, 200, 72, 'right'],
                'K-5'  => [340, 20, 200, 72, 'left'],
                'K-4'  => [340, 92, 200, 72, 'left'],
                'K-3'  => [340, 164, 200, 72, 'left'],
                'K-2'  => [340, 236, 200, 72, 'left'],
                'K-1'  => [340, 308, 200, 72, 'left'],
            ],

            // Area fasilitas bersama di lantai 1
            'areas' => [
                ['x' => 20, 'y' => 380, 'w' => 100, 'h' => 120, 'label' => ['Parkir'], 'big' => true],
                ['x' => 340, 'y' => 380, 'w' => 200, 'h' => 120, 'label' => ['Dapur', 'bersama'], 'big' => true],
            ],

            // Tangga penghubung ke lantai 2
            'stairs' => [
                ['x' => 120, 'y' => 380, 'w' => 40, 'h' => 80, 'dir' => 'v'],
                ['x' => 160, 'y' => 380, 'w' => 60, 'h' => 36, 'dir' => 'h', 'label' => 'Tangga', 'lx' => 190, 'ly' => 442],
            ],

            // Label teks penunjuk arah di lantai 1 (panah gerbang dipisah ke flag arrow => true)
            'labels' => [
                ['x' => 280, 'y' => 200, 'text' => 'Lorong', 'rotate' => true],
                ['x' => 70, 'y' => 575, 'text' => 'Jalan', 't2' => 'masuk'],
                ['x' => 70, 'y' => 656, 'text' => 'Gerbang', 'arrow' => true, 'big' => true],
            ],
        ],

        2 => [
            // Garis dinding luar lantai 2
            'outer' => 'M190 100 H430 V610 H110 V100 H150',

            // Posisi slot kamar lantai 2 (K-11 sampai K-15)
            'rooms' => [
                'K-11' => [230, 150, 200, 70, 'left'],
                'K-12' => [230, 220, 200, 70, 'left'],
                'K-13' => [230, 290, 200, 70, 'left'],
                'K-14' => [230, 360, 200, 70, 'left'],
                'K-15' => [230, 430, 200, 70, 'left'],
            ],

            // Area fasilitas bersama di lantai 2
            'areas' => [
                ['x' => 110, 'y' => 100, 'w' => 120, 'h' => 440, 'label' => ['Ruang', 'tamu'], 'open' => true, 'big' => true],
                ['x' => 110, 'y' => 540, 'w' => 320, 'h' => 70, 'label' => ['Teras'], 'big' => true, 'gap' => [200, 250]],
            ],

            // Tangga dari lantai 1
            'stairs' => [
                ['x' => 150, 'y' => 20, 'w' => 40, 'h' => 80, 'dir' => 'v'],
                ['x' => 190, 'y' => 20, 'w' => 100, 'h' => 36, 'dir' => 'h'],
            ],

            // Label teks penunjuk arah di lantai 2
            'labels' => [
                ['x' => 300, 'y' => 44, 'text' => 'Tangga dari lantai 1', 'anchor' => 'start'],
                ['x' => 330, 'y' => 130, 'text' => 'Selasar'],
            ],
        ],
    ],

    // Informasi umum tiap lantai (dipakai bila kamar belum mengisi fasilitas khusus)
    'lantai' => [
        1 => [
            'nama' => 'Lantai 1',
            'termasuk' => 'Air, listrik, Wi-Fi',
            'dekat' => 'Parkir motor dan dapur bersama',
            'fasilitas_default' => ['Kasur', 'Kamar mandi dalam'],
        ],
        2 => [
            'nama' => 'Lantai 2',
            'termasuk' => 'Air, listrik, Wi-Fi',
            'dekat' => 'Ruang tamu dan teras',
            'fasilitas_default' => ['Kasur', 'Kamar mandi dalam'],
        ],
    ],

    // Aturan lama waktu booking kamar (dalam satuan hari)
    // Nilai hari dipakai untuk menghitung tenggat booking dari tanggal hari ini.
    'booking' => [
        'bawaan_hari' => 7,  // Lama booking default saat saklar booking diaktifkan
        'maks_hari'   => 60, // Batas maksimal lama booking dari hari ini
    ],

    // Daftar pilihan checkbox fasilitas standar pada form kamar
    // Urutan daftar ini menentukan urutan pilihan fasilitas pada form kamar.
    'fasilitas_pilihan' => [
        'Kasur',
        'Lemari',
        'Meja belajar',
        'Kamar mandi dalam',
        'Kipas angin',
        'AC',
        'Jendela',
        'Wi-Fi',
    ],
];
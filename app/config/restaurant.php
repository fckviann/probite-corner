<?php
declare(strict_types=1);

/*
 * Konfigurasi pusat identitas & operasional Probite Corner.
 * Alamat, kontak, dan jam operasional di bawah adalah konfigurasi contoh
 * sementara — perbarui sesuai data final sebelum peluncuran.
 */
return [
    'name' => 'Probite Corner',
    'tagline' => 'Healthy Casual Dining — High-Protein Everyday Meals',
    'concept' => 'Restoran healthy casual dining dengan pilihan makanan tinggi protein, komposisi bahan seimbang, dan harga terjangkau untuk mahasiswa.',
    'logo_path' => 'assets/images/probite-logo.png',

    // Lokasi & Kontak Restoran
    'location_name' => 'Probite Corner Surabaya',
    'address' => 'Jl. Kuta V No. 31, Kota Surabaya',
    'phone' => '+62 811 350 9955',
    'email' => 'probitemeal@gmail.com',
    'instagram' => '@probitecorner',

    // Jam operasional harian (format 24 jam HH:MM, timezone Asia/Jakarta)
    'operating_hours' => [
        1 => ['label' => 'Senin',  'open' => '10:00', 'close' => '00:00'],
        2 => ['label' => 'Selasa', 'open' => '10:00', 'close' => '00:00'],
        3 => ['label' => 'Rabu',   'open' => '10:00', 'close' => '00:00'],
        4 => ['label' => 'Kamis',  'open' => '10:00', 'close' => '00:00'],
        5 => ['label' => 'Jumat',  'open' => '10:00', 'close' => '00:00'],
        6 => ['label' => 'Sabtu',  'open' => '10:00', 'close' => '00:00'],
        7 => ['label' => 'Minggu', 'open' => '10:00', 'close' => '00:00'],
    ],

    // Special closure via konfigurasi, bukan override UI
    'special_closed' => filter_var(env('RESTAURANT_SPECIAL_CLOSED', 'false'), FILTER_VALIDATE_BOOLEAN),
    'special_closed_reason' => (string) env('RESTAURANT_SPECIAL_CLOSED_REASON', ''),

    'nutrition_note' => 'Nilai protein, kalori, dan harga merupakan estimasi perencanaan awal berdasarkan standar resep penyajian.',
];

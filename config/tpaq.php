<?php

return [
    'nama' => "Taman Pendidikan Akhlak dan Al-Qur'an Al-Hijrah",
    'nama_pendek' => 'TPAQ Al-Hijrah',

    'program' => [
        'Pembinaan Akhlak',
        'Pemahaman Fiqh Dasar',
        "Pembinaan Baca Tulis Al-Qur'an",
    ],

    'jadwal' => 'Senin sampai Jumat, mulai pukul 16.50 WITA',
    'jadwal_rinci' => "Belajar sore dimulai pukul 16.50 WITA. Belajar membaca Al-Qur'an dimulai setelah shalat Maghrib.",
    'lokasi' => 'Masjid Al-Hijrah, Baruga, Kendari',

    // SPP dibayar paling lambat tanggal ini setiap bulan.
    'batas_bayar_spp' => 28,
    'jenjang' => 'SD kelas 1 sampai dewasa',

    // Nominal SPP per bulan dalam rupiah.
    'nominal_spp' => (int) env('TPAQ_NOMINAL_SPP', 100000),

    // Ustadz boleh mengoreksi absensi sampai sekian hari ke belakang.
    'batas_koreksi_hari' => 7,

    // Token sekali pakai untuk membuat akun admin pertama di /pasang.
    'setup_token' => env('TPAQ_SETUP_TOKEN'),
];

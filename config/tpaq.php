<?php

return [
    'nama' => "Taman Pendidikan Akhlak dan Al-Qur'an Al-Hijrah",
    'nama_pendek' => 'TPAQ Al-Hijrah',

    'program' => [
        'Pembinaan Akhlak',
        'Pemahaman Fiqh Dasar',
        "Pembinaan Baca Tulis Al-Qur'an",
    ],

    'jadwal' => "Senin sampai Jumat, ba'da Maghrib hingga Isya",
    'jenjang' => 'SD kelas 1 sampai dewasa',

    // Nominal SPP per bulan dalam rupiah.
    'nominal_spp' => (int) env('TPAQ_NOMINAL_SPP', 100000),

    // Ustadz boleh mengoreksi absensi sampai sekian hari ke belakang.
    'batas_koreksi_hari' => 7,

    // Token sekali pakai untuk membuat akun admin pertama di /pasang.
    'setup_token' => env('TPAQ_SETUP_TOKEN'),
];

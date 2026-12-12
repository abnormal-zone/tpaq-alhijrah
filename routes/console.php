<?php

use Illuminate\Support\Facades\Schedule;

// Cron di cPanel: * * * * * php /home/USER/tpaq-app/artisan schedule:run

// Setelah kode baru diunggah lewat GitHub Actions: migrasi dan cache (hanya jika ada penanda).
Schedule::command('tpaq:pasca-deploy')->everyMinute()->withoutOverlapping(10);

// Tagihan SPP dibuat setiap tanggal 1 pukul 00.10 WIB.
// Jika cron sempat mati, admin atau bendahara bisa menekan "Buat tagihan bulan ini" di halaman SPP.
Schedule::command('spp:buat-tagihan')->monthlyOn(1, '00:10')->timezone('Asia/Jakarta');

// Backup database setiap malam pukul 02.00 WIB. GitHub Actions menyalinnya ke luar hosting pukul 03.00 WIB.
Schedule::command('tpaq:backup')->dailyAt('02:00')->timezone('Asia/Jakarta');

# Panduan pemasangan di Rumahweb (cPanel, tanpa SSH)

Susunan di hosting:

```
/home/USER/
  tpaq-app/      kode aplikasi, .env, database backup (tidak bisa dibuka dari web)
  public_html/   isi folder public (CSS, ikon, index.php khusus hosting)
```

Kode dikirim otomatis oleh GitHub Actions lewat FTPS setiap ada push ke branch `main`.
Migrasi database dijalankan cron setelah kode baru tiba.

## 1. Sebelum membeli hosting

1. Buat akun GitHub (gratis) dan repo **privat**, misalnya `tpaq-alhijrah`.
2. Kirim kode dari komputer ke repo itu.
3. Di repo: Settings, Secrets and variables, Actions. Tab Variables: buat `DEPLOY_AKTIF` = `false`.
   Selama masih `false`, GitHub hanya menjalankan tes.

## 2. Setelah hosting dan domain aktif

1. **Cloudflare**: tambahkan domain, ganti nameserver di Rumahweb ke nameserver Cloudflare.
   Arahkan record A ke IP hosting (proxy oranye aktif).
   SSL/TLS: mode **Full**. Edge Certificates: nyalakan **Always Use HTTPS**.
2. **cPanel, PHP**: Select PHP Version, pilih 8.3 atau lebih baru.
   Nyalakan ekstensi: pdo_mysql, mbstring, gd, exif, fileinfo, openssl, zip.
3. **cPanel, MySQL Databases**: buat database dan user, beri user semua hak ke database itu.
4. **cPanel, FTP Accounts**: pakai akun FTP utama (folder awal = /home/USER).
   Catat server, username, password.
5. **GitHub, Secrets**: isi `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`,
   dan `BACKUP_PASSPHRASE` (kalimat panjang, simpan juga di tempat aman: tanpa ini backup tidak bisa dibuka).
6. **GitHub, Variables**: ubah `DEPLOY_AKTIF` menjadi `true`. Buka tab Actions, jalankan "Tes dan pasang".
7. **cPanel, File Manager**: di `tpaq-app`, buat file `.env` dari `deploy/env.production.example`.
   - `APP_KEY`: buat di komputer dengan `php artisan key:generate --show`, tempel hasilnya.
   - Isi data database dan domain.
   - `TPAQ_SETUP_TOKEN`: teks acak panjang.
   - Hapus file `index.html` bawaan hosting di `public_html` jika ada.
8. **cPanel, Cron Jobs**: tambahkan, setiap menit:

   ```
   /usr/local/bin/php /home/USER/tpaq-app/artisan schedule:run >> /dev/null 2>&1
   ```

   Ganti USER dengan username cPanel. Cek lokasi PHP di halaman Cron atau tanya CS Rumahweb.
   Jika hosting membatasi cron per 5 menit, pakai `*/5 * * * *`.
9. Tunggu 1 sampai 2 menit (cron menjalankan migrasi), lalu buka `https://domain/pasang`
   dan buat akun admin pertama dengan token tadi. Setelah itu kosongkan `TPAQ_SETUP_TOKEN` di `.env`.
10. Login, buat akun ustadz dan bendahara, kelompok, lalu data santri.

## Pembaruan berikutnya

Push ke `main`. GitHub menjalankan tes. Jika lulus, kode dikirim, lalu cron menjalankan migrasi dan cache.
Riwayat setiap pengiriman ada di tab Actions.

## Backup

- Hosting membuat backup database setiap malam pukul 02.00 WITA di `tpaq-app/storage/app/backup` (30 terakhir).
- GitHub menyalin backup terbaru pukul 03.00 WITA, terenkripsi, disimpan 30 hari di tab Actions (Artifacts).
- Memulihkan: unduh artefak, `gpg --decrypt FILE.sql.gz.gpg > backup.sql.gz`, ekstrak, lalu impor lewat phpMyAdmin.

## Jika ada masalah

- Halaman error 500: lihat `tpaq-app/storage/logs/laravel-TANGGAL.log` di File Manager.
- Migrasi tidak jalan: pastikan cron aktif. Jalankan ulang dengan membuat file kosong
  `tpaq-app/storage/app/deploy-pending`.
- Tagihan bulan ini belum muncul: menu SPP, tombol "Buat tagihan bulan ini".

# Aplikasi TPAQ Al-Hijrah (fase 1)

Situs dan aplikasi pengurus untuk Taman Pendidikan Akhlak dan Al-Qur'an Al-Hijrah.
Laravel 12, MySQL/MariaDB di hosting, SQLite di komputer lokal. Tanpa build JavaScript.

## Isi fase 1

- Situs publik: Beranda (program dan jadwal), Tentang, Pengumuman, Pendaftaran, Kontak dan FAQ.
- Pengumuman publik dan internal, dengan draf dan jadwal terbit.
- Santri dan kelompok, dengan riwayat keanggotaan (tanggal mulai dan selesai).
- Absensi per sesi. Semua santri otomatis Hadir. Ustadz hanya kelompoknya sendiri, koreksi 7 hari terakhir.
- SPP Rp100.000 per bulan: tagihan otomatis tanggal 1, bayar satu atau beberapa bulan, tanpa cicilan dan potongan,
  daftar tunggakan, batal dengan alasan, log audit, foto bukti opsional yang dikompres.
- Bulan libur penuh tidak ditagih. Santri Cuti tidak ditagih.
- Portal wali santri di `/wali`, bisa dipasang sebagai aplikasi di HP Android (PWA) dan iPhone (Tambah ke Layar Utama).
  Masuk dengan no. HP dan password. Satu akun untuk kakak beradik. Hanya baca: absensi, perkembangan,
  SPP per bulan (lunas/belum), pengumuman publik dan khusus wali. Admin membuat akun di Santri > Akun wali.
- Peran diperiksa di server: Admin, Ustadz, Bendahara. Satu akun boleh punya lebih dari satu peran.

## Menjalankan di komputer lokal (Windows)

1. Pasang [Laravel Herd](https://herd.laravel.com/) (berisi PHP dan Composer).
2. Di folder ini, jalankan:

```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder
php artisan serve
```

3. Buka http://127.0.0.1:8000. Akun uji lokal ada di `database/seeders/DemoSeeder.php`. Jangan dipakai di hosting.

Tes otomatis: `php artisan test`

## Perintah penting

- `php artisan spp:buat-tagihan` membuat tagihan bulan ini. Aman diulang.
- `php artisan spp:buat-tagihan 2027-01` untuk bulan tertentu.
- `php artisan schedule:run` dijalankan cron setiap menit di hosting.
- `php artisan tpaq:buat-admin` membuat akun admin dari terminal.
- `php artisan tpaq:backup` membuat backup database ke `storage/app/backup`.
- `php artisan tpaq:pasca-deploy --paksa` menjalankan migrasi dan cache.

## Pemasangan di hosting

Langkah lengkap ada di [docs/PEMASANGAN.md](docs/PEMASANGAN.md). Ringkasnya: GitHub Actions menjalankan tes lalu
mengirim kode lewat FTPS, cron menjalankan migrasi dan backup, dan akun admin pertama dibuat di `/pasang`.
Tidak ada akun bawaan.

## Keputusan bawaan yang bisa diubah

- Santri yang masuk setelah tanggal 1 mulai ditagih bulan berikutnya. Bendahara bisa menambah tagihan manual.
- Export Excel berupa file CSV dengan pemisah titik koma, langsung terbuka di Excel.
- Impor santri dari Excel (.xlsx) atau CSV di Admin > Santri > Impor Excel: unduh template, unggah, cek pratinjau, lalu simpan. Duplikat (nama dan tanggal lahir sama) dilewati.
- Bulan yang hanya libur sebagian tetap ditagih penuh.

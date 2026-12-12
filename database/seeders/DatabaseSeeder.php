<?php

namespace Database\Seeders;

use App\Models\Halaman;
use Illuminate\Database\Seeder;

/**
 * Isi awal halaman situs, diambil dari Formulir Pendaftaran Santri.
 * Aman dijalankan di hosting: tidak membuat akun apa pun dan tidak menimpa isi yang sudah diubah admin.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::isiAwal() as $slug => [$judul, $teks]) {
            Halaman::firstOrCreate(['slug' => $slug], ['judul' => $judul, 'isi' => $teks]);
        }
    }

    /** @return array<string, array{0:string, 1:string}> */
    public static function isiAwal(): array
    {
        return [
            'beranda' => ['Beranda', "Taman Pendidikan Akhlak dan Al-Qur'an Al-Hijrah di Masjid Al-Hijrah, Baruga, Kendari, membina anak dan remaja agar berakhlak mulia, paham dasar fiqh, dan lancar membaca serta menulis Al-Qur'an."],
            'tentang' => ['Tentang dan Pengajar', "## Tentang kami\n\nTaman Pendidikan Akhlak dan Al-Qur'an Al-Hijrah adalah tempat belajar agama di Masjid Al-Hijrah, Baruga, Kendari, untuk SD kelas 1 sampai dewasa.\n\n## Pengajar\n\nDaftar ustadz dan ustadzah akan dilengkapi oleh admin."],
            'pendaftaran' => ['Pendaftaran', <<<'MD'
## Syarat pendaftaran

1. Mengisi [formulir pendaftaran online](/daftar) selengkap-lengkapnya dan dapat dipertanggungjawabkan kebenarannya.
2. Melampirkan fotokopi akte kelahiran dan kartu keluarga.
3. Foto murid ukuran 2x3 (bisa diunggah di formulir).
4. Orang tua/wali menyetujui surat persetujuan di akhir formulir.

## Data yang diisi di formulir

- **Murid:** nama lengkap, tempat dan tanggal lahir, jenis kelamin, anak ke berapa, alamat.
- **Ayah dan ibu:** nama, tempat dan tanggal lahir, pekerjaan, alamat sekarang.
- **Kontak:** nomor telepon/WhatsApp orang tua atau wali.

## Waktu belajar

Senin sampai Jumat. Belajar sore dimulai pukul 16.50 WITA, dan belajar membaca Al-Qur'an dimulai setelah shalat Maghrib.

## Biaya

SPP Rp100.000 per bulan, dibayar paling lambat tanggal 28 setiap bulan.

## Cara mendaftar

1. Isi [formulir pendaftaran online](/daftar) dari HP.
2. Pengurus memeriksa dan menghubungi Anda lewat WhatsApp.
3. Serahkan fotokopi akte kelahiran dan kartu keluarga ke pengurus di Masjid Al-Hijrah, Baruga, Kendari.

Sebelum mendaftar, mohon baca [Tata Tertib Santri](/tata-tertib).
MD],
            'kontak' => ['Kontak', "**Alamat:** Masjid Al-Hijrah, Baruga, Kendari.\n\nNomor WhatsApp pengurus akan dilengkapi oleh admin."],
            'faq' => ['Pertanyaan Umum (FAQ)', <<<'MD'
**Untuk usia berapa?**

SD kelas 1 sampai dewasa.

**Kapan kegiatannya?**

Senin sampai Jumat. Belajar sore dimulai pukul 16.50 WITA, dan belajar membaca Al-Qur'an setelah shalat Maghrib.

**Berapa SPP-nya?**

Rp100.000 per bulan, dibayar paling lambat tanggal 28. Bulan libur penuh tidak ditagih.

**Apa yang perlu dibawa saat mendaftar?**

Daftar lewat formulir online di situs ini, lalu serahkan fotokopi akte kelahiran, fotokopi kartu keluarga, dan foto 2x3.

**Bagaimana jika santri tidak bisa hadir?**

Orang tua memberi tahu pengurus TPAQ.
MD],
            'tata-tertib' => ['Tata Tertib Santri', <<<'MD'
## Ketentuan umum

1. Semua santri wajib menaati peraturan TPAQ.
2. Semua santri wajib menjunjung tinggi dan menjaga nama baik TPAQ.
3. Semua santri wajib menghormati guru, orang tua, pembimbing, dan sesama santri.

## Hal masuk

1. Santri hadir di TPAQ paling lambat 5 menit sebelum pelajaran dimulai.
2. Belajar sore dimulai pukul 16.50 WITA, dan belajar membaca Al-Qur'an dimulai setelah shalat Maghrib.
3. Santri yang tidak masuk harus memberi tahu pengurus TPAQ.
4. Santri tidak boleh meninggalkan TPAQ selama jam pelajaran berlangsung.
5. Santri yang sudah diperingatkan tetapi masih melanggar tata tertib akan diberi sanksi.
6. Kegiatan belajar mengajar dilaksanakan Senin sampai Jumat.

## Hak santri

1. Mengikuti pelajaran dengan baik.
2. Mendapat perlakuan yang sama.
3. Menggunakan fasilitas sesuai ketentuan.

## Kewajiban santri

1. Taat kepada guru dan pengurus TPAQ.
2. Bersikap sopan santun dan menghargai guru serta pengurus TPAQ.
3. Ikut bertanggung jawab atas kebersihan, keamanan, ketertiban, dan pemeliharaan perabot TPAQ.
4. Memakai pakaian muslim/muslimah.
5. Menjaga ketenangan dan tidak membuat kegaduhan di lingkungan belajar.
6. Membawa perlengkapan belajar dan perlengkapan shalat.
7. Berada di lingkungan belajar selama pelajaran berlangsung.
8. Membantu kelancaran proses belajar mengajar.
9. Membayar SPP paling lambat tanggal 28 setiap bulan.
10. Melengkapi keperluan belajar seperti buku dan alat tulis.
11. Ikut membantu agar tata tertib berjalan dengan baik.
12. Membiasakan diri berinfak sukarela.

## Larangan

1. Meninggalkan TPAQ selama jam pelajaran tanpa keterangan.
2. Makan dan minum di ruang kelas.
3. Mengganggu jalannya pelajaran.
4. Bermain-main yang mengganggu teman.
5. Merusak sarana TPAQ.
6. Berbicara kotor.
7. Berbicara setelah shalat.
8. Bermain-main ketika shalat.
9. Berdiri dan berpindah ke belakang sebelum selesai berdoa.
10. Makan dan minum sambil berdiri.
11. Meletakkan Al-Qur'an atau Iqro' di lantai.
12. Tidak mematuhi arahan ustadz dan ustadzah.
13. Membuang sampah makanan dan minuman sembarangan.
14. Membawa senjata tajam, korek api, dan benda lain yang dapat melukai atau membahayakan.

**Santri yang melakukan perundungan (bullying) akan langsung dikeluarkan.**

## Tata penampilan

- **Putri:** memakai jilbab (bukan mukena), rambut tidak terlihat dan tidak dicat, tidak memakai celana ketat atau legging, memakai kaos kaki, dan memakai rok atau gamis.
- **Putra:** bercelana panjang, rambut dipotong rapi dan tidak dicat, tidak memakai aksesori (gelang, kalung, subang, anting, rantai, dan sejenisnya).
- Tidak memakai perhiasan yang mencolok atau membawa barang berharga.
MD],
        ];
    }
}

<?php

namespace Database\Seeders;

use App\Models\Halaman;
use Illuminate\Database\Seeder;

/**
 * Isi awal halaman situs. Aman dijalankan di hosting: tidak membuat akun apa pun.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $isi = [
            'beranda' => ['Beranda', "Taman Pendidikan Akhlak dan Al-Qur'an Al-Hijrah membina anak dan remaja agar berakhlak mulia, paham dasar fiqh, dan lancar membaca serta menulis Al-Qur'an."],
            'tentang' => ['Tentang dan Pengajar', "## Tentang kami\n\nTaman Pendidikan Akhlak dan Al-Qur'an Al-Hijrah adalah tempat belajar agama untuk SD kelas 1 sampai dewasa.\n\n## Pengajar\n\nDaftar ustadz dan ustadzah akan dilengkapi oleh admin."],
            'pendaftaran' => ['Pendaftaran', "## Syarat\n\n- Mengisi data santri dan wali\n- Bersedia mengikuti kegiatan Senin sampai Jumat ba'da Maghrib\n\n## Biaya\n\nSPP Rp100.000 per bulan.\n\n## Cara mendaftar\n\nDatang langsung atau hubungi kami lewat halaman Kontak."],
            'kontak' => ['Kontak', "Alamat dan nomor WhatsApp akan dilengkapi oleh admin."],
            'faq' => ['Pertanyaan Umum (FAQ)', "**Untuk usia berapa?**\n\nSD kelas 1 sampai dewasa.\n\n**Kapan kegiatannya?**\n\nSenin sampai Jumat, ba'da Maghrib hingga Isya.\n\n**Berapa SPP-nya?**\n\nRp100.000 per bulan. Bulan libur penuh tidak ditagih."],
        ];

        foreach ($isi as $slug => [$judul, $teks]) {
            Halaman::firstOrCreate(['slug' => $slug], ['judul' => $judul, 'isi' => $teks]);
        }
    }
}

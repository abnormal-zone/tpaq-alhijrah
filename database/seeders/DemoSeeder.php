<?php

namespace Database\Seeders;

use App\Models\Kelompok;
use App\Models\Keanggotaan;
use App\Models\Pengumuman;
use App\Models\Santri;
use App\Models\User;
use App\Services\TagihanService;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk uji di komputer lokal saja.
 * Jalankan: php artisan db:seed --class=DemoSeeder
 *
 * Akun uji (password semua: uji-lokal-123):
 *   admin, ustadz1 sampai ustadz6, bendahara (ustadzah, juga pengampu kelompok 7)
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoSeeder tidak boleh dijalankan di production.');

            return;
        }

        $this->call(DatabaseSeeder::class);
        $pw = 'uji-lokal-123';

        User::firstOrCreate(['username' => 'admin'], ['nama' => 'Admin TPAQ', 'password' => $pw, 'is_admin' => true]);
        $bendahara = User::firstOrCreate(['username' => 'bendahara'], ['nama' => 'Ustadzah Fatimah', 'password' => $pw, 'is_ustadz' => true, 'is_bendahara' => true]);

        $namaUstadz = ['Ustadz Ahmad', 'Ustadz Yusuf', 'Ustadz Hasan', 'Ustadzah Aisyah', 'Ustadz Umar', 'Ustadzah Khadijah'];
        $pengampu = [];
        foreach ($namaUstadz as $i => $n) {
            $pengampu[] = User::firstOrCreate(['username' => 'ustadz'.($i + 1)], ['nama' => $n, 'password' => $pw, 'is_ustadz' => true]);
        }
        $pengampu[] = $bendahara;

        $kelompokData = [
            ['Kelompok A (SD 1-2)', "Pembinaan Baca Tulis Al-Qur'an"],
            ['Kelompok B (SD 3-4)', "Pembinaan Baca Tulis Al-Qur'an"],
            ['Kelompok C (SD 5-6)', 'Pembinaan Akhlak'],
            ['Kelompok D (SMP putra)', 'Pemahaman Fiqh Dasar'],
            ['Kelompok E (SMP putri)', 'Pemahaman Fiqh Dasar'],
            ['Kelompok F (SMA)', 'Pembinaan Akhlak'],
            ['Kelompok G (Dewasa)', 'Pemahaman Fiqh Dasar'],
        ];

        $depan = ['Ahmad', 'Muhammad', 'Fatimah', 'Aisyah', 'Zahra', 'Rizki', 'Nabila', 'Hafiz', 'Salma', 'Ilham', 'Nur', 'Fikri', 'Alya', 'Dimas', 'Putri'];
        $belakang = ['Ramadhan', 'Saputra', 'Lestari', 'Hidayat', 'Azzahra', 'Maulana', 'Pratama', 'Rahmawati', 'Kurniawan', 'Wulandari'];
        $mulai = now()->subMonths(3)->startOfMonth()->toDateString();

        foreach ($kelompokData as $i => [$nama, $program]) {
            $k = Kelompok::firstOrCreate(['nama' => $nama], ['program' => $program, 'ustadz_id' => $pengampu[$i]->id]);
            if ($k->keanggotaan()->exists()) {
                continue;
            }
            for ($j = 0; $j < 12; $j++) {
                $s = Santri::create([
                    'nama' => $depan[($i * 3 + $j) % count($depan)].' '.$belakang[($i + $j * 7) % count($belakang)],
                    'jenis_kelamin' => $j % 2 ? 'P' : 'L',
                    'nama_wali' => 'Bapak/Ibu '.$belakang[$j % count($belakang)],
                    'wa_wali' => '0812'.str_pad((string) ($i * 100 + $j), 8, '0', STR_PAD_LEFT),
                    'tanggal_masuk' => $mulai,
                    'status' => $j === 11 ? 'cuti' : 'aktif',
                ]);
                Keanggotaan::create(['santri_id' => $s->id, 'kelompok_id' => $k->id, 'mulai' => $mulai]);
            }
        }

        $service = app(TagihanService::class);
        foreach ([2, 1, 0] as $mundur) {
            $service->buatUntukBulan(now()->subMonths($mundur)->format('Y-m'));
        }

        Pengumuman::firstOrCreate(['judul' => 'Kegiatan dimulai kembali'], [
            'isi' => "Kegiatan belajar berjalan seperti biasa, Senin sampai Jumat ba'da Maghrib.",
            'sasaran' => 'publik', 'status' => 'terbit', 'terbit_pada' => now()->subDay(),
        ]);
        Pengumuman::firstOrCreate(['judul' => 'Rapat pengajar Sabtu ini'], [
            'isi' => 'Rapat evaluasi bulanan setelah Isya. Mohon hadir.',
            'sasaran' => 'internal', 'status' => 'terbit', 'terbit_pada' => now()->subHours(3),
        ]);
    }
}

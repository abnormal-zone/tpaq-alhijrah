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
 * Portal wali (/wali/masuk): no. HP 081200000000, password uji-lokal-123 (dua anak, kakak beradik).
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

        $this->dataFiturBaru($pengampu, $admin = User::where('username', 'admin')->first());
        $this->waliContoh($pw);
    }

    /** Satu akun wali dengan dua anak (santri pertama kelompok 1 dan 2 dibuat kakak beradik). */
    private function waliContoh(string $pw): void
    {
        if (\App\Models\Wali::exists()) {
            return;
        }
        $anak = Kelompok::orderBy('id')->take(2)->get()
            ->map(fn ($k) => $k->keanggotaan()->orderBy('id')->first()?->santri)->filter();
        $anak->each(fn ($s) => $s->update(['wa_wali' => '081200000000', 'nama_wali' => 'Bapak Abdullah']));
        $wali = \App\Models\Wali::create(['nama' => 'Bapak Abdullah', 'no_hp' => '081200000000', 'password' => $pw]);
        $wali->santri()->sync($anak->pluck('id'));
        // Anak kedua menunggak SPP bulan ini, supaya kartu Total Tagihan terlihat.
        if ($adik = $anak->values()->get(1)) {
            $t = \App\Models\Tagihan::where('santri_id', $adik->id)->where('bulan', now()->format('Y-m'))->first();
            if ($t) {
                $t->pembayaran()->update(['dibatalkan' => true, 'alasan_batal' => 'Data contoh: tunggakan']);
                $t->update(['status' => 'belum']);
            }
        }
        Pengumuman::firstOrCreate(['judul' => 'Pengambilan rapor semester'], [
            'isi' => "Rapor semester dibagikan Sabtu depan pukul 16.00 WITA di masjid. Mohon orang tua/wali hadir.",
            'sasaran' => 'wali', 'status' => 'terbit', 'terbit_pada' => now()->subHours(5),
        ]);
    }

    /** Data contoh untuk absensi, perkembangan, absen ustadz, gaji, kas, dan pendaftar. Hanya diisi sekali. */
    private function dataFiturBaru(array $pengampu, User $admin): void
    {
        if (\App\Models\Sesi::exists()) {
            return;
        }
        mt_srand(17);
        $santri = Santri::where('status', 'aktif')->get();
        foreach ($santri as $i => $s) {
            $bel = \Illuminate\Support\Str::after($s->nama_wali, 'Bapak/Ibu ');
            $s->update(['nama_ayah' => 'Bapak '.$bel, 'nama_ibu' => 'Ibu '.$bel, 'tempat_lahir' => 'Kendari', 'alamat' => 'Baruga, Kendari']);
        }

        // Hari kegiatan 3 minggu terakhir: absensi santri dan absen ustadz.
        $hari = [];
        for ($t = today()->subWeeks(3); $t < today(); $t->addDay()) {
            if ($t->isWeekday()) {
                $hari[] = $t->toDateString();
            }
        }
        foreach (Kelompok::with('ustadz')->get() as $k) {
            foreach ($hari as $h) {
                $sesi = \App\Models\Sesi::create(['tanggal' => $h, 'kelompok_id' => $k->id, 'ustadz_id' => $k->ustadz_id, 'diisi_oleh' => $k->ustadz_id, 'diisi_pada' => $h.' 19:10:00']);
                foreach ($k->anggotaPada($h) as $s) {
                    $r = mt_rand(1, 100);
                    \App\Models\Absensi::create(['sesi_id' => $sesi->id, 'santri_id' => $s->id, 'status' => $r <= 88 ? 'H' : ($r <= 93 ? 'I' : ($r <= 97 ? 'S' : 'A'))]);
                }
            }
        }
        foreach ($pengampu as $u) {
            $u->update(['honor_per_hadir' => 25000]);
            foreach ($hari as $h) {
                $r = mt_rand(1, 100);
                \App\Models\KehadiranUstadz::create($r <= 90
                    ? ['user_id' => $u->id, 'tanggal' => $h, 'status' => 'hadir', 'jam' => '16:'.(40 + mt_rand(0, 15)).':00', 'jarak' => mt_rand(5, 70), 'akurasi' => mt_rand(8, 30)]
                    : ['user_id' => $u->id, 'tanggal' => $h, 'status' => 'izin', 'catatan' => 'Izin ke admin', 'dicatat_oleh' => $admin->id]);
            }
        }

        // Perkembangan bacaan.
        $bacaan = ['Iqro 1 hal. 15', 'Iqro 2 hal. 8', 'Iqro 3 hal. 20', 'Iqro 4 hal. 11', 'Iqro 5 hal. 6', 'Iqro 6 hal. 25', 'QS Al-Baqarah 1-10', 'Juz 30: An-Naba'];
        $hafalan = ['An-Nas', 'Al-Falaq', 'Al-Ikhlas', 'Al-Kautsar', 'Al-Asr', 'Doa sebelum makan', 'Doa masuk masjid'];
        $catatan = ['Lancar, adab baik', 'Perlu latihan makhraj', 'Rajin dan tertib', 'Mulai lancar', 'Perlu dampingan di rumah'];
        foreach ($santri as $i => $s) {
            \App\Models\Perkembangan::create(['santri_id' => $s->id, 'kelompok_id' => $s->keanggotaanAktif?->kelompok_id, 'tanggal' => end($hari),
                'bacaan' => $bacaan[$i % 8], 'hafalan' => $hafalan[$i % 7], 'catatan' => $catatan[$i % 5], 'dicatat_oleh' => $s->keanggotaanAktif?->kelompok?->ustadz_id]);
        }

        // SPP: sebagian besar bulan lalu lunas, sebagian bulan ini.
        foreach (\App\Models\Tagihan::where('status', 'belum')->orderBy('bulan')->get() as $j => $t) {
            $bulanIni = $t->bulan === today()->format('Y-m');
            if (mt_rand(1, 100) > ($bulanIni ? 45 : 85)) {
                continue;
            }
            $tgl = $bulanIni ? today()->startOfMonth()->addDays(mt_rand(0, max(0, today()->day - 1)))->toDateString() : \Carbon\Carbon::parse($t->bulan.'-'.mt_rand(3, 25))->toDateString();
            $p = \App\Models\Pembayaran::create(['santri_id' => $t->santri_id, 'tanggal' => $tgl, 'cara_bayar' => mt_rand(0, 3) ? 'tunai' : 'transfer', 'jumlah' => $t->nominal, 'dicatat_oleh' => $admin->id]);
            $p->tagihan()->attach($t->id);
            $t->update(['status' => 'lunas']);
        }

        // Kas: saldo awal 3 bulan lalu dan beberapa transaksi.
        $awal = today()->subMonths(2)->format('Y-m');
        \App\Models\Pengaturan::simpan(['kas_mulai' => $awal, 'kas_saldo_awal' => 1500000]);
        foreach ([
            [2, 'keluar', 'Listrik dan air', 'Token listrik TPAQ', 150000], [2, 'masuk', 'Infaq/sedekah', 'Infaq jamaah Jumat', 350000],
            [1, 'keluar', 'Konsumsi', 'Konsumsi wisuda Iqro', 400000], [1, 'keluar', 'ATK dan buku', 'Buku Iqro 20 eksemplar', 240000],
            [1, 'masuk', 'Donasi', 'Donasi Hamba Allah', 500000], [0, 'keluar', 'Perlengkapan', 'Meja lipat 5 buah', 375000],
        ] as [$mundur, $j, $kat, $ur, $n]) {
            \App\Models\TransaksiKas::create(['tanggal' => today()->subMonths($mundur)->startOfMonth()->addDays(9)->min(today())->toDateString(), 'jenis' => $j, 'kategori' => $kat, 'uraian' => $ur, 'nominal' => $n, 'dicatat_oleh' => $admin->id]);
        }

        // Gaji bulan lalu: dikunci dan dibayar.
        $lalu = today()->subMonth()->format('Y-m');
        foreach ($pengampu as $u) {
            $n = \App\Models\KehadiranUstadz::where('user_id', $u->id)->where('tanggal', 'like', $lalu.'%')->where('status', 'hadir')->count();
            if ($n) {
                \App\Models\Gaji::create(['bulan' => $lalu, 'user_id' => $u->id, 'jumlah_hadir' => $n, 'honor_per_hadir' => 25000,
                    'dikunci_pada' => today()->startOfMonth(), 'dibayar_pada' => today()->startOfMonth()->addDays(2)->setTime(10, 0), 'diproses_oleh' => $admin->id]);
            }
        }

        // Dua pendaftar baru dari formulir online.
        foreach ([['Khadijah Azzahra', 'P', '2018-08-17', 'Arif Rahman', 'Nurul Hidayah'], ['Muhammad Fatih', 'L', '2018-02-03', 'Rusdin', 'Wa Ode Sitti']] as [$n, $jk, $tl, $ay, $ib]) {
            \App\Models\Pendaftar::create(['nama' => $n, 'jenis_kelamin' => $jk, 'tempat_lahir' => 'Kendari', 'tanggal_lahir' => $tl, 'anak_ke' => 1, 'dari_bersaudara' => 2,
                'alamat' => 'Baruga, Kendari', 'nama_ayah' => $ay, 'pekerjaan_ayah' => 'Wiraswasta', 'nama_ibu' => $ib, 'pekerjaan_ibu' => 'Ibu rumah tangga',
                'wa_wali' => '0813'.mt_rand(10000000, 99999999), 'setuju_pada' => now(), 'status' => 'baru']);
        }
    }
}

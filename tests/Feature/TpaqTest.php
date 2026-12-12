<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\BulanLibur;
use App\Models\Kelompok;
use App\Models\Keanggotaan;
use App\Models\LogAudit;
use App\Models\Pembayaran;
use App\Models\Santri;
use App\Models\Sesi;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\TagihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TpaqTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $peran = []): User
    {
        static $n = 0;
        $n++;

        return User::create(array_merge(['nama' => 'User '.$n, 'username' => 'u'.$n, 'password' => 'password123', 'aktif' => true], $peran));
    }

    private function santri(Kelompok $k, array $extra = []): Santri
    {
        $s = Santri::create(array_merge([
            'nama' => 'Santri '.uniqid(), 'jenis_kelamin' => 'L', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif',
        ], $extra));
        Keanggotaan::create(['santri_id' => $s->id, 'kelompok_id' => $k->id, 'mulai' => $s->tanggal_masuk]);

        return $s;
    }

    public function test_halaman_publik_terbuka(): void
    {
        $this->seed();
        foreach (['/', '/tentang', '/pendaftaran', '/pengumuman', '/kontak', '/masuk', '/tata-tertib'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/tata-tertib')->assertSee('langsung dikeluarkan');
        $this->get('/pendaftaran')->assertSee('Isi formulir online')->assertSee('fotokopi akte kelahiran');
        $this->get('/daftar')->assertOk()->assertSee('Persetujuan orang tua/wali');
    }

    public function test_login_dan_batas_percobaan(): void
    {
        $this->user(['username' => 'ali', 'is_admin' => true]);
        $this->post('/masuk', ['username' => 'ali', 'password' => 'password123'])->assertRedirect('/dasbor');
        $this->post('/keluar');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['username' => 'ali', 'password' => 'salah']);
        }
        $this->post('/masuk', ['username' => 'ali', 'password' => 'password123'])->assertSessionHasErrors('username');
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->user(['username' => 'off', 'is_ustadz' => true, 'aktif' => false]);
        $this->post('/masuk', ['username' => 'off', 'password' => 'password123'])->assertSessionHasErrors('username');
    }

    public function test_pemasangan_hanya_saat_belum_ada_user(): void
    {
        config(['tpaq.setup_token' => 'token-rahasia']);
        $this->get('/pasang')->assertOk();
        $this->post('/pasang', ['token' => 'salah', 'nama' => 'A', 'username' => 'a', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertSessionHasErrors('token');
        $this->post('/pasang', ['token' => 'token-rahasia', 'nama' => 'A', 'username' => 'a', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertRedirect('/dasbor');
        $this->assertTrue(User::first()->is_admin);
        $this->get('/pasang')->assertNotFound();
    }

    public function test_peran_dibatasi_di_server(): void
    {
        $ustadz = $this->user(['is_ustadz' => true]);
        $bendahara = $this->user(['is_bendahara' => true]);

        $this->actingAs($ustadz)->get('/spp')->assertForbidden();
        $this->actingAs($ustadz)->get('/admin/santri')->assertForbidden();
        $this->actingAs($bendahara)->get('/absensi')->assertForbidden();
        $this->actingAs($bendahara)->get('/admin/santri')->assertForbidden();
        $this->actingAs($bendahara)->get('/spp')->assertOk();
    }

    public function test_ustadz_hanya_kelompok_sendiri(): void
    {
        $u1 = $this->user(['is_ustadz' => true]);
        $u2 = $this->user(['is_ustadz' => true]);
        $k1 = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak', 'ustadz_id' => $u1->id]);
        $k2 = Kelompok::create(['nama' => 'B', 'program' => 'Pembinaan Akhlak', 'ustadz_id' => $u2->id]);

        $this->actingAs($u1)->get("/absensi/kelompok/{$k1->id}")->assertOk();
        $this->actingAs($u1)->get("/absensi/kelompok/{$k2->id}")->assertForbidden();
        $this->actingAs($u1)->post("/absensi/kelompok/{$k2->id}", ['tanggal' => today()->toDateString()])->assertForbidden();
    }

    public function test_absensi_default_hadir_dan_bisa_dikoreksi(): void
    {
        $u = $this->user(['is_ustadz' => true]);
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak', 'ustadz_id' => $u->id]);
        $s1 = $this->santri($k);
        $s2 = $this->santri($k);
        $this->santri($k, ['status' => 'cuti']);
        $tgl = today()->toDateString();

        $this->actingAs($u)->post("/absensi/kelompok/{$k->id}", [
            'tanggal' => $tgl,
            'status' => [$s1->id => 'H', $s2->id => 'S'],
            'catatan' => [$s2->id => 'Demam'],
        ])->assertRedirect();

        $sesi = Sesi::first();
        $this->assertSame($u->id, $sesi->ustadz_id);
        $this->assertSame(2, $sesi->absensi()->count()); // santri cuti tidak ikut
        $this->assertSame('S', Absensi::where('santri_id', $s2->id)->value('status'));

        // Koreksi: tetap satu sesi
        $this->actingAs($u)->post("/absensi/kelompok/{$k->id}", ['tanggal' => $tgl, 'status' => [$s2->id => 'I']]);
        $this->assertSame(1, Sesi::count());
        $this->assertSame('I', Absensi::where('santri_id', $s2->id)->value('status'));
        $this->assertSame('H', Absensi::where('santri_id', $s1->id)->value('status'));
    }

    public function test_ustadz_tidak_boleh_koreksi_lebih_dari_7_hari(): void
    {
        $u = $this->user(['is_ustadz' => true]);
        $admin = $this->user(['is_admin' => true]);
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak', 'ustadz_id' => $u->id]);
        $this->santri($k);
        $lama = today()->subDays(10)->toDateString();

        $this->actingAs($u)->post("/absensi/kelompok/{$k->id}", ['tanggal' => $lama])->assertForbidden();
        $this->actingAs($admin)->post("/absensi/kelompok/{$k->id}", ['tanggal' => $lama])->assertRedirect();
    }

    public function test_pindah_kelompok_menyimpan_riwayat(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $k1 = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $k2 = Kelompok::create(['nama' => 'B', 'program' => 'Pembinaan Akhlak']);
        $s = $this->santri($k1);

        $this->actingAs($admin)->post("/admin/santri/{$s->id}/pindah", ['kelompok_id' => $k2->id, 'mulai' => '2026-06-01'])->assertRedirect();

        $this->assertSame(2, $s->keanggotaan()->count());
        $this->assertSame('2026-05-31', $s->keanggotaan()->where('kelompok_id', $k1->id)->first()->selesai->toDateString());
        $this->assertTrue($k1->anggotaPada('2026-05-31')->contains($s));
        $this->assertFalse($k1->anggotaPada('2026-06-01')->contains($s));
        $this->assertTrue($k2->anggotaPada('2026-06-01')->contains($s));
    }

    public function test_tagihan_aktif_saja_tanpa_cuti_libur_dan_tidak_ganda(): void
    {
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $aktif = $this->santri($k);
        $this->santri($k, ['status' => 'cuti']);
        $baru = $this->santri($k, ['tanggal_masuk' => '2026-03-15']);
        $svc = app(TagihanService::class);

        $this->assertSame(1, $svc->buatUntukBulan('2026-03')['dibuat']); // santri baru tengah bulan belum ditagih
        $this->assertSame(0, $svc->buatUntukBulan('2026-03')['dibuat']); // tidak ganda
        $this->assertSame(2, $svc->buatUntukBulan('2026-04')['dibuat']);
        $this->assertSame(100000, Tagihan::where('santri_id', $aktif->id)->first()->nominal);

        BulanLibur::create(['bulan' => '2026-05']);
        $this->assertTrue($svc->buatUntukBulan('2026-05')['libur']);
        $this->assertSame(0, Tagihan::where('bulan', '2026-05')->count());
    }

    public function test_tandai_libur_membatalkan_tagihan_belum_lunas(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $this->santri($k);
        app(TagihanService::class)->buatUntukBulan('2026-07');

        $this->actingAs($admin)->post('/admin/libur', ['bulan' => '2026-07'])->assertRedirect();
        $this->assertSame('batal', Tagihan::where('bulan', '2026-07')->value('status'));
    }

    public function test_bayar_beberapa_bulan_lalu_batalkan_dengan_audit(): void
    {
        $bend = $this->user(['is_bendahara' => true]);
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $s = $this->santri($k);
        $svc = app(TagihanService::class);
        $svc->buatUntukBulan('2026-01');
        $svc->buatUntukBulan('2026-02');
        $ids = Tagihan::pluck('id')->all();

        $this->actingAs($bend)->post("/spp/santri/{$s->id}/bayar", [
            'tagihan' => $ids, 'tanggal' => today()->toDateString(), 'cara_bayar' => 'tunai',
        ])->assertRedirect();

        $p = Pembayaran::first();
        $this->assertSame(200000, $p->jumlah);
        $this->assertSame(2, Tagihan::where('status', 'lunas')->count());

        // Tidak bisa dibayar dua kali
        $this->actingAs($bend)->post("/spp/santri/{$s->id}/bayar", [
            'tagihan' => $ids, 'tanggal' => today()->toDateString(), 'cara_bayar' => 'tunai',
        ])->assertSessionHasErrors('tagihan');
        $this->assertSame(1, Pembayaran::count());

        // Batal tanpa alasan ditolak
        $this->actingAs($bend)->post("/spp/pembayaran/{$p->id}/batal", ['alasan' => ''])->assertSessionHasErrors('alasan');

        $this->actingAs($bend)->post("/spp/pembayaran/{$p->id}/batal", ['alasan' => 'Salah pilih santri'])->assertRedirect();
        $p->refresh();
        $this->assertTrue($p->dibatalkan);
        $this->assertSame(1, Pembayaran::count()); // tidak dihapus
        $this->assertSame(2, Tagihan::where('status', 'belum')->count());
        $this->assertTrue(LogAudit::where('model', 'Pembayaran')->where('aksi', 'ubah')->where('user_id', $bend->id)->exists());

        $this->actingAs($bend)->get('/spp/tunggakan')->assertOk()->assertSee($s->nama);
        $this->actingAs($bend)->get('/spp/laporan')->assertOk();
    }

    public function test_bukti_bayar_dikompres_dan_hanya_untuk_pengurus_spp(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $bend = $this->user(['is_bendahara' => true]);
        $ustadz = $this->user(['is_ustadz' => true]);
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $s = $this->santri($k);
        app(TagihanService::class)->buatUntukBulan('2026-01');

        $this->actingAs($bend)->post("/spp/santri/{$s->id}/bayar", [
            'tagihan' => Tagihan::pluck('id')->all(), 'tanggal' => today()->toDateString(), 'cara_bayar' => 'transfer',
            'bukti' => \Illuminate\Http\UploadedFile::fake()->image('bukti.png', 3000, 2000),
        ])->assertRedirect();

        $p = Pembayaran::first();
        $this->assertStringEndsWith('.jpg', $p->bukti);
        $this->assertLessThanOrEqual(200 * 1024, \Illuminate\Support\Facades\Storage::disk('local')->size($p->bukti));
        $this->actingAs($ustadz)->get("/spp/pembayaran/{$p->id}/bukti")->assertForbidden();
    }

    public function test_tagihan_lain_santri_tidak_bisa_dibayar_lewat_santri_lain(): void
    {
        $bend = $this->user(['is_bendahara' => true]);
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $s1 = $this->santri($k);
        $s2 = $this->santri($k);
        app(TagihanService::class)->buatUntukBulan('2026-01');
        $t2 = Tagihan::where('santri_id', $s2->id)->first();

        $this->actingAs($bend)->post("/spp/santri/{$s1->id}/bayar", [
            'tagihan' => [$t2->id], 'tanggal' => today()->toDateString(), 'cara_bayar' => 'tunai',
        ])->assertSessionHasErrors('tagihan');
    }

    public function test_pengumuman_internal_tidak_tampil_publik(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/pengumuman', ['judul' => 'Publik satu', 'isi' => 'Isi', 'sasaran' => 'publik', 'status' => 'terbit']);
        $this->actingAs($admin)->post('/admin/pengumuman', ['judul' => 'Rahasia pengajar', 'isi' => 'Isi', 'sasaran' => 'internal', 'status' => 'terbit']);
        $this->actingAs($admin)->post('/admin/pengumuman', ['judul' => 'Masih draf', 'isi' => 'Isi', 'sasaran' => 'publik', 'status' => 'draf']);
        $this->post('/keluar');

        $this->get('/pengumuman')->assertSee('Publik satu')->assertDontSee('Rahasia pengajar')->assertDontSee('Masih draf');
    }

    public function test_semua_halaman_pengurus_terbuka_untuk_admin(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        $admin = User::where('username', 'admin')->first();
        $s = Santri::first();
        $k = Kelompok::first();

        foreach (['/dasbor', '/absensi', "/absensi/kelompok/{$k->id}", "/absensi/rekap/kelompok/{$k->id}", "/absensi/rekap/santri/{$s->id}",
            '/spp', "/spp/santri/{$s->id}", '/spp/tunggakan', '/spp/laporan', '/admin/santri', "/admin/santri/{$s->id}",
            '/admin/santri/create', "/admin/santri/{$s->id}/edit", '/admin/kelompok', '/admin/kelompok/create', '/admin/user',
            '/admin/user/create', '/admin/pengumuman', '/admin/pengumuman/create', '/admin/halaman', '/admin/halaman/tentang',
            '/admin/libur', '/admin/audit', '/akun/password', '/keuangan', '/keuangan/kas', '/keuangan/laporan', '/admin/gaji', '/admin/kehadiran-ustadz', '/admin/pesan', '/admin/pesan/buat', '/admin/pendaftar', '/perkembangan'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/spp/tunggakan?unduh=1')->assertOk();
    }

    public function test_impor_santri_dari_excel(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $k = Kelompok::create(['nama' => 'Kelompok A (SD 1-2)', 'program' => 'x', 'status' => 'aktif']);
        $this->santri($k, ['nama' => 'Budi Lama', 'tanggal_lahir' => '2015-01-02']);

        $this->actingAs($this->user(['is_ustadz' => true]))->get('/admin/santri-impor')->assertForbidden();

        $tpl = $this->actingAs($admin)->get('/admin/santri-impor/template');
        $tpl->assertOk();
        $this->assertStringContainsString('template-santri.xlsx', (string) $tpl->headers->get('content-disposition'));
        $baca = new \OpenSpout\Reader\XLSX\Reader();
        $baca->open($tpl->baseResponse->getFile()->getPathname());
        $lembar = [];
        foreach ($baca->getSheetIterator() as $sh) {
            foreach ($sh->getRowIterator() as $row) {
                $lembar[$sh->getName()][] = $row->toArray();
            }
        }
        $baca->close();
        $this->assertSame(array_values(\App\Http\Controllers\Admin\ImporSantriController::KOLOM), $lembar['Santri'][0]);
        $this->assertContains(['- Kelompok A (SD 1-2)'], $lembar['Petunjuk']);

        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $w = new \OpenSpout\Writer\XLSX\Writer();
        $w->openToFile($path);
        foreach ([
            ['Nama lengkap', 'L/P', 'Tanggal lahir', 'Alamat', 'Nama ayah', 'Nama ibu', 'No. WA wali', 'Kelompok', 'Anak ke', 'Dari', 'Kolom asing'],
            ['Aisyah Baru', 'P', '25/07/2015', 'Jl. Melati', 'Pak Ahmad', 'Ibu Siti', 81234567890, 'Kelompok A', 2, 3, 'abaikan'],
            ['Tanpa JK', '', '', '', '', '', '', '', '', '', ''],
            ['Salah Kelompok', 'L', '', '', '', '', '', 'Kelompok Z', 3, 2, ''],
            ['budi lama', 'L', '02/01/2015', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', '', ''],
        ] as $baris) {
            $w->addRow(\OpenSpout\Common\Entity\Row::fromValues($baris));
        }
        $w->close();

        $file = new \Illuminate\Http\UploadedFile($path, 'santri.xlsx', null, null, true);
        $r = $this->actingAs($admin)->post('/admin/santri-impor', ['berkas' => $file]);
        $r->assertOk()->assertSee('Simpan 1 santri')->assertSee('L/P harus diisi')
            ->assertSee('Kelompok &quot;Kelompok Z&quot; tidak ditemukan', false)->assertSee('Sudah ada di aplikasi')->assertSee('Jumlah bersaudara lebih kecil');
        $this->assertSame(1, Santri::count());

        $this->actingAs($admin)->post('/admin/santri-impor/simpan')->assertRedirect('/admin/santri');
        $baru = Santri::where('nama', 'Aisyah Baru')->firstOrFail();
        $this->assertSame('2015-07-25', $baru->tanggal_lahir->toDateString());
        $this->assertSame('081234567890', $baru->wa_wali);
        $this->assertSame(['Pak Ahmad', 'Ibu Siti', 2, 3], [$baru->nama_ayah, $baru->nama_ibu, $baru->anak_ke, $baru->dari_bersaudara]);
        $this->assertSame('aktif', $baru->status);
        $this->assertSame($k->id, $baru->keanggotaanAktif->kelompok_id);

        // Simpan kedua tanpa unggah ulang tidak menggandakan data.
        $this->actingAs($admin)->post('/admin/santri-impor/simpan')->assertRedirect('/admin/santri-impor');
        $this->assertSame(2, Santri::count());
        @unlink($path);
    }

    public function test_data_diri_sesuai_formulir_dan_foto(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $admin = $this->user(['is_admin' => true]);
        $foto = \Illuminate\Http\UploadedFile::fake()->image('foto.jpg', 600, 900);

        $this->actingAs($admin)->post('/admin/santri', [
            'nama' => 'Ahmad Fauzan', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Kendari', 'tanggal_lahir' => '2016-04-10',
            'anak_ke' => 2, 'dari_bersaudara' => 3, 'alamat' => 'Baruga',
            'nama_ayah' => 'Hasan', 'tempat_lahir_ayah' => 'Raha', 'tanggal_lahir_ayah' => '1985-01-01', 'pekerjaan_ayah' => 'Guru',
            'nama_ibu' => 'Aminah', 'pekerjaan_ibu' => 'Wiraswasta', 'wa_wali' => '081200001111',
            'berkas_akta' => '1', 'tanggal_masuk' => '2026-12-01', 'status' => 'aktif', 'foto' => $foto,
        ])->assertRedirect();

        $s = Santri::where('nama', 'Ahmad Fauzan')->firstOrFail();
        $this->assertSame(['Kendari', 2, 3, 'Hasan', 'Guru', 'Aminah', true, false],
            [$s->tempat_lahir, $s->anak_ke, $s->dari_bersaudara, $s->nama_ayah, $s->pekerjaan_ayah, $s->nama_ibu, $s->berkas_akta, $s->berkas_kk]);
        $this->assertSame('1985-01-01', $s->tanggal_lahir_ayah->toDateString());
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($s->foto);

        $this->actingAs($admin)->get('/admin/santri/'.$s->id)->assertOk()->assertSee('2 dari 3 bersaudara')->assertSee('Kendari, 10 April 2016');
        $this->actingAs($admin)->get('/admin/santri/'.$s->id.'/foto')->assertOk();
        $this->actingAs($this->user(['is_ustadz' => true]))->get('/admin/santri/'.$s->id.'/foto')->assertForbidden();

        // Anak ke tidak boleh melebihi jumlah bersaudara.
        $this->actingAs($admin)->put('/admin/santri/'.$s->id, [
            'nama' => 'Ahmad Fauzan', 'jenis_kelamin' => 'L', 'anak_ke' => 4, 'dari_bersaudara' => 3, 'tanggal_masuk' => '2026-12-01', 'status' => 'aktif',
        ])->assertSessionHasErrors('dari_bersaudara');
    }

    public function test_pendaftaran_online_diterima_jadi_santri(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $admin = $this->user(['is_admin' => true]);
        $k = Kelompok::create(['nama' => 'Kelompok A', 'program' => 'x', 'status' => 'aktif']);
        $isian = [
            'nama' => 'Nur Aisyah', 'jenis_kelamin' => 'P', 'tempat_lahir' => 'Kendari', 'tanggal_lahir' => '2017-05-05',
            'anak_ke' => 1, 'dari_bersaudara' => 2, 'nama_ayah' => 'Rahmat', 'nama_ibu' => 'Sitti', 'wa_wali' => '081377778888',
            'foto' => \Illuminate\Http\UploadedFile::fake()->image('f.jpg', 400, 600),
        ];

        // Tanpa persetujuan dan tanpa WA ditolak.
        $this->post('/daftar', array_merge($isian, ['wa_wali' => '']))->assertSessionHasErrors(['setuju', 'wa_wali']);
        // Bot yang mengisi kolom jebakan tidak menyimpan apa pun.
        $this->post('/daftar', $isian + ['setuju' => '1', 'situs_web' => 'http://spam'])->assertRedirect('/daftar/terkirim');
        $this->assertSame(0, \App\Models\Pendaftar::count());

        $this->post('/daftar', $isian + ['setuju' => '1'])->assertRedirect('/daftar/terkirim');
        $p = \App\Models\Pendaftar::firstOrFail();
        $this->assertSame(['baru', 'Rahmat'], [$p->status, $p->nama_ayah]);
        $this->assertNull(Santri::where('nama', 'Nur Aisyah')->first());

        // Hanya admin yang bisa melihat dan memproses.
        $this->actingAs($this->user(['is_ustadz' => true, 'is_bendahara' => true]))->get('/admin/pendaftar')->assertForbidden();
        $this->actingAs($admin)->get('/dasbor')->assertSee('1 pendaftar baru');
        $this->actingAs($admin)->get('/admin/pendaftar')->assertOk()->assertSee('Nur Aisyah');
        $this->actingAs($admin)->get('/admin/pendaftar/'.$p->id)->assertOk()->assertSee('1 dari 2 bersaudara');
        $this->actingAs($admin)->get('/admin/pendaftar/'.$p->id.'/foto')->assertOk();

        $this->actingAs($admin)->post('/admin/pendaftar/'.$p->id.'/terima', ['kelompok_id' => $k->id, 'tanggal_masuk' => '2027-01-01'])->assertRedirect();
        $s = Santri::where('nama', 'Nur Aisyah')->firstOrFail();
        $this->assertSame(['aktif', 'Kendari', 'Sitti', '081377778888', '2017-05-05'], [$s->status, $s->tempat_lahir, $s->nama_ibu, $s->wa_wali, $s->tanggal_lahir->toDateString()]);
        $this->assertSame($k->id, $s->keanggotaanAktif->kelompok_id);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($s->foto);
        $this->assertSame(['diterima', $s->id], [$p->fresh()->status, $p->fresh()->santri_id]);

        // Tidak bisa diterima dua kali.
        $this->actingAs($admin)->post('/admin/pendaftar/'.$p->id.'/terima', ['tanggal_masuk' => '2027-01-01'])->assertStatus(409);
        $this->assertSame(1, Santri::count());
    }

    public function test_perkembangan_dan_pesan_wa_ke_orang_tua(): void
    {
        $ustadz = $this->user(['is_ustadz' => true]);
        $lain = $this->user(['is_ustadz' => true]);
        $admin = $this->user(['is_admin' => true]);
        $k = Kelompok::create(['nama' => 'Kelompok B', 'program' => 'x', 'ustadz_id' => $ustadz->id]);
        $s1 = $this->santri($k, ['nama' => 'Ahmad', 'nama_ayah' => 'Budi', 'wa_wali' => '0812-3456-7890']);
        $s2 = $this->santri($k, ['nama' => 'Zaid', 'wa_wali' => null]);
        $tgl = today()->toDateString();

        // Ustadz mengisi perkembangan kelompoknya sendiri saja.
        $this->actingAs($lain)->get("/perkembangan/kelompok/{$k->id}")->assertForbidden();
        $this->actingAs($ustadz)->post("/perkembangan/kelompok/{$k->id}", ['tanggal' => $tgl, 'p' => [
            $s1->id => ['bacaan' => 'Iqro 3 hal. 12', 'hafalan' => 'An-Nas', 'catatan' => 'Lancar'],
            $s2->id => ['bacaan' => '', 'hafalan' => '', 'catatan' => ''],
        ]])->assertRedirect();
        $this->assertSame(1, \App\Models\Perkembangan::count());
        $this->actingAs($ustadz)->post("/absensi/kelompok/{$k->id}", ['tanggal' => $tgl, 'status' => [$s1->id => 'H', $s2->id => 'A']]);

        // Hanya admin yang membuat pesan.
        $this->actingAs($ustadz)->get('/admin/pesan')->assertForbidden();
        $this->actingAs($admin)->get('/admin/pesan/buat?jenis=laporan')->assertOk()->assertSee('{bacaan}');
        $this->actingAs($admin)->post('/admin/pesan', [
            'judul' => 'Laporan', 'jenis' => 'laporan', 'sasaran' => 'kelompok:'.$k->id, 'bulan' => today()->format('Y-m'),
            'templat' => \App\Services\PesanWali::templatBawaan('laporan'),
        ])->assertRedirect();
        $pesan = \App\Models\PesanWa::firstOrFail();
        $r1 = $pesan->penerima()->where('santri_id', $s1->id)->first();
        $r2 = $pesan->penerima()->where('santri_id', $s2->id)->first();
        $this->assertSame('6281234567890', $r1->nomor);
        $this->assertNull($r2->nomor);
        foreach (['Bapak/Ibu Budi', '*Ahmad* (Kelompok B)', 'hadir 1, izin 0', 'Bacaan: Iqro 3 hal. 12', 'Hafalan: An-Nas', 'Catatan ustadz: Lancar'] as $teks) {
            $this->assertStringContainsString($teks, $r1->isi);
        }
        $this->assertStringContainsString('alpa 1', $r2->isi);
        $this->assertStringContainsString('Bapak/Ibu,', $r2->isi);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $r1->tautanWa());

        $this->actingAs($admin)->get('/admin/pesan/'.$pesan->id)->assertOk()->assertSeeText('0 dari 2 terkirim')->assertSee('Belum ada nomor WA');
        $this->actingAs($admin)->postJson('/admin/pesan/'.$pesan->id.'/penerima/'.$r1->id, ['terkirim' => true])->assertJson(['terkirim' => 1]);
        $this->assertNotNull($r1->fresh()->dikirim_pada);
        $this->actingAs($admin)->get('/admin/pesan')->assertSee('1/2 terkirim');

        // Pengingat SPP hanya ke yang menunggak.
        \App\Models\Tagihan::create(['santri_id' => $s1->id, 'bulan' => '2026-11', 'nominal' => 100000, 'status' => 'belum']);
        $this->actingAs($admin)->post('/admin/pesan', ['judul' => 'SPP', 'jenis' => 'tunggakan', 'sasaran' => 'menunggak', 'templat' => 'Tunggakan {nama}: {tunggakan}']);
        $spp = \App\Models\PesanWa::where('jenis', 'tunggakan')->firstOrFail();
        $this->assertSame(['Tunggakan Ahmad: November 2026 (total Rp100.000)'], $spp->penerima->pluck('isi')->all());

        $this->actingAs($admin)->get('/admin/santri/'.$s1->id)->assertSee('Iqro 3 hal. 12');
    }

    public function test_absen_ustadz_hanya_di_area_masjid(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-14 17:00:00')); // Senin
        $u = $this->user(['is_ustadz' => true]);
        $admin = $this->user(['is_admin' => true]);
        $titik = ['lat' => -4.0105, 'lng' => 122.5155];

        // Titik masjid belum diatur.
        $this->actingAs($u)->post('/kehadiran', $titik + ['akurasi' => 10])->assertSessionHasErrors('lokasi');

        $this->actingAs($u)->post('/admin/kehadiran-ustadz/pengaturan', [])->assertForbidden();
        $this->actingAs($admin)->post('/admin/kehadiran-ustadz/pengaturan', [
            'masjid_lat' => $titik['lat'], 'masjid_lng' => $titik['lng'], 'absen_radius' => 100, 'absen_jam_mulai' => '16:30', 'absen_jam_selesai' => '19:30',
        ])->assertSessionHasNoErrors();

        // Sekitar 300 m dari masjid: ditolak. GPS tidak akurat: ditolak.
        $this->actingAs($u)->post('/kehadiran', ['lat' => -4.0132, 'lng' => 122.5155, 'akurasi' => 10])->assertSessionHasErrors('lokasi');
        $this->actingAs($u)->post('/kehadiran', $titik + ['akurasi' => 500])->assertSessionHasErrors('lokasi');
        $this->assertSame(0, \App\Models\KehadiranUstadz::count());

        // Sekitar 40 m: diterima, sekali sehari.
        $this->actingAs($u)->post('/kehadiran', ['lat' => -4.01086, 'lng' => 122.5155, 'akurasi' => 15])->assertSessionHasNoErrors();
        $k = \App\Models\KehadiranUstadz::firstOrFail();
        $this->assertSame(['hadir', '17:00:00'], [$k->status, $k->jam]);
        $this->assertEqualsWithDelta(40, $k->jarak, 3);
        $this->actingAs($u)->post('/kehadiran', $titik + ['akurasi' => 10])->assertSessionHasErrors('lokasi');
        $this->actingAs($u)->get('/kehadiran')->assertSee('Tercatat pukul 17:00');

        // Di luar jam absen.
        $this->travelTo(\Carbon\Carbon::parse('2026-12-15 12:00:00'));
        $this->actingAs($u)->post('/kehadiran', $titik + ['akurasi' => 10])->assertSessionHasErrors('lokasi');

        // Admin melihat rekap dan mengoreksi.
        $this->actingAs($admin)->get('/admin/kehadiran-ustadz?bulan=2026-12')->assertOk()->assertSee('Hadir 1');
        $this->actingAs($admin)->post('/admin/kehadiran-ustadz/koreksi', ['user_id' => $u->id, 'tanggal' => '2026-12-11', 'status' => 'izin', 'catatan' => 'Acara keluarga'])->assertSessionHasNoErrors();
        $this->assertSame('izin', \App\Models\KehadiranUstadz::where('tanggal', '2026-12-11')->value('status'));
        $this->actingAs($admin)->get('/admin/kehadiran-ustadz?bulan=2026-12')->assertSee('Izin 1');
        $this->actingAs($u)->get('/admin/kehadiran-ustadz')->assertForbidden();
    }

    public function test_rekap_gaji_per_kehadiran(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-20 10:00:00'));
        $admin = $this->user(['is_admin' => true]);
        $a = $this->user(['is_ustadz' => true, 'nama' => 'Ustadz Ali', 'honor_per_hadir' => 25000]);
        $b = $this->user(['is_ustadz' => true, 'nama' => 'Ustadzah Siti']);
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $t) {
            \App\Models\KehadiranUstadz::create(['user_id' => $a->id, 'tanggal' => $t, 'status' => 'hadir']);
        }
        \App\Models\KehadiranUstadz::create(['user_id' => $a->id, 'tanggal' => '2026-12-04', 'status' => 'izin']);
        \App\Models\KehadiranUstadz::create(['user_id' => $b->id, 'tanggal' => '2026-12-01', 'status' => 'hadir']);

        $this->actingAs($a)->get('/admin/gaji')->assertForbidden();
        $this->actingAs($admin)->get('/admin/gaji?bulan=2026-12')->assertOk()->assertSee('3 hadir × Rp25.000 = Rp75.000');

        $this->actingAs($admin)->post('/admin/gaji/2026-12', ['g' => [
            $a->id => ['honor_per_hadir' => 25000, 'tambahan' => 50000, 'potongan' => 10000, 'catatan' => 'Transport kegiatan'],
            $b->id => ['honor_per_hadir' => 30000],
        ]])->assertSessionHasNoErrors();
        $this->assertSame(30000, $b->fresh()->honor_per_hadir);
        $rekap = \App\Models\Gaji::rekap('2026-12')->keyBy('user_id');
        $this->assertSame([115000, 30000], [$rekap[$a->id]->total, $rekap[$b->id]->total]);

        // Belum dikunci: tidak bisa ditandai dibayar.
        $this->actingAs($admin)->post('/admin/gaji/bayar/'.$rekap[$a->id]->id)->assertStatus(409);

        $this->actingAs($admin)->post('/admin/gaji/2026-12/kunci')->assertRedirect();
        // Setelah dikunci, koreksi kehadiran dan perubahan honor tidak mengubah rekap.
        \App\Models\KehadiranUstadz::create(['user_id' => $a->id, 'tanggal' => '2026-12-07', 'status' => 'hadir']);
        $a->update(['honor_per_hadir' => 99000]);
        $this->assertSame(115000, \App\Models\Gaji::rekap('2026-12')->firstWhere('user_id', $a->id)->total);
        $this->actingAs($admin)->post('/admin/gaji/2026-12', ['g' => [$a->id => ['honor_per_hadir' => 1]]])->assertStatus(409);

        $g = \App\Models\Gaji::where('user_id', $a->id)->first();
        $this->actingAs($admin)->post('/admin/gaji/bayar/'.$g->id)->assertRedirect();
        $this->assertNotNull($g->fresh()->dibayar_pada);
        $this->actingAs($admin)->post('/admin/gaji/2026-12/buka')->assertSessionHasErrors('kunci');

        $this->actingAs($admin)->get('/admin/gaji/2026-12/slip/'.$a->id)->assertOk()->assertSee('Rp115.000')->assertSee('Transport kegiatan')->assertSee('1, 2, 3');
        $x = $this->actingAs($admin)->get('/admin/gaji/2026-12/excel')->assertOk();
        $this->assertStringContainsString('rekap-gaji-2026-12.xlsx', $x->headers->get('content-disposition'));
    }

    public function test_kas_bulanan_dari_spp_gaji_dan_kas_lain(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->travelTo(\Carbon\Carbon::parse('2026-12-20 10:00:00'));
        $admin = $this->user(['is_admin' => true]);
        $bend = $this->user(['is_bendahara' => true]);
        $k = Kelompok::create(['nama' => 'A', 'program' => 'x']);
        $s = $this->santri($k);
        $u = $this->user(['is_ustadz' => true, 'honor_per_hadir' => 20000]);

        $this->actingAs($bend)->get('/keuangan')->assertForbidden();
        $this->actingAs($admin)->get('/keuangan')->assertOk()->assertSee('Mulai pembukuan kas');
        $this->actingAs($admin)->post('/keuangan/saldo-awal', ['kas_mulai' => '2026-11', 'kas_saldo_awal' => 500000])->assertSessionHasNoErrors();

        // November: SPP 200rb, Desember: SPP 100rb (satu dibatalkan, tidak dihitung).
        \App\Models\Pembayaran::create(['santri_id' => $s->id, 'tanggal' => '2026-11-10', 'cara_bayar' => 'tunai', 'jumlah' => 200000]);
        \App\Models\Pembayaran::create(['santri_id' => $s->id, 'tanggal' => '2026-12-05', 'cara_bayar' => 'tunai', 'jumlah' => 100000]);
        \App\Models\Pembayaran::create(['santri_id' => $s->id, 'tanggal' => '2026-12-06', 'cara_bayar' => 'tunai', 'jumlah' => 999000, 'dibatalkan' => true]);

        // Kas lain Desember.
        $this->actingAs($admin)->post('/keuangan/kas', ['jenis' => 'masuk', 'tanggal' => '2026-12-08', 'kategori' => 'Infaq/sedekah', 'uraian' => 'Infaq Jumat', 'nominal' => 75000])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/keuangan/kas', ['jenis' => 'keluar', 'tanggal' => '2026-12-09', 'kategori' => 'ATK dan buku', 'uraian' => 'Buku Iqro', 'nominal' => 45000,
            'bukti' => \Illuminate\Http\UploadedFile::fake()->image('nota.jpg')])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/keuangan/kas', ['jenis' => 'keluar', 'tanggal' => '2026-12-09', 'kategori' => 'Tidak ada', 'uraian' => 'x', 'nominal' => 1])->assertSessionHasErrors('kategori');

        // Gaji Desember: 3 hadir x 20rb, dikunci lalu dibayar.
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $t) {
            \App\Models\KehadiranUstadz::create(['user_id' => $u->id, 'tanggal' => $t, 'status' => 'hadir']);
        }
        $this->actingAs($admin)->get('/keuangan?bulan=2026-12')->assertSee('Kas cukup');
        $this->actingAs($admin)->post('/admin/gaji/2026-12/kunci');
        $this->actingAs($admin)->post('/admin/gaji/bayar/'.\App\Models\Gaji::first()->id);

        $nov = \App\Services\Kas::bulan('2026-11');
        $des = \App\Services\Kas::bulan('2026-12');
        $this->assertSame([500000, 200000, 700000], [$nov['saldo_awal'], $nov['spp'], $nov['saldo_akhir']]);
        $this->assertSame([700000, 100000, 75000, 60000, 45000, 770000], [$des['saldo_awal'], $des['spp'], $des['masuk_lain'], $des['gaji'], $des['keluar_lain'], $des['saldo_akhir']]);

        $this->actingAs($admin)->get('/keuangan?bulan=2026-12')->assertOk()->assertSee('Rp770.000')->assertSee('Tidak ada gaji yang menunggu dibayar');
        $this->actingAs($admin)->get('/keuangan/laporan?bulan=2026-12')->assertOk()->assertSee('Infaq Jumat')->assertSee('Gaji '.$u->nama)->assertSee('SPP 1 santri');
        $this->actingAs($admin)->get('/keuangan/laporan/excel?bulan=2026-12')->assertOk();

        $t = \App\Models\TransaksiKas::where('uraian', 'Buku Iqro')->first();
        $this->actingAs($admin)->get('/keuangan/kas/'.$t->id.'/nota')->assertOk();
        $this->actingAs($admin)->delete('/keuangan/kas/'.$t->id, ['alasan' => 'Salah input'])->assertRedirect();
        $this->assertSame(815000, \App\Services\Kas::bulan('2026-12')['saldo_akhir']);
    }

    public function test_menu_dikelompokkan_per_kategori_sesuai_peran(): void
    {
        $label = fn ($u, $r) => collect(\App\Support\Menu::untuk($u, $r))->pluck('label')->all();
        $admin = $this->user(['is_admin' => true]);
        $ustadz = $this->user(['is_ustadz' => true]);
        $bend = $this->user(['is_bendahara' => true]);

        $this->assertSame(['Dasbor', 'Pembelajaran', 'Keuangan', 'Santri', 'Pengurus', 'Informasi', 'Pengaturan'], $label($admin, 'dasbor'));
        $this->assertSame(['Dasbor', 'Pembelajaran', 'Absen saya'], $label($ustadz, 'dasbor'));
        $this->assertSame(['Dasbor', 'SPP'], $label($bend, 'dasbor'));

        // Kategori aktif dan tabnya.
        $m = collect(\App\Support\Menu::untuk($admin, 'admin.gaji.index'))->firstWhere('aktif', true);
        $this->assertSame('Keuangan', $m['label']);
        $this->assertSame(['Gaji ustadz'], collect($m['tab'])->where('aktif', true)->pluck('label')->values()->all());
        $this->assertSame(['Absensi santri', 'Perkembangan'], collect(collect(\App\Support\Menu::untuk($ustadz, 'absensi.index'))->firstWhere('aktif', true)['tab'])->pluck('label')->all());

        $this->actingAs($admin)->get('/admin/pesan')->assertOk()->assertSee('class="tab-kategori"', false)->assertSee('Halaman situs');
        $this->actingAs($bend)->get('/spp')->assertOk()->assertDontSee('class="tab-kategori"', false);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kelompok;
use App\Models\Keanggotaan;
use App\Models\Pengumuman;
use App\Models\Santri;
use App\Models\Sesi;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Wali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalWaliTest extends TestCase
{
    use RefreshDatabase;

    private function santri(Kelompok $k, array $extra = []): Santri
    {
        $s = Santri::create(array_merge([
            'nama' => 'Santri '.uniqid(), 'jenis_kelamin' => 'L', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif',
        ], $extra));
        Keanggotaan::create(['santri_id' => $s->id, 'kelompok_id' => $k->id, 'mulai' => '2026-01-01']);

        return $s;
    }

    private function admin(): User
    {
        return User::create(['nama' => 'Admin', 'username' => 'admin', 'password' => 'password123', 'is_admin' => true, 'aktif' => true]);
    }

    public function test_buat_akun_otomatis_menggabungkan_kakak_beradik(): void
    {
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $kakak = $this->santri($k, ['nama' => 'Kakak', 'wa_wali' => '0812-1111-2222', 'nama_wali' => 'Ibu Sari']);
        $adik = $this->santri($k, ['nama' => 'Adik', 'wa_wali' => '6281211112222']);
        $this->santri($k, ['nama' => 'Lain', 'wa_wali' => '081233334444']);
        $this->santri($k, ['nama' => 'Tanpa nomor', 'wa_wali' => null]);
        $this->santri($k, ['nama' => 'Keluar', 'wa_wali' => '081255556666', 'status' => 'keluar']);

        $r = $this->actingAs($this->admin())->post('/admin/wali/buat-otomatis');
        $r->assertRedirect('/admin/wali')->assertSessionHas('kredensial', fn ($k) => count($k) === 2);

        $this->assertSame(2, Wali::count());
        $sari = Wali::where('no_hp', '6281211112222')->first();
        $this->assertSame('Ibu Sari', $sari->nama);
        $this->assertEqualsCanonicalizing([$kakak->id, $adik->id], $sari->santri->pluck('id')->all());

        // Dijalankan lagi: tidak ada akun ganda, password tidak berubah.
        $hash = $sari->password;
        $this->post('/admin/wali/buat-otomatis')->assertSessionHas('kredensial', []);
        $this->assertSame(2, Wali::count());
        $this->assertSame($hash, $sari->fresh()->password);

        // Adik baru dengan nomor yang sama masuk ke akun yang sudah ada.
        $baru = $this->santri($k, ['nama' => 'Bungsu', 'wa_wali' => '081211112222']);
        $this->post('/admin/wali/buat-otomatis');
        $this->assertTrue($sari->santri()->whereKey($baru->id)->exists());
        $this->get('/admin/wali')->assertOk()->assertSee('Ibu Sari');
    }

    public function test_wali_masuk_dan_hanya_melihat_anak_sendiri(): void
    {
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $anak = $this->santri($k, ['nama' => 'Anak Saya']);
        $orangLain = $this->santri($k, ['nama' => 'Anak Orang Lain']);
        $wali = Wali::create(['nama' => 'Pak Budi', 'no_hp' => '081299998888', 'password' => 'rahasia1']);
        $wali->santri()->attach($anak);

        $this->get('/wali')->assertRedirect('/wali/masuk');
        $this->post('/wali/masuk', ['no_hp' => '081299998888', 'password' => 'salah'])->assertSessionHasErrors('no_hp');
        // Nomor boleh diketik dengan format apa pun.
        $this->post('/wali/masuk', ['no_hp' => '+62 812-9999-8888', 'password' => 'rahasia1'])->assertRedirect('/wali');

        $this->get('/wali')->assertOk()->assertSee('Anak Saya')->assertDontSee('Anak Orang Lain');
        foreach (['absensi', 'perkembangan', 'spp', 'profil'] as $tab) {
            $this->get("/wali/anak/{$anak->id}?tab={$tab}")->assertOk();
        }
        $this->get("/wali/anak/{$orangLain->id}")->assertNotFound();
        $this->get("/wali/anak/{$orangLain->id}/foto")->assertNotFound();

        // Wali tidak bisa masuk ruang pengurus.
        $this->get('/dasbor')->assertRedirect('/masuk');
        $this->get('/admin/wali')->assertRedirect('/masuk');
        $this->assertNotNull($wali->fresh()->terakhir_masuk);
    }

    public function test_absensi_dan_spp_per_bulan_untuk_wali(): void
    {
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $anak = $this->santri($k);
        $wali = Wali::create(['nama' => 'Bu Ani', 'no_hp' => '081277776666', 'password' => 'rahasia1']);
        $wali->santri()->attach($anak);

        $sesi = Sesi::create(['tanggal' => '2026-11-10', 'kelompok_id' => $k->id]);
        Absensi::create(['sesi_id' => $sesi->id, 'santri_id' => $anak->id, 'status' => 'S', 'catatan' => 'Demam']);
        Tagihan::create(['santri_id' => $anak->id, 'bulan' => '2026-10', 'nominal' => 100000, 'status' => 'lunas']);
        Tagihan::create(['santri_id' => $anak->id, 'bulan' => '2026-11', 'nominal' => 100000, 'status' => 'belum']);
        Tagihan::create(['santri_id' => $anak->id, 'bulan' => '2026-12', 'nominal' => 100000, 'status' => 'belum']);
        Tagihan::create(['santri_id' => $anak->id, 'bulan' => '2026-08', 'nominal' => 100000, 'status' => 'batal']);

        $this->actingAs($wali, 'wali');
        $this->get("/wali/anak/{$anak->id}?tab=absensi&bulan=2026-11")->assertOk()->assertSee('Demam')->assertSee('November 2026');
        $this->get("/wali/anak/{$anak->id}?tab=spp")->assertOk()
            ->assertSee('2 bulan belum lunas')->assertSee('Rp200.000')
            ->assertSee('Oktober 2026')->assertDontSee('Agustus 2026');
        $this->get('/wali')->assertSee('2 bln')->assertSee('Total Tagihan')->assertSee('Rp200.000');
        $this->get('/wali/tagihan')->assertOk()->assertSee('SPP November 2026')->assertSee('Rp200.000');
        $this->get('/wali/kalender?bulan=2026-11')->assertOk()->assertSee('November 2026');
        $this->get('/wali/rapor')->assertOk();
    }

    public function test_notifikasi_keuangan_belum_dibaca_dan_info_bayar(): void
    {
        $admin = $this->admin();
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $anak = $this->santri($k, ['nama' => 'Zaid']);
        $lain = $this->santri($k, ['nama' => 'Bukan Anak']);
        $wali = Wali::create(['nama' => 'Bu Ani', 'no_hp' => '081277776666', 'password' => 'rahasia1']);
        $wali->santri()->attach($anak);
        $this->travel(1)->minutes();

        $bend = User::create(['nama' => 'Bend', 'username' => 'bend', 'password' => 'password123', 'is_bendahara' => true, 'aktif' => true]);
        foreach ([$anak, $lain] as $s) {
            $t = Tagihan::create(['santri_id' => $s->id, 'bulan' => '2026-11', 'nominal' => 100000, 'status' => 'belum']);
            $this->actingAs($bend)->post("/spp/santri/{$s->id}/bayar", ['tagihan' => [$t->id], 'tanggal' => today()->toDateString(), 'cara_bayar' => 'tunai'])->assertRedirect();
        }

        $this->actingAs($admin)->post('/admin/wali/pengaturan', ['bayar_bank' => 'BSI', 'bayar_rekening' => '7123 456 789', 'bayar_atas_nama' => 'TPAQ Al-Hijrah', 'portal_wa_admin' => '081311112222'])
            ->assertRedirect('/admin/wali');

        $this->actingAs($wali, 'wali');
        $this->get('/wali')->assertSee('titik-merah', false);
        $this->get('/wali/info?tab=keuangan')->assertOk()
            ->assertSee('Zaid sebesar Rp100.000')->assertDontSee('Bukan Anak')->assertSee('notif baru', false);
        // Setelah dibuka, tanda belum dibaca hilang.
        $this->get('/wali/info?tab=keuangan')->assertDontSee('notif baru', false)->assertDontSee('titik-merah', false);
        $this->get('/wali/riwayat')->assertOk()->assertSee('Zaid')->assertDontSee('Bukan Anak');
        $this->get('/wali/profil')->assertOk()->assertSee('7123 456 789')->assertSee('wa.me/6281311112222', false);
        $this->get('/wali/tagihan')->assertOk()->assertSee('Semua SPP sudah lunas');
    }

    public function test_pengumuman_wali_tidak_tampil_di_publik_dan_internal_tidak_tampil_di_wali(): void
    {
        $wali = Wali::create(['nama' => 'Bu Ani', 'no_hp' => '081277776666', 'password' => 'rahasia1']);
        $buat = fn ($judul, $sasaran) => Pengumuman::create(['judul' => $judul, 'isi' => 'Isi', 'sasaran' => $sasaran, 'status' => 'terbit', 'terbit_pada' => now()->subHour()]);
        $w = $buat('Info khusus wali', 'wali');
        $i = $buat('Rapat pengajar', 'internal');
        $buat('Libur nasional', 'publik');

        $this->get('/pengumuman')->assertDontSee('Info khusus wali');
        $this->get("/pengumuman/{$w->id}")->assertNotFound();

        $this->actingAs($wali, 'wali');
        $this->get('/wali/info')->assertOk()->assertSee('Info khusus wali')->assertSee('Libur nasional')->assertDontSee('Rapat pengajar');
        $this->get("/wali/info/{$w->id}")->assertOk();
        $this->get("/wali/info/{$i->id}")->assertNotFound();
    }

    public function test_akun_nonaktif_keluar_dan_reset_password(): void
    {
        $admin = $this->admin();
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $anak = $this->santri($k);
        $wali = Wali::create(['nama' => 'Bu Ani', 'no_hp' => '081277776666', 'password' => 'rahasia1']);
        $wali->santri()->attach($anak);

        $this->actingAs($admin)->put("/admin/wali/{$wali->id}", ['nama' => 'Bu Ani', 'no_hp' => '081277776666', 'santri' => [$anak->id]])
            ->assertRedirect('/admin/wali');
        $this->assertFalse($wali->fresh()->aktif);
        $this->post('/wali/masuk', ['no_hp' => '081277776666', 'password' => 'rahasia1'])->assertSessionHasErrors('no_hp');
        $this->actingAs($wali->fresh(), 'wali')->get('/wali')->assertRedirect('/wali/masuk');

        $this->actingAs($admin)->put("/admin/wali/{$wali->id}", ['nama' => 'Bu Ani', 'no_hp' => '081277776666', 'santri' => [$anak->id], 'aktif' => 1]);
        $r = $this->post("/admin/wali/{$wali->id}/reset");
        $baru = session('kredensial')[0]['password'];
        $r->assertRedirect();
        $this->assertStringContainsString('wa.me/6281277776666', session('kredensial')[0]['wa']);
        auth('wali')->logout();
        $this->post('/wali/masuk', ['no_hp' => '081277776666', 'password' => $baru])->assertRedirect('/wali');

        // Wali bisa ganti passwordnya sendiri.
        $this->post('/wali/password', ['password_lama' => $baru, 'password' => 'baru123', 'password_confirmation' => 'baru123'])->assertRedirect('/wali/profil');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('baru123', $wali->fresh()->password));
    }

    public function test_tambah_manual_dan_berkas_aplikasi(): void
    {
        $k = Kelompok::create(['nama' => 'A', 'program' => 'Pembinaan Akhlak']);
        $anak = $this->santri($k);
        $this->actingAs($this->admin());
        $this->get('/admin/wali/tambah')->assertOk();
        $this->post('/admin/wali', ['nama' => 'Pak Ali', 'no_hp' => '0812', 'santri' => [$anak->id]])->assertSessionHasErrors('no_hp');
        $this->post('/admin/wali', ['nama' => 'Pak Ali', 'no_hp' => '081244445555'])->assertSessionHasErrors('santri');
        $this->post('/admin/wali', ['nama' => 'Pak Ali', 'no_hp' => '081244445555', 'santri' => [$anak->id]])->assertRedirect('/admin/wali');
        $this->assertSame('6281244445555', Wali::first()->no_hp);
        $this->get('/admin/wali/'.Wali::first()->id.'/ubah')->assertOk();

        // Berkas PWA ada dan manifest sah.
        $m = json_decode(file_get_contents(public_path('manifest-wali.webmanifest')), true);
        $this->assertSame('/wali', $m['scope']);
        foreach ($m['icons'] as $ikon) {
            $this->assertFileExists(public_path(ltrim($ikon['src'], '/')));
        }
        $this->assertFileExists(public_path('sw-wali.js'));
        $this->get('/wali/masuk')->assertOk()->assertSee('manifest-wali.webmanifest');
    }
}

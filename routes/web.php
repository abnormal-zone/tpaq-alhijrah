<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Admin\AkunWaliController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\HalamanController;
use App\Http\Controllers\Admin\KelompokController;
use App\Http\Controllers\Admin\LiburController;
use App\Http\Controllers\Admin\PendaftarController;
use App\Http\Controllers\Admin\KehadiranUstadzController;
use App\Http\Controllers\Admin\GajiController;
use App\Http\Controllers\Admin\KeuanganController;
use App\Http\Controllers\KehadiranController;
use App\Http\Controllers\Admin\PesanWaController;
use App\Http\Controllers\PerkembanganController;
use App\Http\Controllers\Admin\PengumumanController;
use App\Http\Controllers\Admin\ImporSantriController;
use App\Http\Controllers\Admin\SantriController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\SppController;
use App\Http\Controllers\Wali\AuthController as WaliAuthController;
use App\Http\Controllers\Wali\PortalController as WaliPortalController;
use Illuminate\Support\Facades\Route;

// Situs publik
Route::get('/', [PublikController::class, 'beranda'])->name('beranda');
Route::get('/tentang', [PublikController::class, 'halaman'])->defaults('slug', 'tentang')->name('tentang');
Route::get('/pendaftaran', [PublikController::class, 'halaman'])->defaults('slug', 'pendaftaran')->name('pendaftaran');
Route::get('/daftar', [PendaftaranController::class, 'form'])->name('daftar');
Route::post('/daftar', [PendaftaranController::class, 'kirim'])->middleware('throttle:20,60')->name('daftar.kirim');
Route::get('/daftar/terkirim', [PendaftaranController::class, 'terkirim'])->name('daftar.terkirim');
Route::get('/tata-tertib', [PublikController::class, 'halaman'])->defaults('slug', 'tata-tertib')->name('tata-tertib');
Route::get('/kontak', [PublikController::class, 'kontak'])->name('kontak');
Route::get('/pengumuman', [PublikController::class, 'pengumuman'])->name('pengumuman');
Route::get('/pengumuman/{pengumuman}', [PublikController::class, 'pengumumanDetail'])->name('pengumuman.detail');
Route::get('/gambar/pengumuman/{pengumuman}', [PublikController::class, 'gambarPengumuman'])->name('pengumuman.gambar');

// Pemasangan awal: membuat akun admin pertama
Route::get('/pasang', [SetupController::class, 'form'])->name('pasang');
Route::post('/pasang', [SetupController::class, 'simpan'])->middleware('throttle:5,1');

// Login
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk']);
});
Route::post('/keluar', [AuthController::class, 'keluar'])->middleware('auth:web')->name('keluar');

// Portal wali santri (aplikasi PWA, bisa dipasang di HP). Hanya baca, hanya data anak sendiri.
Route::prefix('wali')->name('wali.')->group(function () {
    Route::middleware('guest:wali')->group(function () {
        Route::get('/masuk', [WaliAuthController::class, 'form'])->name('masuk');
        Route::post('/masuk', [WaliAuthController::class, 'masuk'])->middleware('throttle:30,1');
    });
    Route::middleware(['auth:wali', 'wali.aktif'])->group(function () {
        Route::get('/', [WaliPortalController::class, 'beranda'])->name('beranda');
        Route::get('/anak/{santri}', [WaliPortalController::class, 'anakDetail'])->name('anak');
        Route::get('/anak/{santri}/foto', [WaliPortalController::class, 'foto'])->name('foto');
        Route::get('/tagihan', [WaliPortalController::class, 'tagihan'])->name('tagihan');
        Route::get('/riwayat', [WaliPortalController::class, 'riwayat'])->name('riwayat');
        Route::get('/kalender', [WaliPortalController::class, 'kalender'])->name('kalender');
        Route::get('/rapor', [WaliPortalController::class, 'rapor'])->name('rapor');
        Route::get('/info', [WaliPortalController::class, 'info'])->name('info');
        Route::get('/info/{pengumuman}', [WaliPortalController::class, 'infoDetail'])->name('info.detail');
        Route::get('/profil', [WaliAuthController::class, 'profil'])->name('profil');
        Route::get('/password', [WaliAuthController::class, 'formPassword'])->name('password');
        Route::post('/password', [WaliAuthController::class, 'gantiPassword'])->middleware('throttle:10,1');
        Route::post('/keluar', [WaliAuthController::class, 'keluar'])->name('keluar');
    });
});

Route::middleware(['auth:web', 'peran:admin,ustadz,bendahara'])->group(function () {
    Route::get('/dasbor', [DasborController::class, 'index'])->name('dasbor');
    Route::get('/akun/password', [AuthController::class, 'formPassword'])->name('password');
    Route::post('/akun/password', [AuthController::class, 'gantiPassword']);
    Route::get('/info/{pengumuman}', [DasborController::class, 'pengumuman'])->name('info.detail');

    // Absensi: ustadz (kelompok sendiri) dan admin
    Route::middleware('peran:admin,ustadz')->prefix('absensi')->name('absensi.')->group(function () {
        Route::get('/', [AbsensiController::class, 'index'])->name('index');
        Route::get('/kelompok/{kelompok}', [AbsensiController::class, 'form'])->name('form');
        Route::post('/kelompok/{kelompok}', [AbsensiController::class, 'simpan'])->name('simpan');
        Route::get('/rekap/kelompok/{kelompok}', [AbsensiController::class, 'rekapKelompok'])->name('rekap.kelompok');
        Route::get('/rekap/santri/{santri}', [AbsensiController::class, 'rekapSantri'])->name('rekap.santri');
    });

    // Absen kehadiran ustadz sendiri (berbasis lokasi)
    Route::middleware('peran:ustadz')->prefix('kehadiran')->name('kehadiran.')->group(function () {
        Route::get('/', [KehadiranController::class, 'index'])->name('index');
        Route::post('/', [KehadiranController::class, 'hadir'])->middleware('throttle:20,1')->name('hadir');
    });

    // Perkembangan belajar: ustadz (kelompok sendiri) dan admin
    Route::middleware('peran:admin,ustadz')->prefix('perkembangan')->name('perkembangan.')->group(function () {
        Route::get('/', [PerkembanganController::class, 'index'])->name('index');
        Route::get('/kelompok/{kelompok}', [PerkembanganController::class, 'form'])->name('form');
        Route::post('/kelompok/{kelompok}', [PerkembanganController::class, 'simpan'])->name('simpan');
    });

    // Panel Keuangan: ringkasan kas, kas lain-lain, laporan (admin)
    Route::middleware('peran:admin')->prefix('keuangan')->name('keuangan.')->group(function () {
        Route::get('/', [KeuanganController::class, 'index'])->name('index');
        Route::post('/saldo-awal', [KeuanganController::class, 'saldoAwal'])->name('saldo');
        Route::get('/kas', [KeuanganController::class, 'kas'])->name('kas');
        Route::post('/kas', [KeuanganController::class, 'simpanKas'])->name('kas.simpan');
        Route::delete('/kas/{transaksi}', [KeuanganController::class, 'hapusKas'])->name('kas.hapus');
        Route::get('/kas/{transaksi}/nota', [KeuanganController::class, 'bukti'])->name('kas.bukti');
        Route::get('/laporan', [KeuanganController::class, 'laporan'])->name('laporan');
        Route::get('/laporan/excel', [KeuanganController::class, 'excel'])->name('excel');
    });

    // SPP: bendahara dan admin
    Route::middleware('peran:admin,bendahara')->prefix('spp')->name('spp.')->group(function () {
        Route::get('/', [SppController::class, 'index'])->name('index');
        Route::get('/santri/{santri}', [SppController::class, 'santri'])->name('santri');
        Route::post('/santri/{santri}/bayar', [SppController::class, 'bayar'])->name('bayar');
        Route::post('/santri/{santri}/tagihan', [SppController::class, 'tambahTagihan'])->name('tagihan.tambah');
        Route::get('/pembayaran/{pembayaran}', [SppController::class, 'pembayaran'])->name('pembayaran');
        Route::get('/pembayaran/{pembayaran}/bukti', [SppController::class, 'bukti'])->name('bukti');
        Route::post('/pembayaran/{pembayaran}/batal', [SppController::class, 'batal'])->name('batal');
        Route::post('/tagihan/{tagihan}/batal', [SppController::class, 'batalTagihan'])->name('tagihan.batal');
        Route::get('/tunggakan', [SppController::class, 'tunggakan'])->name('tunggakan');
        Route::get('/laporan', [SppController::class, 'laporan'])->name('laporan');
        Route::post('/buat-tagihan', [SppController::class, 'buatTagihan'])->name('buat-tagihan');
    });

    // Admin
    Route::middleware('peran:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('gaji', [GajiController::class, 'index'])->name('gaji.index');
        Route::post('gaji/{bulan}', [GajiController::class, 'simpan'])->name('gaji.simpan');
        Route::post('gaji/{bulan}/kunci', [GajiController::class, 'kunci'])->name('gaji.kunci');
        Route::post('gaji/{bulan}/buka', [GajiController::class, 'bukaKunci'])->name('gaji.buka');
        Route::get('gaji/{bulan}/excel', [GajiController::class, 'excel'])->name('gaji.excel');
        Route::get('gaji/{bulan}/slip/{user}', [GajiController::class, 'slip'])->name('gaji.slip');
        Route::post('gaji/bayar/{gaji}', [GajiController::class, 'bayar'])->name('gaji.bayar');
        Route::get('kehadiran-ustadz', [KehadiranUstadzController::class, 'index'])->name('kehadiran.index');
        Route::post('kehadiran-ustadz/koreksi', [KehadiranUstadzController::class, 'koreksi'])->name('kehadiran.koreksi');
        Route::post('kehadiran-ustadz/pengaturan', [KehadiranUstadzController::class, 'pengaturan'])->name('kehadiran.pengaturan');
        Route::get('pesan', [PesanWaController::class, 'index'])->name('pesan.index');
        Route::get('pesan/buat', [PesanWaController::class, 'create'])->name('pesan.create');
        Route::post('pesan', [PesanWaController::class, 'store'])->name('pesan.store');
        Route::get('pesan/{pesan}', [PesanWaController::class, 'show'])->name('pesan.show');
        Route::delete('pesan/{pesan}', [PesanWaController::class, 'destroy'])->name('pesan.destroy');
        Route::post('pesan/{pesan}/penerima/{penerima}', [PesanWaController::class, 'tandai'])->name('pesan.tandai');
        Route::get('pendaftar', [PendaftarController::class, 'index'])->name('pendaftar.index');
        Route::get('pendaftar/{pendaftar}', [PendaftarController::class, 'show'])->name('pendaftar.show');
        Route::get('pendaftar/{pendaftar}/foto', [PendaftarController::class, 'foto'])->name('pendaftar.foto');
        Route::post('pendaftar/{pendaftar}/terima', [PendaftarController::class, 'terima'])->name('pendaftar.terima');
        Route::post('pendaftar/{pendaftar}/tolak', [PendaftarController::class, 'tolak'])->name('pendaftar.tolak');
        Route::get('wali', [AkunWaliController::class, 'index'])->name('wali.index');
        Route::post('wali/pengaturan', [AkunWaliController::class, 'pengaturan'])->name('wali.pengaturan');
        Route::post('wali/buat-otomatis', [AkunWaliController::class, 'buatOtomatis'])->name('wali.otomatis');
        Route::get('wali/tambah', [AkunWaliController::class, 'create'])->name('wali.create');
        Route::post('wali', [AkunWaliController::class, 'store'])->name('wali.store');
        Route::get('wali/{wali}/ubah', [AkunWaliController::class, 'edit'])->name('wali.edit');
        Route::put('wali/{wali}', [AkunWaliController::class, 'update'])->name('wali.update');
        Route::post('wali/{wali}/reset', [AkunWaliController::class, 'resetPassword'])->name('wali.reset');
        Route::get('santri-impor', [ImporSantriController::class, 'form'])->name('santri.impor');
        Route::get('santri-impor/template', [ImporSantriController::class, 'template'])->name('santri.impor.template');
        Route::post('santri-impor', [ImporSantriController::class, 'pratinjau'])->name('santri.impor.pratinjau');
        Route::post('santri-impor/simpan', [ImporSantriController::class, 'simpan'])->name('santri.impor.simpan');
        Route::resource('santri', SantriController::class)->except(['destroy'])->parameters(['santri' => 'santri']);
        Route::post('santri/{santri}/pindah', [SantriController::class, 'pindah'])->name('santri.pindah');
        Route::get('santri/{santri}/foto', [SantriController::class, 'foto'])->name('santri.foto');
        Route::resource('kelompok', KelompokController::class)->except(['destroy', 'show'])->parameters(['kelompok' => 'kelompok']);
        Route::resource('user', UserController::class)->except(['destroy', 'show'])->parameters(['user' => 'user']);
        Route::resource('pengumuman', PengumumanController::class)->except(['show'])->parameters(['pengumuman' => 'pengumuman']);
        Route::get('halaman', [HalamanController::class, 'index'])->name('halaman.index');
        Route::get('halaman/{slug}', [HalamanController::class, 'edit'])->name('halaman.edit');
        Route::put('halaman/{slug}', [HalamanController::class, 'update'])->name('halaman.update');
        Route::get('libur', [LiburController::class, 'index'])->name('libur.index');
        Route::post('libur', [LiburController::class, 'store'])->name('libur.store');
        Route::delete('libur/{libur}', [LiburController::class, 'destroy'])->name('libur.destroy');
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');
    });
});

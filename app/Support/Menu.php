<?php

namespace App\Support;

use App\Models\Pendaftar;
use App\Models\User;

/**
 * Menu ruang pengurus, dikelompokkan per kategori. Tiap kategori tampil sebagai satu menu;
 * isinya tampil sebagai tab di atas halaman. Satu tempat untuk mengatur semuanya.
 */
class Menu
{
    /** [label, ikon, [[rute, label tab, awalan nama rute yang membuatnya aktif, peran]]] */
    private static function daftar(): array
    {
        return [
            ['Dasbor', 'rumah', [['dasbor', 'Dasbor', ['dasbor', 'info.'], ['admin', 'ustadz', 'bendahara']]]],
            ['Pembelajaran', 'buku', [
                ['absensi.index', 'Absensi santri', ['absensi.'], ['admin', 'ustadz']],
                ['perkembangan.index', 'Perkembangan', ['perkembangan.'], ['admin', 'ustadz']],
                ['admin.kelompok.index', 'Kelompok', ['admin.kelompok.'], ['admin']],
            ]],
            ['Absen saya', 'lokasi', [['kehadiran.index', 'Absen saya', ['kehadiran.'], ['ustadz']]]],
            ['Keuangan', 'dompet', [
                ['keuangan.index', 'Ringkasan', ['keuangan.index', 'keuangan.laporan', 'keuangan.excel'], ['admin']],
                ['spp.index', 'SPP', ['spp.'], ['admin', 'bendahara']],
                ['admin.gaji.index', 'Gaji ustadz', ['admin.gaji.'], ['admin']],
                ['keuangan.kas', 'Kas lain-lain', ['keuangan.kas'], ['admin']],
            ]],
            ['Santri', 'pengguna', [
                ['admin.santri.index', 'Data santri', ['admin.santri.'], ['admin']],
                ['admin.pendaftar.index', 'Pendaftar', ['admin.pendaftar.'], ['admin']],
                ['admin.wali.index', 'Akun wali', ['admin.wali.'], ['admin']],
            ]],
            ['Pengurus', 'kelompok', [
                ['admin.kehadiran.index', 'Kehadiran ustadz', ['admin.kehadiran.'], ['admin']],
                ['admin.user.index', 'Akun', ['admin.user.'], ['admin']],
            ]],
            ['Informasi', 'toa', [
                ['admin.pesan.index', 'Pesan WhatsApp', ['admin.pesan.'], ['admin']],
                ['admin.pengumuman.index', 'Pengumuman', ['admin.pengumuman.'], ['admin']],
                ['admin.halaman.index', 'Halaman situs', ['admin.halaman.'], ['admin']],
            ]],
            ['Pengaturan', 'kunci', [
                ['admin.libur.index', 'Bulan libur', ['admin.libur.'], ['admin']],
                ['admin.audit.index', 'Log audit', ['admin.audit.'], ['admin']],
                ['password', 'Ganti password', ['password'], ['admin']],
            ]],
        ];
    }

    /** Kategori yang boleh dilihat pengguna, dengan tab dan status aktifnya. */
    public static function untuk(User $u, string $rute): array
    {
        $baru = $u->is_admin ? Pendaftar::where('status', 'baru')->count() : 0;
        $hasil = [];
        foreach (self::daftar() as [$label, $ikon, $item]) {
            $tab = [];
            foreach ($item as [$r, $l, $awalan, $peran]) {
                if (! $u->punyaPeran(...$peran)) {
                    continue;
                }
                $aktif = collect($awalan)->contains(fn ($a) => $rute === $a || (str_ends_with($a, '.') && str_starts_with($rute, $a)) || str_starts_with($rute, $a.'.'));
                $tab[] = ['rute' => $r, 'label' => $l, 'aktif' => $aktif, 'angka' => $r === 'admin.pendaftar.index' ? $baru : 0];
            }
            if (! $tab) {
                continue;
            }
            // Bendahara tanpa peran admin: kategori Keuangan berisi SPP saja, beri nama SPP.
            $nama = count($tab) === 1 && $label === 'Keuangan' ? 'SPP' : $label;
            $hasil[] = [
                'label' => $nama,
                'ikon' => $ikon,
                'rute' => $tab[0]['rute'],
                'aktif' => collect($tab)->contains('aktif', true),
                'angka' => collect($tab)->sum('angka'),
                'tab' => $tab,
            ];
        }

        return $hasil;
    }
}

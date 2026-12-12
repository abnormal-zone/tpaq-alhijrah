<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    public const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public static function rupiah(int|float|null $n): string
    {
        return 'Rp'.number_format((int) $n, 0, ',', '.');
    }

    /** "Ustadz Ahmad Fauzi" menjadi "AF". */
    public static function inisial(?string $nama): string
    {
        $nama = preg_replace('/^(Ustadzah?|Bapak|Ibu)\s+/i', '', (string) $nama);

        return collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)
            ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    }

    /** "2026-12" menjadi "Desember 2026". */
    public static function bulan(?string $ym): string
    {
        if (! $ym || ! preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
            return (string) $ym;
        }

        return self::BULAN[(int) $m[2]].' '.$m[1];
    }

    public static function tanggal($tgl, bool $denganHari = false): string
    {
        if (! $tgl) {
            return '-';
        }
        $c = $tgl instanceof Carbon ? $tgl : Carbon::parse($tgl);
        $teks = $c->day.' '.self::BULAN[$c->month].' '.$c->year;

        return $denganHari ? self::HARI[$c->dayOfWeek].', '.$teks : $teks;
    }

    /** Daftar bulan YYYY-MM dari $dari sampai $sampai (inklusif). */
    public static function rentangBulan(string $dari, string $sampai): array
    {
        $hasil = [];
        $c = Carbon::createFromFormat('Y-m-d', $dari.'-01')->startOfMonth();
        $akhir = Carbon::createFromFormat('Y-m-d', $sampai.'-01')->startOfMonth();
        while ($c->lte($akhir)) {
            $hasil[] = $c->format('Y-m');
            $c->addMonth();
        }

        return $hasil;
    }
}

<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Kelompok;
use App\Models\Perkembangan;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Menyusun pesan WhatsApp untuk orang tua, disesuaikan per santri. */
class PesanWali
{
    public const VARIABEL = [
        'wali' => 'Nama orang tua',
        'nama' => 'Nama santri',
        'kelompok' => 'Kelompok',
        'bulan' => 'Bulan laporan',
        'hadir' => 'Jumlah hadir',
        'izin' => 'Jumlah izin',
        'sakit' => 'Jumlah sakit',
        'alpa' => 'Jumlah alpa',
        'bacaan' => 'Bacaan terakhir',
        'hafalan' => 'Hafalan terakhir',
        'catatan' => 'Catatan ustadz',
        'tunggakan' => 'SPP belum dibayar',
        'tpaq' => 'Nama TPAQ',
    ];

    public static function templatBawaan(string $jenis): string
    {
        $salam = "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nBapak/Ibu {wali}, orang tua ananda *{nama}*";
        $tutup = "\n\nJazakumullahu khairan.\n_{tpaq}_";

        return match ($jenis) {
            'laporan' => $salam." ({kelompok}).\n\nBerikut laporan belajar bulan {bulan}:\n• Kehadiran: hadir {hadir}, izin {izin}, sakit {sakit}, alpa {alpa}\n• Bacaan: {bacaan}\n• Hafalan: {hafalan}\n• Catatan ustadz: {catatan}\n\nMohon terus dampingi ananda mengaji di rumah.".$tutup,
            'tunggakan' => $salam.".\n\nKami mengingatkan SPP yang belum dibayar: {tunggakan}.\nPembayaran paling lambat tanggal 28 setiap bulan. Abaikan pesan ini jika sudah membayar.".$tutup,
            default => $salam.".\n\nTulis pengumuman di sini.".$tutup,
        };
    }

    /** Santri yang dituju: semua aktif, satu kelompok, atau yang menunggak. */
    public static function sasaran(string $sasaran): Collection
    {
        if (str_starts_with($sasaran, 'kelompok:')) {
            $k = Kelompok::find((int) substr($sasaran, 9));

            return $k ? $k->anggotaPada(today()->toDateString()) : collect();
        }

        $q = Santri::where('status', 'aktif')->orderBy('nama');
        if ($sasaran === 'menunggak') {
            $q->whereHas('tagihan', fn ($t) => $t->where('status', 'belum'));
        }

        return $q->get();
    }

    /** Ubah {variabel} menjadi data santri. Data yang tidak dipakai di templat tidak dihitung. */
    public static function isi(string $templat, Santri $s, ?string $bulan): string
    {
        $bulan = $bulan ?: today()->format('Y-m');
        $pakai = fn ($v) => str_contains($templat, '{'.$v.'}');
        $nilai = [
            // "Bapak/Ibu Bapak Ahmad" dihindari: buang sapaan yang sudah tertulis di data.
            'wali' => trim(preg_replace('~^(?:(?:bapak|ibu|bpk|bu|pak)(?:[./]|\s)+)+~i', '', $s->nama_ayah ?: ($s->nama_ibu ?: ($s->nama_wali ?: '')))),
            'nama' => $s->nama,
            'kelompok' => $pakai('kelompok') ? ($s->keanggotaanAktif?->kelompok?->nama ?? '-') : '',
            'bulan' => Format::bulan($bulan),
            'tpaq' => config('tpaq.nama_pendek'),
        ];

        if ($pakai('hadir') || $pakai('izin') || $pakai('sakit') || $pakai('alpa')) {
            $awal = Carbon::parse($bulan.'-01');
            $hitung = Absensi::where('santri_id', $s->id)
                ->whereHas('sesi', fn ($q) => $q->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()]))
                ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
            foreach (['H' => 'hadir', 'I' => 'izin', 'S' => 'sakit', 'A' => 'alpa'] as $k => $v) {
                $nilai[$v] = (string) ($hitung[$k] ?? 0);
            }
        }

        if ($pakai('bacaan') || $pakai('hafalan') || $pakai('catatan')) {
            $akhir = Carbon::parse($bulan.'-01')->endOfMonth()->toDateString();
            $catatan = Perkembangan::where('santri_id', $s->id)->where('tanggal', '<=', $akhir)->orderByDesc('tanggal')->limit(10)->get();
            foreach (['bacaan', 'hafalan', 'catatan'] as $v) {
                $nilai[$v] = $catatan->firstWhere($v, '!=', null)?->$v ?? '-';
            }
        }

        if ($pakai('tunggakan')) {
            $t = Tagihan::where('santri_id', $s->id)->where('status', 'belum')->orderBy('bulan')->get();
            $nilai['tunggakan'] = $t->isEmpty() ? 'tidak ada'
                : $t->map(fn ($x) => Format::bulan($x->bulan))->implode(', ').' (total '.Format::rupiah($t->sum('nominal')).')';
        }

        $hasil = preg_replace_callback('/\{(\w+)\}/', fn ($m) => array_key_exists($m[1], $nilai) ? $nilai[$m[1]] : $m[0], $templat);

        // "Bapak/Ibu , orang tua" saat nama wali kosong.
        return str_replace('Bapak/Ibu ,', 'Bapak/Ibu,', $hasil);
    }

    /** 0812xxxx atau 812xxxx menjadi 62812xxxx. Null bila tidak masuk akal. */
    public static function nomor(?string $wa): ?string
    {
        $d = preg_replace('/\D/', '', (string) $wa);
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62'.$d;
        }

        return strlen($d) >= 10 && strlen($d) <= 15 ? $d : null;
    }
}

<?php

namespace App\Services;

use App\Models\Gaji;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\TransaksiKas;
use Carbon\Carbon;

/**
 * Buku kas TPAQ. SPP diambil dari pembayaran (tanggal bayar), gaji dari rekap gaji (tanggal dibayar),
 * selebihnya dari transaksi kas manual. Saldo awal diisi sekali pada bulan mulai pembukuan.
 */
class Kas
{
    public static function mulai(): string
    {
        return Pengaturan::ambil('kas_mulai') ?: today()->format('Y-m');
    }

    /** Arus kas antara dua tanggal (termasuk awal, tidak termasuk akhir). */
    public static function arus(string $dari, string $sampai): array
    {
        $spp = (int) Pembayaran::where('dibatalkan', false)->where('tanggal', '>=', $dari)->where('tanggal', '<', $sampai)->sum('jumlah');
        $lain = TransaksiKas::where('tanggal', '>=', $dari)->where('tanggal', '<', $sampai)
            ->selectRaw('jenis, sum(nominal) as n')->groupBy('jenis')->pluck('n', 'jenis');
        $gaji = Gaji::whereNotNull('dibayar_pada')->where('dibayar_pada', '>=', $dari.' 00:00:00')->where('dibayar_pada', '<', $sampai.' 00:00:00')->get()->sum('total');

        return [
            'spp' => $spp,
            'masuk_lain' => (int) ($lain['masuk'] ?? 0),
            'gaji' => (int) $gaji,
            'keluar_lain' => (int) ($lain['keluar'] ?? 0),
        ];
    }

    public static function bulan(string $bulan): array
    {
        $mulai = self::mulai();
        $awalBulan = Carbon::parse($bulan.'-01');
        $saldoAwal = (int) Pengaturan::ambil('kas_saldo_awal');
        if ($bulan > $mulai) {
            $a = self::arus($mulai.'-01', $awalBulan->toDateString());
            $saldoAwal += $a['spp'] + $a['masuk_lain'] - $a['gaji'] - $a['keluar_lain'];
        }
        $b = self::arus($awalBulan->toDateString(), $awalBulan->copy()->addMonth()->toDateString());
        $masuk = $b['spp'] + $b['masuk_lain'];
        $keluar = $b['gaji'] + $b['keluar_lain'];

        return $b + [
            'bulan' => $bulan,
            'sebelum_mulai' => $bulan < $mulai,
            'saldo_awal' => $saldoAwal,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'saldo_akhir' => $saldoAwal + $masuk - $keluar,
        ];
    }
}

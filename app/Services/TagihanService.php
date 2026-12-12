<?php

namespace App\Services;

use App\Models\BulanLibur;
use App\Models\Santri;
use App\Models\Tagihan;
use Carbon\Carbon;

class TagihanService
{
    /**
     * Membuat tagihan SPP untuk satu bulan.
     *
     * Aturan:
     * - Hanya santri berstatus Aktif. Santri Cuti tidak ditagih.
     * - Bulan yang ditandai libur penuh tidak ditagih.
     * - Santri yang masuk setelah tanggal 1 bulan itu mulai ditagih bulan berikutnya.
     * - Aman dijalankan berulang. Tagihan yang sudah ada tidak dibuat dua kali.
     *
     * @return array{dibuat:int, libur:bool}
     */
    public function buatUntukBulan(string $bulan): array
    {
        if (BulanLibur::where('bulan', $bulan)->exists()) {
            return ['dibuat' => 0, 'libur' => true];
        }

        $awalBulan = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->toDateString();
        $nominal = (int) config('tpaq.nominal_spp');
        $dibuat = 0;

        Santri::aktif()
            ->where('tanggal_masuk', '<=', $awalBulan)
            ->whereDoesntHave('tagihan', fn ($q) => $q->where('bulan', $bulan))
            ->orderBy('id')
            ->each(function (Santri $s) use ($bulan, $nominal, &$dibuat) {
                Tagihan::firstOrCreate(
                    ['santri_id' => $s->id, 'bulan' => $bulan],
                    ['nominal' => $nominal, 'status' => 'belum']
                );
                $dibuat++;
            });

        return ['dibuat' => $dibuat, 'libur' => false];
    }

    /** Membatalkan tagihan yang belum lunas pada bulan yang baru ditandai libur. */
    public function batalkanKarenaLibur(string $bulan): int
    {
        $n = 0;
        Tagihan::where('bulan', $bulan)->belum()->each(function (Tagihan $t) use (&$n) {
            $t->keteranganAudit = 'Bulan libur';
            $t->update(['status' => 'batal', 'alasan_batal' => 'Bulan libur']);
            $n++;
        });

        return $n;
    }
}

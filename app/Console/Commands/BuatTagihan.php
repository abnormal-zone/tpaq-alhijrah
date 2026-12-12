<?php

namespace App\Console\Commands;

use App\Services\TagihanService;
use App\Support\Format;
use Illuminate\Console\Command;

class BuatTagihan extends Command
{
    protected $signature = 'spp:buat-tagihan {bulan? : Format YYYY-MM, kosong berarti bulan ini}';

    protected $description = 'Membuat tagihan SPP bulanan untuk santri aktif';

    public function handle(TagihanService $service): int
    {
        $bulan = $this->argument('bulan') ?: now('Asia/Makassar')->format('Y-m');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $this->error('Format bulan harus YYYY-MM.');

            return self::FAILURE;
        }

        $hasil = $service->buatUntukBulan($bulan);
        if ($hasil['libur']) {
            $this->info(Format::bulan($bulan).' ditandai libur. Tidak ada tagihan.');
        } else {
            $this->info($hasil['dibuat'].' tagihan dibuat untuk '.Format::bulan($bulan).'.');
        }

        return self::SUCCESS;
    }
}

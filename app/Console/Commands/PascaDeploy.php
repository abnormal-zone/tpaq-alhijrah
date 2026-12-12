<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Hosting tanpa SSH: GitHub Actions mengunggah file penanda storage/app/deploy-pending.
 * Cron menjalankan perintah ini setiap menit. Jika penanda ada, migrasi dan cache dijalankan sekali.
 */
class PascaDeploy extends Command
{
    protected $signature = 'tpaq:pasca-deploy {--paksa : Jalankan walau tidak ada penanda}';

    protected $description = 'Menjalankan migrasi dan cache setelah kode baru diunggah';

    public function handle(): int
    {
        $penanda = storage_path('app/deploy-pending');
        if (! $this->option('paksa') && ! file_exists($penanda)) {
            return self::SUCCESS;
        }

        $versi = file_exists($penanda) ? trim((string) file_get_contents($penanda)) : 'manual';
        // Hapus penanda lebih dulu supaya tidak dijalankan dua kali bersamaan.
        @unlink($penanda);

        try {
            Artisan::call('optimize:clear');
            Artisan::call('migrate', ['--force' => true]);
            $hasilMigrasi = trim(Artisan::output());
            Artisan::call('optimize');
            Log::info('Pasca-deploy selesai untuk versi '.$versi, ['migrasi' => $hasilMigrasi]);
            $this->info('Pasca-deploy selesai ('.$versi.').');
        } catch (\Throwable $e) {
            // Kembalikan penanda supaya dicoba lagi menit berikutnya.
            file_put_contents($penanda, $versi);
            Log::error('Pasca-deploy gagal: '.$e->getMessage());
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

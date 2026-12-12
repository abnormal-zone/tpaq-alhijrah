<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Backup database ke storage/app/backup sebagai file .sql.gz.
 * Ditulis dengan PHP murni karena hosting bersama sering mematikan exec() dan mysqldump.
 * Salinan ke luar hosting diambil oleh GitHub Actions (lihat .github/workflows/backup.yml).
 */
class BackupDatabase extends Command
{
    protected $signature = 'tpaq:backup {--simpan=30 : Jumlah salinan terakhir yang disimpan}';

    protected $description = 'Membuat backup database harian';

    public function handle(): int
    {
        $folder = storage_path('app/backup');
        if (! is_dir($folder)) {
            mkdir($folder, 0750, true);
        }

        $koneksi = DB::connection();
        $nama = 'tpaq-'.now()->format('Ymd-His').'.sql.gz';
        $path = $folder.DIRECTORY_SEPARATOR.$nama;

        if ($koneksi->getDriverName() === 'sqlite') {
            $this->backupSqlite($koneksi->getDatabaseName(), $path);
        } else {
            $this->backupMysql($path);
        }

        $this->bersihkan($folder, (int) $this->option('simpan'));
        $this->info('Backup dibuat: '.$nama.' ('.round(filesize($path) / 1024).' KB)');

        return self::SUCCESS;
    }

    private function backupSqlite(string $db, string $path): void
    {
        $gz = gzopen($path, 'wb9');
        gzwrite($gz, file_get_contents($db));
        gzclose($gz);
    }

    private function backupMysql(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $gz = gzopen($path, 'wb6');
        gzwrite($gz, "-- Backup TPAQ Al-Hijrah ".now()->toDateTimeString()."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tabel = array_map(fn ($r) => array_values((array) $r)[0], DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'));

        foreach ($tabel as $t) {
            // Tabel sementara cukup strukturnya saja.
            $buatSaja = in_array($t, ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'], true);
            $create = (array) DB::selectOne('SHOW CREATE TABLE `'.$t.'`');
            gzwrite($gz, "DROP TABLE IF EXISTS `$t`;\n".array_values($create)[1].";\n\n");
            if ($buatSaja) {
                continue;
            }

            $stmt = $pdo->query('SELECT * FROM `'.$t.'`', \PDO::FETCH_ASSOC);
            $batch = [];
            foreach ($stmt as $baris) {
                $batch[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $baris)).')';
                if (count($batch) >= 200) {
                    gzwrite($gz, $this->insert($t, $batch));
                    $batch = [];
                }
            }
            if ($batch) {
                gzwrite($gz, $this->insert($t, $batch));
            }
            gzwrite($gz, "\n");
        }

        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);
    }

    private function insert(string $t, array $batch): string
    {
        return 'INSERT INTO `'.$t."` VALUES\n".implode(",\n", $batch).";\n";
    }

    private function bersihkan(string $folder, int $simpan): void
    {
        $file = glob($folder.DIRECTORY_SEPARATOR.'tpaq-*.sql.gz') ?: [];
        rsort($file);
        foreach (array_slice($file, max(1, $simpan)) as $lama) {
            @unlink($lama);
        }
    }
}

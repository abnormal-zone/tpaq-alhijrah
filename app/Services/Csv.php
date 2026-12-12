<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV yang langsung terbuka rapi di Excel (pemisah titik koma, UTF-8 dengan BOM).
 */
class Csv
{
    public static function unduh(string $namaFile, array $header, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');
            foreach ($baris as $b) {
                fputcsv($out, array_map(fn ($v) => self::aman($v), $b), ';');
            }
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Mencegah formula injection di Excel. */
    private static function aman($v)
    {
        if (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true)) {
            return "'".$v;
        }

        return $v;
    }
}

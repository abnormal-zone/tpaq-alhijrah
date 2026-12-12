<?php

namespace App\Casts;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * Kolom DATE disimpan persis sebagai "YYYY-MM-DD" (tanpa jam),
 * supaya perbandingan tanggal sama hasilnya di MySQL dan SQLite.
 */
class Tanggal implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        return $value === null ? null : Carbon::parse($value)->startOfDay();
    }

    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return null;
        }

        return ($value instanceof \DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value))->toDateString();
    }
}

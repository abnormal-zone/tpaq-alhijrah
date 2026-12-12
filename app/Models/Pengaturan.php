<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['kunci', 'nilai'];

    public const BAWAAN = [
        'masjid_lat' => null,
        'masjid_lng' => null,
        'absen_radius' => '100',
        'absen_jam_mulai' => '16:30',
        'absen_jam_selesai' => '19:30',
    ];

    public static function semua(): array
    {
        return Cache::rememberForever('pengaturan', fn () => array_merge(self::BAWAAN, self::pluck('nilai', 'kunci')->all()));
    }

    public static function ambil(string $kunci): ?string
    {
        return self::semua()[$kunci] ?? null;
    }

    public static function simpan(array $nilai): void
    {
        foreach ($nilai as $k => $v) {
            self::updateOrCreate(['kunci' => $k], ['nilai' => $v === null ? null : (string) $v]);
        }
        Cache::forget('pengaturan');
    }
}

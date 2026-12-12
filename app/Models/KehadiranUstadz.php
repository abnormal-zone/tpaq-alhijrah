<?php

namespace App\Models;

use App\Casts\Tanggal;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KehadiranUstadz extends Model
{
    use Auditable;

    protected $table = 'kehadiran_ustadz';

    public const STATUS = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];

    protected $fillable = ['user_id', 'tanggal', 'status', 'jam', 'lat', 'lng', 'akurasi', 'jarak', 'catatan', 'dicatat_oleh'];

    public ?string $keteranganAudit = null;

    protected function casts(): array
    {
        return ['tanggal' => Tanggal::class, 'akurasi' => 'integer', 'jarak' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /** Jarak dua titik di bumi dalam meter (rumus haversine). */
    public static function jarak(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round(2 * $r * asin(min(1, sqrt($a))));
    }

    /** Hari kegiatan dalam satu bulan: Senin sampai Jumat, sampai hari ini, kecuali bulan libur. */
    public static function hariKegiatan(string $bulan): array
    {
        if (BulanLibur::where('bulan', $bulan)->exists()) {
            return [];
        }
        $hari = [];
        $t = \Carbon\Carbon::parse($bulan.'-01');
        $akhir = min($t->copy()->endOfMonth(), today());
        for (; $t <= $akhir; $t->addDay()) {
            if ($t->isWeekday()) {
                $hari[] = $t->toDateString();
            }
        }

        return $hari;
    }
}

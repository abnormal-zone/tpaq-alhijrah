<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gaji extends Model
{
    use Auditable;

    protected $table = 'gaji';

    protected $fillable = ['bulan', 'user_id', 'jumlah_hadir', 'honor_per_hadir', 'tambahan', 'potongan', 'catatan', 'dikunci_pada', 'dibayar_pada', 'diproses_oleh'];

    public ?string $keteranganAudit = null;

    protected function casts(): array
    {
        return ['dikunci_pada' => 'datetime', 'dibayar_pada' => 'datetime', 'jumlah_hadir' => 'integer', 'honor_per_hadir' => 'integer', 'tambahan' => 'integer', 'potongan' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getHonorAttribute(): int
    {
        return $this->jumlah_hadir * $this->honor_per_hadir;
    }

    public function getTotalAttribute(): int
    {
        return max(0, $this->honor + $this->tambahan - $this->potongan);
    }

    /**
     * Baris gaji satu bulan untuk semua ustadz aktif (dan yang sudah punya baris).
     * Selama belum dikunci, jumlah hadir dan honor diambil ulang dari data terbaru.
     */
    public static function rekap(string $bulan): \Illuminate\Support\Collection
    {
        $ada = self::where('bulan', $bulan)->get()->keyBy('user_id');
        $hadir = KehadiranUstadz::where('tanggal', 'like', $bulan.'%')->where('status', 'hadir')
            ->selectRaw('user_id, count(*) as n')->groupBy('user_id')->pluck('n', 'user_id');
        $ustadz = User::where('is_ustadz', true)->where(fn ($q) => $q->where('aktif', true)->orWhereIn('id', $ada->keys()))->orderBy('nama')->get();

        return $ustadz->map(function (User $u) use ($ada, $hadir, $bulan) {
            $g = $ada[$u->id] ?? new self(['bulan' => $bulan, 'user_id' => $u->id]);
            if (! $g->dikunci_pada) {
                $g->jumlah_hadir = (int) ($hadir[$u->id] ?? 0);
                $g->honor_per_hadir = (int) $u->honor_per_hadir;
            }
            $g->setRelation('user', $u);

            return $g;
        });
    }
}

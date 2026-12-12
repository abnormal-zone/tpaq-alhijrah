<?php

namespace App\Models;

use App\Casts\Tanggal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Perkembangan extends Model
{
    protected $table = 'perkembangan';

    protected $fillable = ['santri_id', 'kelompok_id', 'tanggal', 'bacaan', 'hafalan', 'catatan', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => Tanggal::class];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}

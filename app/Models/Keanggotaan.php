<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Keanggotaan extends Model
{
    protected $table = 'keanggotaan_kelompok';

    protected $fillable = ['santri_id', 'kelompok_id', 'mulai', 'selesai'];

    protected function casts(): array
    {
        return ['mulai' => \App\Casts\Tanggal::class, 'selesai' => \App\Casts\Tanggal::class];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class);
    }
}

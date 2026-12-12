<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sesi extends Model
{
    protected $table = 'sesi';

    protected $fillable = ['tanggal', 'kelompok_id', 'ustadz_id', 'diisi_oleh', 'diisi_pada'];

    protected function casts(): array
    {
        return ['tanggal' => \App\Casts\Tanggal::class, 'diisi_pada' => 'datetime'];
    }

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class);
    }

    public function ustadz(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }
}

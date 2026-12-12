<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $fillable = ['judul', 'isi', 'gambar', 'sasaran', 'status', 'terbit_pada', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['terbit_pada' => 'datetime'];
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function scopeTerbit($q, string $sasaran)
    {
        return $q->where('sasaran', $sasaran)
            ->where('status', 'terbit')
            ->where('terbit_pada', '<=', now())
            ->orderByDesc('terbit_pada');
    }
}

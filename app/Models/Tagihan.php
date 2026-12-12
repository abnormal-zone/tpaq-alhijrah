<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tagihan extends Model
{
    use Auditable;

    protected $table = 'tagihan_spp';

    protected $fillable = ['santri_id', 'bulan', 'nominal', 'status', 'alasan_batal'];

    public ?string $keteranganAudit = null;

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function pembayaran(): BelongsToMany
    {
        return $this->belongsToMany(Pembayaran::class, 'pembayaran_tagihan', 'tagihan_id', 'pembayaran_id');
    }

    public function scopeBelum($q)
    {
        return $q->where('status', 'belum');
    }

    public function getNamaBulanAttribute(): string
    {
        return \App\Support\Format::bulan($this->bulan);
    }
}

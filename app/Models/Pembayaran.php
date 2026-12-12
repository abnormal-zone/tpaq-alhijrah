<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pembayaran extends Model
{
    use Auditable;

    protected $table = 'pembayaran';

    protected $fillable = ['santri_id', 'tanggal', 'cara_bayar', 'jumlah', 'bukti', 'dicatat_oleh',
        'dibatalkan', 'alasan_batal', 'dibatalkan_oleh', 'dibatalkan_pada'];

    public ?string $keteranganAudit = null;

    protected function casts(): array
    {
        return ['tanggal' => \App\Casts\Tanggal::class, 'dibatalkan' => 'boolean', 'dibatalkan_pada' => 'datetime'];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function tagihan(): BelongsToMany
    {
        return $this->belongsToMany(Tagihan::class, 'pembayaran_tagihan', 'pembayaran_id', 'tagihan_id')->orderBy('bulan');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function scopeSah($q)
    {
        return $q->where('dibatalkan', false);
    }
}

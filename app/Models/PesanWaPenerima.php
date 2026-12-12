<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanWaPenerima extends Model
{
    protected $table = 'pesan_wa_penerima';

    protected $fillable = ['pesan_wa_id', 'santri_id', 'nama_santri', 'nomor', 'isi', 'dikirim_pada', 'dikirim_oleh'];

    protected function casts(): array
    {
        return ['dikirim_pada' => 'datetime'];
    }

    public function pesan(): BelongsTo
    {
        return $this->belongsTo(PesanWa::class, 'pesan_wa_id');
    }

    /** Tautan klik-untuk-chat WhatsApp dengan pesan yang sudah terisi. */
    public function tautanWa(): ?string
    {
        return $this->nomor ? 'https://wa.me/'.$this->nomor.'?text='.rawurlencode($this->isi) : null;
    }
}

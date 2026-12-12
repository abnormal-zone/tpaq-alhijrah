<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PesanWa extends Model
{
    protected $table = 'pesan_wa';

    public const JENIS = ['laporan' => 'Laporan perkembangan', 'pengumuman' => 'Pengumuman', 'tunggakan' => 'Pengingat SPP'];

    protected $fillable = ['judul', 'jenis', 'sasaran', 'bulan', 'templat', 'dibuat_oleh'];

    public function penerima(): HasMany
    {
        return $this->hasMany(PesanWaPenerima::class)->orderBy('nama_santri');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function kelompokId(): ?int
    {
        return str_starts_with($this->sasaran, 'kelompok:') ? (int) substr($this->sasaran, 9) : null;
    }

    public function namaSasaran(): string
    {
        return match (true) {
            $this->sasaran === 'semua' => 'Semua santri aktif',
            $this->sasaran === 'menunggak' => 'Santri yang menunggak SPP',
            default => Kelompok::find($this->kelompokId())?->nama ?? 'Kelompok',
        };
    }
}

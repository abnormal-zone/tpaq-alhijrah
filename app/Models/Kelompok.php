<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Kelompok extends Model
{
    protected $table = 'kelompok';

    protected $fillable = ['nama', 'program', 'ustadz_id', 'status'];

    public function ustadz(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }

    public function keanggotaan(): HasMany
    {
        return $this->hasMany(Keanggotaan::class);
    }

    public function sesi(): HasMany
    {
        return $this->hasMany(Sesi::class);
    }

    /** Santri aktif yang menjadi anggota kelompok ini pada tanggal tertentu. */
    public function anggotaPada(string $tanggal): Collection
    {
        return Santri::query()
            ->where('status', 'aktif')
            ->whereHas('keanggotaan', function ($q) use ($tanggal) {
                $q->where('kelompok_id', $this->id)
                    ->where('mulai', '<=', $tanggal)
                    ->where(fn ($q) => $q->whereNull('selesai')->orWhere('selesai', '>=', $tanggal));
            })
            ->orderBy('nama')
            ->get();
    }

    public function jumlahAnggotaSekarang(): int
    {
        return $this->keanggotaan()->whereNull('selesai')
            ->whereHas('santri', fn ($q) => $q->where('status', 'aktif'))->count();
    }

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif');
    }
}

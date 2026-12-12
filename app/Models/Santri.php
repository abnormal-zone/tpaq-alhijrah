<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Santri extends Model
{
    use Auditable;

    protected $table = 'santri';

    protected $fillable = [
        'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'dari_bersaudara', 'alamat',
        'nama_ayah', 'tempat_lahir_ayah', 'tanggal_lahir_ayah', 'pekerjaan_ayah', 'alamat_ayah',
        'nama_ibu', 'tempat_lahir_ibu', 'tanggal_lahir_ibu', 'pekerjaan_ibu', 'alamat_ibu',
        'nama_wali', 'wa_wali', 'tanggal_masuk', 'status', 'foto', 'berkas_akta', 'berkas_kk',
    ];

    public const STATUS = ['aktif' => 'Aktif', 'cuti' => 'Cuti', 'keluar' => 'Keluar', 'lulus' => 'Lulus'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => \App\Casts\Tanggal::class, 'tanggal_masuk' => \App\Casts\Tanggal::class,
            'tanggal_lahir_ayah' => \App\Casts\Tanggal::class, 'tanggal_lahir_ibu' => \App\Casts\Tanggal::class,
            'anak_ke' => 'integer', 'dari_bersaudara' => 'integer', 'berkas_akta' => 'boolean', 'berkas_kk' => 'boolean',
        ];
    }

    public function keanggotaan(): HasMany
    {
        return $this->hasMany(Keanggotaan::class)->orderByDesc('mulai');
    }

    public function keanggotaanAktif(): HasOne
    {
        return $this->hasOne(Keanggotaan::class)->whereNull('selesai')->latestOfMany('mulai');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class)->orderBy('bulan');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class)->orderByDesc('tanggal');
    }

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif');
    }
}

<?php

namespace App\Models;

use App\Casts\Tanggal;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pendaftar extends Model
{
    use Auditable;

    protected $table = 'pendaftar';

    public const STATUS = ['baru' => 'Baru', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'];

    protected $fillable = [
        'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'dari_bersaudara', 'alamat',
        'nama_ayah', 'tempat_lahir_ayah', 'tanggal_lahir_ayah', 'pekerjaan_ayah', 'alamat_ayah',
        'nama_ibu', 'tempat_lahir_ibu', 'tanggal_lahir_ibu', 'pekerjaan_ibu', 'alamat_ibu',
        'nama_wali', 'wa_wali', 'foto', 'setuju_pada', 'status', 'catatan', 'santri_id', 'diproses_oleh', 'diproses_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => Tanggal::class, 'tanggal_lahir_ayah' => Tanggal::class, 'tanggal_lahir_ibu' => Tanggal::class,
            'anak_ke' => 'integer', 'dari_bersaudara' => 'integer',
            'setuju_pada' => 'datetime', 'diproses_pada' => 'datetime',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    /** Kolom data diri yang disalin ke santri saat diterima. */
    public function dataDiri(): array
    {
        return collect(Santri::KOLOM_DATA_DIRI)->mapWithKeys(fn ($k) => [$k => $this->getRawOriginal($k)])->all();
    }
}

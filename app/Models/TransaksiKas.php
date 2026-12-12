<?php

namespace App\Models;

use App\Casts\Tanggal;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiKas extends Model
{
    use Auditable;

    protected $table = 'transaksi_kas';

    public const KATEGORI = [
        'masuk' => ['Infaq/sedekah', 'Donasi', 'Biaya pendaftaran', 'Lainnya'],
        'keluar' => ['ATK dan buku', 'Listrik dan air', 'Konsumsi', 'Kegiatan santri', 'Perlengkapan', 'Lainnya'],
    ];

    protected $fillable = ['tanggal', 'jenis', 'kategori', 'uraian', 'nominal', 'bukti', 'dicatat_oleh'];

    public ?string $keteranganAudit = null;

    protected function casts(): array
    {
        return ['tanggal' => Tanggal::class, 'nominal' => 'integer'];
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}

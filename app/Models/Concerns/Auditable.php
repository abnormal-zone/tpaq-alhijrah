<?php

namespace App\Models\Concerns;

use App\Models\LogAudit;
use Illuminate\Support\Facades\Auth;

/**
 * Mencatat setiap tambah, ubah, dan hapus ke tabel log_audit.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            static::tulisAudit('tambah', $model, null, $model->dataAudit($model->getAttributes()));
        });

        static::updated(function ($model) {
            $berubah = array_keys($model->getChanges());
            $berubah = array_diff($berubah, ['updated_at']);
            if (! $berubah) {
                return;
            }
            $sebelum = array_intersect_key($model->getOriginal(), array_flip($berubah));
            $sesudah = array_intersect_key($model->getAttributes(), array_flip($berubah));
            static::tulisAudit('ubah', $model, $model->dataAudit($sebelum), $model->dataAudit($sesudah));
        });

        static::deleted(function ($model) {
            static::tulisAudit('hapus', $model, $model->dataAudit($model->getOriginal()), null);
        });
    }

    protected function dataAudit(array $data): array
    {
        unset($data['created_at'], $data['updated_at']);

        return array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i:s') : $v, $data);
    }

    protected static function tulisAudit(string $aksi, $model, ?array $sebelum, ?array $sesudah): void
    {
        LogAudit::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'model' => class_basename($model),
            'model_id' => $model->getKey(),
            'sebelum' => $sebelum,
            'sesudah' => $sesudah,
            'keterangan' => property_exists($model, 'keteranganAudit') ? $model->keteranganAudit : null,
        ]);
    }
}

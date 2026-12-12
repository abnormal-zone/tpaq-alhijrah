<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['nama', 'username', 'password', 'is_admin', 'is_ustadz', 'is_bendahara', 'aktif', 'honor_per_hadir'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_ustadz' => 'boolean',
            'is_bendahara' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function punyaPeran(string ...$peran): bool
    {
        foreach ($peran as $p) {
            if (($p === 'admin' && $this->is_admin)
                || ($p === 'ustadz' && $this->is_ustadz)
                || ($p === 'bendahara' && $this->is_bendahara)) {
                return true;
            }
        }

        return false;
    }

    public function daftarPeran(): array
    {
        return array_values(array_filter([
            $this->is_admin ? 'Admin' : null,
            $this->is_ustadz ? 'Ustadz' : null,
            $this->is_bendahara ? 'Bendahara' : null,
        ]));
    }

    public function kelompokDiampu(): HasMany
    {
        return $this->hasMany(Kelompok::class, 'ustadz_id');
    }

    /** Apakah user ini boleh mengisi absensi kelompok tersebut. */
    public function bolehAbsen(Kelompok $kelompok): bool
    {
        return $this->is_admin || ($this->is_ustadz && $kelompok->ustadz_id === $this->id);
    }
}

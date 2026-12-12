<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BulanLibur extends Model
{
    protected $table = 'bulan_libur';

    protected $fillable = ['bulan', 'keterangan'];
}

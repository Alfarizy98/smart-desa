<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris pengaturan pemantauan BMKG. Kosong = mengikuti Identitas Desa. */
class PengaturanBmkg extends Model
{
    protected $table = 'bmkg_pengaturan';

    protected $guarded = ['id'];

    protected $casts = ['perairan' => 'array', 'latitude' => 'float', 'longitude' => 'float'];

    public static function ambil(): self
    {
        return static::first() ?? new static(['perairan' => [], 'radius_gempa' => 300]);
    }
}

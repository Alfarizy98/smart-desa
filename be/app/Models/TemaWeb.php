<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Status tema per desa: aktif, kode lisensi (premium), dan penyesuaian warna/font. */
class TemaWeb extends Model
{
    protected $table = 'tema_web';

    protected $guarded = ['id'];

    protected $casts = ['aktif' => 'boolean', 'opsi' => 'array'];

    public static function untuk(string $slug): self
    {
        return static::firstOrNew(['slug' => $slug]);
    }
}

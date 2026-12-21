<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori pengelompokan jenis surat pada halaman Cetak Surat.
 */
class KategoriSurat extends Model
{
    protected $table = 'kategori_surat';

    protected $guarded = ['id'];

    protected $casts = [
        'aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function jenisSurat(): HasMany
    {
        return $this->hasMany(JenisSurat::class, 'kategori_surat_id');
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true);
    }

    public function scopeUrut(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Persyaratan dokumen penerbitan surat (mis. Fotokopi KTP), dipakai banyak jenis surat. */
class SyaratSurat extends Model
{
    protected $table = 'syarat_surat';

    protected $guarded = ['id'];

    protected $casts = [
        'wajib' => 'boolean',
        'aktif' => 'boolean',
    ];

    public function jenisSurat(): BelongsToMany
    {
        return $this->belongsToMany(JenisSurat::class, 'jenis_surat_syarat');
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true);
    }

    /** Kode berikutnya: PS-01, PS-02, … */
    public static function kodeBerikutnya(): string
    {
        $maks = static::where('kode', 'like', 'PS-%')->pluck('kode')
            ->map(fn ($k) => (int) substr($k, 3))->max() ?? 0;

        return sprintf('PS-%02d', $maks + 1);
    }

    public static function stats(): array
    {
        return [
            'total' => static::count(),
            'wajib' => static::where('wajib', true)->count(),
            'aktif' => static::where('aktif', true)->count(),
            'nonaktif' => static::where('aktif', false)->count(),
        ];
    }
}

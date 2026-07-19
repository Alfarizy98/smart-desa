<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogPenduduk extends Model
{
    protected $table = 'log_penduduk';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }

    /** Catat satu peristiwa kependudukan (jejak audit + bahan statistik). */
    public static function catat(
        int $pendudukId,
        string $peristiwa,
        ?string $keterangan = null,
        ?string $refType = null,
        ?int $refId = null,
    ): self {
        return static::create([
            'penduduk_id' => $pendudukId,
            'peristiwa' => $peristiwa,
            'tanggal' => now()->toDateString(),
            'ref_type' => $refType,
            'ref_id' => $refId,
            'keterangan' => $keterangan,
            'user_id' => auth()->id(),
        ]);
    }
}

<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Keanggotaan penduduk dalam lembaga desa. */
class LembagaAnggota extends Model
{
    protected $table = 'lembaga_anggota';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_bergabung' => 'date'];

    public function lembaga(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class);
    }

    /** Tetap tampil walau penduduk kemudian berstatus non-warga. */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }
}

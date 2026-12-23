<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan surat yang belum dikirim warga; terhapus saat dikirim menjadi PermohonanSurat. */
class PermohonanDraf extends Model
{
    protected $table = 'permohonan_draf';

    protected $guarded = ['id'];

    protected $casts = ['isian' => 'array'];

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class);
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id')->withoutGlobalScope(WargaScope::class);
    }
}

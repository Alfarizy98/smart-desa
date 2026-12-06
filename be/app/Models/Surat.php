<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Arsip surat terbit. Pemohon = penduduk (warga MAUPUN non-warga) + snapshot
 * nama/NIK. isi_html = hasil SuratMerge + suntingan akhir operator di editor.
 */
class Surat extends Model
{
    protected $table = 'surat';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
        'isian_manual' => 'array',
    ];

    public const STATUS = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class);
    }

    /** Pemohon bisa non-warga → relasi tanpa WargaScope. */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }
}

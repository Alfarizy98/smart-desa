<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penerima satu program bantuan. Sasaran Keluarga: keluarga_id = KK penerima,
 * penduduk_id = anggota KK yang mewakili. Sasaran Penduduk: keluarga_id kosong.
 */
class BantuanPenerima extends Model
{
    protected $table = 'bantuan_penerima';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_terdaftar' => 'date'];

    /** catatan hasil pemeriksaan (App\Support\BantuanSosial::periksa) */
    public array $catatan = ['program_lain' => [], 'masalah' => []];

    public function program(): BelongsTo
    {
        return $this->belongsTo(BantuanProgram::class, 'program_id');
    }

    /** Tetap tampil walau penduduk kemudian meninggal/pindah (justru perlu ditandai). */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** KK yang dipakai untuk cek tumpang tindih: KK sasaran, atau KK penduduknya. */
    public function getKkIdAttribute(): ?int
    {
        return $this->keluarga_id ?? $this->penduduk?->keluarga_id;
    }
}

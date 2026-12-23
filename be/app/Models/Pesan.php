<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pesan Layanan Mandiri antara warga dan petugas kantor desa. Percakapan = pesan pertama
 * (utas_id null) + balasannya (utas_id = id pesan pertama). Subjek balasan disalin dari pesan pertama.
 */
class Pesan extends Model
{
    protected $table = 'pesan';

    protected $guarded = ['id'];

    protected $casts = ['dibaca_at' => 'datetime'];

    public const WARGA = 'warga';

    public const PETUGAS = 'petugas';

    /** Pesan baru (bukan balasan) yang boleh dikirim satu akun warga dalam 24 jam. */
    public const MAKS_WARGA_SEHARI = 20;

    public function akun(): BelongsTo
    {
        return $this->belongsTo(WargaAkun::class, 'warga_akun_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Id pesan pertama percakapan ini. */
    public function getAkarIdAttribute(): int
    {
        return $this->utas_id ?? $this->id;
    }

    /** Semua pesan dalam satu percakapan, urut waktu. */
    public function scopePercakapan(Builder $q, int $akar): Builder
    {
        return $q->where(fn ($q) => $q->whereKey($akar)->orWhere('utas_id', $akar))->orderBy('created_at')->orderBy('id');
    }

    public function dariWarga(): bool
    {
        return $this->dari === self::WARGA;
    }
}

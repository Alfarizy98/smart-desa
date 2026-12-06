<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Identitas desa — satu baris (pola settings). Baca lewat IdentitasDesa::ambil()
 * (di-cache; cache dibuang otomatis saat disimpan). Dipakai e-KTP di rincian
 * penduduk dan (nanti) kode isian surat bertipe "desa" + kop surat.
 */
class IdentitasDesa extends Model
{
    protected $table = 'identitas_desa';

    protected $guarded = ['id'];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'luas_wilayah' => 'decimal:2',
    ];

    /**
     * Yang di-cache ARRAY atribut, bukan objek model: Laravel 13 menolak
     * unserialize kelas dari cache (config cache.serializable_classes) →
     * objek model kembali sebagai __PHP_Incomplete_Class di cache file/DB.
     */
    private const CACHE_KEY = 'identitas_desa:atribut';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Baris identitas desa; instance kosong (belum tersimpan) bila belum diisi. */
    public static function ambil(): self
    {
        $atribut = Cache::rememberForever(
            self::CACHE_KEY, fn () => static::query()->first()?->getAttributes()
        );

        return $atribut
            ? (new static)->newFromBuilder($atribut)
            : new static(['jenis' => 'Desa']);
    }

    /** Sebutan desa untuk kode isian surat: "Desa" / "Kelurahan". */
    public function getSebutanDesaAttribute(): string
    {
        return $this->jenis ?: 'Desa';
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }
}

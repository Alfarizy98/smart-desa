<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kategori objek peta: jenis geometri (titik/area/garis), warna, dan ikon penanda. */
class PetaKategori extends Model
{
    protected $table = 'peta_kategori';

    protected $guarded = ['id'];

    protected $casts = ['urutan' => 'integer'];

    /** jenis => [label, ikon Bootstrap Icons, tipe GeoJSON] */
    public const JENIS = [
        'titik' => ['Titik (Lokasi)', 'bi-geo-alt-fill', 'Point'],
        'area' => ['Area (Poligon)', 'bi-bounding-box', 'Polygon'],
        'garis' => ['Garis (Jalur)', 'bi-bezier2', 'LineString'],
    ];

    /** Ikon yang bisa dipilih (nama Bootstrap Icons tanpa awalan "bi-"). */
    public const IKON = [
        'geo-alt-fill', 'pin-map-fill', 'bank2', 'building-fill', 'mortarboard-fill', 'book-fill',
        'moon-stars-fill', 'heart-pulse-fill', 'hospital-fill', 'capsule', 'shop', 'basket-fill',
        'cash-coin', 'camera-fill', 'tree-fill', 'flower1', 'trophy-fill', 'bicycle',
        'water', 'droplet-fill', 'lightning-charge-fill', 'signpost-split-fill', 'bus-front-fill', 'p-circle-fill',
        'shield-fill-check', 'fire', 'house-fill', 'houses-fill', 'people-fill', 'bounding-box',
        'flag-fill', 'star-fill', 'cone-striped', 'recycle', 'wifi', 'telephone-fill',
    ];

    public function objek(): HasMany
    {
        return $this->hasMany(PetaObjek::class);
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis][0] ?? $this->jenis;
    }

    public static function urut()
    {
        return static::orderByRaw("CASE jenis WHEN 'titik' THEN 1 WHEN 'area' THEN 2 ELSE 3 END")
            ->orderBy('urutan')->orderBy('nama');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Objek peta desa: titik (Point), area (Polygon), atau garis (LineString).
 * `geometri` = GeoJSON geometry dengan koordinat [lng, lat].
 */
class PetaObjek extends Model
{
    protected $table = 'peta_objek';

    protected $guarded = ['id'];

    protected $casts = [
        'geometri' => 'array',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public const STATUS = ['Aktif', 'Nonaktif'];

    public const SORTABLE = ['nama', 'status', 'updated_at'];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(PetaKategori::class, 'peta_kategori_id');
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }

    /** Titik tengah sederhana (rata-rata simpul) untuk popup & tautan. @return array{0: float, 1: float} [lat, lng] */
    public static function titikTengah(array $geometri): array
    {
        $titik = match ($geometri['type'] ?? null) {
            'Point' => [$geometri['coordinates']],
            'LineString' => $geometri['coordinates'],
            'Polygon' => array_slice($geometri['coordinates'][0], 0, -1) ?: $geometri['coordinates'][0],
            default => [[0, 0]],
        };
        $n = max(1, count($titik));

        return [
            round(array_sum(array_column($titik, 1)) / $n, 7),
            round(array_sum(array_column($titik, 0)) / $n, 7),
        ];
    }

    /** Panjang garis (meter) atau luas area (m²) — perkiraan bola bumi, untuk informasi saja. */
    public function getUkuranTeksAttribute(): ?string
    {
        $g = $this->geometri;
        if (($g['type'] ?? null) === 'LineString') {
            $m = 0.0;
            for ($i = 1; $i < count($g['coordinates']); $i++) {
                $m += self::jarak($g['coordinates'][$i - 1], $g['coordinates'][$i]);
            }

            return $m >= 1000 ? number_format($m / 1000, 2, ',', '.').' km' : number_format($m, 0, ',', '.').' m';
        }
        if (($g['type'] ?? null) === 'Polygon') {
            $cincin = $g['coordinates'][0];
            $lat0 = deg2rad(array_sum(array_column($cincin, 1)) / count($cincin));
            $r = 6371008.8;
            $luas = 0.0;
            for ($i = 0, $n = count($cincin); $i < $n - 1; $i++) {
                [$x1, $y1] = [deg2rad($cincin[$i][0]) * $r * cos($lat0), deg2rad($cincin[$i][1]) * $r];
                [$x2, $y2] = [deg2rad($cincin[$i + 1][0]) * $r * cos($lat0), deg2rad($cincin[$i + 1][1]) * $r];
                $luas += $x1 * $y2 - $x2 * $y1;
            }
            $luas = abs($luas) / 2;

            return $luas >= 10000 ? number_format($luas / 10000, 2, ',', '.').' ha' : number_format($luas, 0, ',', '.').' m²';
        }

        return null;
    }

    private static function jarak(array $a, array $b): float
    {
        $r = 6371008.8;
        $dLat = deg2rad($b[1] - $a[1]);
        $dLng = deg2rad($b[0] - $a[0]);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[1])) * cos(deg2rad($b[1])) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$v}%")->orWhere('alamat', 'like', "%{$v}%")))
            ->when($in['kategori'] ?? null, fn ($q, $v) => $q->where('peta_kategori_id', (int) $v))
            ->when($in['jenis'] ?? null, fn ($q, $v) => $q->whereHas('kategori', fn ($k) => $k->where('jenis', $v)))
            ->when($in['wilayah_id'] ?? null, fn ($q, $v) => $q->where('wilayah_id', (int) $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)->orderByDesc('id')
            : $q->orderBy('nama')->orderBy('id');
    }
}

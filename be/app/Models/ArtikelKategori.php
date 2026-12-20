<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Kategori artikel web publik (Berita, Pengumuman, …). Nonaktif = disembunyikan dari web. */
class ArtikelKategori extends Model
{
    protected $table = 'artikel_kategori';

    protected $guarded = ['id'];

    public const STATUS = ['Aktif', 'Nonaktif'];

    public function artikel(): HasMany
    {
        return $this->hasMany(Artikel::class, 'kategori_id');
    }

    public function isAktif(): bool
    {
        return $this->status === 'Aktif';
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', 'Aktif');
    }

    /** Gaya badge dari warna label kategori. */
    public function getGayaBadgeAttribute(): string
    {
        $warna = preg_match('/^#[0-9a-f]{6}$/i', (string) $this->warna) ? $this->warna : '#198754';

        return "color: {$warna}; background: {$warna}1f;";
    }

    public static function slugUnik(string $dasar, ?int $kecuali = null): string
    {
        $slug = Str::slug($dasar) ?: 'kategori';
        $calon = $slug;
        for ($i = 2; static::where('slug', $calon)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists(); $i++) {
            $calon = "{$slug}-{$i}";
        }

        return $calon;
    }
}

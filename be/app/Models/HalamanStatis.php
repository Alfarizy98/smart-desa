<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Halaman statis web publik (profil, sejarah, visi-misi, …) → /halaman/{slug}. */
class HalamanStatis extends Model
{
    protected $table = 'halaman_statis';

    protected $guarded = ['id'];

    public const STATUS = ['Draf', 'Terbit'];

    public function isTerbit(): bool
    {
        return $this->status === 'Terbit';
    }

    public function scopeTerbit(Builder $q): Builder
    {
        return $q->where('status', 'Terbit');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('judul', 'like', "%{$v}%")->orWhere('slug', 'like', "%{$v}%")))
            ->when(in_array($in['status'] ?? null, self::STATUS, true), fn ($q) => $q->where('status', $in['status']));
    }

    public function getUrlAttribute(): string
    {
        return route('web.halaman', $this->slug);
    }

    /** Path relatif untuk target menu navbar. */
    public function getPathAttribute(): string
    {
        return '/halaman/'.$this->slug;
    }

    public static function slugUnik(string $dasar, ?int $kecuali = null): string
    {
        $slug = Str::limit(Str::slug($dasar), 150, '') ?: 'halaman';
        $calon = $slug;
        for ($i = 2; static::where('slug', $calon)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists(); $i++) {
            $calon = "{$slug}-{$i}";
        }

        return $calon;
    }
}

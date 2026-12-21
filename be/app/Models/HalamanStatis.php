<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Halaman statis web publik (profil, sejarah, visi-misi, …) → /halaman/{slug}.
 * Bisa berupa halaman Konten biasa atau pengalihan Tautan (selaras Menu Navbar).
 */
class HalamanStatis extends Model
{
    protected $table = 'halaman_statis';

    protected $guarded = ['id'];

    protected $casts = [
        'buka_tab_baru' => 'boolean',
    ];

    public const STATUS = ['Draf', 'Terbit'];

    public const KONTEN = 'Konten';

    public const BERANDA = 'Beranda';

    public const KATEGORI = 'Kategori Artikel';

    public const JDIH = 'JDIH';

    public const SOTK = 'SOTK';

    public const LUAR = 'Tautan Luar';

    public const TIPE = [
        self::KONTEN,
        self::KATEGORI,
        self::JDIH,
        self::SOTK,
        self::LUAR,
        self::BERANDA,
    ];

    /** tipe => kelas badge (selaras WebMenu). */
    public const BADGE = [
        self::KONTEN => 'is-moved',
        self::KATEGORI => 'is-pending',
        self::JDIH => 'is-info',
        self::SOTK => 'is-active',
        self::LUAR => 'is-purple',
        self::BERANDA => 'is-active',
    ];

    public function isTerbit(): bool
    {
        return $this->status === 'Terbit';
    }

    public function isTautan(): bool
    {
        return ($this->tipe_tautan ?: self::KONTEN) !== self::KONTEN;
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

    /** URL tujuan akhir (untuk pintasan hero & tombol Lihat di Web). */
    public function getHrefTujuanAttribute(): string
    {
        if (! $this->isTautan()) {
            return $this->url;
        }

        return $this->tipe_tautan === self::LUAR
            ? (string) $this->target
            : url($this->target ?: '/');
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

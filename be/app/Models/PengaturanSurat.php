<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan umum surat — satu baris (pola settings, sama dgn IdentitasDesa).
 * Template header/footer berisi kode isian; disisipkan ke surat lewat kode
 * [kop_surat] / [footer_surat] (App\Support\SuratMerge). Template standar
 * ada di resources/surat/*.html (dipakai seeder & tombol "Kembalikan Standar").
 */
class PengaturanSurat extends Model
{
    protected $table = 'pengaturan_surat';

    protected $guarded = ['id'];

    protected $casts = [
        'tinggi_header_cm' => 'float',
        'tinggi_footer_cm' => 'float',
        'tte_aktif' => 'boolean',
    ];

    private const CACHE_KEY = 'pengaturan_surat:atribut';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Baris pengaturan; bila belum ada → nilai standar (belum tersimpan). */
    public static function ambil(): self
    {
        $atribut = Cache::rememberForever(
            self::CACHE_KEY, fn () => static::query()->first()?->getAttributes()
        );

        return $atribut ? (new static)->newFromBuilder($atribut) : static::standar();
    }

    public static function standar(): self
    {
        return new static([
            'tinggi_header_cm' => 4,
            'template_header' => self::templateStandar('header'),
            'tinggi_footer_cm' => 2,
            'template_footer' => self::templateStandar('footer'),
            'tte_aktif' => false,
        ]);
    }

    /** @param 'header'|'footer' $bagian */
    public static function templateStandar(string $bagian): string
    {
        $file = $bagian === 'header' ? 'kop-standar.html' : 'footer-standar.html';

        return trim(file_get_contents(resource_path("surat/{$file}")));
    }
}

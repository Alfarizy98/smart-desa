<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Pengaturan tampilan web publik (satu baris). Baca lewat PengaturanWeb::ambil()
 * — di-cache sebagai array atribut, dibuang otomatis saat disimpan.
 */
class PengaturanWeb extends Model
{
    protected $table = 'pengaturan_web';

    protected $guarded = ['id'];

    protected $casts = [
        'artikel_per_halaman' => 'integer',
        'tampil_aparatur' => 'boolean',
        'tampil_statistik' => 'boolean',
        'tampil_peta' => 'boolean',
        'tampil_kesehatan' => 'boolean',
    ];

    public const PER_HALAMAN = [6, 9, 12, 15];

    private const CACHE_KEY = 'pengaturan_web:atribut';

    public const STANDAR = [
        'judul_hero' => 'Sistem Informasi Desa',
        'subjudul_hero' => 'Informasi, layanan, dan kabar terbaru dari desa untuk seluruh warga.',
        'sekilas_info' => null,
        'judul_sambutan' => 'Serba Serbi Desa',
        'sambutan' => 'Website ini dikelola pemerintah desa untuk membuka akses informasi seluas-luasnya kepada masyarakat, termasuk kabar kegiatan, pengumuman, dan capaian pembangunan desa.',
        'artikel_per_halaman' => 9,
        'tampil_aparatur' => true,
        'tampil_statistik' => true,
        'tampil_peta' => true,
        'tampil_kesehatan' => true,
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function ambil(): self
    {
        try {
            $atribut = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->first()?->getAttributes());

            return $atribut ? (new static)->newFromBuilder($atribut) : new static(self::STANDAR);
        } catch (Throwable) {
            return new static(self::STANDAR);
        }
    }

    /** @return list<string> satu info per baris (baris kosong diabaikan) */
    public function daftarInfo(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->sekilas_info))));
    }

    public function getGambarHeroUrlAttribute(): ?string
    {
        return $this->gambar_hero ? asset('storage/'.$this->gambar_hero) : null;
    }

    /** @return array<string, array{0:string,1:string}> nama => [url, ikon] yang terisi */
    public function mediaSosial(): array
    {
        $wa = preg_replace('/\D/', '', (string) $this->whatsapp);
        if (str_starts_with($wa, '0')) {
            $wa = '62'.substr($wa, 1);
        }

        return array_filter([
            'Facebook' => $this->facebook ? [$this->facebook, 'bi-facebook'] : null,
            'Instagram' => $this->instagram ? [$this->instagram, 'bi-instagram'] : null,
            'YouTube' => $this->youtube ? [$this->youtube, 'bi-youtube'] : null,
            'WhatsApp' => $wa ? ["https://wa.me/{$wa}", 'bi-whatsapp'] : null,
        ]);
    }
}

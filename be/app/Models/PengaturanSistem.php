<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Pengaturan umum sistem (satu baris). Baca lewat PengaturanSistem::ambil()
 * (di-cache sebagai array atribut; dibuang otomatis saat disimpan).
 */
class PengaturanSistem extends Model
{
    protected $table = 'pengaturan_sistem';

    protected $guarded = ['id'];

    protected $casts = [
        'per_halaman_default' => 'integer',
        'maks_percobaan_login' => 'integer',
        'durasi_kunci_menit' => 'integer',
        'panjang_sandi_min' => 'integer',
        'mode_pemeliharaan' => 'boolean',
    ];

    public const ZONA_WAKTU = [
        'Asia/Jakarta' => 'WIB — Asia/Jakarta (UTC+7)',
        'Asia/Makassar' => 'WITA — Asia/Makassar (UTC+8)',
        'Asia/Jayapura' => 'WIT — Asia/Jayapura (UTC+9)',
    ];

    public const FORMAT_TANGGAL = [
        'd M Y' => '19 Des 2026 (d M Y)',
        'd F Y' => '19 Desember 2026 (d F Y)',
        'd/m/Y' => '19/12/2026 (d/m/Y)',
        'Y-m-d' => '2026-12-19 (Y-m-d)',
    ];

    public const PER_HALAMAN = [10, 25, 50, 100];

    private const CACHE_KEY = 'pengaturan_sistem:atribut';

    private const STANDAR = [
        'nama_aplikasi' => 'Smart Desa',
        'tagline' => 'Portal Web Desa Digital',
        'deskripsi_singkat' => 'Sistem Informasi Desa modern untuk pelayanan administrasi kependudukan yang cepat, akurat, dan transparan.',
        'teks_footer' => 'Smart Desa — Sistem Informasi Desa',
        'zona_waktu' => 'Asia/Makassar',
        'format_tanggal' => 'd M Y',
        'per_halaman_default' => 25,
        'maks_percobaan_login' => 5,
        'durasi_kunci_menit' => 1,
        'panjang_sandi_min' => 8,
        'mode_pemeliharaan' => false,
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Ambil pengaturan tersimpan; aman dipanggil bahkan saat tabel belum ada / DB error. */
    public static function ambil(): self
    {
        try {
            $atribut = Cache::rememberForever(
                self::CACHE_KEY, fn () => static::query()->first()?->getAttributes()
            );

            return $atribut
                ? (new static)->newFromBuilder($atribut)
                : new static(self::STANDAR);
        } catch (Throwable) {
            return new static(self::STANDAR);
        }
    }

    public function getLogoUrlAttribute(): string
    {
        return $this->logo ? asset('storage/'.$this->logo) : asset('assets/img/logo-icon.png');
    }

    public function getFaviconUrlAttribute(): string
    {
        return $this->favicon ? asset('storage/'.$this->favicon) : asset('assets/img/favicon.png');
    }
}

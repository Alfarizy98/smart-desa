<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Menu navbar web publik, dua tingkat (menu utama → submenu via induk_id).
 * Urutan berlaku di antara saudara (induk yang sama).
 */
class WebMenu extends Model
{
    protected $table = 'web_menu';

    protected $guarded = ['id'];

    protected $casts = ['buka_tab_baru' => 'boolean', 'urutan' => 'integer'];

    public const BERANDA = 'Beranda';

    public const HALAMAN = 'Halaman Statis';

    public const KATEGORI = 'Kategori Artikel';

    public const LUAR = 'Tautan Luar';

    public const JDIH = 'JDIH';

    public const SOTK = 'SOTK';

    public const PERPUSTAKAAN = 'Perpustakaan';

    public const UMKM = 'UMKM';

    public const PEMBANGUNAN = 'Pembangunan';

    public const PETA = 'Peta Desa';

    public const KEUANGAN = 'Keuangan Desa';

    public const LEMBAGA = 'Lembaga Desa';

    public const KESEHATAN = 'Data Kesehatan';

    public const PENGADUAN = 'Pengaduan';

    public const MANDIRI = 'Layanan Mandiri';

    /** Menu utama tanpa tujuan (href "#") — hanya wadah dropdown submenu. */
    public const TANPA = 'Tanpa Tautan';

    public const TIPE = [self::BERANDA, self::HALAMAN, self::KATEGORI, self::JDIH, self::PERPUSTAKAAN, self::SOTK, self::UMKM, self::PEMBANGUNAN, self::PETA, self::KEUANGAN, self::LEMBAGA, self::KESEHATAN, self::PENGADUAN, self::MANDIRI, self::LUAR, self::TANPA];

    /** tipe => kelas badge (selaras FE). */
    public const BADGE = [
        self::BERANDA => 'is-active',
        self::HALAMAN => 'is-moved',
        self::KATEGORI => 'is-pending',
        self::JDIH => 'is-info',
        self::PERPUSTAKAAN => 'is-moved',
        self::SOTK => 'is-active',
        self::UMKM => 'is-pending',
        self::PEMBANGUNAN => 'is-pending',
        self::PETA => 'is-active',
        self::KEUANGAN => 'is-pending',
        self::LEMBAGA => 'is-moved',
        self::KESEHATAN => 'is-info',
        self::PENGADUAN => 'is-info',
        self::MANDIRI => 'is-info',
        self::LUAR => 'is-purple',
        self::TANPA => 'is-inactive',
    ];

    public const STATUS = ['Aktif', 'Nonaktif'];

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'induk_id')->orderBy('urutan')->orderBy('id');
    }

    public function isAktif(): bool
    {
        return $this->status === 'Aktif';
    }

    /** Menu Beranda tetap ada (tidak boleh dihapus) — tautan pulang pengunjung. */
    public function isTetap(): bool
    {
        return $this->tipe_tautan === self::BERANDA && $this->induk_id === null;
    }

    public function getHrefAttribute(): string
    {
        return match ($this->tipe_tautan) {
            self::LUAR => $this->target,
            self::TANPA => '#',
            default => url($this->target ?: '/'),
        };
    }

    /** Dibuka di tab baru: tautan luar sesuai pilihan admin; daftar berita (kategori artikel), UMKM & Perpustakaan selalu. */
    public function getDiTabBaruAttribute(): bool
    {
        return $this->buka_tab_baru || in_array($this->tipe_tautan, [self::KATEGORI, self::UMKM, self::PERPUSTAKAAN], true);
    }

    /** Daftar admin: menu utama lalu submenu tepat di bawah induknya. */
    public static function susunan(): Collection
    {
        $semua = static::orderBy('urutan')->orderBy('id')->get();
        $hasil = new Collection;
        foreach ($semua->whereNull('induk_id') as $utama) {
            $hasil->push($utama);
            foreach ($semua->where('induk_id', $utama->id) as $sub) {
                $hasil->push($sub);
            }
        }

        return $hasil;
    }

    /** Navbar publik: semua menu utama aktif + submenu aktif (tetap tampil walau belum punya submenu). */
    public static function navbar(): Collection
    {
        // Menu ke halaman yang dimatikan di Pengaturan Web ikut disembunyikan (hindari tautan 404)
        $mati = PengaturanWeb::ambil()->tampil_kesehatan ? [] : [self::KESEHATAN];
        $aktif = fn ($q) => $q->where('status', 'Aktif')->whereNotIn('tipe_tautan', $mati);

        return static::whereNull('induk_id')->where($aktif)
            ->with(['anak' => $aktif])
            ->orderBy('urutan')->orderBy('id')->get();
    }

    public function scopeUtama(Builder $q): Builder
    {
        return $q->whereNull('induk_id');
    }

    public static function urutanBaru(?int $indukId): int
    {
        return (int) static::where('induk_id', $indukId)->max('urutan') + 1;
    }

    /** Geser satu langkah di antara saudara; urutan dinomori ulang 1..n. */
    public function pindahUrutan(string $arah): bool
    {
        $saudara = static::where('induk_id', $this->induk_id)->orderBy('urutan')->orderBy('id')->pluck('id')->all();
        $posisi = array_search($this->id, $saudara, true);
        $tujuan = $arah === 'naik' ? $posisi - 1 : $posisi + 1;
        if ($posisi === false || ! isset($saudara[$tujuan])) {
            return false;
        }
        [$saudara[$posisi], $saudara[$tujuan]] = [$saudara[$tujuan], $saudara[$posisi]];

        DB::transaction(function () use ($saudara) {
            foreach ($saudara as $i => $id) {
                static::whereKey($id)->update(['urutan' => $i + 1]);
            }
        });

        return true;
    }

    /** @return array{total:int, utama:int, sub:int, nonaktif:int} */
    public static function stats(): array
    {
        return [
            'total' => static::count(),
            'utama' => static::whereNull('induk_id')->count(),
            'sub' => static::whereNotNull('induk_id')->count(),
            'nonaktif' => static::where('status', 'Nonaktif')->count(),
        ];
    }
}

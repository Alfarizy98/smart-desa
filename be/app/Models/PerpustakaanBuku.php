<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Buku digital (PDF) Perpustakaan Desa. */
class PerpustakaanBuku extends Model
{
    protected $table = 'perpustakaan_buku';

    protected $guarded = ['id'];

    protected $casts = ['tahun' => 'integer', 'file_ukuran' => 'integer', 'dibaca' => 'integer', 'diunduh' => 'integer'];

    public const KATEGORI = [
        'Pertanian & Peternakan', 'Perikanan & Kelautan', 'Kesehatan', 'Pendidikan', 'Anak & Dongeng', 'Agama',
        'Keterampilan & UMKM', 'Teknologi', 'Pemerintahan & Hukum', 'Sejarah & Budaya', 'Sastra & Fiksi', 'Umum',
    ];

    public const STATUS = ['Terbit', 'Draf'];

    public const SORTABLE = ['judul', 'kategori', 'tahun', 'dibaca', 'diunduh'];

    /** Batas PDF buku (KB); dibatasi lagi oleh pengaturan PHP server. */
    public const MAKS_PDF_KB = 20480;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Batas unggah yang benar-benar berlaku di server ini (KB). */
    public static function maksUnggahKb(): int
    {
        $kb = function (string $kunci): int {
            $v = trim((string) ini_get($kunci));
            $n = (float) $v;
            $kali = match (strtoupper(substr($v, -1))) { 'G' => 1048576, 'M' => 1024, 'K' => 1, default => 1 / 1024 };

            return $n > 0 ? (int) ($n * $kali) : PHP_INT_MAX;
        };

        // post_max_size dikurangi sedikit untuk isian lain di formulir yang sama
        return min(self::MAKS_PDF_KB, $kb('upload_max_filesize'), $kb('post_max_size') - 256);
    }

    public static function buatSlugUnik(string $judul, ?int $abaikan = null): string
    {
        $dasar = Str::limit(Str::slug($judul) ?: 'buku', 200, '');
        $slug = $dasar;
        for ($i = 2; static::where('slug', $slug)->when($abaikan, fn ($q) => $q->whereKeyNot($abaikan))->exists(); $i++) {
            $slug = "{$dasar}-{$i}";
        }

        return $slug;
    }

    public function scopeTerbit(Builder $q): Builder
    {
        return $q->where('status', 'Terbit');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('judul', 'like', "%{$v}%")->orWhere('penulis', 'like', "%{$v}%")
                ->orWhere('penerbit', 'like', "%{$v}%")->orWhere('isbn', 'like', "%{$v}%")))
            ->when($in['kategori'] ?? null, fn ($q, $v) => $q->where('kategori', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, strtolower((string) $dir) === 'desc' ? 'desc' : 'asc')->orderByDesc('id')
            : $q->orderByDesc('id');
    }

    public function getSampulUrlAttribute(): ?string
    {
        return $this->sampul ? Storage::disk('public')->url($this->sampul) : null;
    }

    public function getUkuranLabelAttribute(): string
    {
        $b = (int) $this->file_ukuran;

        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.').' MB' : max(1, (int) round($b / 1024)).' KB';
    }
}

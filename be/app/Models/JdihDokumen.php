<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Dokumen Produk Hukum Desa — JDIH (standar metadata Permenkumham 8/2019).
 */
class JdihDokumen extends Model
{
    protected $table = 'jdih_dokumen';

    protected $guarded = ['id'];

    protected $casts = [
        'tahun' => 'integer',
        'tanggal_penetapan' => 'date',
        'tanggal_pengundangan' => 'date',
        'file_ukuran' => 'integer',
    ];

    public const TIPE_DOKUMEN = [
        'Peraturan Perundang-undangan',
        'Monografi Hukum',
        'Artikel Hukum',
        'Putusan',
    ];

    public const JENIS = [
        'Peraturan Desa (Perdes)',
        'Peraturan Kepala Desa (Perkades)',
        'Peraturan Bersama Kepala Desa',
        'Keputusan Kepala Desa (SK Kades)',
        'Keputusan BPD',
        'Surat Edaran',
        'Lainnya',
    ];

    public const BIDANG_HUKUM = [
        'Pemerintahan Desa',
        'Keuangan & Aset Desa',
        'Pembangunan & Pemberdayaan',
        'Administrasi & Kependudukan',
        'Ketertiban & Ketenteraman',
        'Sosial & Kemasyarakatan',
        'Lingkungan Hidup',
        'Lainnya',
    ];

    /** status_hukum => kelas badge-soft */
    public const STATUS_HUKUM = [
        'Berlaku' => 'is-active',
        'Diubah' => 'is-pending',
        'Dicabut' => 'is-dead',
        'Tidak Berlaku' => 'is-inactive',
    ];

    public const STATUS_PUBLIKASI = ['Terbit', 'Draf'];

    public const SORTABLE = ['judul', 'nomor', 'tahun', 'tanggal_penetapan', 'status_hukum'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function buatSlugUnik(string $judul, ?int $kecualiId = null): string
    {
        $dasar = Str::slug(Str::limit($judul, 180, '')) ?: 'dokumen-jdih';
        $slug = $dasar;
        $i = 2;

        while (static::where('slug', $slug)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->exists()) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }

    public function getBadgeStatusHukumAttribute(): string
    {
        return self::STATUS_HUKUM[$this->status_hukum] ?? 'is-inactive';
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_pdf ? asset('storage/'.$this->file_pdf) : null;
    }

    public function getFileUkuranTeksAttribute(): ?string
    {
        if (! $this->file_ukuran) {
            return null;
        }
        if ($this->file_ukuran >= 1048576) {
            return number_format($this->file_ukuran / 1048576, 2, ',', '.').' MB';
        }

        return number_format(max(1, $this->file_ukuran / 1024), 0, ',', '.').' KB';
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('judul', 'like', "%{$v}%")
                ->orWhere('nomor', 'like', "%{$v}%")
                ->orWhere('subjek', 'like', "%{$v}%")
                ->orWhere('abstrak', 'like', "%{$v}%")))
            ->when($in['jenis'] ?? null, fn ($q, $v) => $q->where('jenis', $v))
            ->when($in['tahun'] ?? null, fn ($q, $v) => $q->where('tahun', (int) $v))
            ->when($in['bidang_hukum'] ?? null, fn ($q, $v) => $q->where('bidang_hukum', $v))
            ->when($in['status_hukum'] ?? null, fn ($q, $v) => $q->where('status_hukum', $v))
            ->when($in['status_publikasi'] ?? null, fn ($q, $v) => $q->where('status_publikasi', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)->orderByDesc('id')
            : $q->orderByDesc('tahun')->orderByDesc('tanggal_penetapan')->orderByDesc('id');
    }
}

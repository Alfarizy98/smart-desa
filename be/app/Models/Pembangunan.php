<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kegiatan pembangunan desa (pola OpenSID). Progres = persentase dokumentasi terakhir,
 * disinkronkan oleh PembangunanService::sinkronProgres().
 */
class Pembangunan extends Model
{
    protected $table = 'pembangunan';

    protected $guarded = ['id'];

    protected $casts = [
        'tahun_anggaran' => 'integer',
        'anggaran' => 'integer',
        'progres' => 'integer',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public const SUMBER_DANA = [
        'Dana Desa (DDS)',
        'Alokasi Dana Desa (ADD)',
        'Bagi Hasil Pajak & Retribusi',
        'Bantuan Keuangan Provinsi',
        'Bantuan Keuangan Kabupaten/Kota',
        'Pendapatan Asli Desa (PADes)',
        'Swadaya Masyarakat',
        'Lainnya',
    ];

    /** Bidang kegiatan APBDes (Permendagri 20/2018). */
    public const BIDANG = [
        'Penyelenggaraan Pemerintahan Desa',
        'Pelaksanaan Pembangunan Desa',
        'Pembinaan Kemasyarakatan',
        'Pemberdayaan Masyarakat',
        'Penanggulangan Bencana & Keadaan Mendesak',
    ];

    public const SIFAT = ['Baru', 'Lanjutan'];

    public const STATUS_PUBLIKASI = ['Terbit', 'Draf'];

    /** status turunan progres => [kelas badge-soft, ikon] */
    public const STATUS = [
        'Belum Dimulai' => ['is-inactive', 'bi-hourglass'],
        'Berjalan' => ['is-pending', 'bi-cone-striped'],
        'Selesai' => ['is-active', 'bi-check-circle-fill'],
    ];

    public const SORTABLE = ['judul', 'tahun_anggaran', 'anggaran', 'progres', 'tanggal_mulai'];

    public function dokumentasi(): HasMany
    {
        return $this->hasMany(PembangunanDokumentasi::class)->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function buatSlugUnik(string $judul, ?int $kecualiId = null): string
    {
        $dasar = Str::slug(Str::limit($judul, 150, '')) ?: 'pembangunan';
        $slug = $dasar;
        $i = 2;
        while (static::where('slug', $slug)->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))->exists()) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }

    public static function statusDariProgres(int $progres): string
    {
        return match (true) {
            $progres >= 100 => 'Selesai',
            $progres > 0 => 'Berjalan',
            default => 'Belum Dimulai',
        };
    }

    public function getStatusAttribute(): string
    {
        return self::statusDariProgres((int) $this->progres);
    }

    public function getBadgeStatusAttribute(): string
    {
        return self::STATUS[$this->status][0];
    }

    public function getIkonStatusAttribute(): string
    {
        return self::STATUS[$this->status][1];
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }

    public function getAnggaranTeksAttribute(): string
    {
        return 'Rp '.number_format((int) $this->anggaran, 0, ',', '.');
    }

    public function getPunyaKoordinatAttribute(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** "Dusun Melati · Jl. Kenanga" — teks lokasi untuk tampilan. */
    public function getLokasiTeksAttribute(): string
    {
        return collect([$this->wilayah?->nama ? 'Dusun '.preg_replace('/^dusun\s+/i', '', $this->wilayah->nama) : null, $this->lokasi])
            ->filter()->implode(' · ') ?: '-';
    }

    public function scopeTerbit(Builder $q): Builder
    {
        return $q->where('status_publikasi', 'Terbit');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('judul', 'like', "%{$v}%")
                ->orWhere('pelaksana', 'like', "%{$v}%")
                ->orWhere('lokasi', 'like', "%{$v}%")))
            ->when($in['tahun'] ?? null, fn ($q, $v) => $q->where('tahun_anggaran', (int) $v))
            ->when($in['sumber_dana'] ?? null, fn ($q, $v) => $q->where('sumber_dana', $v))
            ->when($in['bidang'] ?? null, fn ($q, $v) => $q->where('bidang', $v))
            ->when($in['wilayah_id'] ?? null, fn ($q, $v) => $q->where('wilayah_id', (int) $v))
            ->when($in['status_publikasi'] ?? null, fn ($q, $v) => $q->where('status_publikasi', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => match ($v) {
                'Belum Dimulai' => $q->where('progres', 0),
                'Berjalan' => $q->whereBetween('progres', [1, 99]),
                'Selesai' => $q->where('progres', '>=', 100),
                default => $q,
            });
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)->orderByDesc('id')
            : $q->orderByDesc('tahun_anggaran')->orderByDesc('id');
    }
}

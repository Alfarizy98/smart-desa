<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kematian extends Model
{
    protected $table = 'kematian';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_mati' => 'date',
    ];

    public const SORTABLE = ['no_surat', 'nama', 'tanggal_mati'];

    // Vocab khusus modul kematian (tidak di referensi).
    public const SEBAB = ['Sakit', 'Usia Tua', 'Kecelakaan', 'Melahirkan', 'Lainnya'];
    public const TEMPAT = ['Rumah', 'Rumah Sakit', 'Puskesmas', 'Perjalanan', 'Lainnya'];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }

    /** Umur saat wafat = tanggal_mati - tanggal_lahir (tahun). */
    public function getUmurAttribute(): ?int
    {
        return $this->tanggal_lahir && $this->tanggal_mati
            ? (int) $this->tanggal_lahir->diffInYears($this->tanggal_mati)
            : null;
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? ($kata[0] ?? ''), count($kata) > 1 ? 0 : 1, 1));
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$v}%")
                ->orWhere('nik', 'like', "%{$v}%")
                ->orWhere('no_surat', 'like', "%{$v}%")))
            ->when($in['jenis_kelamin'] ?? null, fn ($q, $v) => $q->where('jenis_kelamin', $v))
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->where('dusun', $v))
            ->when($in['sebab'] ?? null, fn ($q, $v) => $q->where('sebab', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)
            : $q->latest('tanggal_mati');
    }

    public static function stats(): array
    {
        return [
            'total' => static::count(),
            'tahun_ini' => static::whereYear('tanggal_mati', now()->year)->count(),
            'laki' => static::where('jenis_kelamin', 'L')->count(),
            'perempuan' => static::where('jenis_kelamin', 'P')->count(),
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mutasi extends Model
{
    protected $table = 'mutasi';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public const SORTABLE = ['nama', 'jenis_mutasi', 'tanggal', 'no_surat'];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }

    /** Inisial 2 huruf untuk avatar SVG (meniru FE). */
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
            ->when($in['jenis_mutasi'] ?? null, fn ($q, $v) => $q->where('jenis_mutasi', $v))
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->where('dusun', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($in['tanggal_dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($in['tanggal_sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)
            : $q->latest('tanggal');
    }

    public static function stats(): array
    {
        return [
            'total' => static::count(),
            'masuk' => static::where('jenis_mutasi', 'Pindah Masuk')->count(),
            'keluar' => static::where('jenis_mutasi', 'Pindah Keluar')->count(),
            'tahun_ini' => static::whereYear('tanggal', now()->year)->count(),
        ];
    }
}

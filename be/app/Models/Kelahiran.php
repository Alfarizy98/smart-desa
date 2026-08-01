<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kelahiran extends Model
{
    protected $table = 'kelahiran';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'berat_kg' => 'decimal:1',
    ];

    public const SORTABLE = ['no_akta', 'nama_anak', 'tanggal_lahir'];

    // Penolong khusus modul kelahiran (beda vocab dgn penolong_kelahiran penduduk).
    public const PENOLONG = ['Dokter', 'Bidan', 'Perawat', 'Dukun Bayi', 'Lainnya'];

    public function anak(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'anak_id');
    }

    public function ayah(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'ayah_id');
    }

    public function ibu(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'ibu_id');
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama_anak)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? ($kata[0] ?? ''), count($kata) > 1 ? 0 : 1, 1));
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama_anak', 'like', "%{$v}%")
                ->orWhere('nik_anak', 'like', "%{$v}%")
                ->orWhere('no_akta', 'like', "%{$v}%")))
            ->when($in['jenis_kelamin'] ?? null, fn ($q, $v) => $q->where('jenis_kelamin', $v))
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->where('dusun', $v))
            ->when($in['penolong'] ?? null, fn ($q, $v) => $q->where('penolong', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)
            : $q->latest('tanggal_lahir');
    }

    public static function stats(): array
    {
        return [
            'total' => static::count(),
            'tahun_ini' => static::whereYear('tanggal_lahir', now()->year)->count(),
            'laki' => static::where('jenis_kelamin', 'L')->count(),
            'perempuan' => static::where('jenis_kelamin', 'P')->count(),
        ];
    }
}

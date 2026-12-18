<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Keluarga extends Model
{
    protected $table = 'keluarga';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_terbit' => 'date',
    ];

    public const SORTABLE = ['no_kk', 'kepala_keluarga', 'jumlah_anggota', 'tanggal_terbit'];

    /* ---------------------------------------------------------------- relasi */

    public function wilayahRt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(Penduduk::class, 'keluarga_id');
    }

    public function kepala(): HasOne
    {
        return $this->hasOne(Penduduk::class, 'keluarga_id')
            ->where('shdk', 'Kepala Keluarga');
    }

    /* ------------------------------------------------------------- accessor */

    public function getDusunAttribute(): ?string
    {
        return $this->wilayahRt?->parent?->parent?->nama;
    }

    public function getRwAttribute(): ?string
    {
        return $this->wilayahRt?->parent?->nama;
    }

    public function getRtAttribute(): ?string
    {
        return $this->wilayahRt?->nama;
    }

    /** Jumlah anggota — turunan (bukan kolom). Pakai withCount bila tersedia. */
    public function getJumlahAnggotaAttribute(): int
    {
        return $this->anggota_count ?? $this->anggota()->count();
    }

    /* -------------------------------------------------------- status otomatis */

    /** KK Arsip dikunci: anggota & data tidak bisa diubah sebelum diaktifkan kembali. */
    public function getTerkunciAttribute(): bool
    {
        return $this->status === 'Arsip';
    }

    /** Anggota yang masih hidup (warga maupun non-warga). */
    public function jumlahHidup(): int
    {
        return Penduduk::semua()->where('keluarga_id', $this->id)->where('status_dasar', 'hidup')->count();
    }

    /** KK Aktif tanpa satu pun anggota hidup → Arsip. */
    public static function arsipkanBilaKosong(?int $id): void
    {
        $kk = $id ? static::find($id) : null;
        if ($kk && $kk->status === 'Aktif' && $kk->jumlahHidup() === 0) {
            $kk->update(['status' => 'Arsip']);
        }
    }

    /** Anggota KK Arsip kembali hidup → KK Aktif lagi. */
    public static function aktifkanKembali(?int $id): void
    {
        if ($id) {
            static::whereKey($id)->where('status', 'Arsip')->update(['status' => 'Aktif']);
        }
    }

    /* ---------------------------------------------------------------- scope */

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('no_kk', 'like', "%{$v}%")
                ->orWhereHas('kepala', fn ($q) => $q->where('nama', 'like', "%{$v}%")->orWhere('nik', 'like', "%{$v}%"))))
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->whereHas('wilayahRt.parent.parent', fn ($q) => $q->where('nama', $v)))
            ->when($in['rw'] ?? null, fn ($q, $v) => $q->whereHas('wilayahRt.parent', fn ($q) => $q->where('nama', $v)))
            ->when($in['rt'] ?? null, fn ($q, $v) => $q->whereHas('wilayahRt', fn ($q) => $q->where('nama', $v)))
            ->when($in['kelas_sosial'] ?? null, fn ($q, $v) => $q->where('kelas_sosial', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return match ($sort) {
            'no_kk' => $q->orderBy('no_kk', $dir),
            'tanggal_terbit' => $q->orderBy('tanggal_terbit', $dir),
            'jumlah_anggota' => $q->withCount('anggota')->orderBy('anggota_count', $dir),
            'kepala_keluarga' => $q->orderBy(
                Penduduk::select('nama')->whereColumn('penduduk.keluarga_id', 'keluarga.id')
                    ->where('shdk', 'Kepala Keluarga')->limit(1),
                $dir
            ),
            default => $q->latest('id'),
        };
    }

    public static function stats(): array
    {
        return [
            'total' => static::count(),
            'jiwa' => Penduduk::whereNotNull('keluarga_id')->count(),
            'kepala_perempuan' => Penduduk::where('shdk', 'Kepala Keluarga')->where('jenis_kelamin', 'P')->count(),
            'prasejahtera' => static::where('kelas_sosial', 'Prasejahtera')->count(),
        ];
    }
}

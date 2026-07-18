<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    protected $table = 'wilayah';

    protected $fillable = ['level', 'nama', 'parent_id', 'ketua_id', 'urutan', 'locked'];

    protected $casts = ['locked' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function ketua(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'ketua_id');
    }

    /** Cari simpul RT dari nama dusun + rw + rt (untuk resolve alamat penduduk). */
    public static function cariRt(?string $dusun, ?string $rw, ?string $rt): ?self
    {
        if (! $dusun || ! $rw || ! $rt) {
            return null;
        }

        return static::where('level', 'rt')
            ->where('nama', $rt)
            ->whereHas('parent', fn ($q) => $q->where('nama', $rw)
                ->whereHas('parent', fn ($q) => $q->where('nama', $dusun)))
            ->first();
    }

    /**
     * Resolve simpul RT — dibuat bila belum ada (RW/RT adalah input teks bebas).
     * Nomor RW/RT dinormalisasi ke 3 digit ("1" → "001") agar tidak duplikat.
     */
    public static function resolveAtauBuatRt(?string $dusun, ?string $rw, ?string $rt): ?self
    {
        $rw = self::normalisasiNomor($rw);
        $rt = self::normalisasiNomor($rt);

        if (! $dusun || ! $rw || ! $rt) {
            return null;
        }

        if ($ada = static::cariRt($dusun, $rw, $rt)) {
            return $ada;
        }

        $dusunNode = static::firstOrCreate(['level' => 'dusun', 'nama' => $dusun, 'parent_id' => null]);
        $rwNode = static::firstOrCreate(['level' => 'rw', 'nama' => $rw, 'parent_id' => $dusunNode->id]);

        return static::firstOrCreate(['level' => 'rt', 'nama' => $rt, 'parent_id' => $rwNode->id]);
    }

    public static function normalisasiNomor(?string $n): ?string
    {
        $n = trim((string) $n);

        return ctype_digit($n) ? str_pad($n, 3, '0', STR_PAD_LEFT) : ($n ?: null);
    }

    /** Daftar nama dusun (untuk dropdown filter/form), tanpa baris terkunci LUAR DESA di form. */
    public static function daftarDusun(bool $tanpaLuarDesa = false): array
    {
        return static::where('level', 'dusun')
            ->when($tanpaLuarDesa, fn ($q) => $q->where('locked', false))
            ->orderBy('urutan')
            ->pluck('nama')
            ->all();
    }
}

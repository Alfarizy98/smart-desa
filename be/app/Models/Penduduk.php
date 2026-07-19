<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penduduk extends Model
{
    protected $table = 'penduduk';

    /** Kolom yang boleh diisi massal — selain FK internal yang di-set eksplisit. */
    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_kawin' => 'date',
        'tanggal_cerai' => 'date',
        'tanggal_akhir_paspor' => 'date',
        'tanggal_akhir_kitas' => 'date',
        'berat_lahir' => 'decimal:1',
    ];

    /** Whitelist kolom sortir dari header tabel FE (?sort=&dir=). */
    public const SORTABLE = ['nik', 'nama', 'umur'];

    /* ---------------------------------------------------------------- relasi */

    public function wilayahRt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class, 'keluarga_id');
    }

    public function ayah(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ayah_id');
    }

    public function ibu(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ibu_id');
    }

    /* ------------------------------------------------------------- accessor */

    public function getUmurAttribute(): ?int
    {
        return $this->tanggal_lahir?->age;
    }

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

    /** Inisial 2 huruf untuk avatar SVG (meniru FE). */
    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? ($kata[0] ?? ''), count($kata) > 1 ? 0 : 1, 1));
    }

    /**
     * NIK tersamar untuk ekspor/berkas yang bisa tersebar: 4 digit awal + 4 akhir
     * ditampilkan, bagian tengah (tanggal lahir + nomor urut) disembunyikan.
     * Contoh: 3203010101230000 → 3203********0000.
     */
    public function getNikTersamarAttribute(): ?string
    {
        return static::samarkanNik($this->nik);
    }

    public static function samarkanNik(?string $nik): ?string
    {
        if (! $nik) {
            return $nik;
        }

        return strlen($nik) === 16
            ? substr($nik, 0, 4).str_repeat('*', 8).substr($nik, -4)
            : $nik;
    }

    /* ---------------------------------------------------------------- scope */

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$v}%")
                ->orWhere('nik', 'like', "%{$v}%")
                ->orWhere('no_kk', 'like', "%{$v}%")))
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->whereHas(
                'wilayahRt.parent.parent', fn ($q) => $q->where('nama', $v)))
            ->when($in['rw'] ?? null, fn ($q, $v) => $q->whereHas(
                'wilayahRt.parent', fn ($q) => $q->where('nama', $v)))
            ->when($in['rt'] ?? null, fn ($q, $v) => $q->whereHas(
                'wilayahRt', fn ($q) => $q->where('nama', $v)))
            ->when($in['jenis_kelamin'] ?? null, fn ($q, $v) => $q->where('jenis_kelamin', $v))
            ->when($in['status_dasar'] ?? null, fn ($q, $v) => $q->where('status_dasar', $v))
            ->when($in['agama'] ?? null, fn ($q, $v) => $q->where('agama', $v))
            ->when($in['pendidikan'] ?? null, fn ($q, $v) => $q->where('pendidikan_kk', $v))
            ->when($in['pekerjaan'] ?? null, fn ($q, $v) => $q->where('pekerjaan', $v))
            ->when($in['status_kawin'] ?? null, fn ($q, $v) => $q->where('status_kawin', $v))
            ->when($in['status_penduduk'] ?? null, fn ($q, $v) => $q->where('status_penduduk', $v))
            ->when($in['golongan_darah'] ?? null, fn ($q, $v) => $q->where('golongan_darah', $v))
            ->when($in['kewarganegaraan'] ?? null, fn ($q, $v) => $q->where('kewarganegaraan', $v))
            ->when($in['kelompok_umur'] ?? null, function ($q, $v) {
                [$min, $max] = array_pad(explode('-', $v), 2, null);
                if (! is_numeric($min) || ! is_numeric($max)) {
                    return;
                }
                // umur N tahun ⇔ tanggal_lahir dalam rentang [now - (max+1) thn, now - min thn]
                $q->whereBetween('tanggal_lahir', [
                    Carbon::now()->subYears((int) $max + 1)->addDay()->toDateString(),
                    Carbon::now()->subYears((int) $min)->toDateString(),
                ]);
            });
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        if (! in_array($sort, self::SORTABLE, true)) {
            return $q->latest('id');
        }

        // umur diturunkan dari tanggal_lahir (umur naik = tanggal lahir turun)
        if ($sort === 'umur') {
            return $q->orderBy('tanggal_lahir', $dir === 'asc' ? 'desc' : 'asc');
        }

        return $q->orderBy($sort, $dir);
    }

    /** Angka stat-chip halaman list. */
    public static function stats(): array
    {
        $dasar = static::query()
            ->selectRaw("count(*) total")
            ->selectRaw("sum(jenis_kelamin = 'L') laki")
            ->selectRaw("sum(jenis_kelamin = 'P') perempuan")
            ->selectRaw("sum(shdk = 'Kepala Keluarga') kepala_keluarga")
            ->first();

        return [
            'total' => (int) $dasar->total,
            'laki' => (int) $dasar->laki,
            'perempuan' => (int) $dasar->perempuan,
            'kepala_keluarga' => (int) $dasar->kepala_keluarga,
        ];
    }
}

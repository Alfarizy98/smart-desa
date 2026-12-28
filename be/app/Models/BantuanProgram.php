<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Program bantuan sosial (PKH, BPNT, BLT-DD, …) dengan sasaran perorangan atau keluarga. */
class BantuanProgram extends Model
{
    protected $table = 'bantuan_program';

    protected $guarded = ['id'];

    protected $casts = ['nilai' => 'integer', 'tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];

    public const SASARAN = ['Penduduk', 'Keluarga'];

    public const ASAL_DANA = ['Pemerintah Pusat', 'Pemerintah Provinsi', 'Pemerintah Kabupaten/Kota', 'Dana Desa', 'Swasta / CSR', 'Lainnya'];

    public const BENTUK = ['Uang Tunai', 'Barang / Sembako', 'Layanan / Jasa', 'Lainnya'];

    public const STATUS = ['Aktif', 'Selesai'];

    /** Saran nama program (datalist); boleh diketik bebas. */
    public const CONTOH = [
        'Program Keluarga Harapan (PKH)',
        'Bantuan Pangan Non Tunai (BPNT)',
        'BLT Dana Desa',
        'Penerima Bantuan Iuran JKN (PBI-JK)',
        'Program Indonesia Pintar (PIP)',
        'Bantuan Rumah Tidak Layak Huni (RTLH)',
        'Bantuan Lansia',
        'Bantuan Penyandang Disabilitas',
    ];

    public const SORTABLE = ['nama', 'tanggal_mulai', 'penerima_count'];

    public function penerima(): HasMany
    {
        return $this->hasMany(BantuanPenerima::class, 'program_id');
    }

    public function isKeluarga(): bool
    {
        return $this->sasaran === 'Keluarga';
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', 'Aktif');
    }

    public function getPeriodeAttribute(): string
    {
        return $this->tanggal_mulai->translatedFormat('d M Y').' – '.($this->tanggal_selesai?->translatedFormat('d M Y') ?? 'sekarang');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where('nama', 'like', "%{$v}%"))
            ->when(in_array($in['sasaran'] ?? null, self::SASARAN, true), fn ($q) => $q->where('sasaran', $in['sasaran']))
            ->when(in_array($in['asal_dana'] ?? null, self::ASAL_DANA, true), fn ($q) => $q->where('asal_dana', $in['asal_dana']))
            ->when(in_array($in['status'] ?? null, self::STATUS, true), fn ($q) => $q->where('status', $in['status']));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)->orderBy('id')
            : $q->orderByRaw("CASE status WHEN 'Aktif' THEN 0 ELSE 1 END")->orderByDesc('tanggal_mulai')->orderBy('id');
    }
}

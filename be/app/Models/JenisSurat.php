<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Jenis surat + template HTML berisi [kode_isian] (lihat App\Support\KodeIsianRegistry & SuratMerge).
 * Sistem = bawaan: tidak boleh diubah/dihapus (hanya lihat & duplikat).
 */
class JenisSurat extends Model
{
    protected $table = 'jenis_surat';

    protected $guarded = ['id'];

    protected $casts = [
        'lampiran' => 'array',
        'aktif' => 'boolean',
        'favorit' => 'boolean',
        'boleh_non_warga' => 'boolean',
    ];

    public const SISTEM = 'Sistem';

    public const KUSTOM = 'Kustom';

    public const MASA_BERLAKU = ['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'];

    public const SORTABLE = ['nama', 'kode_klasifikasi'];

    public function isSistem(): bool
    {
        return $this->sumber === self::SISTEM;
    }

    /** "F-1.01, F-1.02" untuk tampilan & isian modal. */
    public function getLampiranTeksAttribute(): string
    {
        return implode(', ', $this->lampiran ?? []);
    }

    /** Ubah teks "F-1.01, F-1.02" → array bersih (tanpa duplikat/kosong). */
    public static function parseLampiran(?string $teks): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $teks)))));
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriSurat::class, 'kategori_surat_id');
    }

    /**
     * Yang boleh diajukan warga lewat Layanan Mandiri: aktif dan sudah punya template
     * (tanpa template petugas tidak bisa memprosesnya), serta sesuai status warga pemohon (null = katalog).
     */
    public function scopeUntukOnline(Builder $q, ?Penduduk $pemohon = null): Builder
    {
        return $q->where('aktif', true)->whereNotNull('template_html')->where('template_html', '!=', '')
            ->when($pemohon?->isNonWarga(), fn ($q) => $q->where('boleh_non_warga', true));
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$v}%")
                ->orWhere('kode_klasifikasi', 'like', "%{$v}%")))
            ->when($in['kategori'] ?? null, fn ($q, $v) => $v === 'kosong'
                ? $q->whereNull('kategori_surat_id')
                : $q->where('kategori_surat_id', (int) $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('aktif', $v === 'Aktif'))
            ->when($in['sumber'] ?? null, fn ($q, $v) => $q->where('sumber', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        // Default: favorit di atas, lalu urutan input
        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)
            : $q->orderByDesc('favorit')->orderBy('id');
    }

    public static function stats(): array
    {
        $s = static::query()
            ->selectRaw('count(*) total')
            // alias JANGAN sama dgn nama kolom ber-cast (aktif/favorit → boolean)
            ->selectRaw('sum(aktif = 1) jml_aktif')
            ->selectRaw('sum(favorit = 1) jml_favorit')
            ->first();

        return [
            'total' => (int) $s->total,
            'aktif' => (int) $s->jml_aktif,
            'nonaktif' => (int) $s->total - (int) $s->jml_aktif,
            'favorit' => (int) $s->jml_favorit,
        ];
    }

    /** Persyaratan dokumen jenis ini (Daftar Persyaratan). */
    public function syarat(): BelongsToMany
    {
        return $this->belongsToMany(SyaratSurat::class, 'jenis_surat_syarat')->orderBy('kode');
    }
}

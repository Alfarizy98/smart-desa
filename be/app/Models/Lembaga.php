<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

/** Lembaga kemasyarakatan desa (pola OpenSID). Ketua = anggota berjabatan "Ketua". */
class Lembaga extends Model
{
    protected $table = 'lembaga';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_sk' => 'date'];

    public const KATEGORI = [
        'Badan Permusyawaratan Desa (BPD)',
        'Lembaga Pemberdayaan Masyarakat (LPM)',
        'PKK',
        'Karang Taruna',
        'Posyandu',
        'Lembaga Adat',
        'Linmas',
        'BUMDes',
        'Kelompok Tani / Nelayan',
        'Kelompok Usaha / Koperasi',
        'Majelis Taklim / Keagamaan',
        'Lainnya',
    ];

    /** Jabatan baku (urutan tampil); boleh juga jabatan lain yang diketik. */
    public const JABATAN = ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Koordinator', 'Anggota'];

    public const STATUS = ['Aktif', 'Nonaktif'];

    public const SORTABLE = ['kode', 'nama', 'kategori', 'anggota_count'];

    public function anggota(): HasMany
    {
        // urut: jabatan baku dulu (Ketua → Anggota), jabatan lain, lalu nama
        return $this->hasMany(LembagaAnggota::class)
            ->orderByRaw("CASE jabatan WHEN 'Ketua' THEN 1 WHEN 'Wakil Ketua' THEN 2 WHEN 'Sekretaris' THEN 3 WHEN 'Bendahara' THEN 4 WHEN 'Koordinator' THEN 5 WHEN 'Anggota' THEN 7 ELSE 6 END")
            ->orderBy('id');
    }

    public function ketua(): HasOne
    {
        return $this->hasOne(LembagaAnggota::class)->where('jabatan', 'Ketua');
    }

    /** Bidang BPD (Permendagri 110/2016 Pasal 27): kunci => [judul, pola di jabatan anggota]. */
    public const BIDANG_BPD = [
        'pemerintahan' => ['Bidang Penyelenggaraan Pemerintahan Desa & Pembinaan Kemasyarakatan', '/pemerintahan|kemasyarakatan/i'],
        'pembangunan' => ['Bidang Pembangunan Desa & Pemberdayaan Masyarakat', '/pembangunan|pemberdayaan/i'],
    ];

    /** Isian jabatan yang dikenali bagan BPD (saran di form anggota). */
    public const JABATAN_BIDANG_BPD = [
        'Ketua Bidang Pemerintahan', 'Anggota Bidang Pemerintahan',
        'Ketua Bidang Pembangunan', 'Anggota Bidang Pembangunan',
    ];

    public function isBpd(): bool
    {
        // seeder/data lama menyimpan "BPD", formulir menyimpan nama lengkapnya
        return (bool) preg_match('/\bBPD\b|Badan Permusyawaratan/i', (string) $this->kategori);
    }

    /**
     * Pengelompokan anggota untuk bagan struktur organisasi.
     * BPD: anggota masuk bidang bila jabatan (atau keterangan) menyebut "Bidang …".
     *
     * @return array{ketua:?LembagaAnggota,wakil:Collection,pengurus:Collection,bidang:array,anggota:Collection}
     */
    public function susunanBagan(): array
    {
        $sisa = $this->anggota->values();
        $ambil = function (callable $cocok) use (&$sisa) {
            [$ya, $tidak] = $sisa->partition($cocok);
            $sisa = $tidak->values();

            return $ya->values();
        };

        $ketua = $ambil(fn ($a) => $a->jabatan === 'Ketua')->first();
        $wakil = $ambil(fn ($a) => $a->jabatan === 'Wakil Ketua');

        $bidang = [];
        if ($this->isBpd()) {
            foreach (self::BIDANG_BPD as $kunci => [$judul, $pola]) {
                $isi = $ambil(function ($a) use ($pola) {
                    $teks = stripos($a->jabatan, 'bidang') !== false ? $a->jabatan : (string) $a->keterangan;

                    return stripos($teks, 'bidang') !== false && preg_match($pola, $teks);
                });
                [$pimpinan, $lain] = $isi->partition(fn ($a) => preg_match('/^(ketua|koordinator)/i', $a->jabatan));
                $bidang[$kunci] = ['judul' => $judul, 'ketua' => $pimpinan->first(), 'anggota' => $pimpinan->skip(1)->concat($lain)->values()];
            }
        }

        $pengurus = $ambil(fn ($a) => $a->jabatan !== 'Anggota');

        return ['ketua' => $ketua, 'wakil' => $wakil, 'pengurus' => $pengurus, 'bidang' => $bidang, 'anggota' => $sisa];
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    /** Kode berikutnya: LMB-001, LMB-002, … */
    public static function kodeBerikutnya(): string
    {
        $maks = static::where('kode', 'like', 'LMB-%')->pluck('kode')
            ->map(fn ($k) => (int) substr($k, 4))->max() ?? 0;

        return sprintf('LMB-%03d', $maks + 1);
    }

    /** Posyandu aktif (dipakai modul Kesehatan). */
    public function scopePosyandu(Builder $q): Builder
    {
        return $q->where('kategori', 'Posyandu')->where('status', 'Aktif')->orderBy('nama');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$v}%")->orWhere('kode', 'like', "%{$v}%")->orWhere('no_sk', 'like', "%{$v}%")))
            ->when($in['kategori'] ?? null, fn ($q, $v) => $q->where('kategori', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)->orderBy('id')
            : $q->orderBy('kode')->orderBy('id');
    }
}

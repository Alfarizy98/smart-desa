<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;

/**
 * APBDes satu tahun anggaran. Angka anggaran & realisasi selalu dihitung dari
 * rincian (KeuanganAnggaran) dan transaksinya (KeuanganRealisasi).
 */
class KeuanganApbdes extends Model
{
    protected $table = 'keuangan_apbdes';

    protected $guarded = ['id'];

    protected $casts = ['tahun' => 'integer', 'terbit' => 'boolean', 'tanggal_penetapan' => 'date'];

    public const STATUS = ['Rancangan', 'Ditetapkan', 'Perubahan'];

    public const BADGE_STATUS = ['Rancangan' => 'is-pending', 'Ditetapkan' => 'is-active', 'Perubahan' => 'is-info'];

    public function anggaran(): HasMany
    {
        return $this->hasMany(KeuanganAnggaran::class, 'apbdes_id');
    }

    public function realisasi(): HasManyThrough
    {
        return $this->hasManyThrough(KeuanganRealisasi::class, KeuanganAnggaran::class, 'apbdes_id', 'anggaran_id');
    }

    public function scopeTerbit(Builder $q): Builder
    {
        return $q->where('terbit', true);
    }

    /** Realisasi hanya boleh dicatat setelah APBDes ditetapkan. */
    public function bolehRealisasi(): bool
    {
        return $this->status !== 'Rancangan';
    }

    /** Rincian lengkap + jumlah realisasinya (realisasi_sum_jumlah). */
    public function rincian(): Collection
    {
        return $this->anggaran()->withSum('realisasi', 'jumlah')
            ->orderBy('rekening')->orderBy('kode')->orderBy('id')->get();
    }

    /**
     * Ringkasan APBDes: per kelompok [anggaran, realisasi, persen] + surplus/defisit,
     * pembiayaan netto, dan SiLPA (sisa lebih) untuk anggaran dan realisasi.
     *
     * @param  Collection<int, KeuanganAnggaran>|null  $rincian
     */
    public function ringkasan(?Collection $rincian = null): array
    {
        $rincian ??= $this->rincian();
        $hasil = [];
        foreach (array_keys(KeuanganAnggaran::KELOMPOK) as $k) {
            $baris = $rincian->where('kelompok', $k);
            $a = (int) $baris->sum('anggaran');
            $r = (int) $baris->sum(fn ($x) => $x->realisasi_total);
            $hasil[$k] = ['anggaran' => $a, 'realisasi' => $r, 'persen' => self::persen($r, $a)];
        }
        foreach (['anggaran', 'realisasi'] as $j) {
            $hasil['surplus'][$j] = $hasil['pendapatan'][$j] - $hasil['belanja'][$j];
            $hasil['netto'][$j] = $hasil['pembiayaan_terima'][$j] - $hasil['pembiayaan_keluar'][$j];
            $hasil['silpa'][$j] = $hasil['surplus'][$j] + $hasil['netto'][$j];
        }

        return $hasil;
    }

    /**
     * Ringkasan untuk publik: pendapatan per kode rekening, belanja per bidang, belanja per
     * sumber dana. Tiap baris ['uraian', 'anggaran', 'realisasi'] (urut kode).
     *
     * @param  Collection<int, KeuanganAnggaran>|null  $rincian
     */
    public function kelompokPublik(?Collection $rincian = null): array
    {
        $rincian ??= $this->rincian();
        $baris = fn (Collection $grup, callable $nama) => $grup->sortKeys()->map(fn ($isi, $k) => [
            'uraian' => $nama($k),
            'anggaran' => (int) $isi->sum('anggaran'),
            'realisasi' => (int) $isi->sum(fn ($r) => $r->realisasi_total),
        ])->values()->all();
        $belanja = $rincian->where('kelompok', 'belanja');

        return [
            'pendapatan' => $baris($rincian->where('kelompok', 'pendapatan')->groupBy('rekening'), fn ($k) => KeuanganAnggaran::REKENING['pendapatan'][$k] ?? $k),
            'belanja' => $baris($belanja->groupBy('rekening'), fn ($k) => KeuanganAnggaran::REKENING['belanja'][$k] ?? $k),
            'sumber' => collect($baris($belanja->groupBy('sumber_dana'), fn ($k) => KeuanganAnggaran::SUMBER_DANA[$k] ?? $k))
                ->sortByDesc('anggaran')->values()->all(),
        ];
    }

    public static function persen(int|float $bagian, int|float $dari): float
    {
        return $dari > 0 ? round($bagian / $dari * 100, 1) : 0.0;
    }

    public static function rupiah(int|float|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }
}

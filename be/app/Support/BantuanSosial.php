<?php

namespace App\Support;

use App\Models\BantuanPenerima;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksaan data penerima bantuan:
 * - program_lain: penerima (orang yang sama ATAU satu KK) juga terdaftar di program Aktif lain,
 *   mis. penerima PKH yang juga diusulkan BLT-DD;
 * - masalah: penerima sudah meninggal/pindah/bukan warga, KK sudah diarsipkan,
 *   atau perwakilan sudah keluar dari KK sasaran.
 */
final class BantuanSosial
{
    /**
     * Isi $penerima->catatan untuk tiap penerima (relasi penduduk & keluarga sebaiknya sudah dimuat).
     *
     * @param  Collection<int, BantuanPenerima>  $penerima
     * @return Collection<int, BantuanPenerima>
     */
    public static function periksa(Collection $penerima): Collection
    {
        $indeks = self::indeksAktif();
        $perOrang = $indeks->groupBy('penduduk_id');
        $perKk = $indeks->whereNotNull('kk')->groupBy('kk');

        return $penerima->each(function (BantuanPenerima $p) use ($perOrang, $perKk) {
            $kk = $p->kk_id;
            $lain = collect($perOrang->get($p->penduduk_id, []))
                ->merge($kk ? $perKk->get($kk, []) : [])
                ->where('program_id', '!=', $p->program_id)
                ->pluck('program')->unique()->sort()->values()->all();

            $masalah = [];
            $d = $p->penduduk;
            if (! $d) {
                $masalah[] = 'Data penduduk tidak ditemukan';
            } else {
                if ($d->status_dasar !== 'hidup') {
                    $masalah[] = 'Penduduk berstatus '.ucfirst($d->status_dasar);
                } elseif ($d->status_warga !== 'warga') {
                    $masalah[] = 'Bukan warga desa';
                }
                if ($p->keluarga_id && (int) $d->keluarga_id !== (int) $p->keluarga_id) {
                    $masalah[] = 'Perwakilan sudah tidak tercatat di KK ini';
                }
            }
            if ($p->keluarga_id && $p->keluarga?->status === 'Arsip') {
                $masalah[] = 'KK sudah diarsipkan';
            }

            $p->catatan = ['program_lain' => $lain, 'masalah' => $masalah];
        });
    }

    /** Ringkasan seluruh penerima program Aktif: jumlah, bermasalah, KK penerima >1 program. */
    public static function ringkasan(): array
    {
        $penerima = BantuanPenerima::whereHas('program', fn ($q) => $q->aktif())
            ->with(['penduduk:id,keluarga_id,status_dasar,status_warga', 'keluarga:id,status'])->get();
        self::periksa($penerima);
        $indeks = self::indeksAktif();

        return [
            'penerima' => $penerima->count(),
            'masalah' => $penerima->filter(fn ($p) => $p->catatan['masalah'])->count(),
            'kk_ganda' => $indeks->whereNotNull('kk')->groupBy('kk')
                ->filter(fn ($g) => $g->pluck('program_id')->unique()->count() > 1)->count(),
        ];
    }

    /** Semua penerima program Aktif: [program_id, program, penduduk_id, kk]. */
    private static function indeksAktif(): Collection
    {
        return DB::table('bantuan_penerima as b')
            ->join('bantuan_program as p', 'p.id', '=', 'b.program_id')
            ->leftJoin('penduduk as d', 'd.id', '=', 'b.penduduk_id')
            ->where('p.status', 'Aktif')
            ->get(['b.program_id', 'p.nama as program', 'b.penduduk_id', DB::raw('COALESCE(b.keluarga_id, d.keluarga_id) as kk')]);
    }
}

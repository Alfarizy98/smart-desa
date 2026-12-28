<?php

namespace App\Support;

use App\Models\InventarisDesa;
use Illuminate\Support\Collection;

/**
 * Rekapitulasi Inventaris & Kekayaan Desa satu tahun anggaran (posisi 31 Desember),
 * per golongan Permendagri 1/2016: nilai awal tahun + penambahan − penghapusan = nilai akhir tahun.
 */
class RekapInventaris
{
    /**
     * @return array{tahun:int, golongan:list<array>, total:array, asal:list<array>, tambah:Collection, kurang:Collection}
     */
    public static function hitung(int $tahun): array
    {
        $semua = InventarisDesa::where('tahun_perolehan', '<=', $tahun)
            ->orderBy('golongan')->orderBy('kode_barang')->get();

        $dimiliki = fn (InventarisDesa $i, int $th) => $i->tahun_perolehan <= $th && (! $i->tanggal_hapus || $i->tanggal_hapus->year > $th);
        $akhir = $semua->filter(fn ($i) => $dimiliki($i, $tahun));
        $awal = $semua->filter(fn ($i) => $dimiliki($i, $tahun - 1));
        $tambah = $semua->filter(fn ($i) => $i->tahun_perolehan === $tahun)->values();
        $kurang = $semua->filter(fn ($i) => $i->tanggal_hapus && $i->tanggal_hapus->year === $tahun)->values();

        $golongan = collect(InventarisDesa::GOLONGAN)->map(function (string $g) use ($akhir, $awal, $tambah, $kurang) {
            $ini = $akhir->where('golongan', $g);
            $tanah = $g === InventarisDesa::TANAH;

            return [
                'golongan' => $g,
                'kib' => InventarisDesa::GOLONGAN_INFO[$g][2],
                'ikon' => InventarisDesa::GOLONGAN_INFO[$g][0],
                'tint' => InventarisDesa::GOLONGAN_INFO[$g][1],
                'tanah' => $tanah,
                'item' => $ini->count(),
                'unit' => (int) $ini->sum('jumlah'),
                'luas' => $tanah ? (float) $ini->sum('luas') : null,
                'nilai_awal' => (int) $awal->where('golongan', $g)->sum('harga'),
                'tambah' => (int) $tambah->where('golongan', $g)->sum('harga'),
                'kurang' => (int) $kurang->where('golongan', $g)->sum('harga'),
                'nilai_akhir' => (int) $ini->sum('harga'),
                'baik' => $tanah ? null : $ini->where('kondisi', 'Baik')->count(),
                'rusak_ringan' => $tanah ? null : $ini->where('kondisi', 'Rusak Ringan')->count(),
                'rusak_berat' => $tanah ? null : $ini->where('kondisi', 'Rusak Berat')->count(),
            ];
        })->all();

        $g = collect($golongan);
        $total = [
            'item' => $g->sum('item'), 'unit' => $g->sum('unit'), 'luas' => (float) $g->sum('luas'),
            'nilai_awal' => $g->sum('nilai_awal'), 'tambah' => $g->sum('tambah'), 'kurang' => $g->sum('kurang'), 'nilai_akhir' => $g->sum('nilai_akhir'),
            'baik' => $g->sum('baik'), 'rusak_ringan' => $g->sum('rusak_ringan'), 'rusak_berat' => $g->sum('rusak_berat'),
        ];

        $asal = collect(InventarisDesa::ASAL)
            ->map(fn ($a) => ['asal' => $a, 'item' => $akhir->where('asal', $a)->count(), 'nilai' => (int) $akhir->where('asal', $a)->sum('harga')])
            ->filter(fn ($r) => $r['item'] > 0)
            ->map(fn ($r) => $r + ['persen' => $total['nilai_akhir'] > 0 ? round($r['nilai'] / $total['nilai_akhir'] * 100, 1) : 0])
            ->values()->all();

        return compact('tahun', 'golongan', 'total', 'asal', 'tambah', 'kurang');
    }

    /** Tahun yang bisa dipilih: dari perolehan tertua s.d. tahun berjalan. */
    public static function daftarTahun(): array
    {
        $ini = (int) now()->year;
        $awal = (int) (InventarisDesa::min('tahun_perolehan') ?: $ini);

        return range($ini, max(min($awal, $ini), $ini - 30));
    }
}

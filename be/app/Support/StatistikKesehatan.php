<?php

namespace App\Support;

use App\Models\KesehatanKehamilan;
use App\Models\KesehatanPengukuran;
use App\Models\Penduduk;
use Illuminate\Support\Collection;

/**
 * Statistik kesehatan desa dari pengukuran terakhir tiap balita: prevalensi stunting
 * (TB/U), wasting (BB/TB), underweight (BB/U), rekap per dusun, tren 12 bulan, dan
 * sasaran ibu hamil. Dipakai dasbor admin dan halaman publik (agregat saja).
 */
final class StatistikKesehatan
{
    /** Dusun dengan balita terukur di bawah angka ini tidak ditampilkan rinci di publik (cegah identifikasi anak). */
    public const MIN_SEL_PUBLIK = 5;

    public static function hitung(): array
    {
        $balita = Penduduk::balita()->with(['pengukuranTerakhir.posyandu:id,nama', 'wilayahRt.parent.parent'])->get();
        $terukur = $balita->filter(fn ($b) => $b->pengukuranTerakhir);
        $tbTerukur = $terukur->filter(fn ($b) => $b->pengukuranTerakhir->status_tbu);
        $bbtbTerukur = $terukur->filter(fn ($b) => $b->pengukuranTerakhir->status_bbtb);

        $stunting = self::jumlah($tbTerukur, 'status_tbu', Antropometri::STUNTING);
        $wasting = self::jumlah($bbtbTerukur, 'status_bbtb', Antropometri::WASTING);
        $underweight = self::jumlah($terukur, 'status_bbu', Antropometri::UNDERWEIGHT);

        $ditimbangBulanIni = KesehatanPengukuran::whereIn('penduduk_id', $balita->pluck('id'))
            ->where('tanggal_ukur', '>=', now()->startOfMonth()->toDateString())->distinct()->count('penduduk_id');

        $perDusun = $balita->groupBy(fn ($b) => $b->dusun ?: 'Tanpa Dusun')->map(function ($grup) {
            $t = $grup->filter(fn ($b) => $b->pengukuranTerakhir);
            $tb = $t->filter(fn ($b) => $b->pengukuranTerakhir->status_tbu);

            return [
                'balita' => $grup->count(),
                'terukur' => $t->count(),
                'stunting' => self::jumlah($tb, 'status_tbu', Antropometri::STUNTING),
                'persen_stunting' => self::persen(self::jumlah($tb, 'status_tbu', Antropometri::STUNTING), $tb->count()),
                'wasting' => self::jumlah($t->filter(fn ($b) => $b->pengukuranTerakhir->status_bbtb), 'status_bbtb', Antropometri::WASTING),
                'underweight' => self::jumlah($t, 'status_bbu', Antropometri::UNDERWEIGHT),
            ];
        })->sortKeys();

        $hamil = KesehatanKehamilan::aktif()->with('penduduk:id,nama,nik,tanggal_lahir')->orderBy('hpl')->get();

        return [
            'balita' => $balita,
            'stats' => [
                'balita' => $balita->count(),
                'terukur' => $terukur->count(),
                'ditimbang' => $ditimbangBulanIni,
                'persen_ditimbang' => self::persen($ditimbangBulanIni, $balita->count()),
                'stunting' => $stunting, 'persen_stunting' => self::persen($stunting, $tbTerukur->count()), 'dasar_stunting' => $tbTerukur->count(),
                'wasting' => $wasting, 'persen_wasting' => self::persen($wasting, $bbtbTerukur->count()), 'dasar_wasting' => $bbtbTerukur->count(),
                'underweight' => $underweight, 'persen_underweight' => self::persen($underweight, $terukur->count()), 'dasar_underweight' => $terukur->count(),
                'hamil' => $hamil->count(),
                'risiko' => $hamil->filter->risiko_tinggi->count(),
                'hpl_dekat' => $hamil->filter(fn ($k) => $k->hpl->between(today(), today()->addDays(30)))->count(),
            ],
            'perDusun' => $perDusun,
            'trenBulan' => self::tren(),
            'perhatian' => $terukur->filter(fn ($b) => $b->pengukuranTerakhir->stunting
                    || in_array($b->pengukuranTerakhir->status_bbtb, Antropometri::WASTING, true)
                    || $b->pengukuranTerakhir->status_bbu === 'Berat Badan Sangat Kurang')
                ->sortBy(fn ($b) => $b->pengukuranTerakhir->z_tbu ?? 0)->take(10),
            'hamil' => $hamil,
        ];
    }

    /** Tren 12 bulan: % stunting dari pengukuran terakhir tiap anak dalam bulan itu. */
    public static function tren(): Collection
    {
        $mulai = now()->startOfMonth()->subMonths(11);
        $data = KesehatanPengukuran::where('tanggal_ukur', '>=', $mulai->toDateString())->whereNotNull('status_tbu')
            ->orderBy('tanggal_ukur')->get(['penduduk_id', 'tanggal_ukur', 'status_tbu'])
            ->groupBy(fn ($p) => $p->tanggal_ukur->format('Y-m'))
            ->map(fn ($grup) => $grup->keyBy('penduduk_id'));

        return collect(range(0, 11))->map(function ($i) use ($mulai, $data) {
            $bln = $mulai->copy()->addMonths($i);
            $isi = $data->get($bln->format('Y-m'), collect());
            $n = $isi->filter(fn ($p) => in_array($p->status_tbu, Antropometri::STUNTING, true))->count();

            return ['label' => $bln->translatedFormat('M y'), 'diukur' => $isi->count(), 'stunting' => $n, 'persen' => self::persen($n, $isi->count())];
        });
    }

    public static function persen(int $n, int $dari): float
    {
        return $dari ? round($n / $dari * 100, 1) : 0;
    }

    private static function jumlah(Collection $kumpulan, string $kolom, array $kategori): int
    {
        return $kumpulan->filter(fn ($b) => in_array($b->pengukuranTerakhir->{$kolom}, $kategori, true))->count();
    }
}

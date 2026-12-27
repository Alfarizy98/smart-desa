<?php

namespace App\Http\Controllers;

use App\Models\KesehatanKehamilan;
use App\Models\KesehatanPengukuran;
use App\Models\Penduduk;
use App\Support\Antropometri;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Dasbor Kesehatan: prevalensi stunting/wasting/underweight balita dan sasaran ibu hamil. */
class KesehatanController extends Controller
{
    public function index(): View
    {
        $balita = Penduduk::balita()->with(['pengukuranTerakhir.posyandu:id,nama', 'wilayahRt.parent.parent'])->get();
        $terukur = $balita->filter(fn ($b) => $b->pengukuranTerakhir);
        $tbTerukur = $terukur->filter(fn ($b) => $b->pengukuranTerakhir->status_tbu);
        $bbtbTerukur = $terukur->filter(fn ($b) => $b->pengukuranTerakhir->status_bbtb);

        $hitung = fn ($kumpulan, string $kolom, array $kategori) => $kumpulan->filter(fn ($b) => in_array($b->pengukuranTerakhir->{$kolom}, $kategori, true))->count();
        $persen = fn (int $n, int $dari) => $dari ? round($n / $dari * 100, 1) : 0;

        $stunting = $hitung($tbTerukur, 'status_tbu', Antropometri::STUNTING);
        $wasting = $hitung($bbtbTerukur, 'status_bbtb', Antropometri::WASTING);
        $underweight = $hitung($terukur, 'status_bbu', Antropometri::UNDERWEIGHT);

        $awalBulan = now()->startOfMonth();
        $ditimbangBulanIni = KesehatanPengukuran::whereIn('penduduk_id', $balita->pluck('id'))
            ->where('tanggal_ukur', '>=', $awalBulan->toDateString())->distinct()->count('penduduk_id');

        // Rekap per dusun
        $perDusun = $balita->groupBy(fn ($b) => $b->dusun ?: 'Tanpa Dusun')->map(function ($grup) use ($hitung) {
            $t = $grup->filter(fn ($b) => $b->pengukuranTerakhir);

            return [
                'balita' => $grup->count(),
                'terukur' => $t->count(),
                'stunting' => $hitung($t->filter(fn ($b) => $b->pengukuranTerakhir->status_tbu), 'status_tbu', Antropometri::STUNTING),
                'wasting' => $hitung($t->filter(fn ($b) => $b->pengukuranTerakhir->status_bbtb), 'status_bbtb', Antropometri::WASTING),
                'underweight' => $hitung($t, 'status_bbu', Antropometri::UNDERWEIGHT),
            ];
        })->sortKeys();

        // Tren 12 bulan: % stunting dari pengukuran terakhir tiap anak per bulan
        $mulai = now()->startOfMonth()->subMonths(11);
        $tren = KesehatanPengukuran::where('tanggal_ukur', '>=', $mulai->toDateString())->whereNotNull('status_tbu')
            ->orderBy('tanggal_ukur')->get(['penduduk_id', 'tanggal_ukur', 'status_tbu'])
            ->groupBy(fn ($p) => $p->tanggal_ukur->format('Y-m'))
            ->map(fn ($grup) => $grup->keyBy('penduduk_id'));   // terakhir per anak dalam bulan itu
        $trenBulan = collect(range(0, 11))->map(function ($i) use ($mulai, $tren, $persen) {
            $bln = $mulai->copy()->addMonths($i);
            $data = $tren->get($bln->format('Y-m'), collect());
            $n = $data->filter(fn ($p) => in_array($p->status_tbu, Antropometri::STUNTING, true))->count();

            return ['label' => $bln->translatedFormat('M y'), 'diukur' => $data->count(), 'stunting' => $n, 'persen' => $persen($n, $data->count())];
        });

        $perhatian = $terukur->filter(fn ($b) => $b->pengukuranTerakhir->stunting
                || in_array($b->pengukuranTerakhir->status_bbtb, Antropometri::WASTING, true)
                || $b->pengukuranTerakhir->status_bbu === 'Berat Badan Sangat Kurang')
            ->sortBy(fn ($b) => $b->pengukuranTerakhir->z_tbu ?? 0)->take(10);

        $hamil = KesehatanKehamilan::aktif()->with('penduduk:id,nama,nik,tanggal_lahir')->orderBy('hpl')->get();

        return view('kesehatan.index', [
            'stats' => [
                'balita' => $balita->count(),
                'ditimbang' => $ditimbangBulanIni,
                'persen_ditimbang' => $persen($ditimbangBulanIni, $balita->count()),
                'stunting' => $stunting, 'persen_stunting' => $persen($stunting, $tbTerukur->count()), 'dasar_stunting' => $tbTerukur->count(),
                'wasting' => $wasting, 'persen_wasting' => $persen($wasting, $bbtbTerukur->count()), 'dasar_wasting' => $bbtbTerukur->count(),
                'underweight' => $underweight, 'persen_underweight' => $persen($underweight, $terukur->count()), 'dasar_underweight' => $terukur->count(),
                'hamil' => $hamil->count(),
                'risiko' => $hamil->filter->risiko_tinggi->count(),
                'hpl_dekat' => $hamil->filter(fn ($k) => $k->hpl->between(today(), today()->addDays(30)))->count(),
            ],
            'perDusun' => $perDusun,
            'trenBulan' => $trenBulan,
            'perhatian' => $perhatian,
            'hamilTerdekat' => $hamil->take(8),
            'bulanIni' => Carbon::now()->translatedFormat('F Y'),
            'activeKey' => 'kesehatan',
        ]);
    }
}

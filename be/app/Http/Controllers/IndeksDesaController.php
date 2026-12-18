<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndeksDesaRequest;
use App\Models\IdentitasDesa;
use App\Models\IndeksDesa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Statistik → Indeks Desa (ID). Data per tahun diisi manual sesuai penetapan
 * Kemendesa; sinkron API (idm/id.kemendesa.go.id) menyusul lewat kolom `sumber`.
 */
class IndeksDesaController extends Controller
{
    public function index(Request $request): View
    {
        $riwayat = IndeksDesa::orderBy('tahun')->get();
        $terpilih = $riwayat->firstWhere('tahun', (int) $request->query('tahun')) ?? $riwayat->last();
        $sebelum = $terpilih ? $riwayat->where('tahun', '<', $terpilih->tahun)->last() : null;

        $dimensi = $terpilih ? $terpilih->dimensiTerisi() : [];
        arsort($dimensi);

        return view('statistik.index', [
            'riwayat' => $riwayat,
            'terpilih' => $terpilih,
            'sebelum' => $sebelum,
            'selisih' => $terpilih && $sebelum ? round($terpilih->skor - $sebelum->skor, 2) : null,
            'tertinggi' => array_key_first($dimensi),
            'terendah' => count($dimensi) > 1 ? array_key_last($dimensi) : null,
            'desa' => IdentitasDesa::ambil(),
            'activeKey' => 'statistik',
        ]);
    }

    public function create(Request $request): View
    {
        $ada = IndeksDesa::pluck('tahun')->all();
        $tahun = collect(range(now()->year, IndeksDesa::TAHUN_AWAL))->first(fn ($t) => ! in_array($t, $ada, true));

        return $this->formView(new IndeksDesa(['tahun' => $tahun, 'sumber' => 'Manual']));
    }

    public function edit(IndeksDesa $statistik): View
    {
        return $this->formView($statistik);
    }

    private function formView(IndeksDesa $indeks): View
    {
        return view('statistik.form', ['indeks' => $indeks, 'activeKey' => 'statistik']);
    }

    public function store(IndeksDesaRequest $request): RedirectResponse
    {
        $i = $this->simpanAman(fn () => IndeksDesa::create($request->validated()), 'Indeks Desa');

        return redirect()->route('statistik.index', ['tahun' => $i->tahun])
            ->with('sukses', "Indeks Desa tahun {$i->tahun} berhasil disimpan.");
    }

    public function update(IndeksDesaRequest $request, IndeksDesa $statistik): RedirectResponse
    {
        $this->simpanAman(fn () => $statistik->update($request->validated()), 'Indeks Desa');

        return redirect()->route('statistik.index', ['tahun' => $statistik->tahun])
            ->with('sukses', "Indeks Desa tahun {$statistik->tahun} berhasil diperbarui.");
    }

    public function destroy(IndeksDesa $statistik): RedirectResponse
    {
        $statistik->delete();

        return redirect()->route('statistik.index')
            ->with('sukses', "Indeks Desa tahun {$statistik->tahun} berhasil dihapus.");
    }
}

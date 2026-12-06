<?php

namespace App\Http\Controllers;

use App\Http\Requests\KelahiranRequest;
use App\Models\Kelahiran;
use App\Models\Wilayah;
use App\Services\KelahiranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelahiranController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function __construct(private KelahiranService $service) {}

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $kelahiran = Kelahiran::query()
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('kelahiran.index', [
            'kelahiran' => $kelahiran,
            'stats' => Kelahiran::stats(),
            'dusunList' => Wilayah::daftarDusun(),
            'penolongList' => \App\Models\Kelahiran::PENOLONG,
            'activeKey' => 'kelahiran',
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Kelahiran);
    }

    public function store(KelahiranRequest $request): RedirectResponse
    {
        $kelahiran = $this->simpanAman(fn () => $this->service->buat($request->validated()), 'kelahiran');

        return redirect()->route('kelahiran.index')
            ->with('sukses', "Kelahiran {$kelahiran->nama_anak} dicatat & bayi terdaftar sebagai penduduk.");
    }

    public function edit(Kelahiran $kelahiran): View
    {
        return $this->formView($kelahiran);
    }

    public function update(KelahiranRequest $request, Kelahiran $kelahiran): RedirectResponse
    {
        $this->simpanAman(fn () => $this->service->perbarui($kelahiran, $request->validated()), 'kelahiran');

        return redirect()->route('kelahiran.index')
            ->with('sukses', "Data kelahiran {$kelahiran->nama_anak} berhasil diperbarui.");
    }

    public function destroy(Kelahiran $kelahiran): RedirectResponse
    {
        $nama = $kelahiran->nama_anak;
        $this->service->hapus($kelahiran);

        return redirect()->route('kelahiran.index')
            ->with('sukses', "Data kelahiran {$nama} dihapus (data penduduk bayi ikut dihapus).");
    }

    /* ------------------------------------------------------------- privat */

    private function formView(Kelahiran $kelahiran): View
    {
        return view('kelahiran.form', [
            'kelahiran' => $kelahiran,
            'penolongList' => \App\Models\Kelahiran::PENOLONG,
            'dusunList' => Wilayah::daftarDusun(tanpaLuarDesa: true),
            'activeKey' => 'kelahiran',
        ]);
    }
}

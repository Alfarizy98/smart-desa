<?php

namespace App\Http\Controllers;

use App\Http\Requests\MutasiRequest;
use App\Models\Mutasi;
use App\Models\Referensi;
use App\Models\Wilayah;
use App\Services\MutasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MutasiController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function __construct(private MutasiService $service) {}

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $mutasi = Mutasi::with('penduduk')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('mutasi.index', [
            'mutasi' => $mutasi,
            'stats' => Mutasi::stats(),
            'dusunList' => Wilayah::daftarDusun(),
            'activeKey' => 'mutasi',
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Mutasi);
    }

    public function store(MutasiRequest $request): RedirectResponse
    {
        $mutasi = $this->simpanAman(fn () => $this->service->buat($request->validated()), 'mutasi');

        return redirect()->route('mutasi.index')
            ->with('sukses', "Mutasi {$mutasi->jenis_mutasi} atas nama {$mutasi->nama} berhasil dicatat.");
    }

    public function edit(Mutasi $mutasi): View
    {
        return $this->formView($mutasi);
    }

    public function update(MutasiRequest $request, Mutasi $mutasi): RedirectResponse
    {
        $this->simpanAman(fn () => $this->service->perbarui($mutasi, $request->validated()), 'mutasi');

        return redirect()->route('mutasi.index')
            ->with('sukses', "Data mutasi atas nama {$mutasi->nama} berhasil diperbarui.");
    }

    public function destroy(Mutasi $mutasi): RedirectResponse
    {
        $nama = $mutasi->nama;
        $this->service->hapus($mutasi);

        return redirect()->route('mutasi.index')
            ->with('sukses', "Data mutasi atas nama {$nama} dihapus (status penduduk dikembalikan).");
    }

    /* ------------------------------------------------------------- privat */

    private function formView(Mutasi $mutasi): View
    {
        return view('mutasi.form', [
            'mutasi' => $mutasi,
            'referensi' => Referensi::opsi(['jenis_mutasi', 'alasan_mutasi']),
            'dusunList' => Wilayah::daftarDusun(tanpaLuarDesa: true),
            'activeKey' => 'mutasi',
        ]);
    }
}

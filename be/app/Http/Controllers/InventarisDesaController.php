<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventarisDesaRequest;
use App\Models\InventarisDesa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventarisDesaController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;
        $aktif = InventarisDesa::whereNull('tanggal_hapus');

        return view('inventaris.index', [
            'inventaris' => InventarisDesa::filter($request->query())->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => [
                'aktif' => (clone $aktif)->count(),
                'nilai' => (int) (clone $aktif)->sum('harga'),
                'rusak' => (clone $aktif)->where('kondisi', '!=', 'Baik')->count(),
                'dihapus' => InventarisDesa::whereNotNull('tanggal_hapus')->count(),
            ],
            'activeKey' => 'inventaris',
        ]);
    }

    public function create(): View
    {
        return view('inventaris.form', [
            'item' => new InventarisDesa([
                'kode_barang' => InventarisDesa::kodeBerikutnya(), 'tahun_perolehan' => now()->year,
                'jumlah' => 1, 'satuan' => 'Unit', 'kondisi' => 'Baik', 'asal' => 'Dibeli Sendiri',
            ]),
            'activeKey' => 'inventaris',
        ]);
    }

    public function store(InventarisDesaRequest $request): RedirectResponse
    {
        $item = $this->simpanAman(fn () => InventarisDesa::create($request->validated()), 'inventaris');

        return redirect()->route('inventaris.index')->with('sukses', "Barang \"{$item->nama_barang}\" ({$item->kode_barang}) berhasil dicatat.");
    }

    public function edit(InventarisDesa $inventaris): View
    {
        return view('inventaris.form', ['item' => $inventaris, 'activeKey' => 'inventaris']);
    }

    public function update(InventarisDesaRequest $request, InventarisDesa $inventaris): RedirectResponse
    {
        $this->simpanAman(fn () => $inventaris->update($request->validated()), 'inventaris');

        return redirect()->route('inventaris.index')->with('sukses', "Barang \"{$inventaris->nama_barang}\" berhasil diperbarui.");
    }

    public function destroy(InventarisDesa $inventaris): RedirectResponse
    {
        $nama = $inventaris->nama_barang;
        $inventaris->delete();

        return redirect()->route('inventaris.index')->with('sukses', "Data barang \"{$nama}\" dihapus dari buku inventaris.");
    }
}

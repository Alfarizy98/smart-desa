<?php

namespace App\Http\Controllers;

use App\Http\Requests\TanahDesaRequest;
use App\Models\TanahDesa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TanahDesaController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;
        $kas = TanahDesa::where('kategori', TanahDesa::KAS_DESA);

        return view('tanah-desa.index', [
            'tanah' => TanahDesa::filter($request->query())->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => [
                'kas' => (clone $kas)->count(),
                'luas_kas' => (float) (clone $kas)->sum('luas'),
                'desa' => TanahDesa::where('kategori', TanahDesa::DI_DESA)->count(),
                'sertifikat' => TanahDesa::where('status_hak', '!=', 'Belum Bersertifikat')->whereNotNull('nomor_sertifikat')->count(),
            ],
            'activeKey' => 'tanah-desa',
        ]);
    }

    public function create(Request $request): View
    {
        $kategori = in_array($request->query('kategori'), TanahDesa::KATEGORI, true) ? $request->query('kategori') : TanahDesa::KAS_DESA;

        return view('tanah-desa.form', [
            'tanah' => new TanahDesa(['kategori' => $kategori, 'status_hak' => 'Hak Milik']),
            'activeKey' => 'tanah-desa',
        ]);
    }

    public function store(TanahDesaRequest $request): RedirectResponse
    {
        $t = $this->simpanAman(fn () => TanahDesa::create($request->validated()), 'tanah');

        return redirect()->route('tanah-desa.index')->with('sukses', "Bidang tanah {$t->kategori} ({$t->luas_teks}) berhasil dicatat.");
    }

    public function edit(TanahDesa $tanah): View
    {
        return view('tanah-desa.form', ['tanah' => $tanah, 'activeKey' => 'tanah-desa']);
    }

    public function update(TanahDesaRequest $request, TanahDesa $tanah): RedirectResponse
    {
        $this->simpanAman(fn () => $tanah->update($request->validated()), 'tanah');

        return redirect()->route('tanah-desa.index')->with('sukses', 'Data bidang tanah berhasil diperbarui.');
    }

    public function destroy(TanahDesa $tanah): RedirectResponse
    {
        $tanah->delete();

        return redirect()->route('tanah-desa.index')->with('sukses', 'Data bidang tanah dihapus.');
    }
}

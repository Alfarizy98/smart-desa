<?php

namespace App\Http\Controllers;

use App\Http\Requests\PetaObjekRequest;
use App\Models\IdentitasDesa;
use App\Models\Media;
use App\Models\PetaKategori;
use App\Models\PetaObjek;
use App\Models\Wilayah;
use App\Support\PetaDesa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Modul Peta Desa: objek titik/area/garis di peta (pola OpenSID "Pemetaan"). */
class PetaController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;

        $objek = PetaObjek::with(['kategori', 'wilayah:id,nama'])
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        $perJenis = PetaObjek::query()->join('peta_kategori', 'peta_kategori.id', '=', 'peta_objek.peta_kategori_id')
            ->selectRaw('peta_kategori.jenis, COUNT(*) as n')->groupBy('peta_kategori.jenis')->pluck('n', 'jenis');

        return view('peta.index', [
            'objek' => $objek,
            'kategori' => PetaKategori::urut()->get(),
            'dusun' => $this->dusun(),
            'stats' => [
                'titik' => (int) ($perJenis['titik'] ?? 0),
                'area' => (int) ($perJenis['area'] ?? 0),
                'garis' => (int) ($perJenis['garis'] ?? 0),
                'nonaktif' => PetaObjek::where('status', 'Nonaktif')->count(),
            ],
            'peta' => PetaDesa::data(publik: false),
            'activeKey' => 'peta',
        ]);
    }

    public function create(Request $request): View
    {
        $kategori = PetaKategori::urut()->get();
        $awal = $kategori->firstWhere('id', $request->integer('kategori')) ?? $kategori->first();

        return $this->form(new PetaObjek(['peta_kategori_id' => $awal?->id, 'status' => 'Aktif']), $kategori);
    }

    public function store(PetaObjekRequest $request): RedirectResponse
    {
        $o = $this->simpanAman(fn () => DB::transaction(fn () => PetaObjek::create($request->dataObjek() + [
            'foto' => $this->foto(null, $request),
            'user_id' => $request->user()?->id,
        ])), 'objek peta');

        return redirect()->route('peta.index')->with('sukses', "Objek \"{$o->nama}\" berhasil ditambahkan ke peta.");
    }

    public function edit(PetaObjek $peta): View
    {
        return $this->form($peta, PetaKategori::urut()->get());
    }

    public function update(PetaObjekRequest $request, PetaObjek $peta): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(fn () => $peta->update($request->dataObjek() + [
            'foto' => $this->foto($peta->foto, $request),
        ])), 'objek peta');

        return redirect()->route('peta.index')->with('sukses', "Objek \"{$peta->nama}\" berhasil diperbarui.");
    }

    public function destroy(PetaObjek $peta): RedirectResponse
    {
        $nama = $peta->nama;
        $foto = $peta->foto;
        $this->simpanAman(fn () => $peta->delete(), 'objek peta');
        if ($foto && ! Media::milikPustaka($foto)) {
            Storage::disk('public')->delete($foto);
        }

        return redirect()->route('peta.index')->with('sukses', "Objek \"{$nama}\" berhasil dihapus dari peta.");
    }

    private function form(PetaObjek $objek, $kategori): View
    {
        $desa = IdentitasDesa::ambil();

        return view('peta.form', [
            'objek' => $objek,
            'kategori' => $kategori,
            'dusun' => $this->dusun(),
            'tengah' => $desa->latitude && $desa->longitude
                ? ['lat' => (float) $desa->latitude, 'lng' => (float) $desa->longitude, 'ada' => true]
                : ['lat' => -6.9175, 'lng' => 107.6191, 'ada' => false],
            // objek lain sebagai acuan saat menggambar (tidak bisa diubah dari sini)
            'acuan' => PetaDesa::data(publik: false)['fitur'],
            'activeKey' => 'peta',
        ]);
    }

    /** Unggah baru → Media Library · pilih dari Media Library · hapus · atau tetap. */
    private function foto(?string $lama, PetaObjekRequest $request): ?string
    {
        $baru = match (true) {
            $request->hasFile('foto') => Media::simpanUnggahan($request->file('foto'), 'Gambar', $request->user()?->id, $request->input('nama'))->path,
            $request->filled('foto_media') => Media::findOrFail($request->integer('foto_media'))->path,
            $request->boolean('hapus_foto') => null,
            default => $lama,
        };
        if ($lama && $lama !== $baru && ! Media::milikPustaka($lama)) {
            Storage::disk('public')->delete($lama);
        }

        return $baru;
    }

    private function dusun()
    {
        return Wilayah::where('level', 'dusun')->where('locked', false)->orderBy('urutan')->orderBy('id')->get(['id', 'nama']);
    }
}

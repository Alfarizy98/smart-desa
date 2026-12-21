<?php

namespace App\Http\Controllers;

use App\Http\Requests\HalamanStatisRequest;
use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Models\WebMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Aplikasi Web → Halaman Statis (profil, sejarah, visi-misi, … atau tautan). */
class HalamanStatisController extends Controller
{
    public function index(Request $request): View
    {
        $halaman = HalamanStatis::filter($request->query())->orderBy('judul')->get();
        $dipakaiMenu = WebMenu::where('tipe_tautan', WebMenu::HALAMAN)->pluck('target')->countBy();

        return view('halaman-statis.index', [
            'halaman' => $halaman,
            'dipakaiMenu' => $dipakaiMenu,
            'jumlah' => ['total' => HalamanStatis::count(), 'terbit' => HalamanStatis::terbit()->count()],
            'activeKey' => 'halaman-statis',
        ]);
    }

    public function create(): View
    {
        return view('halaman-statis.form', [
            'halaman' => new HalamanStatis(['status' => 'Terbit', 'tipe_tautan' => HalamanStatis::KONTEN]),
            'kategori' => ArtikelKategori::orderBy('nama')->get(['id', 'nama', 'slug', 'status']),
            'activeKey' => 'halaman-statis',
        ]);
    }

    public function edit(HalamanStatis $halaman): View
    {
        return view('halaman-statis.form', [
            'halaman' => $halaman,
            'kategori' => ArtikelKategori::orderBy('nama')->get(['id', 'nama', 'slug', 'status']),
            'activeKey' => 'halaman-statis',
        ]);
    }

    public function store(HalamanStatisRequest $request): RedirectResponse
    {
        $h = $this->simpanAman(fn () => HalamanStatis::create($request->dataHalaman()), 'halaman');

        return redirect()->route('halaman-statis.index')->with('sukses', "Halaman \"{$h->judul}\" berhasil disimpan.");
    }

    /** Slug berubah → tautan menu navbar ke halaman ini ikut diperbarui. */
    public function update(HalamanStatisRequest $request, HalamanStatis $halaman): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request, $halaman) {
            $lama = $halaman->path;
            $halaman->update($request->dataHalaman());
            WebMenu::where('tipe_tautan', WebMenu::HALAMAN)->where('target', $lama)->update(['target' => $halaman->path]);
        }), 'halaman');

        return redirect()->route('halaman-statis.index')->with('sukses', "Halaman \"{$halaman->judul}\" berhasil diperbarui.");
    }

    public function destroy(HalamanStatis $halaman): RedirectResponse
    {
        if (WebMenu::where('tipe_tautan', WebMenu::HALAMAN)->where('target', $halaman->path)->exists()) {
            return back()->with('gagal', "Halaman \"{$halaman->judul}\" tidak bisa dihapus: masih dipakai di Menu Navbar. Hapus atau ubah menunya terlebih dahulu.");
        }

        $halaman->delete();

        return redirect()->route('halaman-statis.index')->with('sukses', "Halaman \"{$halaman->judul}\" berhasil dihapus.");
    }
}

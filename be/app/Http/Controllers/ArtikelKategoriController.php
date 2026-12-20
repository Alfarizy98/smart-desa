<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArtikelKategoriRequest;
use App\Models\ArtikelKategori;
use App\Models\WebMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Aplikasi Web → Kategori Artikel (tambah/ubah lewat modal di halaman daftar). */
class ArtikelKategoriController extends Controller
{
    public function index(): View
    {
        $kategori = ArtikelKategori::withCount('artikel')->orderBy('id')->get();

        return view('artikel-kategori.index', [
            'kategori' => $kategori,
            'totalArtikel' => $kategori->sum('artikel_count'),
            'activeKey' => 'kategori-artikel',
        ]);
    }

    public function store(ArtikelKategoriRequest $request): RedirectResponse
    {
        $k = $this->simpanAman(fn () => ArtikelKategori::create($request->validated()), 'kategori');

        return redirect()->route('kategori-artikel.index')->with('sukses', "Kategori {$k->nama} berhasil ditambahkan.");
    }

    /** Slug berubah → tautan menu navbar ke kategori ini ikut diperbarui. */
    public function update(ArtikelKategoriRequest $request, ArtikelKategori $kategori): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request, $kategori) {
            $lama = '/kategori/'.$kategori->slug;
            $kategori->update($request->validated());
            WebMenu::where('tipe_tautan', WebMenu::KATEGORI)->where('target', $lama)
                ->update(['target' => '/kategori/'.$kategori->slug]);
        }), 'kategori');

        return redirect()->route('kategori-artikel.index')->with('sukses', "Kategori {$kategori->nama} berhasil diperbarui.");
    }

    public function destroy(ArtikelKategori $kategori): RedirectResponse
    {
        if (($n = $kategori->artikel()->count()) > 0) {
            return back()->with('gagal', "Kategori {$kategori->nama} tidak bisa dihapus: masih dipakai {$n} artikel. Pindahkan artikelnya ke kategori lain, atau nonaktifkan kategori ini.");
        }
        if (WebMenu::where('tipe_tautan', WebMenu::KATEGORI)->where('target', '/kategori/'.$kategori->slug)->exists()) {
            return back()->with('gagal', "Kategori {$kategori->nama} tidak bisa dihapus: masih dipakai di Menu Navbar. Hapus atau ubah menunya terlebih dahulu.");
        }

        $kategori->delete();

        return redirect()->route('kategori-artikel.index')->with('sukses', "Kategori {$kategori->nama} berhasil dihapus.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebMenuRequest;
use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Models\WebMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Aplikasi Web → Menu Navbar (2 tingkat, urutan naik/turun di antara saudara). */
class WebMenuController extends Controller
{
    public function index(): View
    {
        $susunan = WebMenu::susunan();
        $halaman = HalamanStatis::orderBy('judul')->get(['id', 'judul', 'slug', 'status']);
        $kategori = ArtikelKategori::orderBy('nama')->get(['id', 'nama', 'slug', 'status']);

        return view('web-menu.index', [
            'menu' => $susunan,
            'stats' => WebMenu::stats(),
            'halaman' => $halaman,
            'kategori' => $kategori,
            'opsiInduk' => $susunan->whereNull('induk_id')->values(),
            // id saudara pertama/terakhir per induk → tombol naik/turun dinonaktifkan
            'batas' => $susunan->groupBy(fn ($m) => (string) $m->induk_id)
                ->map(fn ($g) => [$g->first()->id, $g->last()->id]),
            'activeKey' => 'menu-web',
        ]);
    }

    public function store(WebMenuRequest $request): RedirectResponse
    {
        $data = $request->dataMenu();
        $data['urutan'] = WebMenu::urutanBaru($data['induk_id']);
        $m = $this->simpanAman(fn () => WebMenu::create($data), 'menu');

        return redirect()->route('menu-web.index')->with('sukses', "Menu {$m->judul} berhasil ditambahkan.");
    }

    public function update(WebMenuRequest $request, WebMenu $menu): RedirectResponse
    {
        $data = $request->dataMenu();
        if ($menu->isTetap()) {
            // Beranda tetap menu utama bertipe Beranda; hanya judul & status yang bisa diubah
            $data = ['judul' => $data['judul'], 'status' => $data['status']];
        } elseif ($data['induk_id'] !== $menu->induk_id) {
            $data['urutan'] = WebMenu::urutanBaru($data['induk_id']); // pindah induk → taruh di akhir
        }

        $this->simpanAman(fn () => $menu->update($data), 'menu');

        return redirect()->route('menu-web.index')->with('sukses', "Menu {$menu->judul} berhasil diperbarui.");
    }

    public function destroy(WebMenu $menu): RedirectResponse
    {
        if ($menu->isTetap()) {
            return back()->with('gagal', 'Menu Beranda adalah menu tetap dan tidak dapat dihapus. Nonaktifkan bila tidak ingin ditampilkan.');
        }
        if ($menu->anak()->exists()) {
            return back()->with('gagal', "Menu {$menu->judul} tidak bisa dihapus: masih punya submenu "
                .$menu->anak()->pluck('judul')->join(', ', ' dan ').'. Hapus atau pindahkan submenu terlebih dahulu.');
        }

        DB::transaction(fn () => $menu->delete());

        return redirect()->route('menu-web.index')->with('sukses', "Menu {$menu->judul} berhasil dihapus.");
    }

    public function urutan(Request $request, WebMenu $menu): RedirectResponse
    {
        $arah = $request->validate(['arah' => ['required', 'in:naik,turun']])['arah'];
        $menu->pindahUrutan($arah);

        return redirect()->back(fallback: route('menu-web.index'));
    }
}

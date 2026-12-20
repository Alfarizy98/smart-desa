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

/**
 * Aplikasi Web → Menu Navbar (pola OpenSID): halaman utama berisi menu utama saja;
 * tombol "Sub Menu" membuka daftar submenu milik menu tersebut. Dua tingkat,
 * urutan naik/turun di antara saudara, kunci/buka = Nonaktif/Aktif.
 */
class WebMenuController extends Controller
{
    public function index(): View
    {
        return $this->daftar(null);
    }

    public function submenu(WebMenu $menu): View
    {
        abort_if($menu->induk_id !== null || $menu->isTetap(), 404);

        return $this->daftar($menu);
    }

    private function daftar(?WebMenu $induk): View
    {
        $menu = WebMenu::where('induk_id', $induk?->id)->withCount('anak')
            ->orderBy('urutan')->orderBy('id')->get();

        return view('web-menu.index', [
            'induk' => $induk,
            'menu' => $menu,
            'stats' => WebMenu::stats(),
            'halaman' => HalamanStatis::orderBy('judul')->get(['id', 'judul', 'slug', 'status']),
            'kategori' => ArtikelKategori::orderBy('nama')->get(['id', 'nama', 'slug', 'status']),
            'activeKey' => 'menu-web',
        ]);
    }

    /** Kembali ke daftar tempat menu berada (utama atau submenu induknya). */
    private function keDaftar(?int $indukId): RedirectResponse
    {
        return $indukId ? redirect()->route('menu-web.submenu', $indukId) : redirect()->route('menu-web.index');
    }

    public function store(WebMenuRequest $request): RedirectResponse
    {
        $data = $request->dataMenu();
        $data['urutan'] = WebMenu::urutanBaru($data['induk_id']);
        $m = $this->simpanAman(fn () => WebMenu::create($data), 'menu');

        return $this->keDaftar($m->induk_id)
            ->with('sukses', ($m->induk_id ? 'Submenu' : 'Menu')." {$m->judul} berhasil ditambahkan.");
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

        return $this->keDaftar($menu->induk_id)->with('sukses', "Menu {$menu->judul} berhasil diperbarui.");
    }

    /** Kunci/buka: Aktif ⇄ Nonaktif. */
    public function status(WebMenu $menu): RedirectResponse
    {
        $baru = $menu->isAktif() ? 'Nonaktif' : 'Aktif';
        $this->simpanAman(fn () => $menu->update(['status' => $baru]), 'menu');

        return redirect()->back(fallback: route('menu-web.index'))
            ->with('sukses', "Menu {$menu->judul} ".($baru === 'Aktif' ? 'diaktifkan (tampil di navbar).' : 'dinonaktifkan (disembunyikan dari navbar).'));
    }

    public function destroy(WebMenu $menu): RedirectResponse
    {
        if ($menu->isTetap()) {
            return back()->with('gagal', 'Menu Beranda adalah menu tetap dan tidak dapat dihapus. Nonaktifkan bila tidak ingin ditampilkan.');
        }
        if ($menu->anak()->exists()) {
            return back()->with('gagal', "Menu {$menu->judul} tidak bisa dihapus: masih punya submenu "
                .$menu->anak()->pluck('judul')->join(', ', ' dan ').'. Hapus submenu terlebih dahulu lewat tombol Sub Menu.');
        }

        DB::transaction(fn () => $menu->delete());

        return $this->keDaftar($menu->induk_id)->with('sukses', "Menu {$menu->judul} berhasil dihapus.");
    }

    public function urutan(Request $request, WebMenu $menu): RedirectResponse
    {
        $arah = $request->validate(['arah' => ['required', 'in:naik,turun']])['arah'];
        $menu->pindahUrutan($arah);

        return redirect()->back(fallback: route('menu-web.index'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\PetaKategoriRequest;
use App\Models\PetaKategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Master kategori objek peta (jenis, warna, ikon) — dikelola lewat modal di satu halaman. */
class PetaKategoriController extends Controller
{
    public function index(): View
    {
        return view('peta.kategori', [
            'kategori' => PetaKategori::urut()->withCount('objek')->get(),
            'activeKey' => 'peta-kategori',
        ]);
    }

    public function store(PetaKategoriRequest $request): RedirectResponse
    {
        $k = $this->simpanAman(fn () => PetaKategori::create($request->validated() + [
            'urutan' => (int) PetaKategori::max('urutan') + 1,
        ]), 'kategori peta');

        return redirect()->route('peta-kategori.index')->with('sukses', "Kategori \"{$k->nama}\" berhasil ditambahkan.");
    }

    public function update(PetaKategoriRequest $request, PetaKategori $kategori): RedirectResponse
    {
        $this->simpanAman(fn () => $kategori->update($request->validated()), 'kategori peta');

        return redirect()->route('peta-kategori.index')->with('sukses', "Kategori \"{$kategori->nama}\" berhasil diperbarui.");
    }

    public function destroy(PetaKategori $kategori): RedirectResponse
    {
        if ($kategori->objek()->exists()) {
            return back()->with('gagal', "Kategori \"{$kategori->nama}\" masih dipakai {$kategori->objek()->count()} objek peta. Pindahkan atau hapus objeknya dulu.");
        }
        $nama = $kategori->nama;
        $kategori->delete();

        return redirect()->route('peta-kategori.index')->with('sukses', "Kategori \"{$nama}\" berhasil dihapus.");
    }
}

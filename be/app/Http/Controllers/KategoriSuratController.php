<?php

namespace App\Http\Controllers;

use App\Models\IdentitasDesa;
use App\Models\KategoriSurat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengaturan Surat → Kategori Surat.
 * Mengatur pengelompokan jenis surat yang tampil sebagai dropdown di Cetak Surat.
 */
class KategoriSuratController extends Controller
{
    public function index(): View
    {
        return view('kategori-surat.index', [
            'kategori' => KategoriSurat::withCount('jenisSurat')->urut()->get(),
            'identitasDesa' => IdentitasDesa::ambil(),
            'activeKey' => 'jenis-surat',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['urutan'] = $data['urutan'] ?? ((int) KategoriSurat::max('urutan') + 1);
        $kat = $this->simpanAman(fn () => KategoriSurat::create($data), 'kategori surat');

        return redirect()->route('kategori-surat.index')
            ->with('sukses', "Kategori surat \"{$kat->nama}\" berhasil ditambahkan.");
    }

    public function update(Request $request, KategoriSurat $kategoriSurat): RedirectResponse
    {
        $data = $this->validasi($request, $kategoriSurat);
        $data['urutan'] = $data['urutan'] ?? $kategoriSurat->urutan;
        $this->simpanAman(fn () => $kategoriSurat->update($data), 'kategori surat');

        return redirect()->route('kategori-surat.index')
            ->with('sukses', "Kategori surat \"{$kategoriSurat->nama}\" berhasil diperbarui.");
    }

    public function destroy(KategoriSurat $kategoriSurat): RedirectResponse
    {
        $nama = $kategoriSurat->nama;
        // FK nullOnDelete: jenis surat dalam kategori ini otomatis menjadi "Tanpa Kategori"
        $this->simpanAman(fn () => $kategoriSurat->delete(), 'kategori surat');

        return redirect()->route('kategori-surat.index')
            ->with('sukses', "Kategori surat \"{$nama}\" dihapus. Surat di dalamnya dipindahkan ke Tanpa Kategori.");
    }

    private function validasi(Request $request, ?KategoriSurat $kat = null): array
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:80', Rule::unique('kategori_surat', 'nama')->ignore($kat)],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
        ], [], [
            'nama' => 'nama kategori',
            'deskripsi' => 'deskripsi',
            'urutan' => 'urutan',
            'status' => 'status',
        ]);

        return [
            'nama' => $v['nama'],
            'deskripsi' => ($v['deskripsi'] ?? '') !== '' ? $v['deskripsi'] : null,
            'urutan' => $v['urutan'] !== null && $v['urutan'] !== '' ? (int) $v['urutan'] : null,
            'aktif' => $v['status'] === 'Aktif',
        ];
    }
}

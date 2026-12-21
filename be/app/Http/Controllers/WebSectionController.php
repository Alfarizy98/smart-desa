<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebSectionRequest;
use App\Models\IdentitasDesa;
use App\Models\Media;
use App\Models\WebSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Aplikasi Web → Section Beranda: nyalakan/matikan, urutkan, dan atur isi tiap section. */
class WebSectionController extends Controller
{
    public function index(): View
    {
        return view('web-section.index', [
            'section' => WebSection::query()->whereIn('kunci', array_keys(WebSection::JENIS))->urut()->get(),
            'activeKey' => 'section-beranda',
        ]);
    }

    /** Simpan urutan + status aktif semua section sekaligus. */
    public function simpan(Request $request): RedirectResponse
    {
        $kunci = array_keys(WebSection::JENIS);
        $d = $request->validate([
            'urutan' => ['required', 'array', 'size:'.count($kunci)],
            'urutan.*' => ['required', 'distinct', Rule::in($kunci)],
            'aktif' => ['array'],
            'aktif.*' => [Rule::in($kunci)],
        ]);

        $this->simpanAman(fn () => DB::transaction(function () use ($d) {
            foreach ($d['urutan'] as $i => $k) {
                WebSection::where('kunci', $k)->update(['urutan' => $i + 1, 'aktif' => in_array($k, $d['aktif'] ?? [], true)]);
            }
        }), 'susunan section beranda');

        return redirect()->route('section-beranda.index')->with('sukses', 'Susunan section beranda disimpan.');
    }

    public function edit(string $kunci): View
    {
        $s = $this->section($kunci);

        return view('web-section.edit', [
            's' => $s,
            'desa' => IdentitasDesa::ambil(),
            'mediaUmkm' => Media::whereIn('path', collect($s->o('item', []))->pluck('gambar')->filter())->get()->keyBy('path'),
            'activeKey' => 'section-beranda',
        ]);
    }

    public function update(WebSectionRequest $request, string $kunci): RedirectResponse
    {
        $s = $this->section($kunci);
        $d = $request->validated();

        $this->simpanAman(fn () => $s->update([
            'judul' => $d['judul'] ?? null,
            'alis' => $d['alis'] ?? null,
            'deskripsi' => $d['deskripsi'] ?? null,
            'aktif' => (bool) $d['aktif'],
            'opsi' => $request->opsi(),
        ]), 'section beranda');

        $pesan = "Section {$s->nama} disimpan.";
        if ($s->fresh()->aktif && ($kurang = $s->fresh()->perluIsi())) {
            $pesan .= " Catatan: {$kurang} Section belum tampil di web sampai isinya lengkap.";
        }

        return redirect()->route('section-beranda.index')->with('sukses', $pesan);
    }

    private function section(string $kunci): WebSection
    {
        abort_unless(array_key_exists($kunci, WebSection::JENIS), 404);

        return WebSection::firstOrCreate(['kunci' => $kunci], ['aktif' => false, 'urutan' => 99]);
    }
}

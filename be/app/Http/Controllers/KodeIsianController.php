<?php

namespace App\Http\Controllers;

use App\Http\Requests\KodeIsianRequest;
use App\Models\KodeIsian;
use App\Support\KodeIsianRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Kode isian KUSTOM template surat. Tampil sebagai tab "Kode Isian" di Pengaturan Umum Surat
 * (bersama kode sistem sebagai rujukan); controller ini menyimpan/mengubah/menghapus.
 */
class KodeIsianController extends Controller
{
    /** Halaman lama → tab Kode Isian di Pengaturan Umum Surat (filter ikut dibawa). */
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('pengaturan-surat.edit', ['tab' => 'kode-isian'] + $request->only('q', 'tipe'));
    }

    /** Daftar kode (sistem + kustom) untuk menu "Kode Isian" TinyMCE. */
    public function daftar(): JsonResponse
    {
        return response()->json(KodeIsianRegistry::untukEditor());
    }

    public function store(KodeIsianRequest $request): RedirectResponse
    {
        $k = $this->simpanAman(fn () => KodeIsian::create($request->dataKode()), 'kode isian');

        return redirect()->route('pengaturan-surat.edit', ['tab' => 'kode-isian'])->with('sukses', "Kode isian [{$k->kode}] ditambahkan.");
    }

    public function update(KodeIsianRequest $request, KodeIsian $kodeIsian): RedirectResponse
    {
        $lama = $kodeIsian->kode;
        $this->simpanAman(fn () => $kodeIsian->update($request->dataKode()), 'kode isian');

        $pesan = "Kode isian [{$kodeIsian->kode}] diperbarui.";
        if ($lama !== $kodeIsian->kode && ($n = count(KodeIsianRegistry::pemakaian()[$lama] ?? []))) {
            $pesan .= " Perhatian: {$n} template masih memakai [{$lama}] — ganti manual di editor template.";
        }

        return redirect()->route('pengaturan-surat.edit', ['tab' => 'kode-isian'])->with('sukses', $pesan);
    }

    public function destroy(KodeIsian $kodeIsian): RedirectResponse
    {
        $n = count(KodeIsianRegistry::pemakaian()[$kodeIsian->kode] ?? []);
        $kodeIsian->delete();

        return redirect()->route('pengaturan-surat.edit', ['tab' => 'kode-isian'])->with('sukses', "Kode isian [{$kodeIsian->kode}] dihapus."
            .($n ? " {$n} template yang memakainya kini menampilkan kode itu apa adanya." : ''));
    }

}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\KodeIsianRequest;
use App\Models\JenisSurat;
use App\Models\KodeIsian;
use App\Support\KodeIsianRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kode isian KUSTOM template surat (Pengaturan Surat › Kode Isian). Kode sistem
 * tampil di halaman yang sama sebagai rujukan (hanya-baca).
 */
class KodeIsianController extends Controller
{
    public function index(Request $request): View
    {
        $kustom = KodeIsian::query()->filter($request->query())->orderBy('kode')->get();

        return view('kode-isian.index', [
            'kustom' => $kustom,
            'sistem' => KodeIsianRegistry::SISTEM,
            'dipakai' => $this->pemakaian(),
            'stats' => [
                'sistem' => count(KodeIsianRegistry::kodeSistem()),
                'kustom' => KodeIsian::count(),
                'manual' => KodeIsian::where('tipe', KodeIsian::MANUAL)->count(),
            ],
            'tipe' => KodeIsian::TIPE,
            'activeKey' => 'kode-isian',
        ]);
    }

    /** Daftar kode (sistem + kustom) untuk menu "Kode Isian" TinyMCE. */
    public function daftar(): JsonResponse
    {
        return response()->json(KodeIsianRegistry::untukEditor());
    }

    public function store(KodeIsianRequest $request): RedirectResponse
    {
        $k = $this->simpanAman(fn () => KodeIsian::create($request->dataKode()), 'kode isian');

        return redirect()->route('kode-isian.index')->with('sukses', "Kode isian [{$k->kode}] ditambahkan.");
    }

    public function update(KodeIsianRequest $request, KodeIsian $kodeIsian): RedirectResponse
    {
        $lama = $kodeIsian->kode;
        $this->simpanAman(fn () => $kodeIsian->update($request->dataKode()), 'kode isian');

        $pesan = "Kode isian [{$kodeIsian->kode}] diperbarui.";
        if ($lama !== $kodeIsian->kode && ($n = count($this->pemakaian()[$lama] ?? []))) {
            $pesan .= " Perhatian: {$n} template masih memakai [{$lama}] — ganti manual di editor template.";
        }

        return redirect()->route('kode-isian.index')->with('sukses', $pesan);
    }

    public function destroy(KodeIsian $kodeIsian): RedirectResponse
    {
        $n = count($this->pemakaian()[$kodeIsian->kode] ?? []);
        $kodeIsian->delete();

        return redirect()->route('kode-isian.index')->with('sukses', "Kode isian [{$kodeIsian->kode}] dihapus."
            .($n ? " {$n} template yang memakainya kini menampilkan kode itu apa adanya." : ''));
    }

    /** kode => [nama jenis surat yang templatenya memakai kode itu]. */
    private function pemakaian(): array
    {
        $peta = [];
        JenisSurat::whereNotNull('template_html')->get(['nama', 'template_html'])
            ->each(function (JenisSurat $j) use (&$peta) {
                foreach (KodeIsianRegistry::kodeDalam($j->template_html) as $kode) {
                    $peta[$kode][] = $j->nama;
                }
            });

        return $peta;
    }
}

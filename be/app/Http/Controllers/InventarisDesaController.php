<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventarisDesaRequest;
use App\Models\IdentitasDesa;
use App\Models\InventarisDesa;
use App\Support\RekapInventaris;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inventaris & Kekayaan Desa: semua aset desa per golongan (termasuk Tanah Kas Desa),
 * detail per aset + Kartu Inventaris (PDF), dan rekapitulasi tahunan (PDF).
 */
class InventarisDesaController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;
        $aktif = InventarisDesa::whereNull('tanggal_hapus');

        return view('inventaris.index', [
            'inventaris' => InventarisDesa::filter($request->query())->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => [
                'aktif' => (clone $aktif)->count(),
                'nilai' => (int) (clone $aktif)->sum('harga'),
                'luas' => (float) (clone $aktif)->where('golongan', InventarisDesa::TANAH)->sum('luas'),
                'rusak' => (clone $aktif)->where('golongan', '!=', InventarisDesa::TANAH)->where('kondisi', '!=', 'Baik')->count(),
                'dihapus' => InventarisDesa::whereNotNull('tanggal_hapus')->count(),
            ],
            'perGolongan' => (clone $aktif)->selectRaw('golongan, count(*) as n')->groupBy('golongan')->pluck('n', 'golongan'),
            'activeKey' => 'inventaris',
        ]);
    }

    public function create(Request $request): View
    {
        $golongan = in_array($request->query('golongan'), InventarisDesa::GOLONGAN, true) ? $request->query('golongan') : null;
        $tanah = $golongan === InventarisDesa::TANAH;

        return view('inventaris.form', [
            'item' => new InventarisDesa([
                'kode_barang' => InventarisDesa::kodeBerikutnya(), 'tahun_perolehan' => now()->year, 'golongan' => $golongan,
                'jumlah' => 1, 'satuan' => $tanah ? 'Bidang' : 'Unit', 'kondisi' => 'Baik',
                'asal' => $tanah ? 'Asli Milik Desa' : 'Dibeli Sendiri', 'status_hak' => $tanah ? 'Hak Pakai' : null,
            ]),
            'activeKey' => 'inventaris',
        ]);
    }

    public function store(InventarisDesaRequest $request): RedirectResponse
    {
        $item = $this->simpanAman(fn () => InventarisDesa::create($request->validated()), 'inventaris');

        return redirect()->route('inventaris.show', $item)->with('sukses', "Aset \"{$item->nama_barang}\" ({$item->kode_barang}) berhasil dicatat.");
    }

    public function show(InventarisDesa $inventaris): View
    {
        return view('inventaris.show', ['item' => $inventaris, 'activeKey' => 'inventaris']);
    }

    public function edit(InventarisDesa $inventaris): View
    {
        return view('inventaris.form', ['item' => $inventaris, 'activeKey' => 'inventaris']);
    }

    public function update(InventarisDesaRequest $request, InventarisDesa $inventaris): RedirectResponse
    {
        $this->simpanAman(fn () => $inventaris->update($request->validated()), 'inventaris');

        return redirect()->route('inventaris.show', $inventaris)->with('sukses', "Aset \"{$inventaris->nama_barang}\" berhasil diperbarui.");
    }

    public function destroy(InventarisDesa $inventaris): RedirectResponse
    {
        $nama = $inventaris->nama_barang;
        $inventaris->delete();

        return redirect()->route('inventaris.index')->with('sukses', "Data aset \"{$nama}\" dihapus dari buku inventaris.");
    }

    /** Kartu Inventaris satu aset (PDF): ?unduh=1 untuk mengunduh, tanpa itu dibuka untuk dicetak. */
    public function pdf(Request $request, InventarisDesa $inventaris): Response
    {
        $pdf = Pdf::loadView('inventaris.pdf-item', [
            'item' => $inventaris, 'desa' => IdentitasDesa::ambil(), 'dicetak' => now(),
        ])->setPaper('a4');
        $nama = 'kartu-inventaris-'.Str::slug($inventaris->kode_barang).'.pdf';

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }

    public function rekap(Request $request): View
    {
        return view('inventaris.rekap', RekapInventaris::hitung($this->tahun($request)) + [
            'daftarTahun' => RekapInventaris::daftarTahun(),
            'activeKey' => 'inventaris',
        ]);
    }

    public function rekapPdf(Request $request): Response
    {
        $tahun = $this->tahun($request);
        $pdf = Pdf::loadView('inventaris.pdf-rekap', RekapInventaris::hitung($tahun) + [
            'desa' => IdentitasDesa::ambil(), 'dicetak' => now(),
        ])->setPaper('a4', 'landscape');
        $nama = "rekap-inventaris-desa-{$tahun}.pdf";

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }

    private function tahun(Request $request): int
    {
        $ini = (int) now()->year;
        $tahun = (int) $request->query('tahun', $ini);

        return $tahun >= 1900 && $tahun <= $ini ? $tahun : $ini;
    }
}

<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\AgendaSurat;
use App\Models\IdentitasDesa;
use App\Models\InventarisDesa;
use App\Models\TanahDesa;
use App\Support\BukuAdministrasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/** Buku Administrasi Desa: daftar buku, tampilan buku, dan ekspor Excel/PDF (baca-saja). */
class BukuAdministrasiController extends Controller
{
    private const PER_PAGE = [25, 50, 100];

    public function index(): View
    {
        $buku = collect(array_keys(BukuAdministrasi::DAFTAR))->map(fn ($k) => BukuAdministrasi::info($k))->groupBy('kategori');

        return view('buku-administrasi.index', [
            'buku' => $buku,
            'stats' => [
                'buku' => count(BukuAdministrasi::DAFTAR),
                'inventaris' => InventarisDesa::whereNull('tanggal_hapus')->count(),
                'tanah' => (float) TanahDesa::where('kategori', TanahDesa::KAS_DESA)->sum('luas'),
                'agenda' => AgendaSurat::where('tahun', now()->year)->count(),
            ],
            'activeKey' => 'buku-administrasi',
        ]);
    }

    public function show(Request $request, string $buku): View
    {
        $ctx = $this->konteks($request, $buku);
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;
        $halaman = max(1, (int) $request->query('page', 1));

        $baris = $ctx['data']['baris'];
        $paginator = new LengthAwarePaginator(
            array_slice($baris, ($halaman - 1) * $perPage, $perPage), count($baris), $perPage, $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('buku-administrasi.show', $ctx + ['baris' => $paginator, 'activeKey' => 'buku-administrasi']);
    }

    public function ekspor(Request $request, string $buku, string $format): Response
    {
        $ctx = $this->konteks($request, $buku);
        $nama = 'buku-'.$buku.'-'.$ctx['tahun'].($ctx['bulan'] ? '-'.str_pad((string) $ctx['bulan'], 2, '0', STR_PAD_LEFT) : '');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('buku-administrasi.pdf', $ctx + [
                'desa' => IdentitasDesa::ambil(),
                'dicetak' => now(),
            ])->setPaper('a4', 'landscape');

            return $request->boolean('unduh') ? $pdf->download($nama.'.pdf') : $pdf->stream($nama.'.pdf');
        }

        return Excel::download(new LaporanExport($ctx['data']['kolom'], $ctx['data']['baris']), $nama.'.xlsx');
    }

    private function konteks(Request $request, string $buku): array
    {
        abort_unless(BukuAdministrasi::ada($buku), 404);
        $info = BukuAdministrasi::info($buku);

        $tahunIni = (int) now()->year;
        $tahun = (int) $request->query('tahun', $tahunIni);
        $tahun = $tahun >= 2000 && $tahun <= $tahunIni + 1 ? $tahun : $tahunIni;
        $bulan = $info['periode'] === 'bulan' ? max(0, min(12, (int) $request->query('bulan', 0))) : 0;

        return [
            'info' => $info,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'periodeLabel' => BukuAdministrasi::labelPeriode($info['periode'], $tahun, $bulan),
            'data' => BukuAdministrasi::data($buku, $tahun, $bulan),
        ];
    }
}

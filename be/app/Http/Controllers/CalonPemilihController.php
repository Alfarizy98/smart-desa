<?php

namespace App\Http\Controllers;

use App\Exports\CalonPemilihExport;
use App\Models\IdentitasDesa;
use App\Models\Penduduk;
use App\Models\Referensi;
use App\Models\Wilayah;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kependudukan → Calon Pemilih (laporan turunan, baca-saja, tanpa tabel).
 * Syarat dihitung terhadap ?tanggal_pemilihan (default hari ini) — lihat Penduduk::scopeCalonPemilih.
 */
class CalonPemilihController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    private const SORTABLE = ['nik', 'nama', 'no_kk', 'umur'];

    /** Tanggal pemilihan dari query (Y-m-d valid), selain itu hari ini. */
    public static function tanggal(Request $request): Carbon
    {
        $t = (string) $request->query('tanggal_pemilihan');

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && checkdate((int) substr($t, 5, 2), (int) substr($t, 8, 2), (int) substr($t, 0, 4))
            ? Carbon::createFromFormat('!Y-m-d', $t) : Carbon::today();
    }

    /** Query calon pemilih + filter (q, jenis_kelamin, dusun, status_kawin) + urutan. */
    public static function query(Request $request, Carbon $tanggal): Builder
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : null;
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        return Penduduk::with('wilayahRt.parent.parent')
            ->calonPemilih($tanggal)
            ->filter($request->only(['q', 'jenis_kelamin', 'dusun', 'status_kawin']))
            ->when($sort === 'no_kk', fn ($q) => $q->orderBy('no_kk', $dir))
            ->when(in_array($sort, ['nik', 'nama', 'umur'], true), fn ($q) => $q->urut($sort, $dir))
            ->when(! $sort, fn ($q) => $q->orderBy('nik')) // default sama dgn FE: urut NIK
            ->orderBy('id');
    }

    public function index(Request $request): View
    {
        $tanggal = self::tanggal($request);
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 25;

        $calon = self::query($request, $tanggal)->paginate($perPage)->withQueryString();

        // Angka ringkasan mengikuti filter aktif (selaras dgn tabel)
        $stat = self::query($request, $tanggal)->reorder()->toBase()->selectRaw(
            "count(*) as total,
             sum(case when jenis_kelamin = 'L' then 1 else 0 end) as l,
             sum(case when jenis_kelamin = 'P' then 1 else 0 end) as p,
             sum(case when status_kawin is not null and status_kawin != 'Belum Kawin' then 1 else 0 end) as kawin"
        )->first();

        return view('calon-pemilih.index', [
            'calon' => $calon,
            'tanggal' => $tanggal,
            'stats' => array_map('intval', (array) $stat),
            'dusunList' => Wilayah::daftarDusun(true),
            'kawinList' => Referensi::opsi(['status_kawin'])['status_kawin'] ?? [],
            'activeKey' => 'calon-pemilih',
        ]);
    }

    /** excel | pdf. ?stream=1 → PDF dibuka di tab (tombol "Daftar Pemilihan"). */
    public function ekspor(Request $request, string $format): Response
    {
        $tanggal = self::tanggal($request);
        $ekspor = new CalonPemilihExport(self::query($request, $tanggal)->get(), $tanggal);
        $nama = 'calon-pemilih-'.$tanggal->format('Ymd');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('calon-pemilih.ekspor-pdf', [
                'headings' => $ekspor->headings(),
                'baris' => $ekspor->array(),
                'tanggal' => $tanggal,
                'desa' => IdentitasDesa::ambil(),
                'dicetak' => now()->translatedFormat('d F Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $request->boolean('stream') ? $pdf->stream("{$nama}.pdf") : $pdf->download("{$nama}.pdf");
        }

        return Excel::download($ekspor, "{$nama}.xlsx");
    }
}

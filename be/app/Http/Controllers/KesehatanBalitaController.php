<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\KesehatanPengukuran;
use App\Models\Lembaga;
use App\Models\Penduduk;
use App\Support\Antropometri;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Daftar balita + status gizi terakhir, rincian per anak (riwayat & grafik pertumbuhan). */
class KesehatanBalitaController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public const FILTER_STATUS = [
        'stunting' => 'Stunting (pendek/sangat pendek)',
        'wasting' => 'Wasting (gizi kurang/buruk)',
        'underweight' => 'Underweight (BB kurang)',
        'belum-bulan-ini' => 'Belum diukur bulan ini',
        'belum-pernah' => 'Belum pernah diukur',
    ];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;

        return view('kesehatan.balita.index', [
            'balita' => $this->query($request)->paginate($perPage)->withQueryString(),
            'posyandu' => Lembaga::posyandu()->get(['id', 'nama']),
            'stats' => [
                'balita' => Penduduk::balita()->count(),
                'ditimbang' => Penduduk::balita()->whereHas('pengukuran', fn ($q) => $q->where('tanggal_ukur', '>=', now()->startOfMonth()->toDateString()))->count(),
                'stunting' => Penduduk::balita()->whereHas('pengukuranTerakhir', fn ($q) => $q->whereIn('status_tbu', Antropometri::STUNTING))->count(),
                'belum' => Penduduk::balita()->doesntHave('pengukuran')->count(),
            ],
            'activeKey' => 'kesehatan-balita',
        ]);
    }

    public function ekspor(Request $request): BinaryFileResponse
    {
        $baris = $this->query($request)->get()->values()->map(function (Penduduk $b, int $i) {
            $p = $b->pengukuranTerakhir;

            return [$i + 1, $b->nama, $b->nik ?: '-', $b->jenis_kelamin ?: '-', $b->tanggal_lahir?->format('d-m-Y') ?? '-',
                $b->nama_ibu ?: '-', $b->dusun ?: '-', $p?->tanggal_ukur?->format('d-m-Y') ?? '-', $p?->umur_bulan ?? '-',
                $p?->berat_badan ?? '-', $p?->tinggi_badan ?? '-', $p?->z_bbu ?? '-', $p?->status_bbu ?? '-',
                $p?->z_tbu ?? '-', $p?->status_tbu ?? '-', $p?->z_bbtb ?? '-', $p?->status_bbtb ?? '-', $p?->posyandu?->nama ?? '-'];
        })->all();

        return Excel::download(new LaporanExport([
            'No', 'Nama', 'NIK', 'L/P', 'Tgl Lahir', 'Nama Ibu', 'Dusun', 'Tgl Ukur Terakhir', 'Umur (bln)', 'BB (kg)', 'PB/TB (cm)',
            'Z BB/U', 'Status BB/U', 'Z TB/U', 'Status TB/U', 'Z BB/TB', 'Status BB/TB', 'Posyandu',
        ], $baris), 'status-gizi-balita-'.now()->format('Y-m-d').'.xlsx');
    }

    public function show(Penduduk $balita): View
    {
        abort_unless($balita->tanggal_lahir && ($balita->pengukuran()->exists()
            || Penduduk::balita()->whereKey($balita->id)->exists()), 404);

        $riwayat = $balita->pengukuran()->with('posyandu:id,nama', 'user:id,name')->get();
        $jk = $balita->jenis_kelamin === 'P' ? 'P' : 'L';

        return view('kesehatan.balita.show', [
            'anak' => $balita->load('wilayahRt.parent.parent'),
            'riwayat' => $riwayat,
            'terakhir' => $riwayat->first(),
            'posyandu' => Lembaga::posyandu()->get(['id', 'nama']),
            'masihBalita' => Penduduk::balita()->whereKey($balita->id)->exists(),
            'grafik' => [
                'tbu' => ['judul' => 'Panjang/Tinggi Badan menurut Umur (TB/U)', 'satuan' => 'cm', 'kurva' => Antropometri::kurva('pb_tb_u', $jk),
                    'titik' => $riwayat->filter(fn ($p) => $p->tinggi_badan)->map(fn ($p) => [$p->umur_hari / 30.4375, $p->tinggi_badan])->reverse()->values()->all()],
                'bbu' => ['judul' => 'Berat Badan menurut Umur (BB/U)', 'satuan' => 'kg', 'kurva' => Antropometri::kurva('bb_u', $jk),
                    'titik' => $riwayat->map(fn ($p) => [$p->umur_hari / 30.4375, $p->berat_badan])->reverse()->values()->all()],
            ],
            'activeKey' => 'kesehatan-balita',
        ]);
    }

    private function query(Request $request): Builder
    {
        $status = $request->query('status');

        return Penduduk::balita()
            ->with(['pengukuranTerakhir.posyandu:id,nama', 'wilayahRt.parent.parent'])
            ->filter($request->only(['q', 'dusun', 'jenis_kelamin']))
            ->when($status === 'stunting', fn ($q) => $q->whereHas('pengukuranTerakhir', fn ($q) => $q->whereIn('status_tbu', Antropometri::STUNTING)))
            ->when($status === 'wasting', fn ($q) => $q->whereHas('pengukuranTerakhir', fn ($q) => $q->whereIn('status_bbtb', Antropometri::WASTING)))
            ->when($status === 'underweight', fn ($q) => $q->whereHas('pengukuranTerakhir', fn ($q) => $q->whereIn('status_bbu', Antropometri::UNDERWEIGHT)))
            ->when($status === 'belum-bulan-ini', fn ($q) => $q->whereDoesntHave('pengukuran', fn ($q) => $q->where('tanggal_ukur', '>=', now()->startOfMonth()->toDateString())))
            ->when($status === 'belum-pernah', fn ($q) => $q->doesntHave('pengukuran'))
            ->when((int) $request->query('posyandu'), fn ($q, $id) => $q->whereHas('pengukuranTerakhir', fn ($q) => $q->where('posyandu_id', $id)))
            ->orderByDesc('tanggal_lahir')->orderBy('nama');
    }
}

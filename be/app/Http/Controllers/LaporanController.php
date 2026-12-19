<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\IdentitasDesa;
use App\Models\Kelahiran;
use App\Models\Keluarga;
use App\Models\Kematian;
use App\Models\Mutasi;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\Surat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laporan & Rekap berkala (turunan, baca-saja, tanpa tabel).
 * 4 tab: kependudukan (peristiwa bulanan/tahunan), demografi, surat, pengaduan.
 * Mendukung ekspor Excel & PDF sesuai tab + periode aktif.
 */
class LaporanController extends Controller
{
    public const TABS = [
        'kependudukan' => ['Kependudukan & Peristiwa', 'bi-people-fill'],
        'demografi' => ['Rekap Demografi', 'bi-bar-chart-fill'],
        'surat' => ['Layanan Surat', 'bi-envelope-paper-fill'],
        'pengaduan' => ['Pengaduan Warga', 'bi-megaphone-fill'],
    ];

    public const KELOMPOK_DEMOGRAFI = [
        'dusun' => 'Per Dusun',
        'umur' => 'Kelompok Umur',
        'agama' => 'Agama',
        'pendidikan_kk' => 'Pendidikan dalam KK',
        'pekerjaan' => 'Pekerjaan',
        'status_kawin' => 'Status Perkawinan',
    ];

    public function index(Request $request): View
    {
        $ctx = $this->bangunData($request);

        return view('laporan.index', array_merge($ctx, [
            'activeKey' => 'laporan',
        ]));
    }

    public function ekspor(Request $request, string $format): Response
    {
        $ctx = $this->bangunData($request);
        $ekspor = new LaporanExport($ctx['headings'], $ctx['barisEkspor']);
        $slug = 'laporan-'.$ctx['tab'].'-'.$ctx['tahun'].($ctx['bulan'] ? '-'.str_pad((string) $ctx['bulan'], 2, '0', STR_PAD_LEFT) : '');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('laporan.ekspor-pdf', [
                'judul' => $ctx['judulLaporan'],
                'periodeLabel' => $ctx['periodeLabel'],
                'headings' => $ctx['headings'],
                'baris' => $ctx['barisEkspor'],
                'desa' => IdentitasDesa::ambil(),
                'dicetak' => now()->translatedFormat('d M Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $request->boolean('stream')
                ? $pdf->stream($slug.'.pdf')
                : $pdf->download($slug.'.pdf');
        }

        return Excel::download($ekspor, $slug.'.xlsx');
    }

    /** Kumpulkan data sesuai tab, tahun, bulan, dan kelompok demografi aktif. */
    private function bangunData(Request $request): array
    {
        $tab = array_key_exists($request->query('tab'), self::TABS)
            ? (string) $request->query('tab')
            : 'kependudukan';

        $tahunSekarang = (int) now()->year;
        $tahun = (int) $request->query('tahun', $tahunSekarang);
        if ($tahun < 2000 || $tahun > $tahunSekarang + 5) {
            $tahun = $tahunSekarang;
        }

        $bulan = (int) $request->query('bulan', 0);
        if ($bulan < 0 || $bulan > 12) {
            $bulan = 0;
        }

        $kelompok = array_key_exists($request->query('kelompok'), self::KELOMPOK_DEMOGRAFI)
            ? (string) $request->query('kelompok')
            : 'dusun';

        $periodeLabel = $bulan > 0
            ? (Surat::BULAN[$bulan] ?? '').' '.$tahun
            : 'Tahun '.$tahun.' (Semua Bulan)';

        $daftarTahun = range($tahunSekarang, max(2020, $tahunSekarang - 5));

        $payload = match ($tab) {
            'demografi' => $this->dataDemografi($kelompok),
            'surat' => $this->dataSurat($tahun, $bulan),
            'pengaduan' => $this->dataPengaduan($tahun, $bulan),
            default => $this->dataKependudukan($tahun, $bulan),
        };

        return array_merge($payload, [
            'tab' => $tab,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'kelompok' => $kelompok,
            'periodeLabel' => $periodeLabel,
            'daftarTahun' => $daftarTahun,
            'desa' => IdentitasDesa::ambil(),
        ]);
    }

    private function terapkanPeriode($query, string $kolom, int $tahun, int $bulan)
    {
        $awal = $bulan > 0
            ? Carbon::create($tahun, $bulan, 1)->startOfDay()
            : Carbon::create($tahun, 1, 1)->startOfDay();
        $akhir = $bulan > 0
            ? Carbon::create($tahun, $bulan, 1)->endOfMonth()->endOfDay()
            : Carbon::create($tahun, 12, 31)->endOfDay();

        return $query->whereDate($kolom, '>=', $awal->toDateString())
            ->whereDate($kolom, '<=', $akhir->toDateString());
    }

    private function dataKependudukan(int $tahun, int $bulan): array
    {
        $hitungLP = function ($query): array {
            $row = $query->toBase()->selectRaw(
                "count(*) as total,
                 sum(case when jenis_kelamin = 'L' then 1 else 0 end) as l,
                 sum(case when jenis_kelamin = 'P' then 1 else 0 end) as p"
            )->first();

            return ['l' => (int) ($row->l ?? 0), 'p' => (int) ($row->p ?? 0), 'total' => (int) ($row->total ?? 0)];
        };

        $aktif = $hitungLP(Penduduk::where('status_dasar', 'hidup'));
        $kkAktif = Keluarga::where('status', 'Aktif')->count();

        $lahir = $hitungLP($this->terapkanPeriode(Kelahiran::query(), 'tanggal_lahir', $tahun, $bulan));
        $mati = $hitungLP($this->terapkanPeriode(Kematian::query(), 'tanggal_mati', $tahun, $bulan));
        $masuk = $hitungLP($this->terapkanPeriode(Mutasi::where('jenis_mutasi', 'Pindah Masuk'), 'tanggal', $tahun, $bulan));
        $keluar = $hitungLP($this->terapkanPeriode(Mutasi::where('jenis_mutasi', 'Pindah Keluar'), 'tanggal', $tahun, $bulan));

        $saldo = [
            'l' => $lahir['l'] + $masuk['l'] - $mati['l'] - $keluar['l'],
            'p' => $lahir['p'] + $masuk['p'] - $mati['p'] - $keluar['p'],
            'total' => $lahir['total'] + $masuk['total'] - $mati['total'] - $keluar['total'],
        ];

        $baris = [
            ['Peristiwa Kelahiran', $lahir['l'], $lahir['p'], $lahir['total'], 'Penambahan dari kelahiran tercatat'],
            ['Peristiwa Kematian', $mati['l'], $mati['p'], $mati['total'], 'Pengurangan dari kematian tercatat'],
            ['Mutasi Pindah Masuk', $masuk['l'], $masuk['p'], $masuk['total'], 'Penambahan warga pendatang'],
            ['Mutasi Pindah Keluar', $keluar['l'], $keluar['p'], $keluar['total'], 'Pengurangan warga pindah keluar'],
            ['Pertumbuhan Bersih (Periode)', $saldo['l'], $saldo['p'], $saldo['total'], '(Lahir + Masuk) − (Mati + Keluar)'],
            ['Penduduk Hidup Aktif (Saat Ini)', $aktif['l'], $aktif['p'], $aktif['total'], "Tersebar dalam {$kkAktif} Kartu Keluarga aktif"],
        ];

        $headings = ['No', 'Uraian', 'Laki-laki', 'Perempuan', 'Jumlah', 'Keterangan'];
        $barisEkspor = collect($baris)->values()->map(fn ($b, $i) => [$i + 1, ...$b])->all();

        return [
            'judulLaporan' => 'Laporan Kependudukan & Peristiwa',
            'stats' => [
                ['label' => 'Penduduk Aktif', 'nilai' => $aktif['total'], 'sub' => "{$aktif['l']} L · {$aktif['p']} P", 'tint' => 'tint-green', 'ikon' => 'bi-people-fill'],
                ['label' => 'Kartu Keluarga Aktif', 'nilai' => $kkAktif, 'sub' => 'KK terdaftar aktif', 'tint' => 'tint-blue', 'ikon' => 'bi-house-door-fill'],
                ['label' => 'Penambahan (Lahir + Masuk)', 'nilai' => $lahir['total'] + $masuk['total'], 'sub' => "{$lahir['total']} lahir · {$masuk['total']} masuk", 'tint' => 'tint-cyan', 'ikon' => 'bi-graph-up-arrow'],
                ['label' => 'Pengurangan (Mati + Keluar)', 'nilai' => $mati['total'] + $keluar['total'], 'sub' => "{$mati['total']} mati · {$keluar['total']} keluar", 'tint' => 'tint-amber', 'ikon' => 'bi-graph-down-arrow'],
            ],
            'headings' => $headings,
            'barisEkspor' => $barisEkspor,
        ];
    }

    private function dataDemografi(string $kelompok): array
    {
        $penduduk = Penduduk::with('wilayahRt.parent.parent')
            ->where('status_dasar', 'hidup')
            ->get();

        $totalSemua = $penduduk->count();
        $totalL = $penduduk->where('jenis_kelamin', 'L')->count();
        $totalP = $penduduk->where('jenis_kelamin', 'P')->count();

        $labelDari = function (Penduduk $p) use ($kelompok): string {
            if ($kelompok === 'umur') {
                $u = $p->umur;
                if ($u === null) {
                    return 'Tidak Diketahui';
                }

                return match (true) {
                    $u <= 4 => '0–4 Tahun (Balita)',
                    $u <= 14 => '5–14 Tahun (Anak)',
                    $u <= 24 => '15–24 Tahun (Remaja)',
                    $u <= 44 => '25–44 Tahun (Dewasa Muda)',
                    $u <= 59 => '45–59 Tahun (Dewasa)',
                    default => '60+ Tahun (Lansia)',
                };
            }

            if ($kelompok === 'dusun') {
                return $p->dusun ?: 'Belum Ditentukan';
            }

            return trim((string) $p->getAttribute($kelompok)) ?: 'Belum Diisi';
        };

        $grup = [];
        foreach ($penduduk as $p) {
            $k = $labelDari($p);
            if (! isset($grup[$k])) {
                $grup[$k] = ['l' => 0, 'p' => 0, 'total' => 0];
            }
            if ($p->jenis_kelamin === 'L') {
                $grup[$k]['l']++;
            } else {
                $grup[$k]['p']++;
            }
            $grup[$k]['total']++;
        }

        if ($kelompok === 'umur') {
            $urutan = ['0–4 Tahun (Balita)', '5–14 Tahun (Anak)', '15–24 Tahun (Remaja)', '25–44 Tahun (Dewasa Muda)', '45–59 Tahun (Dewasa)', '60+ Tahun (Lansia)', 'Tidak Diketahui'];
            uksort($grup, fn ($a, $b) => (array_search($a, $urutan, true) ?: 99) <=> (array_search($b, $urutan, true) ?: 99));
        } else {
            uasort($grup, fn ($a, $b) => $b['total'] <=> $a['total']);
        }

        $barisEkspor = [];
        $no = 1;
        foreach ($grup as $label => $n) {
            $persen = $totalSemua > 0 ? number_format(($n['total'] / $totalSemua) * 100, 1, ',', '.').'%' : '0,0%';
            $barisEkspor[] = [$no++, $label, $n['l'], $n['p'], $n['total'], $persen];
        }
        $barisEkspor[] = ['', 'Total Keseluruhan', $totalL, $totalP, $totalSemua, $totalSemua > 0 ? '100,0%' : '0,0%'];

        $judulKelompok = self::KELOMPOK_DEMOGRAFI[$kelompok] ?? 'Demografi';

        return [
            'judulLaporan' => 'Laporan Demografi Penduduk — '.$judulKelompok,
            'stats' => [
                ['label' => 'Total Penduduk Hidup', 'nilai' => $totalSemua, 'sub' => 'Basis perhitungan demografi', 'tint' => 'tint-green', 'ikon' => 'bi-people-fill'],
                ['label' => 'Laki-laki', 'nilai' => $totalL, 'sub' => $totalSemua ? round($totalL / $totalSemua * 100, 1).'%' : '0%', 'tint' => 'tint-blue', 'ikon' => 'bi-gender-male'],
                ['label' => 'Perempuan', 'nilai' => $totalP, 'sub' => $totalSemua ? round($totalP / $totalSemua * 100, 1).'%' : '0%', 'tint' => 'tint-purple', 'ikon' => 'bi-gender-female'],
                ['label' => 'Jumlah Kategori', 'nilai' => count($grup), 'sub' => $judulKelompok, 'tint' => 'tint-amber', 'ikon' => 'bi-diagram-3-fill'],
            ],
            'headings' => ['No', $judulKelompok, 'Laki-laki', 'Perempuan', 'Jumlah', 'Persentase'],
            'barisEkspor' => $barisEkspor,
        ];
    }

    private function dataSurat(int $tahun, int $bulan): array
    {
        $surat = $this->terapkanPeriode(Surat::with('jenisSurat:id,kode,nama'), 'tanggal', $tahun, $bulan)->get();

        $total = $surat->count();
        $selesai = $surat->where('status', 'Selesai')->count();
        $proses = $surat->whereIn('status', ['Diproses', 'Menunggu'])->count();
        $ditolak = $surat->where('status', 'Ditolak')->count();

        $perJenis = $surat->groupBy(fn (Surat $s) => $s->jenisSurat?->nama ?? ($s->nama_surat ?: 'Lainnya'))
            ->map(function ($items, $nama) {
                $kode = $items->first()->jenisSurat?->kode ?? '-';

                return [
                    'kode' => $kode,
                    'nama' => $nama,
                    'selesai' => $items->where('status', 'Selesai')->count(),
                    'proses' => $items->whereIn('status', ['Diproses', 'Menunggu'])->count(),
                    'ditolak' => $items->where('status', 'Ditolak')->count(),
                    'total' => $items->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $barisEkspor = $perJenis->map(fn ($r, $i) => [
            $i + 1, $r['kode'], $r['nama'], $r['selesai'], $r['proses'], $r['ditolak'], $r['total'],
        ])->all();

        if ($total > 0) {
            $barisEkspor[] = ['', '', 'Total Keseluruhan', $selesai, $proses, $ditolak, $total];
        }

        return [
            'judulLaporan' => 'Laporan Rekap Layanan Surat',
            'stats' => [
                ['label' => 'Total Surat Terbit', 'nilai' => $total, 'sub' => 'Dalam periode terpilih', 'tint' => 'tint-green', 'ikon' => 'bi-envelope-paper-fill'],
                ['label' => 'Selesai', 'nilai' => $selesai, 'sub' => 'Sudah diterbitkan', 'tint' => 'tint-blue', 'ikon' => 'bi-check-circle-fill'],
                ['label' => 'Diproses / Menunggu', 'nilai' => $proses, 'sub' => 'Sedang ditindaklanjuti', 'tint' => 'tint-amber', 'ikon' => 'bi-hourglass-split'],
                ['label' => 'Ditolak', 'nilai' => $ditolak, 'sub' => 'Tidak disetujui', 'tint' => 'tint-rose', 'ikon' => 'bi-x-circle-fill'],
            ],
            'headings' => ['No', 'Kode', 'Jenis Surat', 'Selesai', 'Diproses/Menunggu', 'Ditolak', 'Total'],
            'barisEkspor' => $barisEkspor,
        ];
    }

    private function dataPengaduan(int $tahun, int $bulan): array
    {
        $aduan = $this->terapkanPeriode(Pengaduan::query(), 'tanggal_lapor', $tahun, $bulan)->get();

        $total = $aduan->count();
        $baru = $aduan->where('status', 'Baru')->count();
        $diproses = $aduan->where('status', 'Diproses')->count();
        $selesai = $aduan->where('status', 'Selesai')->count();
        $ditolak = $aduan->where('status', 'Ditolak')->count();

        $perKategori = $aduan->groupBy(fn (Pengaduan $p) => $p->kategori ?: 'Lainnya')
            ->map(fn ($items, $kat) => [
                'kategori' => $kat,
                'baru' => $items->where('status', 'Baru')->count(),
                'diproses' => $items->where('status', 'Diproses')->count(),
                'selesai' => $items->where('status', 'Selesai')->count(),
                'ditolak' => $items->where('status', 'Ditolak')->count(),
                'total' => $items->count(),
            ])
            ->sortByDesc('total')
            ->values();

        $barisEkspor = $perKategori->map(fn ($r, $i) => [
            $i + 1, $r['kategori'], $r['baru'], $r['diproses'], $r['selesai'], $r['ditolak'], $r['total'],
        ])->all();

        if ($total > 0) {
            $barisEkspor[] = ['', 'Total Keseluruhan', $baru, $diproses, $selesai, $ditolak, $total];
        }

        return [
            'judulLaporan' => 'Laporan Rekap Pengaduan Warga',
            'stats' => [
                ['label' => 'Total Pengaduan', 'nilai' => $total, 'sub' => 'Dalam periode terpilih', 'tint' => 'tint-purple', 'ikon' => 'bi-megaphone-fill'],
                ['label' => 'Baru', 'nilai' => $baru, 'sub' => 'Belum ditangani', 'tint' => 'tint-cyan', 'ikon' => 'bi-inbox-fill'],
                ['label' => 'Diproses', 'nilai' => $diproses, 'sub' => 'Sedang ditindaklanjuti', 'tint' => 'tint-amber', 'ikon' => 'bi-hourglass-split'],
                ['label' => 'Selesai', 'nilai' => $selesai, 'sub' => "Ditolak: {$ditolak}", 'tint' => 'tint-green', 'ikon' => 'bi-check-circle-fill'],
            ],
            'headings' => ['No', 'Kategori Pengaduan', 'Baru', 'Diproses', 'Selesai', 'Ditolak', 'Total'],
            'barisEkspor' => $barisEkspor,
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\KeuanganAnggaranRequest;
use App\Http\Requests\KeuanganApbdesRequest;
use App\Http\Requests\KeuanganRealisasiRequest;
use App\Models\KeuanganAnggaran;
use App\Models\KeuanganApbdes;
use App\Models\KeuanganRealisasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Keuangan Desa: APBDes per tahun anggaran, rincian anggaran (pendapatan, belanja per
 * bidang, pembiayaan), dan transaksi realisasi. Ringkasan dihitung dari rincian.
 */
class KeuanganController extends Controller
{
    public function index(): View
    {
        $daftar = KeuanganApbdes::with(['anggaran' => fn ($q) => $q->withSum('realisasi', 'jumlah')])
            ->orderByDesc('tahun')->get()
            ->each(fn (KeuanganApbdes $a) => $a->setAttribute('ring', $a->ringkasan($a->anggaran)));

        $terbaru = $daftar->first();

        return view('keuangan.index', [
            'daftar' => $daftar,
            'terbaru' => $terbaru,
            // usulan tahun untuk APBDes baru: tahun ini bila belum ada, selain itu tahun berikutnya
            'tahunBaru' => $daftar->contains('tahun', (int) now()->year) ? (int) now()->year + 1 : (int) now()->year,
            'activeKey' => 'keuangan',
        ]);
    }

    public function store(KeuanganApbdesRequest $request): RedirectResponse
    {
        $d = $request->validated();
        $apbdes = $this->simpanAman(fn () => DB::transaction(function () use ($d, $request) {
            $baru = KeuanganApbdes::create($this->dataApbdes($d));
            if (! empty($d['salin_dari'])) {
                KeuanganAnggaran::where('apbdes_id', $d['salin_dari'])->orderBy('id')->get()
                    ->each(fn (KeuanganAnggaran $r) => $baru->anggaran()->create($r->only(['kelompok', 'rekening', 'kode', 'uraian', 'sumber_dana', 'anggaran', 'keterangan'])));
            }

            return $baru;
        }), 'APBDes');

        $salin = $apbdes->anggaran()->count();

        return redirect()->route('keuangan.show', $apbdes)->with('sukses', "APBDes {$apbdes->tahun} berhasil dibuat"
            .($salin ? " dengan {$salin} rincian disalin dari tahun sebelumnya. Sesuaikan nilainya." : '. Lanjutkan dengan menambah rincian anggaran.'));
    }

    public function show(Request $request, KeuanganApbdes $apbdes): View
    {
        $rincian = $apbdes->rincian();
        $kelompokAktif = array_key_exists($request->query('kelompok'), KeuanganAnggaran::KELOMPOK) ? $request->query('kelompok') : null;

        return view('keuangan.show', [
            'apbdes' => $apbdes,
            'rincian' => $rincian,
            'ring' => $apbdes->ringkasan($rincian),
            'kelompokAktif' => $kelompokAktif,
            'jumlahTransaksi' => KeuanganRealisasi::milik($apbdes)->count(),
            'activeKey' => 'keuangan',
        ]);
    }

    public function update(KeuanganApbdesRequest $request, KeuanganApbdes $apbdes): RedirectResponse
    {
        $this->simpanAman(fn () => $apbdes->update($this->dataApbdes($request->validated())), 'APBDes');

        return back()->with('sukses', "APBDes {$apbdes->tahun} berhasil diperbarui.");
    }

    public function destroy(KeuanganApbdes $apbdes): RedirectResponse
    {
        $tahun = $apbdes->tahun;
        $this->simpanAman(fn () => $apbdes->delete(), 'APBDes');

        return redirect()->route('keuangan.index')->with('sukses', "APBDes {$tahun} beserta seluruh rincian dan realisasinya berhasil dihapus.");
    }

    /* ------------------------------------------------------------ rincian anggaran */

    public function simpanAnggaran(KeuanganAnggaranRequest $request, KeuanganApbdes $apbdes): RedirectResponse
    {
        $r = $this->simpanAman(fn () => $apbdes->anggaran()->create($request->dataRincian()), 'rincian anggaran');

        return redirect()->route('keuangan.show', [$apbdes, 'kelompok' => $r->kelompok])
            ->with('sukses', "Rincian \"{$r->uraian}\" berhasil ditambahkan.");
    }

    public function ubahAnggaran(KeuanganAnggaranRequest $request, KeuanganApbdes $apbdes, KeuanganAnggaran $anggaran): RedirectResponse
    {
        abort_unless($anggaran->apbdes_id === $apbdes->id, 404);
        $this->simpanAman(fn () => $anggaran->update($request->dataRincian()), 'rincian anggaran');

        return redirect()->route('keuangan.show', [$apbdes, 'kelompok' => $anggaran->kelompok])
            ->with('sukses', "Rincian \"{$anggaran->uraian}\" berhasil diperbarui.");
    }

    public function hapusAnggaran(KeuanganApbdes $apbdes, KeuanganAnggaran $anggaran): RedirectResponse
    {
        abort_unless($anggaran->apbdes_id === $apbdes->id, 404);
        if ($anggaran->realisasi()->exists()) {
            return back()->with('gagal', "Rincian \"{$anggaran->uraian}\" sudah punya transaksi realisasi. Hapus transaksinya lebih dulu.");
        }
        $this->simpanAman(fn () => $anggaran->delete(), 'rincian anggaran');

        return redirect()->route('keuangan.show', [$apbdes, 'kelompok' => $anggaran->kelompok])
            ->with('sukses', "Rincian \"{$anggaran->uraian}\" berhasil dihapus.");
    }

    /* ---------------------------------------------------------------- realisasi */

    public function realisasi(Request $request, KeuanganApbdes $apbdes): View
    {
        $filter = $request->only(['bulan', 'kelompok', 'q']);
        $transaksi = KeuanganRealisasi::milik($apbdes)->with('anggaran')->filter($filter)
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(in_array((int) $request->query('per_page'), [25, 50, 100], true) ? (int) $request->query('per_page') : 25)
            ->withQueryString();

        $semua = KeuanganRealisasi::milik($apbdes)->with('anggaran:id,kelompok')->filter($filter)->get(['id', 'anggaran_id', 'jumlah']);
        $masuk = (int) $semua->filter(fn ($t) => ! $t->anggaran->isPengeluaran())->sum('jumlah');
        $keluar = (int) $semua->filter(fn ($t) => $t->anggaran->isPengeluaran())->sum('jumlah');

        return view('keuangan.realisasi', [
            'apbdes' => $apbdes,
            'transaksi' => $transaksi,
            'rincian' => $apbdes->rincian(),
            'stats' => ['masuk' => $masuk, 'keluar' => $keluar, 'saldo' => $masuk - $keluar, 'jumlah' => $semua->count()],
            'activeKey' => 'keuangan',
        ]);
    }

    public function simpanRealisasi(KeuanganRealisasiRequest $request, KeuanganApbdes $apbdes): RedirectResponse
    {
        $t = $this->simpanAman(fn () => KeuanganRealisasi::create($this->dataRealisasi($request) + ['user_id' => $request->user()?->id]), 'realisasi');

        return redirect()->route('keuangan.realisasi.index', $apbdes)
            ->with('sukses', 'Transaksi '.KeuanganApbdes::rupiah($t->jumlah).' berhasil dicatat.');
    }

    public function ubahRealisasi(KeuanganRealisasiRequest $request, KeuanganApbdes $apbdes, KeuanganRealisasi $realisasi): RedirectResponse
    {
        abort_unless($realisasi->anggaran?->apbdes_id === $apbdes->id, 404);
        $this->simpanAman(fn () => $realisasi->update($this->dataRealisasi($request)), 'realisasi');

        return back()->with('sukses', 'Transaksi berhasil diperbarui.');
    }

    public function hapusRealisasi(KeuanganApbdes $apbdes, KeuanganRealisasi $realisasi): RedirectResponse
    {
        abort_unless($realisasi->anggaran?->apbdes_id === $apbdes->id, 404);
        $this->simpanAman(fn () => $realisasi->delete(), 'realisasi');

        return back()->with('sukses', 'Transaksi berhasil dihapus.');
    }

    private function dataApbdes(array $d): array
    {
        $rancangan = $d['status'] === 'Rancangan';

        return [
            'tahun' => (int) $d['tahun'],
            'status' => $d['status'],
            'nomor_perdes' => $rancangan ? (($d['nomor_perdes'] ?? null) ?: null) : $d['nomor_perdes'],
            'tanggal_penetapan' => ($d['tanggal_penetapan'] ?? null) ?: null,
            'terbit' => (bool) ($d['terbit'] ?? false),
            'keterangan' => ($d['keterangan'] ?? null) ?: null,
        ];
    }

    private function dataRealisasi(KeuanganRealisasiRequest $request): array
    {
        $d = $request->validated();

        return [
            'anggaran_id' => (int) $d['anggaran_id'],
            'tanggal' => $d['tanggal'],
            'uraian' => $d['uraian'],
            'nomor_bukti' => ($d['nomor_bukti'] ?? null) ?: null,
            'jumlah' => (int) $d['jumlah'],
        ];
    }
}

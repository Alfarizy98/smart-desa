<?php

namespace App\Http\Controllers;

use App\Exports\SuratExport;
use App\Models\Surat;
use App\Models\TteDokumen;
use App\Models\TtePejabat;
use App\Services\BsreClient;
use App\Services\TteService;
use App\Models\Wilayah;
use App\Services\SuratService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Arsip Layanan Surat (surat terbit): daftar + filter + statistik, lihat/cetak,
 * PDF (generate dompdf atau PDF bertanda tangan yang diunggah), ekspor, hapus.
 */
class SuratController extends Controller
{
    private const PER_PAGE = [10, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 25;

        $surat = Surat::query()
            ->with(['jenisSurat:id,kode_klasifikasi', 'penduduk.wilayahRt.parent.parent', 'user:id,name'])
            ->withExists(['tteDokumen as ber_tte' => fn ($q) => $q->sah()])
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('surat.index', [
            'surat' => $surat,
            'stats' => Surat::stats(),
            'perJenis' => Surat::perJenis($request->query()),
            'tahunList' => Surat::daftarTahun(),
            'jenisList' => Surat::query()->distinct()->orderBy('nama_surat')->pluck('nama_surat'),
            'dusunList' => Wilayah::daftarDusun(),
            'activeKey' => 'surat',
        ]);
    }

    public function show(Surat $surat, TteService $tte): View
    {
        $pejabat = $tte->pejabatUntuk($surat);
        $aktif = $tte->aktif($surat);
        $riwayat = TteDokumen::where('surat_id', $surat->id)->where('status', TteDokumen::DICABUT)->latest('id')->get();
        $jenis = $tte->jenisTersedia($pejabat);

        return view('surat.show', [
            'surat' => $surat->load('penduduk'),
            'activeKey' => 'surat',
            'tte' => $aktif,
            'riwayatTte' => $riwayat,
            'kendalaTte' => $tte->kendala($surat, $pejabat),
            'pejabatTte' => $pejabat,
            'jenisTte' => $jenis,
            // kartu TTE tampil bila fitur TTE dipakai (Web aktif / ada pejabat BSrE) atau surat pernah ber-TTE
            'fiturTte' => $aktif || $riwayat->isNotEmpty() || TteService::webAktif()
                || (BsreClient::terkonfigurasi() && TtePejabat::where('bsre_aktif', true)->exists()),
        ]);
    }

    /**
     * PDF surat. Bila ada PDF bertanda tangan yang diunggah → itu yang dikirim;
     * selain itu generate dari isi_html. ?inline=1 → tampil (preview), default unduh.
     */
    public function pdf(Request $request, Surat $surat): Response
    {
        return app(SuratService::class)->kirimPdf($surat, Str::slug($surat->no_surat ?: 'surat-'.$surat->id).'.pdf', $request->boolean('inline'));
    }

    /** Unggah PDF bertanda tangan (menggantikan file sebelumnya). */
    public function unggahPdf(Request $request, Surat $surat, SuratService $service): RedirectResponse
    {
        $service->validasiPdf($request);
        $this->simpanAman(fn () => $service->simpanPdfTtd($surat, $request), 'PDF surat');

        return back()->with('sukses', "PDF surat {$this->label($surat)} berhasil diunggah.");
    }

    /**
     * Hapus arsip. Counter nomor TIDAK dimundurkan (nomor yang sudah keluar
     * tidak dipakai ulang — aman untuk audit).
     */
    public function destroy(Surat $surat): RedirectResponse
    {
        $label = $this->label($surat);
        $file = $surat->file_pdf;

        $this->simpanAman(fn () => DB::transaction(function () use ($surat) {
            // catatan TTE tetap ada untuk verifikasi, tetapi tidak lagi sah
            TteDokumen::where('surat_id', $surat->id)->sah()
                ->update(['status' => TteDokumen::DICABUT, 'dicabut_pada' => now(), 'alasan_cabut' => 'Arsip surat dihapus']);
            $surat->delete();
        }), 'arsip surat');
        if ($file) {
            Storage::disk(Surat::DISK)->delete($file);
        }

        return back()
            ->with('sukses', "Arsip surat {$label} dihapus.");
    }

    public function eksporExcel(Request $request): Response
    {
        return Excel::download(new SuratExport($request->query()), 'arsip-surat-'.now()->format('Ymd-His').'.xlsx');
    }

    public function eksporPdf(Request $request): Response
    {
        $surat = Surat::query()->with(['penduduk.wilayahRt.parent.parent', 'user:id,name'])
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->get();

        $pdf = Pdf::loadView('surat.ekspor-pdf', [
            'surat' => $surat,
            'dicetak' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $nama = 'arsip-surat-'.now()->format('Ymd-His').'.pdf';

        // ?stream=1 → tampil di tab (menu Cetak Daftar); default unduh
        return $request->boolean('stream') ? $pdf->stream($nama) : $pdf->download($nama);
    }

    private function label(Surat $surat): string
    {
        return ($surat->no_surat ?: $surat->nama_surat).' a.n. '.$surat->nama_pemohon;
    }
}

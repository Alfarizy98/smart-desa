<?php

namespace App\Http\Controllers;

use App\Exports\SuratExport;
use App\Models\Surat;
use App\Models\Wilayah;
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

    public function show(Surat $surat): View
    {
        return view('surat.show', [
            'surat' => $surat->load('penduduk'),
            'activeKey' => 'surat',
        ]);
    }

    /**
     * PDF surat. Bila ada PDF bertanda tangan yang diunggah → itu yang dikirim;
     * selain itu generate dari isi_html. ?inline=1 → tampil (preview), default unduh.
     */
    public function pdf(Request $request, Surat $surat): Response
    {
        $nama = Str::slug($surat->no_surat ?: 'surat-'.$surat->id).'.pdf';
        $inline = $request->boolean('inline');

        if ($surat->file_pdf && Storage::disk('public')->exists($surat->file_pdf)) {
            $path = Storage::disk('public')->path($surat->file_pdf);

            return $inline
                ? response()->file($path, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$nama}\""])
                : response()->download($path, $nama);
        }

        abort_unless($surat->isi_html, 404, 'Isi surat ini tidak tersimpan; unggah PDF-nya melalui Arsip Layanan.');

        // dompdf membaca gambar dari disk: URL storage → path lokal
        $isi = str_replace(asset('storage').'/', storage_path('app/public').'/', (string) $surat->isi_html);
        $pdf = Pdf::loadView('surat.pdf', ['surat' => $surat, 'isi' => $isi])->setPaper('a4');

        return $inline ? $pdf->stream($nama) : $pdf->download($nama);
    }

    /** Unggah PDF bertanda tangan (menggantikan file sebelumnya). */
    public function unggahPdf(Request $request, Surat $surat): RedirectResponse
    {
        $request->validate(
            ['file_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240']],
            [
                'file_pdf.required' => 'Pilih berkas PDF terlebih dahulu.',
                'file_pdf.mimes' => 'Berkas harus berformat PDF.',
                'file_pdf.max' => 'Ukuran berkas maksimal 10 MB.',
            ],
        );

        $this->simpanAman(function () use ($request, $surat) {
            $lama = $surat->file_pdf;
            $surat->update(['file_pdf' => $request->file('file_pdf')->store('surat-pdf', 'public')]);
            if ($lama && $lama !== $surat->file_pdf) {
                Storage::disk('public')->delete($lama);
            }
        }, 'PDF surat');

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

        $this->simpanAman(fn () => DB::transaction(fn () => $surat->delete()), 'arsip surat');
        if ($file) {
            Storage::disk('public')->delete($file);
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

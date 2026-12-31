<?php

namespace App\Http\Controllers;

use App\Exports\PengaduanExport;
use App\Models\Pengaduan;
use App\Models\Wilayah;
use App\Services\PengaduanService;
use App\Support\BerkasPrivat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengaduan warga. Pengaduan masuk dari situs publik (WebLayananController); admin
 * melihat, menanggapi, mengubah status, menghapus, dan mengekspor.
 */
class PengaduanController extends Controller
{
    private const PER_PAGE = [25, 50];

    public function __construct(private PengaduanService $service) {}

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 25;

        return view('pengaduan.index', [
            'pengaduan' => Pengaduan::with('dusun:id,nama')
                ->filter($request->query())
                ->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => Pengaduan::stats(),
            'dusunList' => Wilayah::daftarDusun(true),
            'activeKey' => 'pengaduan',
        ]);
    }

    public function show(Pengaduan $pengaduan): View
    {
        return view('pengaduan.show', [
            'p' => $pengaduan->load(['dusun:id,nama', 'tanggapan']),
            'activeKey' => 'pengaduan',
        ]);
    }

    public function tanggapan(Request $request, Pengaduan $pengaduan): RedirectResponse
    {
        $isi = $request->validate(['isi' => ['required', 'string', 'max:2000']], [], ['isi' => 'isi tanggapan'])['isi'];
        $statusLama = $pengaduan->status;

        $this->simpanAman(fn () => $this->service->tanggapi($pengaduan, trim($isi)), 'tanggapan');

        $pesan = 'Tanggapan berhasil dikirim.'.($statusLama === 'Baru' ? ' Status pengaduan otomatis menjadi Diproses.' : '');

        return redirect()->route('pengaduan.show', $pengaduan)->with('sukses', $pesan);
    }

    public function status(Request $request, Pengaduan $pengaduan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Pengaduan::STATUS))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [], ['catatan' => 'catatan']);

        $this->simpanAman(fn () => $this->service->ubahStatus($pengaduan, $data['status'], $data['catatan'] ?? null), 'status pengaduan');

        return redirect()->route('pengaduan.show', $pengaduan)->with('sukses', "Status pengaduan diubah menjadi {$data['status']}.");
    }

    public function destroy(Pengaduan $pengaduan): RedirectResponse
    {
        $berkas = $pengaduan->lampiran;
        DB::transaction(fn () => $pengaduan->delete()); // tanggapan ikut terhapus (cascade)
        if ($berkas) {
            BerkasPrivat::hapus($berkas);
        }

        return redirect()->route('pengaduan.index')->with('sukses', "Pengaduan {$pengaduan->kode_tiket} berhasil dihapus.");
    }

    /** Foto lampiran warga (disk privat, hanya untuk yang berizin melihat pengaduan). */
    public function lampiran(Pengaduan $pengaduan): Response
    {
        return BerkasPrivat::gambar($pengaduan->lampiran);
    }

    public function ekspor(Request $request, string $format): Response
    {
        $ekspor = new PengaduanExport($request->query());
        $nama = 'pengaduan-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pengaduan.ekspor-pdf', [
                'headings' => $ekspor->headings(),
                'baris' => $ekspor->array(),
                'dicetak' => now()->translatedFormat('d F Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $request->boolean('stream') ? $pdf->stream("{$nama}.pdf") : $pdf->download("{$nama}.pdf");
        }

        return Excel::download($ekspor, "{$nama}.xlsx");
    }
}

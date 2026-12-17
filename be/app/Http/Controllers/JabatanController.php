<?php

namespace App\Http\Controllers;

use App\Exports\JabatanExport;
use App\Http\Requests\JabatanRequest;
use App\Models\Jabatan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/** Info Desa → Jabatan (master jabatan perangkat + bagan organisasi). */
class JabatanController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $jabatan = Jabatan::with('atasan:id,nama')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        $urut = Jabatan::query()->urut(null, null)->pluck('id');

        return view('jabatan.index', [
            'jabatan' => $jabatan,
            'stats' => Jabatan::stats(),
            'pegawai' => Jabatan::jumlahPegawai(),
            'idPertama' => $urut->first(),
            'idTerakhir' => $urut->last(),
            'activeKey' => 'jabatan',
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Jabatan([
            'status' => 'Aktif', 'bagan_layout' => 'Tidak Ada Layout', 'bagan_warna' => Jabatan::WARNA_DEFAULT,
        ]));
    }

    public function edit(Jabatan $jabatan): View
    {
        return $this->formView($jabatan);
    }

    private function formView(Jabatan $jabatan): View
    {
        return view('jabatan.form', [
            'jabatan' => $jabatan,
            // Dropdown atasan: semua jabatan kecuali dirinya & turunannya (cegah struktur melingkar)
            'opsiAtasan' => Jabatan::query()->urut(null, null)
                ->when($jabatan->exists, fn ($q) => $q->whereNotIn('id', [$jabatan->id, ...$jabatan->idTurunan()]))
                ->get(['id', 'nama', 'status']),
            'semua' => Jabatan::with('atasan:id,nama')->urut(null, null)->get(),
            'bagan' => Jabatan::dataBagan($jabatan->id),
            'activeKey' => 'jabatan',
        ]);
    }

    public function store(JabatanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['urutan'] ??= Jabatan::urutanBaru();

        $j = $this->simpanAman(fn () => Jabatan::create($data), 'jabatan');

        return redirect()->route('jabatan.index')->with('sukses', "Jabatan {$j->nama} berhasil ditambahkan.");
    }

    public function update(JabatanRequest $request, Jabatan $jabatan): RedirectResponse
    {
        $data = $request->validated();
        $data['urutan'] ??= $jabatan->urutan;

        $this->simpanAman(fn () => $jabatan->update($data), 'jabatan');

        return redirect()->route('jabatan.index')->with('sukses', "Jabatan {$jabatan->nama} berhasil diperbarui.");
    }

    /**
     * Ditolak bila masih dipakai perangkat desa, atau masih menjadi atasan jabatan
     * lain (bawahan akan "melayang" ke puncak bagan tanpa disadari).
     */
    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        if (($pegawai = Jabatan::jumlahPegawai()[$jabatan->id] ?? 0) > 0) {
            return back()->with('gagal', "Jabatan {$jabatan->nama} tidak bisa dihapus: masih dipakai {$pegawai} perangkat desa.");
        }
        if ($jabatan->bawahan()->exists()) {
            return back()->with('gagal', "Jabatan {$jabatan->nama} tidak bisa dihapus: masih menjadi atasan "
                .$jabatan->bawahan()->pluck('nama')->join(', ', ' dan ').'. Ubah atasan jabatan tersebut terlebih dahulu.');
        }

        DB::transaction(fn () => $jabatan->delete());

        return redirect()->route('jabatan.index')->with('sukses', "Jabatan {$jabatan->nama} berhasil dihapus.");
    }

    public function urutan(Request $request, Jabatan $jabatan): RedirectResponse
    {
        $arah = $request->validate(['arah' => ['required', 'in:naik,turun']])['arah'];
        $jabatan->pindahUrutan($arah);

        return redirect()->back(fallback: route('jabatan.index'));
    }

    public function ekspor(Request $request, string $format): Response
    {
        $ekspor = new JabatanExport($request->query());
        $nama = 'jabatan-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('jabatan.ekspor-pdf', [
                'headings' => $ekspor->headings(),
                'baris' => $ekspor->array(),
                'dicetak' => now()->translatedFormat('d F Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $request->boolean('stream') ? $pdf->stream("{$nama}.pdf") : $pdf->download("{$nama}.pdf");
        }

        return Excel::download($ekspor, "{$nama}.xlsx");
    }
}

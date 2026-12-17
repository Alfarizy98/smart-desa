<?php

namespace App\Http\Controllers;

use App\Exports\WilayahExport;
use App\Http\Requests\WilayahRequest;
use App\Models\Wilayah;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wilayah Administratif: Dusun → RW → RT (satu tabel self-referencing).
 *  - index           : daftar dusun
 *  - show({dusun})   : daftar RW dusun tsb;  show({rw}) : daftar RT
 *  - store/update/destroy, urutan (naik/turun), ekspor (excel|csv|pdf ?induk=)
 * Angka KK/jiwa/L/P = agregat dari penduduk & keluarga (Wilayah::rekap), bukan kolom.
 */
class WilayahController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request): View
    {
        return $this->daftar($request, null);
    }

    public function show(Request $request, Wilayah $wilayah): View
    {
        abort_if($wilayah->level === 'rt', 404); // anak RT = penduduk → modul Penduduk

        return $this->daftar($request, $wilayah);
    }

    private function daftar(Request $request, ?Wilayah $induk): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $semua = Wilayah::anakDari($induk)->with('ketua:id,nik,nama')->get();
        $items = Wilayah::anakDari($induk)->with('ketua:id,nik,nama')
            ->filter($request->query())
            ->paginate($perPage)
            ->withQueryString();
        // Induk sudah diketahui → hindari query parent per baris (filterAlamat, label)
        $items->getCollection()->each->setRelation('parent', $induk);

        $rekap = Wilayah::rekap();
        $kosong = ['rw' => 0, 'rt' => 0, 'kk' => 0, 'jiwa' => 0, 'l' => 0, 'p' => 0];

        // Total = seluruh anak induk ini (tidak terpengaruh pencarian/halaman)
        $total = $kosong;
        foreach ($semua as $s) {
            foreach ($total as $k => $_) {
                $total[$k] += $rekap[$s->id][$k] ?? 0;
            }
        }
        // Tombol naik/turun: hanya di antara saudara yang tidak terkunci
        $bergerak = $semua->reject->locked->pluck('id')->values();

        return view('wilayah.index', [
            'induk' => $induk,
            'level' => $induk?->levelAnak() ?? 'dusun',
            'items' => $items,
            'rekap' => $rekap,
            'kosong' => $kosong,
            'total' => $total,
            'jumlahAnak' => $semua->reject->locked->count(),
            'idPertama' => $bergerak->first(),
            'idTerakhir' => $bergerak->last(),
            'activeKey' => 'wilayah',
        ]);
    }

    public function store(WilayahRequest $request): RedirectResponse
    {
        $induk = $request->induk();
        $level = $request->level();

        $w = $this->simpanAman(fn () => Wilayah::create($request->dataWilayah() + [
            'level' => $level,
            'parent_id' => $induk?->id,
            'urutan' => Wilayah::urutanBaru($induk?->id),
        ]), 'wilayah');

        return $this->kembali($induk)->with('sukses', "{$w->label} berhasil ditambahkan.");
    }

    public function update(WilayahRequest $request, Wilayah $wilayah): RedirectResponse
    {
        $this->tolakTerkunci($wilayah);

        $this->simpanAman(fn () => $wilayah->update($request->dataWilayah()), 'wilayah');

        return $this->kembali($wilayah->parent)->with('sukses', "{$wilayah->label} berhasil diperbarui.");
    }

    /**
     * Hapus ditolak bila masih ada penduduk/KK beralamat di bawahnya (alamat
     * mereka akan hilang diam-diam karena FK nullOnDelete). RW juga ditolak bila
     * masih punya RT (sesuai FE). Dusun kosong → RW/RT kosong di bawahnya ikut terhapus.
     */
    public function destroy(Wilayah $wilayah): RedirectResponse
    {
        $this->tolakTerkunci($wilayah);
        $induk = $wilayah->parent;
        $label = $wilayah->label;

        if ($wilayah->punyaPendudukAtauKk()) {
            return $this->kembali($induk)->with('gagal',
                "{$label} tidak bisa dihapus: masih ada penduduk / KK terdaftar di wilayah ini.");
        }
        if ($wilayah->level === 'rw' && $wilayah->children()->exists()) {
            return $this->kembali($induk)->with('gagal',
                "{$label} tidak bisa dihapus: masih ada RT di dalamnya. Hapus RT-nya terlebih dahulu.");
        }

        DB::transaction(function () use ($wilayah) {
            if ($wilayah->level === 'dusun') {
                $rw = $wilayah->children()->pluck('id');
                Wilayah::whereIn('parent_id', $rw)->delete();
                Wilayah::whereIn('id', $rw)->delete();
            }
            $wilayah->delete();
        });

        return $this->kembali($induk)->with('sukses', "{$label} berhasil dihapus.");
    }

    public function urutan(Request $request, Wilayah $wilayah): RedirectResponse
    {
        $arah = $request->validate(['arah' => ['required', 'in:naik,turun']])['arah'];
        $wilayah->pindahUrutan($arah);

        return redirect()->back(fallback: route('wilayah.index'));
    }

    /** Unduh daftar anak dari ?induk= (kosong = daftar dusun) — excel | csv | pdf. */
    public function ekspor(Request $request, string $format): Response
    {
        $induk = $request->filled('induk') ? Wilayah::findOrFail($request->query('induk')) : null;
        abort_if($induk?->level === 'rt', 404);

        $ekspor = new WilayahExport($induk, $request->query());
        $nama = 'wilayah-'.str($induk?->label ?? 'dusun')->slug().'-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('wilayah.ekspor-pdf', [
                'judul' => $ekspor->judul(),
                'headings' => $ekspor->headings(),
                'baris' => $ekspor->array(),
                'dicetak' => now()->translatedFormat('d F Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $request->boolean('stream') ? $pdf->stream("{$nama}.pdf") : $pdf->download("{$nama}.pdf");
        }

        return $format === 'csv'
            ? Excel::download($ekspor, "{$nama}.csv", ExcelFormat::CSV)
            : Excel::download($ekspor, "{$nama}.xlsx");
    }

    private function tolakTerkunci(Wilayah $wilayah): void
    {
        abort_if($wilayah->locked, 403, 'Wilayah LUAR DESA terkunci dan tidak dapat diubah atau dihapus.');
    }

    private function kembali(?Wilayah $induk): RedirectResponse
    {
        return $induk ? redirect()->route('wilayah.show', $induk) : redirect()->route('wilayah.index');
    }
}

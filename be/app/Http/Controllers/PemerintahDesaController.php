<?php

namespace App\Http\Controllers;

use App\Exports\PemerintahDesaExport;
use App\Http\Requests\PemerintahDesaRequest;
use App\Models\IdentitasDesa;
use App\Models\Jabatan;
use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use App\Models\Referensi;
use App\Models\Sotk;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/** Info Desa → Pemerintah Desa (perangkat/aparatur desa). */
class PemerintahDesaController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $perangkat = PemerintahDesa::with('jabatan:id,nama')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        $urut = PemerintahDesa::query()->urut(null, null)->pluck('id');

        return view('pemerintah-desa.index', [
            'perangkat' => $perangkat,
            'stats' => PemerintahDesa::stats(),
            'stafSotk' => Sotk::stafBelumTerdaftar(),
            'opsiJabatan' => Jabatan::query()->urut(null, null)->pluck('nama'),
            'opsiPendidikan' => Referensi::opsi(['pendidikan'])['pendidikan'] ?? [],
            'idPertama' => $urut->first(),
            'idTerakhir' => $urut->last(),
            'desa' => IdentitasDesa::ambil(),
            'activeKey' => 'pemerintah-desa',
        ]);
    }

    public function create(Request $request): View
    {
        // Nama & jabatan bisa terisi awal dari daftar "Staf dari SOTK" di halaman indeks
        return $this->formView(new PemerintahDesa([
            'status_pegawai' => 'Aktif',
            'nama' => mb_substr((string) $request->query('nama'), 0, 150) ?: null,
            'jabatan_id' => (int) $request->query('jabatan_id') ?: null,
        ]));
    }

    public function edit(PemerintahDesa $pemerintahDesa): View
    {
        return $this->formView($pemerintahDesa);
    }

    private function formView(PemerintahDesa $p): View
    {
        $ref = Referensi::opsi(['pendidikan', 'agama']);

        return view('pemerintah-desa.form', [
            'p' => $p,
            // Jabatan aktif + jabatan lama perangkat ini (meski kini nonaktif)
            'opsiJabatan' => Jabatan::query()->urut(null, null)
                ->where(fn ($q) => $q->where('status', 'Aktif')->when($p->jabatan_id, fn ($w, $id) => $w->orWhere('id', $id)))
                ->get(['id', 'nama', 'status']),
            'opsiPendidikan' => $ref['pendidikan'] ?? [],
            'opsiAgama' => $ref['agama'] ?? [],
            'pendudukLama' => $p->nik ? Penduduk::semua()->where('nik', old('nik', $p->nik))->first(['id', 'nik', 'nama']) : null,
            'activeKey' => 'pemerintah-desa',
        ]);
    }

    public function store(PemerintahDesaRequest $request): RedirectResponse
    {
        $data = $this->dataSimpan($request);
        $data['urutan'] ??= PemerintahDesa::urutanBaru();

        $p = $this->simpanAman(fn () => DB::transaction(fn () => PemerintahDesa::create($data)), 'perangkat desa');

        return redirect()->route('pemerintah-desa.index')->with('sukses', "Perangkat {$p->nama_lengkap} berhasil ditambahkan.");
    }

    public function update(PemerintahDesaRequest $request, PemerintahDesa $pemerintahDesa): RedirectResponse
    {
        $lama = $pemerintahDesa->foto;
        $data = $this->dataSimpan($request);
        $data['urutan'] ??= $pemerintahDesa->urutan;

        $this->simpanAman(fn () => DB::transaction(fn () => $pemerintahDesa->update($data)), 'perangkat desa');

        if (isset($data['foto']) && $lama && $lama !== $data['foto']) {
            Storage::disk('public')->delete($lama);
        }

        return redirect()->route('pemerintah-desa.index')->with('sukses', "Data perangkat {$pemerintahDesa->nama_lengkap} berhasil diperbarui.");
    }

    /** Data tervalidasi + penduduk_id dari NIK + nama bergelar + foto tersimpan. */
    private function dataSimpan(PemerintahDesaRequest $request): array
    {
        $data = $request->safe()->except('foto');
        $data['penduduk_id'] = Penduduk::where('nik', $data['nik'])->value('id');
        $data['nama_dengan_gelar'] = ($data['nama_dengan_gelar'] ?? null)
            ?: PemerintahDesa::susunNamaGelar($data['nama'], $data['gelar_depan'] ?? null, $data['gelar_belakang'] ?? null);
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('pemerintah-desa', 'public');
        }

        return $data;
    }

    /**
     * Perangkat AKTIF tidak dihapus — riwayat jabatan dijaga; nonaktifkan lewat SK
     * pemberhentian. Yang sudah nonaktif boleh dihapus (mis. salah input).
     */
    public function destroy(PemerintahDesa $pemerintahDesa): RedirectResponse
    {
        if ($pemerintahDesa->isAktif()) {
            return back()->with('gagal', "Perangkat {$pemerintahDesa->nama_lengkap} masih aktif dan tidak bisa dihapus. "
                .'Isi Nomor & Tanggal Keputusan Pemberhentian (status menjadi Nonaktif) terlebih dahulu.');
        }

        DB::transaction(fn () => $pemerintahDesa->delete());
        if ($pemerintahDesa->foto) {
            Storage::disk('public')->delete($pemerintahDesa->foto);
        }

        return redirect()->route('pemerintah-desa.index')->with('sukses', "Perangkat {$pemerintahDesa->nama_lengkap} berhasil dihapus.");
    }

    public function urutan(Request $request, PemerintahDesa $pemerintahDesa): RedirectResponse
    {
        $arah = $request->validate(['arah' => ['required', 'in:naik,turun']])['arah'];
        $pemerintahDesa->pindahUrutan($arah);

        return redirect()->back(fallback: route('pemerintah-desa.index'));
    }

    /** Tombol "Cetak Biodata" di modal rincian → PDF satu perangkat. */
    public function biodata(PemerintahDesa $pemerintahDesa): Response
    {
        $pemerintahDesa->load('jabatan');

        return Pdf::loadView('pemerintah-desa.biodata-pdf', [
            'p' => $pemerintahDesa,
            'desa' => IdentitasDesa::ambil(),
            'dicetak' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4')->stream('biodata-'.str($pemerintahDesa->nama)->slug().'.pdf');
    }

    public function ekspor(Request $request, string $format): Response
    {
        $ekspor = new PemerintahDesaExport($request->query());
        $nama = 'pemerintah-desa-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pemerintah-desa.ekspor-pdf', [
                'headings' => $ekspor->headings(),
                'baris' => $ekspor->array(),
                'desa' => IdentitasDesa::ambil(),
                'dicetak' => now()->translatedFormat('d F Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $request->boolean('stream') ? $pdf->stream("{$nama}.pdf") : $pdf->download("{$nama}.pdf");
        }

        return Excel::download($ekspor, "{$nama}.xlsx");
    }
}

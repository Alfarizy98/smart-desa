<?php

namespace App\Http\Controllers;

use App\Exports\PendudukExport;
use App\Http\Requests\PendudukRequest;
use App\Models\Penduduk;
use App\Models\Referensi;
use App\Models\Wilayah;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class PendudukController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    /**
     * Endpoint autocomplete penduduk (dipakai Tom Select js-penduduk-select).
     * ?q=kata
     * ?tanpa_kk=1       → hanya penduduk yang belum punya KK.
     * ?exclude_kk=<id>  → semua penduduk KECUALI yang sudah anggota KK itu
     *                     (untuk "Tambah Anggota"; yg dari KK lain akan dipindah).
     */
    public function cari(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));

        $items = Penduduk::query()
            ->whereNotNull('nik')
            ->when($request->boolean('tanpa_kk'), fn ($x) => $x->whereNull('keluarga_id'))
            ->when($request->integer('exclude_kk'), fn ($x, $id) => $x->where(
                fn ($w) => $w->whereNull('keluarga_id')->orWhere('keluarga_id', '!=', $id)))
            ->when($q, fn ($x) => $x->where(fn ($w) => $w
                ->where('nama', 'like', "%{$q}%")
                ->orWhere('nik', 'like', "%{$q}%")))
            ->orderBy('nama')
            ->limit(25)
            ->get(['nik', 'nama'])
            ->map(fn ($p) => ['nik' => $p->nik, 'text' => "{$p->nama} - {$p->nik}"]);

        return response()->json($items);
    }

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $penduduk = Penduduk::with('wilayahRt.parent.parent')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('penduduk.index', [
            'penduduk' => $penduduk,
            'stats' => Penduduk::stats(),
            'referensi' => Referensi::opsi(),
            'dusunList' => Wilayah::daftarDusun(),
            'activeKey' => 'penduduk',
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Penduduk);
    }

    public function store(PendudukRequest $request): RedirectResponse
    {
        $penduduk = new Penduduk;
        if ($gagal = $this->simpan($penduduk, $request)) {
            return $gagal;
        }

        return redirect()->route('penduduk.index')
            ->with('sukses', "Data penduduk {$penduduk->nama} berhasil ditambahkan.");
    }

    public function show(Penduduk $penduduk): View
    {
        // Identitas desa (provinsi/kab/kec/desa utk e-KTP) — masih dari JSON
        // seeder; ganti ke tabel identitas_desa saat modulnya dibangun.
        $identitas = json_decode(
            file_get_contents(database_path('seeders/data/identitas-desa.json')), true
        );

        return view('penduduk.show', [
            'penduduk' => $penduduk->load('wilayahRt.parent.parent', 'ayah', 'ibu'),
            'identitas' => $identitas,
            'activeKey' => 'penduduk',
        ]);
    }

    public function edit(Penduduk $penduduk): View
    {
        return $this->formView($penduduk);
    }

    public function update(PendudukRequest $request, Penduduk $penduduk): RedirectResponse
    {
        if ($gagal = $this->simpan($penduduk, $request)) {
            return $gagal;
        }

        return redirect()->route('penduduk.index')
            ->with('sukses', "Data penduduk {$penduduk->nama} berhasil diperbarui.");
    }

    public function destroy(Penduduk $penduduk): RedirectResponse
    {
        // CRUD manual boleh hapus; peristiwa (mati/pindah) TIDAK lewat sini,
        // melainkan modul kematian/mutasi yang mengubah status_dasar.
        $nama = $penduduk->nama;
        $penduduk->delete();

        return redirect()->route('penduduk.index')
            ->with('sukses', "Data penduduk {$nama} dihapus.");
    }

    public function eksporExcel(Request $request): Response
    {
        return Excel::download(
            new PendudukExport($request->query(), $this->idsTerpilih($request)),
            'data-penduduk-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function eksporPdf(Request $request): Response
    {
        $penduduk = Penduduk::with('wilayahRt.parent.parent')
            ->filter($request->query())
            ->when($this->idsTerpilih($request), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->urut($request->query('sort'), $request->query('dir'))
            ->get();

        $pdf = Pdf::loadView('penduduk.ekspor-pdf', [
            'penduduk' => $penduduk,
            'dicetak' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $nama = 'data-penduduk-'.now()->format('Ymd-His').'.pdf';

        // ?stream=1 → tampil di tab (untuk menu Cetak); default unduh
        return $request->boolean('stream') ? $pdf->stream($nama) : $pdf->download($nama);
    }

    /** Parse ?ids=1,2,3 (Ekspor Terpilih) → array int, atau null bila kosong. */
    private function idsTerpilih(Request $request): ?array
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids'))));

        return $ids ?: null;
    }

    public function destroyTerpilih(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:penduduk,id'],
        ])['ids'];

        $jumlah = Penduduk::whereIn('id', $ids)->delete();

        return redirect()->route('penduduk.index')
            ->with('sukses', "{$jumlah} data penduduk terpilih dihapus.");
    }

    /* ------------------------------------------------------------- privat */

    private function formView(Penduduk $penduduk): View
    {
        return view('penduduk.form', [
            'penduduk' => $penduduk,
            'referensi' => Referensi::opsi(),
            'dusunList' => Wilayah::daftarDusun(tanpaLuarDesa: true),
            'activeKey' => 'penduduk',
        ]);
    }

    /**
     * Simpan penduduk dalam transaksi. Mengembalikan null bila sukses, atau
     * redirect balik (input dipertahankan + flash 'gagal' → popup error di
     * layout) bila terjadi kesalahan tak terduga (DB, upload, dsb.).
     */
    private function simpan(Penduduk $penduduk, PendudukRequest $request): ?RedirectResponse
    {
        try {
            DB::transaction(fn () => $this->simpanData($penduduk, $request));
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with(
                'gagal',
                'Data penduduk gagal disimpan karena kesalahan sistem. Silakan coba lagi; '
                .'bila masih gagal, hubungi admin.'
            );
        }

        return null;
    }

    private function simpanData(Penduduk $penduduk, PendudukRequest $request): void
    {
        $data = collect($request->validated())
            ->except(['dusun', 'rw', 'rt', 'foto'])
            ->map(fn ($v) => $v === '' ? null : $v)
            ->all();

        $data['wilayah_id'] = Wilayah::resolveAtauBuatRt(
            $request->input('dusun'), $request->input('rw'), $request->input('rt')
        )?->id;

        // Tautkan relasi orang tua bila NIK-nya warga terdaftar (selain snapshot nik/nama)
        $data['ayah_id'] = Penduduk::where('nik', $data['nik_ayah'] ?? null)
            ->whereKeyNot($penduduk->id)->value('id');
        $data['ibu_id'] = Penduduk::where('nik', $data['nik_ibu'] ?? null)
            ->whereKeyNot($penduduk->id)->value('id');

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('foto-penduduk', 'public');
        }

        $penduduk->fill($data)->save();
    }
}

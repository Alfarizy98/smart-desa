<?php

namespace App\Http\Controllers;

use App\Exports\PendudukExport;
use App\Http\Requests\PendudukRequest;
use App\Models\IdentitasDesa;
use App\Models\Penduduk;
use App\Models\Referensi;
use App\Models\Wilayah;
use App\Services\MutasiService;
use App\Support\BerkasPrivat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PendudukController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    /** Kolom NOT NULL ber-default di tabel penduduk (boleh kosong untuk non-warga). */
    private const KOLOM_BERDEFAULT = [
        'ktp_el', 'jenis_kelahiran', 'status_kawin', 'shdk', 'kewarganegaraan',
        'status_penduduk', 'status_dasar', 'cacat', 'sakit_menahun', 'akseptor_kb',
        'jenis_asuransi',
    ];

    /**
     * Endpoint autocomplete penduduk (dipakai Tom Select js-penduduk-select).
     * ?q=kata
     * ?tanpa_kk=1       → hanya penduduk yang belum punya KK.
     * ?exclude_kk=<id>  → semua penduduk KECUALI yang sudah anggota KK itu
     *                     (untuk "Tambah Anggota"; yg dari KK lain akan dipindah).
     * ?status_warga=    → (kosong) warga saja [default, aman utk modul lama] |
     *                     non_warga | semua (picker pemohon surat).
     */
    public function cari(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status_warga');
        $detail = $request->boolean('detail');

        $basis = match ($status) {
            'semua' => Penduduk::semua(),
            Penduduk::NON_WARGA => Penduduk::semua()->where('status_warga', Penduduk::NON_WARGA),
            default => Penduduk::query(),
        };

        // tanpa_nik=1: non-warga boleh belum ber-NIK (pemohon surat memakai id)
        $items = $basis
            ->when(! $request->boolean('tanpa_nik'), fn ($x) => $x->whereNotNull('nik'))
            ->when($request->boolean('tanpa_kk'), fn ($x) => $x->whereNull('keluarga_id'))
            // filter opsional modul Kesehatan: ibu hamil (P, hidup) & balita (0–60 bulan)
            ->when(in_array($request->query('jenis_kelamin'), ['L', 'P'], true), fn ($x) => $x->where('jenis_kelamin', $request->query('jenis_kelamin')))
            ->when($request->boolean('hidup'), fn ($x) => $x->where('status_dasar', 'hidup'))
            ->when($request->boolean('balita'), fn ($x) => $x->balita())
            // Bantuan Sosial bersasaran keluarga: hanya yang tercatat dalam KK
            ->when($request->boolean('ada_kk'), fn ($x) => $x->whereNotNull('keluarga_id'))
            ->when($request->integer('exclude_kk'), fn ($x, $id) => $x->where(
                fn ($w) => $w->whereNull('keluarga_id')->orWhere('keluarga_id', '!=', $id)))
            ->when($q, fn ($x) => $x->where(fn ($w) => $w
                ->where('nama', 'like', "%{$q}%")
                ->orWhere('nik', 'like', "%{$q}%")))
            ->orderBy('nama')
            ->limit(25)
            ->get(['id', 'nik', 'nama', 'status_warga', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'agama', 'pendidikan_kk'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'nik' => $p->nik,
                'text' => $p->nama.' - '.($p->nik ?? 'tanpa NIK').($p->isNonWarga() ? ' (non-warga)' : ''),
            ] + ($detail ? [
                // detail=1: data diri untuk isi otomatis form (mis. Pemerintah Desa)
                'nama' => $p->nama,
                'jenis_kelamin' => $p->jenis_kelamin,
                'tempat_lahir' => $p->tempat_lahir,
                'tanggal_lahir' => $p->tanggal_lahir ? \Illuminate\Support\Carbon::parse($p->tanggal_lahir)->format('Y-m-d') : null,
                'agama' => $p->agama,
                'pendidikan' => $p->pendidikan_kk,
            ] : []));

        return response()->json($items);
    }

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        // List MENAMPILKAN non-warga juga (filter status_warga / dusun "Luar Desa")
        $penduduk = Penduduk::semua()->with('wilayahRt.parent.parent')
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
        $this->simpan($penduduk, $request);

        return redirect()->route('penduduk.index')
            ->with('sukses', "Data penduduk {$penduduk->nama} berhasil ditambahkan.");
    }

    /** Pasfoto (disk privat, hanya untuk yang berizin melihat penduduk). */
    public function foto(Penduduk $penduduk): StreamedResponse
    {
        return BerkasPrivat::gambar($penduduk->foto);
    }

    public function show(Penduduk $penduduk): View
    {
        // Identitas desa (provinsi/kab/kec/desa utk e-KTP) dari tabel identitas_desa
        $identitas = IdentitasDesa::ambil();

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
        $this->simpan($penduduk, $request);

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
        $penduduk = Penduduk::semua()->with('wilayahRt.parent.parent')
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

        $jumlah = Penduduk::semua()->whereIn('id', $ids)->delete();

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
    private function simpan(Penduduk $penduduk, PendudukRequest $request): void
    {
        $this->simpanAman(
            fn () => DB::transaction(fn () => $this->simpanData($penduduk, $request)),
            'penduduk'
        );
    }

    private function simpanData(Penduduk $penduduk, PendudukRequest $request): void
    {
        $data = collect($request->validated())
            ->except(['dusun', 'rw', 'rt', 'foto'])
            ->map(fn ($v) => $v === '' ? null : $v)
            ->all();

        $jadiWarga = $penduduk->exists && $penduduk->isNonWarga() && ! $request->nonWarga();

        if ($request->nonWarga()) {
            // Non-warga tidak punya wilayah desa (dusun tampil "Luar Desa").
            $data['wilayah_id'] = null;
            // Kolom ber-default DB yg dikosongkan → biarkan default / nilai lama.
            foreach (self::KOLOM_BERDEFAULT as $kolom) {
                if (($data[$kolom] ?? null) === null) {
                    unset($data[$kolom]);
                }
            }
        } else {
            $data['wilayah_id'] = Wilayah::resolveAtauBuatRt(
                $request->input('dusun'), $request->input('rw'), $request->input('rt')
            )?->id;
        }

        // Tautkan relasi orang tua bila NIK-nya warga terdaftar (selain snapshot nik/nama)
        $data['ayah_id'] = Penduduk::where('nik', $data['nik_ayah'] ?? null)
            ->whereKeyNot($penduduk->id)->value('id');
        $data['ibu_id'] = Penduduk::where('nik', $data['nik_ibu'] ?? null)
            ->whereKeyNot($penduduk->id)->value('id');

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('foto-penduduk', BerkasPrivat::DISK);
        }

        $penduduk->fill($data)->save();

        // "Jadikan Warga": catat sebagai peristiwa Pindah Masuk (status_dasar hidup
        // + log pindah_masuk) lewat modul Mutasi — data & riwayat orangnya utuh.
        if ($jadiWarga) {
            app(MutasiService::class)->buat([
                'nik' => $penduduk->nik,
                'nama' => $penduduk->nama,
                'jenis_kelamin' => $penduduk->jenis_kelamin,
                'jenis_mutasi' => 'Pindah Masuk',
                'tanggal' => now()->toDateString(),
                'dusun' => $request->input('dusun'),
                'asal' => $penduduk->alamat_sebelumnya ?: Penduduk::LUAR_DESA,
                'keterangan' => 'Otomatis: non-warga dijadikan warga.',
            ]);
        }
    }
}

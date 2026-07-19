<?php

namespace App\Http\Controllers;

use App\Http\Requests\KeluargaRequest;
use App\Models\Keluarga;
use App\Models\Penduduk;
use App\Models\Referensi;
use App\Models\Wilayah;
use App\Services\KeluargaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeluargaController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function __construct(private KeluargaService $service) {}

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $keluarga = Keluarga::with('kepala', 'wilayahRt.parent.parent')
            ->withCount('anggota')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('kartu-keluarga.index', [
            'keluarga' => $keluarga,
            'stats' => Keluarga::stats(),
            'referensi' => Referensi::opsi(),
            'dusunList' => Wilayah::daftarDusun(),
            'activeKey' => 'kartu-keluarga',
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Keluarga);
    }

    public function store(KeluargaRequest $request): RedirectResponse
    {
        $keluarga = $this->service->buat($request->validated());

        return redirect()->route('kartu-keluarga.index')
            ->with('sukses', "Kartu Keluarga {$keluarga->no_kk} berhasil ditambahkan.");
    }

    public function show(Keluarga $kartuKeluarga): View
    {
        return view('kartu-keluarga.show', [
            'keluarga' => $kartuKeluarga->load('kepala', 'wilayahRt.parent.parent', 'anggota'),
            'referensi' => Referensi::opsi(['shdk']),
            // penduduk yang belum punya KK (kandidat anggota baru)
            'warga' => Penduduk::whereNull('keluarga_id')->whereNotNull('nik')->orderBy('nama')->get(['nik', 'nama']),
            'activeKey' => 'kartu-keluarga',
        ]);
    }

    public function edit(Keluarga $kartuKeluarga): View
    {
        return $this->formView($kartuKeluarga);
    }

    public function update(KeluargaRequest $request, Keluarga $kartuKeluarga): RedirectResponse
    {
        $this->service->perbarui($kartuKeluarga, $request->validated());

        return redirect()->route('kartu-keluarga.index')
            ->with('sukses', "Kartu Keluarga {$kartuKeluarga->no_kk} berhasil diperbarui.");
    }

    public function destroy(Keluarga $kartuKeluarga): RedirectResponse
    {
        $noKk = $kartuKeluarga->no_kk;
        $this->service->hapus($kartuKeluarga);

        return redirect()->route('kartu-keluarga.index')
            ->with('sukses', "Kartu Keluarga {$noKk} dihapus. Anggota dilepas (data penduduk tetap ada).");
    }

    /* ------------------------------------------------------ aksi anggota */

    public function tambahAnggota(Request $request, Keluarga $kartuKeluarga): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'digits:16', 'exists:penduduk,nik'],
            'shdk' => ['required', 'exists:referensi,nama'],
        ]);

        $this->service->tambahAnggota($kartuKeluarga, $data['nik'], $data['shdk']);

        return back()->with('sukses', 'Anggota berhasil ditambahkan ke KK.');
    }

    public function keluarkanAnggota(Keluarga $kartuKeluarga, string $nik): RedirectResponse
    {
        $this->service->keluarkanAnggota($kartuKeluarga, $nik);

        return back()->with('sukses', 'Anggota dikeluarkan dari KK.');
    }

    public function jadikanKepala(Keluarga $kartuKeluarga, string $nik): RedirectResponse
    {
        $this->service->jadikanKepala($kartuKeluarga, $nik);

        return back()->with('sukses', 'Kepala keluarga berhasil diganti.');
    }

    public function ubahShdk(Request $request, Keluarga $kartuKeluarga, string $nik): RedirectResponse
    {
        $data = $request->validate(['shdk' => ['required', 'exists:referensi,nama']]);
        $this->service->ubahShdk($kartuKeluarga, $nik, $data['shdk']);

        return back()->with('sukses', 'Status hubungan keluarga diperbarui.');
    }

    public function pecah(Request $request, Keluarga $kartuKeluarga, string $nik): RedirectResponse
    {
        $data = $request->validate([
            'no_kk_baru' => ['required', 'digits:16', 'unique:keluarga,no_kk'],
        ]);
        $baru = $this->service->pecah($kartuKeluarga, $nik, $data['no_kk_baru']);

        return redirect()->route('kartu-keluarga.show', $baru)
            ->with('sukses', "KK baru {$baru->no_kk} dibuat dari hasil pecah KK.");
    }

    /* ------------------------------------------------------------- privat */

    private function formView(Keluarga $keluarga): View
    {
        return view('kartu-keluarga.form', [
            'keluarga' => $keluarga,
            'referensi' => Referensi::opsi(['shdk']),
            'dusunList' => Wilayah::daftarDusun(tanpaLuarDesa: true),
            'warga' => Penduduk::whereNotNull('nik')->orderBy('nama')->get(['nik', 'nama']),
            'activeKey' => 'kartu-keluarga',
        ]);
    }
}

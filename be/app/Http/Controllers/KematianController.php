<?php

namespace App\Http\Controllers;

use App\Http\Requests\KematianRequest;
use App\Models\Kematian;
use App\Models\Wilayah;
use App\Services\KematianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KematianController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function __construct(private KematianService $service) {}

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        $kematian = Kematian::query()
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('kematian.index', [
            'kematian' => $kematian,
            'stats' => Kematian::stats(),
            'dusunList' => Wilayah::daftarDusun(),
            'sebabList' => Kematian::SEBAB,
            'activeKey' => 'kematian',
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Kematian);
    }

    public function store(KematianRequest $request): RedirectResponse
    {
        $hasil = $this->simpanAman(fn () => $this->service->buat($request->validated()), 'kematian');
        $kematian = $hasil['kematian'];

        $pesan = "Kematian atas nama {$kematian->nama} dicatat; status penduduk menjadi meninggal.";
        if ($hasil['kepalaWafat']) {
            $pesan .= ' Almarhum/ah adalah Kepala Keluarga — tetapkan kepala keluarga baru.';
        }

        return redirect()->route('kematian.index')->with('sukses', $pesan);
    }

    public function edit(Kematian $kematian): View
    {
        return $this->formView($kematian);
    }

    public function update(KematianRequest $request, Kematian $kematian): RedirectResponse
    {
        $this->simpanAman(fn () => $this->service->perbarui($kematian, $request->validated()), 'kematian');

        return redirect()->route('kematian.index')
            ->with('sukses', "Data kematian atas nama {$kematian->nama} berhasil diperbarui.");
    }

    public function destroy(Kematian $kematian): RedirectResponse
    {
        $nama = $kematian->nama;
        $this->service->hapus($kematian);

        return redirect()->route('kematian.index')
            ->with('sukses', "Data kematian atas nama {$nama} dihapus; status penduduk dikembalikan menjadi hidup.");
    }

    /* ------------------------------------------------------------- privat */

    private function formView(Kematian $kematian): View
    {
        return view('kematian.form', [
            'kematian' => $kematian,
            'sebabList' => Kematian::SEBAB,
            'tempatList' => Kematian::TEMPAT,
            'dusunList' => Wilayah::daftarDusun(tanpaLuarDesa: true),
            'activeKey' => 'kematian',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\KesehatanKehamilanRequest;
use App\Models\KesehatanKehamilan;
use App\Models\Lembaga;
use App\Services\KesehatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KesehatanKehamilanController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function __construct(private KesehatanService $layanan) {}

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;
        $aktif = KesehatanKehamilan::aktif()->get();

        return view('kesehatan.ibu-hamil.index', [
            'kehamilan' => KesehatanKehamilan::with(['penduduk.wilayahRt.parent.parent', 'posyandu:id,nama'])
                ->filter($request->query())->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'posyandu' => Lembaga::posyandu()->get(['id', 'nama']),
            'stats' => [
                'hamil' => $aktif->count(),
                'risiko' => $aktif->filter->risiko_tinggi->count(),
                'hpl' => $aktif->filter(fn ($k) => $k->hpl->between(today(), today()->addDays(30)))->count(),
                'tanpa_kia' => $aktif->where('buku_kia', false)->count(),
            ],
            'activeKey' => 'kesehatan-hamil',
        ]);
    }

    public function create(): View
    {
        return view('kesehatan.ibu-hamil.form', [
            'kehamilan' => new KesehatanKehamilan(['status' => 'Hamil', 'kehamilan_ke' => 1]),
            'posyandu' => Lembaga::posyandu()->get(['id', 'nama']),
            'activeKey' => 'kesehatan-hamil',
        ]);
    }

    public function store(KesehatanKehamilanRequest $request): RedirectResponse
    {
        $k = $this->simpanAman(fn () => $this->layanan->simpanKehamilan($request->validated(), null, $request->user()?->id), 'ibu hamil');

        return redirect()->route('kesehatan.ibu-hamil.index')->with('sukses', $this->pesan($k, 'dicatat'));
    }

    public function edit(KesehatanKehamilan $kehamilan): View
    {
        return view('kesehatan.ibu-hamil.form', [
            'kehamilan' => $kehamilan->load('penduduk'),
            'posyandu' => Lembaga::posyandu()->get(['id', 'nama']),
            'activeKey' => 'kesehatan-hamil',
        ]);
    }

    public function update(KesehatanKehamilanRequest $request, KesehatanKehamilan $kehamilan): RedirectResponse
    {
        $k = $this->simpanAman(fn () => $this->layanan->simpanKehamilan($request->validated(), $kehamilan), 'ibu hamil');

        return redirect()->route('kesehatan.ibu-hamil.index')->with('sukses', $this->pesan($k, 'diperbarui'));
    }

    public function destroy(KesehatanKehamilan $kehamilan): RedirectResponse
    {
        $nama = $kehamilan->penduduk?->nama;
        $this->layanan->hapusKehamilan($kehamilan);

        return redirect()->route('kesehatan.ibu-hamil.index')->with('sukses', "Data kehamilan {$nama} dihapus.");
    }

    private function pesan(KesehatanKehamilan $k, string $aksi): string
    {
        $nama = $k->penduduk()->value('nama');
        $teks = "Data kehamilan {$nama} {$aksi}.";
        if ($k->status === 'Hamil') {
            $teks .= ' Perkiraan lahir (HPL): '.$k->hpl->translatedFormat('d F Y').'.';
        }

        return $k->risiko_tinggi ? $teks.' Perhatian: kehamilan berisiko tinggi ('.count($k->faktor_risiko).' faktor).' : $teks;
    }
}

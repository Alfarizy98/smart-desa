<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembangunanDokumentasiRequest;
use App\Http\Requests\PembangunanRequest;
use App\Models\IdentitasDesa;
use App\Models\Pembangunan;
use App\Models\PembangunanDokumentasi;
use App\Models\Wilayah;
use App\Services\PembangunanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Modul Pembangunan: kegiatan pembangunan desa + dokumentasi progres (pola OpenSID). */
class PembangunanController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function __construct(private PembangunanService $service) {}

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;

        $kegiatan = Pembangunan::with('wilayah:id,nama')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        $tahun = $request->query('tahun');
        $dasar = Pembangunan::query()->when($tahun, fn ($q, $v) => $q->where('tahun_anggaran', (int) $v));

        return view('pembangunan.index', [
            'kegiatan' => $kegiatan,
            'daftarTahun' => Pembangunan::query()->select('tahun_anggaran')->distinct()->orderByDesc('tahun_anggaran')->pluck('tahun_anggaran'),
            'dusun' => $this->dusun(),
            'stats' => [
                'total' => (clone $dasar)->count(),
                'berjalan' => (clone $dasar)->whereBetween('progres', [1, 99])->count(),
                'selesai' => (clone $dasar)->where('progres', '>=', 100)->count(),
                'anggaran' => (int) (clone $dasar)->sum('anggaran'),
            ],
            'activeKey' => 'pembangunan',
        ]);
    }

    public function create(): View
    {
        return view('pembangunan.form', [
            'kegiatan' => new Pembangunan([
                'tahun_anggaran' => (int) now()->year,
                'sumber_dana' => 'Dana Desa (DDS)',
                'bidang' => 'Pelaksanaan Pembangunan Desa',
                'sifat_proyek' => 'Baru',
                'status_publikasi' => 'Terbit',
            ]),
            'dusun' => $this->dusun(),
            'tengah' => $this->tengahPeta(),
            'activeKey' => 'pembangunan',
        ]);
    }

    public function store(PembangunanRequest $request): RedirectResponse
    {
        $p = $this->simpanAman(fn () => $this->service->buat(
            $request->dataKegiatan(), $request->file('foto'), $request->integer('foto_media') ?: null, $request->user()?->id,
        ), 'kegiatan pembangunan');

        return redirect()->route('pembangunan.show', $p)
            ->with('sukses', "Kegiatan \"{$p->judul}\" berhasil ditambahkan. Catat progresnya lewat Dokumentasi Progres.");
    }

    public function show(Pembangunan $pembangunan): View
    {
        $pembangunan->load(['wilayah:id,nama', 'user:id,name', 'dokumentasi.user:id,name']);

        return view('pembangunan.show', [
            'kegiatan' => $pembangunan,
            'desa' => IdentitasDesa::ambil(),
            'activeKey' => 'pembangunan',
        ]);
    }

    public function edit(Pembangunan $pembangunan): View
    {
        return view('pembangunan.form', [
            'kegiatan' => $pembangunan,
            'dusun' => $this->dusun(),
            'tengah' => $this->tengahPeta(),
            'activeKey' => 'pembangunan',
        ]);
    }

    public function update(PembangunanRequest $request, Pembangunan $pembangunan): RedirectResponse
    {
        $this->simpanAman(fn () => $this->service->ubah(
            $pembangunan, $request->dataKegiatan(), $request->file('foto'), $request->integer('foto_media') ?: null,
            $request->boolean('hapus_foto'), $request->user()?->id,
        ), 'kegiatan pembangunan');

        return redirect()->route('pembangunan.show', $pembangunan)
            ->with('sukses', "Kegiatan \"{$pembangunan->judul}\" berhasil diperbarui.");
    }

    public function destroy(Pembangunan $pembangunan): RedirectResponse
    {
        $judul = $pembangunan->judul;
        $this->simpanAman(fn () => $this->service->hapus($pembangunan), 'kegiatan pembangunan');

        return redirect()->route('pembangunan.index')->with('sukses', "Kegiatan \"{$judul}\" berhasil dihapus.");
    }

    public function simpanDokumentasi(PembangunanDokumentasiRequest $request, Pembangunan $pembangunan): RedirectResponse
    {
        $d = $request->validated();
        $this->simpanAman(fn () => $this->service->tambahDokumentasi(
            $pembangunan,
            ['tanggal' => $d['tanggal'], 'persentase' => (int) $d['persentase'], 'keterangan' => ($d['keterangan'] ?? null) ?: null],
            $request->file('foto'), $request->integer('foto_media') ?: null, $request->user()?->id,
        ), 'dokumentasi progres');

        return redirect()->route('pembangunan.show', $pembangunan)
            ->with('sukses', "Dokumentasi progres {$d['persentase']}% berhasil dicatat.");
    }

    public function hapusDokumentasi(Pembangunan $pembangunan, PembangunanDokumentasi $dokumentasi): RedirectResponse
    {
        abort_unless($dokumentasi->pembangunan_id === $pembangunan->id, 404);
        $this->simpanAman(fn () => $this->service->hapusDokumentasi($pembangunan, $dokumentasi), 'dokumentasi progres');

        return redirect()->route('pembangunan.show', $pembangunan)->with('sukses', 'Dokumentasi progres berhasil dihapus.');
    }

    /** @return Collection<int, Wilayah> dusun di dalam desa */
    private function dusun(): Collection
    {
        return Wilayah::where('level', 'dusun')->where('locked', false)->orderBy('urutan')->orderBy('id')->get(['id', 'nama']);
    }

    /** Titik awal peta pemilih lokasi: koordinat kantor desa (Identitas Desa). */
    private function tengahPeta(): array
    {
        $desa = IdentitasDesa::ambil();

        return $desa->latitude && $desa->longitude
            ? ['lat' => (float) $desa->latitude, 'lng' => (float) $desa->longitude, 'ada' => true]
            : ['lat' => -6.9175, 'lng' => 107.6191, 'ada' => false];
    }
}

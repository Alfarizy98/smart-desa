<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Http\Requests\BantuanPenerimaRequest;
use App\Http\Requests\BantuanProgramRequest;
use App\Models\BantuanPenerima;
use App\Models\BantuanProgram;
use App\Support\BantuanSosial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Program Bantuan Sosial + penerimanya, dengan pemeriksaan tumpang tindih & data tidak valid. */
class BantuanController extends Controller
{
    private const PER_PAGE = [25, 50, 100];

    /** @var array<int, Collection> penerima terperiksa per program (sekali per request) */
    private array $terperiksa = [];

    public function index(Request $request): View
    {
        $program = BantuanProgram::withCount('penerima')->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate(in_array((int) $request->query('per_page'), [15, 25, 50], true) ? (int) $request->query('per_page') : 15)
            ->withQueryString();

        return view('bantuan.index', [
            'program' => $program,
            'stats' => ['aktif' => BantuanProgram::aktif()->count()] + BantuanSosial::ringkasan(),
            'activeKey' => 'bantuan-sosial',
        ]);
    }

    public function create(): View
    {
        return view('bantuan.form', [
            'program' => new BantuanProgram(['sasaran' => 'Keluarga', 'asal_dana' => 'Pemerintah Pusat', 'bentuk' => 'Uang Tunai', 'status' => 'Aktif', 'tanggal_mulai' => now()->startOfYear()]),
            'activeKey' => 'bantuan-sosial',
        ]);
    }

    public function store(BantuanProgramRequest $request): RedirectResponse
    {
        $p = $this->simpanAman(fn () => BantuanProgram::create($this->dataProgram($request)), 'program bantuan');

        return redirect()->route('bantuan.show', $p)->with('sukses', "Program \"{$p->nama}\" berhasil dibuat. Tambahkan penerimanya.");
    }

    public function show(Request $request, BantuanProgram $program): View
    {
        $semua = $this->penerimaTerperiksa($program, $request);
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;
        $hal = max(1, (int) $request->query('page', 1));

        return view('bantuan.show', [
            'program' => $program,
            'penerima' => new LengthAwarePaginator($semua->forPage($hal, $perPage)->values(), $semua->count(), $perPage, $hal,
                ['path' => $request->url(), 'query' => $request->query()]),
            'stats' => [
                'penerima' => $program->penerima()->count(),
                'lain' => $this->penerimaTerperiksa($program)->filter(fn ($p) => $p->catatan['program_lain'])->count(),
                'masalah' => $this->penerimaTerperiksa($program)->filter(fn ($p) => $p->catatan['masalah'])->count(),
            ],
            'activeKey' => 'bantuan-sosial',
        ]);
    }

    public function edit(BantuanProgram $program): View
    {
        return view('bantuan.form', ['program' => $program, 'activeKey' => 'bantuan-sosial']);
    }

    public function update(BantuanProgramRequest $request, BantuanProgram $program): RedirectResponse
    {
        $this->simpanAman(fn () => $program->update($this->dataProgram($request)), 'program bantuan');

        return redirect()->route('bantuan.show', $program)->with('sukses', "Program \"{$program->nama}\" berhasil diperbarui.");
    }

    public function destroy(BantuanProgram $program): RedirectResponse
    {
        $nama = $program->nama;
        $this->simpanAman(fn () => $program->delete(), 'program bantuan');

        return redirect()->route('bantuan.index')->with('sukses', "Program \"{$nama}\" beserta daftar penerimanya berhasil dihapus.");
    }

    public function ekspor(BantuanProgram $program): BinaryFileResponse
    {
        $baris = $this->penerimaTerperiksa($program)->values()->map(fn (BantuanPenerima $b, int $i) => [
            $i + 1,
            $b->penduduk?->nama ?? '-',
            $b->penduduk?->nik ?? '-',
            ($b->keluarga ?? $b->penduduk?->keluarga)?->no_kk ?? '-',
            $b->penduduk ? trim(($b->penduduk->dusun ?: '').' RT '.($b->penduduk->rt ?: '-').'/RW '.($b->penduduk->rw ?: '-')) : '-',
            $b->nomor_kartu ?: '-',
            $b->tanggal_terdaftar?->format('d-m-Y') ?? '-',
            implode('; ', $b->catatan['program_lain']) ?: '-',
            implode('; ', $b->catatan['masalah']) ?: '-',
        ])->all();

        return Excel::download(
            new LaporanExport(['No', 'Nama', 'NIK', 'No. KK', 'Alamat', 'No. Kartu Peserta', 'Tgl Terdaftar', 'Juga Menerima', 'Catatan Data'], $baris),
            'penerima-'.str($program->nama)->slug().'.xlsx',
        );
    }

    /* ---------------------------------------------------------------- penerima */

    public function simpanPenerima(BantuanPenerimaRequest $request, BantuanProgram $program): RedirectResponse
    {
        $b = $this->simpanAman(fn () => $program->penerima()->create($request->dataPenerima($program) + ['user_id' => $request->user()?->id]), 'penerima bantuan');

        return redirect()->route('bantuan.show', $program)->with('sukses', ($b->penduduk?->nama ?? 'Penerima').' berhasil ditambahkan sebagai penerima.');
    }

    public function ubahPenerima(BantuanPenerimaRequest $request, BantuanProgram $program, BantuanPenerima $penerima): RedirectResponse
    {
        abort_unless($penerima->program_id === $program->id, 404);
        $this->simpanAman(fn () => $penerima->update($request->dataPenerima($program)), 'penerima bantuan');

        return back()->with('sukses', 'Data penerima '.($penerima->penduduk?->nama ?? '').' berhasil diperbarui.');
    }

    public function hapusPenerima(BantuanProgram $program, BantuanPenerima $penerima): RedirectResponse
    {
        abort_unless($penerima->program_id === $program->id, 404);
        $nama = $penerima->penduduk?->nama ?? 'Penerima';
        $this->simpanAman(fn () => $penerima->delete(), 'penerima bantuan');

        return back()->with('sukses', "{$nama} dikeluarkan dari daftar penerima.");
    }

    /** Penerima program + hasil pemeriksaan, disaring (opsional) dan diurutkan nama. */
    private function penerimaTerperiksa(BantuanProgram $program, ?Request $request = null): Collection
    {
        $semua = $this->terperiksa[$program->id] ??= BantuanSosial::periksa(
            $program->penerima()->with(['penduduk.wilayahRt.parent.parent', 'penduduk.keluarga:id,no_kk', 'keluarga:id,no_kk,status'])->get()
        )->sortBy(fn ($b) => mb_strtolower($b->penduduk?->nama ?? ''))->values();

        if (! $request) {
            return $semua;
        }
        $q = mb_strtolower(trim((string) $request->query('q')));
        $tanda = $request->query('tanda');

        return $semua
            ->when($q !== '', fn ($c) => $c->filter(fn ($b) => str_contains(mb_strtolower($b->penduduk?->nama ?? ''), $q)
                || str_contains((string) $b->penduduk?->nik, $q) || str_contains(mb_strtolower((string) $b->nomor_kartu), $q)))
            ->when($tanda === 'lain', fn ($c) => $c->filter(fn ($b) => $b->catatan['program_lain']))
            ->when($tanda === 'masalah', fn ($c) => $c->filter(fn ($b) => $b->catatan['masalah']))
            ->values();
    }

    private function dataProgram(BantuanProgramRequest $request): array
    {
        $d = $request->validated();

        return [
            'nama' => $d['nama'],
            'sasaran' => $d['sasaran'],
            'asal_dana' => $d['asal_dana'],
            'bentuk' => $d['bentuk'],
            'nilai' => isset($d['nilai']) ? (int) $d['nilai'] : null,
            'tanggal_mulai' => $d['tanggal_mulai'],
            'tanggal_selesai' => ($d['tanggal_selesai'] ?? null) ?: null,
            'status' => $d['status'],
            'deskripsi' => ($d['deskripsi'] ?? null) ?: null,
        ];
    }
}

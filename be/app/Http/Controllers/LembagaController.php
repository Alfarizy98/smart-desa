<?php

namespace App\Http\Controllers;

use App\Http\Requests\LembagaAnggotaRequest;
use App\Http\Requests\LembagaRequest;
use App\Models\Lembaga;
use App\Models\LembagaAnggota;
use App\Models\Media;
use App\Models\Sotk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Info Desa → Lembaga: lembaga kemasyarakatan desa + anggotanya (pola OpenSID). */
class LembagaController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;

        $lembaga = Lembaga::withCount('anggota')
            ->with('ketua.penduduk:id,nama,nik')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('lembaga.index', [
            'lembaga' => $lembaga,
            'stats' => [
                'total' => Lembaga::count(),
                'aktif' => Lembaga::where('status', 'Aktif')->count(),
                'anggota' => LembagaAnggota::count(),
                'warga' => LembagaAnggota::distinct('penduduk_id')->count('penduduk_id'),
            ],
            'activeKey' => 'lembaga',
        ]);
    }

    public function create(): View
    {
        return view('lembaga.form', [
            'lembaga' => new Lembaga(['kode' => Lembaga::kodeBerikutnya(), 'status' => 'Aktif']),
            'activeKey' => 'lembaga',
        ]);
    }

    public function store(LembagaRequest $request): RedirectResponse
    {
        $l = $this->simpanAman(fn () => DB::transaction(fn () => Lembaga::create($request->dataLembaga() + [
            'logo' => $this->logo(null, $request),
        ])), 'lembaga');

        return redirect()->route('lembaga.show', $l)
            ->with('sukses', "Lembaga \"{$l->nama}\" berhasil ditambahkan. Tambahkan anggotanya di bawah.");
    }

    public function show(Lembaga $lembaga): View
    {
        $lembaga->load(['anggota.penduduk:id,nik,nama,jenis_kelamin,tanggal_lahir,status_dasar,status_warga']);

        return view('lembaga.show', [
            'lembaga' => $lembaga,
            'activeKey' => 'lembaga',
        ]);
    }

    /** Bagan struktur organisasi (gaya SOTK). */
    public function struktur(Lembaga $lembaga): View
    {
        $lembaga->load(['anggota.penduduk:id,nama']);

        return view('lembaga.struktur', [
            'lembaga' => $lembaga,
            'susunan' => $lembaga->susunanBagan(),
            'kades' => $lembaga->isBpd() ? Sotk::semua()['kades'] : null,
            'activeKey' => 'lembaga',
        ]);
    }

    public function edit(Lembaga $lembaga): View
    {
        return view('lembaga.form', ['lembaga' => $lembaga, 'activeKey' => 'lembaga']);
    }

    public function update(LembagaRequest $request, Lembaga $lembaga): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(fn () => $lembaga->update($request->dataLembaga() + [
            'logo' => $this->logo($lembaga->logo, $request),
        ])), 'lembaga');

        return redirect()->route('lembaga.show', $lembaga)->with('sukses', "Lembaga \"{$lembaga->nama}\" berhasil diperbarui.");
    }

    public function destroy(Lembaga $lembaga): RedirectResponse
    {
        $nama = $lembaga->nama;
        $logo = $lembaga->logo;
        $this->simpanAman(fn () => $lembaga->delete(), 'lembaga');
        if ($logo && ! Media::milikPustaka($logo)) {
            Storage::disk('public')->delete($logo);
        }

        return redirect()->route('lembaga.index')->with('sukses', "Lembaga \"{$nama}\" beserta data anggotanya berhasil dihapus.");
    }

    public function simpanAnggota(LembagaAnggotaRequest $request, Lembaga $lembaga): RedirectResponse
    {
        $a = $this->simpanAman(fn () => $lembaga->anggota()->create($request->dataAnggota()), 'anggota lembaga');

        return redirect()->route('lembaga.show', $lembaga)
            ->with('sukses', ($a->penduduk?->nama ?? 'Penduduk')." ditambahkan sebagai {$a->jabatan}.");
    }

    public function ubahAnggota(LembagaAnggotaRequest $request, Lembaga $lembaga, LembagaAnggota $anggota): RedirectResponse
    {
        abort_unless($anggota->lembaga_id === $lembaga->id, 404);
        $this->simpanAman(fn () => $anggota->update($request->dataAnggota()), 'anggota lembaga');

        return redirect()->route('lembaga.show', $lembaga)->with('sukses', "Data anggota {$anggota->penduduk?->nama} berhasil diperbarui.");
    }

    public function hapusAnggota(Lembaga $lembaga, LembagaAnggota $anggota): RedirectResponse
    {
        abort_unless($anggota->lembaga_id === $lembaga->id, 404);
        $nama = $anggota->penduduk?->nama ?? 'Anggota';
        $anggota->delete();

        return redirect()->route('lembaga.show', $lembaga)->with('sukses', "{$nama} dikeluarkan dari {$lembaga->nama}.");
    }

    /** Unggah baru → Media Library · pilih dari Media Library · hapus · atau tetap. */
    private function logo(?string $lama, LembagaRequest $request): ?string
    {
        $baru = match (true) {
            $request->hasFile('logo') => Media::simpanUnggahan($request->file('logo'), 'Gambar', $request->user()?->id, 'Logo '.$request->input('nama'))->path,
            $request->filled('logo_media') => Media::findOrFail($request->integer('logo_media'))->path,
            $request->boolean('hapus_logo') => null,
            default => $lama,
        };
        if ($lama && $lama !== $baru && ! Media::milikPustaka($lama)) {
            Storage::disk('public')->delete($lama);
        }

        return $baru;
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\PendudukRequest;
use App\Models\Penduduk;
use App\Models\Referensi;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendudukController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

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
        $this->simpan($penduduk, $request);

        return redirect()->route('penduduk.index')
            ->with('sukses', "Data penduduk {$penduduk->nama} berhasil ditambahkan.");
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

    /* ------------------------------------------------------------- privat */

    private function formView(Penduduk $penduduk): View
    {
        return view('penduduk.form', [
            'penduduk' => $penduduk,
            'referensi' => Referensi::opsi(),
            'dusunList' => Wilayah::daftarDusun(tanpaLuarDesa: true),
            'warga' => Penduduk::whereNotNull('nik')->orderBy('nama')->get(['nik', 'nama']),
            'activeKey' => 'penduduk',
        ]);
    }

    private function simpan(Penduduk $penduduk, PendudukRequest $request): void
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

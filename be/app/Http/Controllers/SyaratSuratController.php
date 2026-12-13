<?php

namespace App\Http\Controllers;

use App\Http\Requests\SyaratSuratRequest;
use App\Models\JenisSurat;
use App\Models\SyaratSurat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Daftar Persyaratan surat: list + tambah/ubah/hapus lewat modal. */
class SyaratSuratController extends Controller
{
    public function index(): View
    {
        $syarat = SyaratSurat::with('jenisSurat:id,nama')->orderBy('kode')->get();

        return view('persyaratan-surat.index', [
            'syarat' => $syarat,
            'stats' => SyaratSurat::stats(),
            'jumlahJenisDipakai' => DB::table('jenis_surat_syarat')->distinct()->count('jenis_surat_id'),
            'jenisList' => JenisSurat::orderBy('nama')->get(['id', 'nama', 'aktif']),
            'kodeBerikutnya' => SyaratSurat::kodeBerikutnya(),
            'activeKey' => 'persyaratan-surat',
        ]);
    }

    public function store(SyaratSuratRequest $request): RedirectResponse
    {
        [$data, $jenis] = $request->dataSyarat();
        $s = $this->simpanAman(fn () => DB::transaction(function () use ($data, $jenis) {
            $s = SyaratSurat::create($data);
            $s->jenisSurat()->sync($jenis);

            return $s;
        }), 'persyaratan');

        return redirect()->route('persyaratan-surat.index')->with('sukses', "Persyaratan {$s->nama} ditambahkan.");
    }

    public function update(SyaratSuratRequest $request, SyaratSurat $syaratSurat): RedirectResponse
    {
        [$data, $jenis] = $request->dataSyarat();
        $this->simpanAman(fn () => DB::transaction(function () use ($syaratSurat, $data, $jenis) {
            $syaratSurat->update($data);
            $syaratSurat->jenisSurat()->sync($jenis);
        }), 'persyaratan');

        return redirect()->route('persyaratan-surat.index')->with('sukses', "Persyaratan {$syaratSurat->nama} diperbarui.");
    }

    public function destroy(SyaratSurat $syaratSurat): RedirectResponse
    {
        $nama = $syaratSurat->nama;
        $this->simpanAman(fn () => $syaratSurat->delete(), 'persyaratan');   // pivot ikut terhapus (cascade)

        return redirect()->route('persyaratan-surat.index')->with('sukses', "Persyaratan {$nama} dihapus.");
    }
}

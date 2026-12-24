<?php

namespace App\Http\Controllers;

use App\Http\Requests\HakAksesRequest;
use App\Models\HakAkses;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Peran + matriks izin per modul (tambah/ubah lewat modal). */
class HakAksesController extends Controller
{
    public function index(): View
    {
        $hakAkses = HakAkses::with('jabatan:id,nama,kode,status')
            ->withCount('pengguna')
            ->orderBy('id')
            ->get();

        return view('hak-akses.index', [
            'hakAkses' => $hakAkses,
            'jabatanList' => Jabatan::where('status', 'Aktif')->urut(null, null)->get(['id', 'nama', 'kode', 'tupoksi']),
            'stats' => [
                'total' => $hakAkses->count(),
                'aktif' => $hakAkses->where('status', 'Aktif')->count(),
                'nonaktif' => $hakAkses->where('status', 'Nonaktif')->count(),
                'pengguna' => User::whereNotNull('hak_akses_id')->count(),
            ],
            'activeKey' => 'hak-akses',
        ]);
    }

    public function store(HakAksesRequest $request): RedirectResponse
    {
        $d = $request->validated();
        $hak = $this->simpanAman(fn () => HakAkses::create([
            'nama' => $d['nama'],
            'jabatan_id' => $d['jabatan_id'] ?? null,
            'deskripsi' => $d['deskripsi'] ?? null,
            'status' => $d['status'],
            'inti' => false,
            'izin' => HakAkses::normalisasiIzin($d['perm'] ?? []),
        ]), 'hak akses');

        return redirect()->route('hak-akses.index')->with('sukses', "Hak akses {$hak->nama} berhasil ditambahkan.");
    }

    public function update(HakAksesRequest $request, HakAkses $hakAkses): RedirectResponse
    {
        $d = $request->validated();
        $this->simpanAman(fn () => $hakAkses->update([
            'nama' => $d['nama'],
            'jabatan_id' => $hakAkses->inti ? null : ($d['jabatan_id'] ?? null),
            'deskripsi' => $d['deskripsi'] ?? null,
            'status' => $hakAkses->inti ? 'Aktif' : $d['status'],
            'izin' => $hakAkses->inti ? HakAkses::izinPenuh() : HakAkses::normalisasiIzin($d['perm'] ?? []),
        ]), 'hak akses');

        return redirect()->route('hak-akses.index')->with('sukses', "Hak akses {$hakAkses->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, HakAkses $hakAkses): RedirectResponse
    {
        abort_unless($request->user()->bolehBerikan($hakAkses), 403,
            'Hak akses ini memiliki izin yang melebihi izin Anda. Hanya Super Admin yang dapat menghapusnya.');
        if ($hakAkses->inti) {
            throw ValidationException::withMessages(['hak_akses' => 'Hak akses inti (Super Admin) tidak dapat dihapus.']);
        }
        if ($n = $hakAkses->pengguna()->count()) {
            throw ValidationException::withMessages([
                'hak_akses' => "Hak akses {$hakAkses->nama} masih dipakai {$n} pengguna. Pindahkan penggunanya ke hak akses lain terlebih dahulu.",
            ]);
        }

        $hakAkses->delete();

        return redirect()->route('hak-akses.index')->with('sukses', "Hak akses {$hakAkses->nama} berhasil dihapus.");
    }
}

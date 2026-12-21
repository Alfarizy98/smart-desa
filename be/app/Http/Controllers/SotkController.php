<?php

namespace App\Http\Controllers;

use App\Http\Requests\SotkRequest;
use App\Models\PemerintahDesa;
use App\Models\Sotk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Info Desa → SOTK: satu halaman form berisi seluruh slot bagan + pratinjau bagan.
 * Bagan publik dirender WebController::sotk dengan partial yang sama.
 */
class SotkController extends Controller
{
    public function edit(): View
    {
        return view('sotk.edit', [
            'slot' => Sotk::semua(),
            'perangkat' => PemerintahDesa::aktif()->with('jabatan')->urut(null, null)->get(),
            'activeKey' => 'sotk',
        ]);
    }

    public function update(SotkRequest $request): RedirectResponse
    {
        $hapusNanti = [];

        // Closure biasa (bukan fn: arrow function menyalin variabel) agar $hapusNanti terisi by-reference
        $this->simpanAman(function () use ($request, &$hapusNanti) {
            DB::transaction(function () use ($request, &$hapusNanti) {
            $semua = Sotk::semua();
            $isi = fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;

            foreach (array_keys(Sotk::SLOT) as $s) {
                $in = $request->input("slot.$s", []);
                $row = $semua[$s];
                $row->fill([
                    'jabatan' => trim($in['jabatan']),
                    'nama' => $isi($in['nama'] ?? null),
                    'nipd' => $isi($in['nipd'] ?? null),
                    'hp' => $isi($in['hp'] ?? null),
                    'kosong' => ! empty($in['kosong']),
                    'pemerintah_desa_id' => $isi($in['pemerintah_desa_id'] ?? null),
                    'kategori' => Sotk::KATEGORI[Sotk::SLOT[$s][1]],
                ]);

                if ($request->hasFile("foto.$s")) {
                    if ($row->foto) {
                        $hapusNanti[] = $row->foto;
                    }
                    $row->foto = $request->file("foto.$s")->store('sotk', 'public');
                } elseif (! empty($in['hapus_foto']) && $row->foto) {
                    $hapusNanti[] = $row->foto;
                    $row->foto = null;
                }

                $row->save();
            }
            });
        }, 'SOTK');

        // File lama dihapus setelah transaksi sukses (gagal → file lama tetap utuh)
        Storage::disk('public')->delete($hapusNanti);

        return redirect()->route('sotk.edit')->with('sukses', 'Struktur organisasi (SOTK) berhasil diperbarui.');
    }
}

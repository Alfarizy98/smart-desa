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
 * Kotak otomatis (lihat Sotk) hanya bisa ditambahi No. HP & foto khusus bagan.
 * Bagan publik dirender WebController::sotk dengan partial yang sama.
 */
class SotkController extends Controller
{
    public function edit(): View
    {
        $slot = Sotk::semua();
        $kelompok = Sotk::KELOMPOK;
        // Staf tambahan (lebih dari satu per Kasi) tampil tepat di bawah staf pertamanya
        foreach (['teknis', 'sekretariat'] as $g) {
            $kelompok[$g][2] = collect($kelompok[$g][2])
                ->flatMap(fn (string $k) => $slot->keys()->filter(fn (string $s) => $s === $k || str_starts_with($s, $k.'_p')))->all();
        }
        $kelompok['kewilayahan'][2] = $slot->filter->isKadus()->keys()->all();

        return view('sotk.edit', [
            'slot' => $slot,
            'kelompokSotk' => $kelompok,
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
            $isi = fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;

            foreach (Sotk::semua() as $s => $row) {
                $in = $request->input("slot.$s", []);
                if ($row->isOtomatis()) {
                    // Lowong, atau pemegang jabatan berganti sejak form dibuka → jangan simpan tambahannya
                    if (! $row->pemerintah_desa_id || (int) ($in['pemerintah_desa_id'] ?? 0) !== $row->pemerintah_desa_id) {
                        continue;
                    }
                    $row->hp = $isi($in['hp'] ?? null);
                    if ($row->exists && $row->getOriginal('foto') && ! $row->foto) {
                        $hapusNanti[] = $row->getOriginal('foto'); // foto pemegang lama
                    }
                } else {
                    $row->fill([
                        'jabatan' => trim($in['jabatan']),
                        'nama' => $isi($in['nama'] ?? null),
                        'nipd' => $isi($in['nipd'] ?? null),
                        'hp' => $isi($in['hp'] ?? null),
                        'kosong' => ! empty($in['kosong']),
                        'pemerintah_desa_id' => $isi($in['pemerintah_desa_id'] ?? null),
                        'kategori' => Sotk::KATEGORI[Sotk::SLOT[$s][1]],
                    ]);
                }

                if ($request->hasFile("foto.$s")) {
                    if ($row->foto) {
                        $hapusNanti[] = $row->foto;
                    }
                    $row->foto = $request->file("foto.$s")->store('sotk', 'public');
                } elseif (! empty($in['hapus_foto']) && $row->foto) {
                    $hapusNanti[] = $row->foto;
                    $row->foto = null;
                }

                // Bila pemegang jabatan staf kelak tidak ada, kotaknya lowong (bukan memakai nama tersimpan ini)
                if ($row->dariJabatan) { $row->kosong = true; }

                $row->save();
            }
            });
        }, 'SOTK');

        // File lama dihapus setelah transaksi sukses (gagal → file lama tetap utuh)
        Storage::disk('public')->delete($hapusNanti);

        return redirect()->route('sotk.edit')->with('sukses', 'Struktur organisasi (SOTK) berhasil diperbarui.');
    }
}

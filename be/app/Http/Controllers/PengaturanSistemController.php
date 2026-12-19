<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanSistemRequest;
use App\Models\PengaturanSistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Pengaturan sistem satu baris: edit + update (brand, regional, keamanan, bantuan). */
class PengaturanSistemController extends Controller
{
    public function edit(): View
    {
        return view('pengaturan.edit', [
            'pengaturan' => PengaturanSistem::ambil(),
            'activeKey' => 'pengaturan',
        ]);
    }

    public function update(PengaturanSistemRequest $request): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request) {
            $pengaturan = PengaturanSistem::query()->first() ?? new PengaturanSistem;

            $data = collect($request->validated())
                ->except(['logo', 'favicon', 'hapus_logo', 'hapus_favicon'])
                ->map(fn ($v) => $v === '' ? null : $v)
                ->all();

            $data['mode_pemeliharaan'] = $request->boolean('mode_pemeliharaan');

            if ($request->boolean('hapus_logo') && ! $request->hasFile('logo')) {
                if ($pengaturan->logo) {
                    Storage::disk('public')->delete($pengaturan->logo);
                }
                $data['logo'] = null;
            } elseif ($request->hasFile('logo')) {
                $lama = $pengaturan->logo;
                $data['logo'] = $request->file('logo')->store('sistem', 'public');
                if ($lama) {
                    Storage::disk('public')->delete($lama);
                }
            }

            if ($request->boolean('hapus_favicon') && ! $request->hasFile('favicon')) {
                if ($pengaturan->favicon) {
                    Storage::disk('public')->delete($pengaturan->favicon);
                }
                $data['favicon'] = null;
            } elseif ($request->hasFile('favicon')) {
                $lama = $pengaturan->favicon;
                $data['favicon'] = $request->file('favicon')->store('sistem', 'public');
                if ($lama) {
                    Storage::disk('public')->delete($lama);
                }
            }

            $pengaturan->fill($data)->save();
        }), 'pengaturan sistem');

        return redirect()->route('pengaturan.edit')
            ->with('sukses', 'Pengaturan sistem berhasil diperbarui.');
    }
}

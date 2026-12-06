<?php

namespace App\Http\Controllers;

use App\Http\Requests\IdentitasDesaRequest;
use App\Models\IdentitasDesa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Pengaturan satu baris: hanya edit + update (tanpa index/create/destroy). */
class IdentitasDesaController extends Controller
{
    public function edit(): View
    {
        return view('identitas-desa.edit', [
            'identitas' => IdentitasDesa::ambil(),
            'activeKey' => 'identitas-desa',
        ]);
    }

    public function update(IdentitasDesaRequest $request): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request) {
            $identitas = IdentitasDesa::query()->first() ?? new IdentitasDesa;

            $data = collect($request->validated())
                ->except('logo')
                ->map(fn ($v) => $v === '' ? null : $v)
                ->all();

            if ($request->hasFile('logo')) {
                $lama = $identitas->logo;
                $data['logo'] = $request->file('logo')->store('logo-desa', 'public');
                if ($lama) {
                    Storage::disk('public')->delete($lama);
                }
            }

            $identitas->fill($data)->save();
        }), 'identitas desa');

        return redirect()->route('identitas-desa.edit')
            ->with('sukses', 'Identitas desa berhasil diperbarui.');
    }
}

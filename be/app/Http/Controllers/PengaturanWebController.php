<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanWebRequest;
use App\Models\PengaturanWeb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Aplikasi Web → Pengaturan Web (satu baris: hero, sekilas info, sambutan, bagian beranda, media sosial). */
class PengaturanWebController extends Controller
{
    public function edit(): View
    {
        return view('pengaturan-web.edit', ['web' => PengaturanWeb::ambil(), 'activeKey' => 'pengaturan-web']);
    }

    public function update(PengaturanWebRequest $request): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request) {
            $web = PengaturanWeb::query()->first() ?? new PengaturanWeb;
            $data = collect($request->validated())->except(['gambar_hero', 'hapus_gambar_hero'])
                ->map(fn ($v) => $v === '' ? null : $v)->all();

            if ($request->hasFile('gambar_hero')) {
                $lama = $web->gambar_hero;
                $data['gambar_hero'] = $request->file('gambar_hero')->store('web', 'public');
                if ($lama) {
                    Storage::disk('public')->delete($lama);
                }
            } elseif ($request->boolean('hapus_gambar_hero') && $web->gambar_hero) {
                Storage::disk('public')->delete($web->gambar_hero);
                $data['gambar_hero'] = null;
            }

            $web->fill($data)->save();
        }), 'pengaturan web');

        return redirect()->route('pengaturan-web.edit')->with('sukses', 'Pengaturan web berhasil diperbarui.');
    }
}

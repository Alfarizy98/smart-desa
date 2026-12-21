<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanWebRequest;
use App\Models\Media;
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
            $data = collect($request->validated())->except(['gambar_hero', 'hapus_gambar_hero', 'gambar_hero_media'])
                ->map(fn ($v) => $v === '' ? null : $v)->all();

            // Unggahan baru masuk Media Library (folder Umum) · atau pilih dari Media Library · atau hapus
            $lama = $web->gambar_hero;
            if ($request->hasFile('gambar_hero')) {
                $data['gambar_hero'] = Media::simpanUnggahan($request->file('gambar_hero'), 'Gambar', $request->user()?->id, 'Gambar hero beranda')->path;
            } elseif ($request->filled('gambar_hero_media')) {
                $data['gambar_hero'] = Media::findOrFail($request->integer('gambar_hero_media'))->path;
            } elseif ($request->boolean('hapus_gambar_hero')) {
                $data['gambar_hero'] = null;
            }
            if ($lama && array_key_exists('gambar_hero', $data) && $lama !== $data['gambar_hero'] && ! Media::milikPustaka($lama)) {
                Storage::disk('public')->delete($lama);
            }

            $web->fill($data)->save();
        }), 'pengaturan web');

        return redirect()->route('pengaturan-web.edit')->with('sukses', 'Pengaturan web berhasil diperbarui.');
    }
}

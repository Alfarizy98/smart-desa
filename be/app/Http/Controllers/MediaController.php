<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Aplikasi Web → Media Library: unggah banyak gambar sekaligus, kelompokkan per folder,
 * ubah judul/teks alternatif, hapus (ditolak bila masih dipakai). Endpoint `pilih` (JSON)
 * dipakai modal pemilih di form artikel, halaman statis, dan pengaturan web.
 */
class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $media = Media::with('user:id,name')->filter($request->only(['q', 'folder']))
            ->latest('id')->paginate(24)->withQueryString();

        return view('media.index', [
            'media' => $media,
            'stats' => Media::stats(),
            'activeKey' => 'media',
        ]);
    }

    /** Daftar JSON untuk modal pemilih media. */
    public function pilih(Request $request): JsonResponse
    {
        $hal = Media::filter($request->only(['q', 'folder']))->latest('id')->paginate(18);

        return response()->json([
            'data' => $hal->getCollection()->map->untukPemilih()->values(),
            'halaman' => $hal->currentPage(),
            'berikutnya' => $hal->hasMorePages(),
            'total' => $hal->total(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'berkas' => ['required', 'array', 'max:20'],
            'berkas.*' => ['image', 'mimes:'.implode(',', Media::MIME), 'max:'.Media::MAKS_KB],
            'folder' => ['required', Rule::in(Media::FOLDER)],
        ], [
            'berkas.required' => 'Pilih minimal satu gambar.',
            'berkas.max' => 'Maksimal 20 gambar sekali unggah.',
            'berkas.*.image' => 'Berkas :position bukan gambar.',
            'berkas.*.mimes' => 'Berkas :position harus JPG, PNG, WEBP, atau GIF.',
            'berkas.*.max' => 'Berkas :position melebihi 4 MB.',
        ], ['folder' => 'folder']);

        $baru = $this->simpanAman(fn () => DB::transaction(fn () => collect($request->file('berkas'))
            ->map(fn ($f) => Media::simpanUnggahan($f, $request->input('folder'), $request->user()?->id))), 'media');

        if ($request->wantsJson()) {
            return response()->json(['data' => $baru->map->untukPemilih()->values()], 201);
        }

        return redirect()->route('media.index', ['folder' => $request->input('folder')])
            ->with('sukses', $baru->count().' gambar berhasil diunggah ke folder '.$request->input('folder').'.');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $d = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'alt' => ['nullable', 'string', 'max:200'],
            'folder' => ['required', Rule::in(Media::FOLDER)],
        ], [], ['judul' => 'judul', 'alt' => 'teks alternatif']);

        $this->simpanAman(fn () => $media->update($d), 'media');

        return redirect()->back(fallback: route('media.index'))->with('sukses', "Media \"{$media->judul}\" berhasil diperbarui.");
    }

    public function destroy(Media $media): RedirectResponse
    {
        if ($pakai = $media->pemakaian()) {
            return back()->with('gagal', "Media \"{$media->judul}\" tidak bisa dihapus karena masih dipakai: "
                .implode('; ', array_slice($pakai, 0, 3)).(count($pakai) > 3 ? ', dan '.(count($pakai) - 3).' lainnya' : '').'.');
        }

        DB::transaction(fn () => $media->delete());
        Storage::disk('public')->delete($media->path);

        return redirect()->back(fallback: route('media.index'))->with('sukses', "Media \"{$media->judul}\" berhasil dihapus.");
    }

    public function destroyTerpilih(Request $request): RedirectResponse
    {
        $ids = collect($request->input('pilih', []))->map(fn ($v) => (int) $v)->filter()->unique();
        $media = Media::whereIn('id', $ids)->get();
        [$dipakai, $bebas] = $media->partition(fn (Media $m) => $m->pemakaian() !== []);

        DB::transaction(fn () => Media::whereIn('id', $bebas->pluck('id'))->delete());
        Storage::disk('public')->delete($bebas->pluck('path')->all());

        $pesan = $bebas->count().' media dihapus.';
        if ($dipakai->isNotEmpty()) {
            return redirect()->back(fallback: route('media.index'))->with('sukses', $pesan)
                ->with('gagal', $dipakai->count().' media dilewati karena masih dipakai: '.$dipakai->pluck('judul')->join(', ').'.');
        }

        return redirect()->back(fallback: route('media.index'))->with('sukses', $pesan);
    }
}

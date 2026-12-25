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
        $media = Media::with('user:id,name')->filter($request->only(['q', 'folder', 'jenis']))
            ->latest('id')->paginate(24)->withQueryString();

        return view('media.index', [
            'media' => $media,
            'stats' => Media::stats(),
            'activeKey' => 'media',
        ]);
    }

    /** Daftar JSON untuk modal pemilih media (bisa saring ?jenis=gambar|pdf). */
    public function pilih(Request $request): JsonResponse
    {
        $hal = Media::filter($request->only(['q', 'folder', 'jenis']))->latest('id')->paginate(18);

        return response()->json([
            'data' => $hal->getCollection()->map->untukPemilih()->values(),
            'halaman' => $hal->currentPage(),
            'berikutnya' => $hal->hasMorePages(),
            'total' => $hal->total(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $jenisUnggah = $request->input('jenis_unggah'); // 'pdf' (form khusus PDF) atau null (gambar/campuran)
        $aturanBerkas = $jenisUnggah === 'pdf'
            ? ['file', 'mimes:pdf', 'max:'.Media::MAKS_PDF_KB]
            : ['file', 'mimes:'.implode(',', Media::MIME_SEMUA), function (string $attr, mixed $file, \Closure $fail) {
                if (! $file instanceof \Illuminate\Http\UploadedFile) {
                    return;
                }
                $isPdf = $file->getMimeType() === 'application/pdf' || strtolower($file->getClientOriginalExtension()) === 'pdf';
                $batasKb = $isPdf ? Media::MAKS_PDF_KB : Media::MAKS_KB;
                if (($file->getSize() / 1024) > $batasKb) {
                    $fail($isPdf ? 'Berkas PDF melebihi 2 MB.' : 'Gambar melebihi 4 MB.');
                }
            }];

        $request->validate([
            'berkas' => ['required', 'array', 'max:20'],
            'berkas.*' => $aturanBerkas,
            'folder' => ['required', Rule::in([...Media::FOLDER, Media::FOLDER_OTOMATIS])],
            'judul' => ['nullable', 'array'],
            'judul.*' => ['nullable', 'string', 'max:150'],
        ], [
            'berkas.required' => $jenisUnggah === 'pdf' ? 'Pilih minimal satu berkas PDF.' : 'Pilih minimal satu berkas.',
            'berkas.max' => 'Maksimal 20 berkas sekali unggah.',
            'berkas.*.mimes' => $jenisUnggah === 'pdf'
                ? 'Berkas :position harus berformat PDF.'
                : 'Berkas :position harus JPG, PNG, WEBP, GIF, atau PDF.',
            'berkas.*.max' => 'Berkas :position melebihi batas ukuran.',
        ], ['folder' => 'folder']);

        $judul = $request->input('judul', []);
        $baru = $this->simpanAman(fn () => DB::transaction(fn () => collect($request->file('berkas'))
            ->map(fn ($f, $i) => Media::simpanUnggahan($f, $request->input('folder'), $request->user()?->id, $judul[$i] ?? null))), 'media');

        if ($request->wantsJson()) {
            return response()->json(['data' => $baru->map->untukPemilih()->values()], 201);
        }

        $satuan = $jenisUnggah === 'pdf' ? 'berkas PDF' : 'berkas';

        $folder = $baru->pluck('folder')->unique();

        // Kiriman campuran (folder Otomatis) → tampilkan semua folder
        return redirect()->route('media.index', $folder->count() === 1 ? ['folder' => $folder->first()] : [])
            ->with('sukses', $baru->count()." {$satuan} berhasil diunggah ke folder ".$folder->join(', ', ' dan ').'.');
    }

    /**
     * Hasil editor gambar untuk media yang sudah ada:
     *   timpa → file diganti; tautan di sampul/isi artikel, halaman, hero ikut ke path baru.
     *   baru  → disimpan sebagai media baru (perlu izin tambah).
     */
    public function gantiGambar(Request $request, Media $media): JsonResponse
    {
        $d = $request->validate([
            'berkas' => ['required', 'image', 'mimes:'.implode(',', Media::MIME), 'max:'.Media::MAKS_KB],
            'judul' => ['required', 'string', 'max:150'],
            'mode' => ['required', Rule::in(['timpa', 'baru'])],
        ], ['berkas.max' => 'Hasil edit melebihi 4 MB. Kecilkan lebar maksimal atau kualitas.'], ['berkas' => 'gambar', 'judul' => 'nama media']);

        if ($d['mode'] === 'baru') {
            abort_unless($request->user()?->can('artikel.tambah'), 403);
            $baru = $this->simpanAman(fn () => tap(
                Media::simpanUnggahan($request->file('berkas'), $media->folder, $request->user()?->id, $d['judul']),
                fn (Media $m) => $m->update(['alt' => $media->alt])
            ), 'media');

            return response()->json(['pesan' => "Disimpan sebagai media baru \"{$baru->judul}\".", 'data' => $baru->untukPemilih()], 201);
        }

        $this->simpanAman(fn () => $media->timpaBerkas($request->file('berkas'), $d['judul']), 'media');

        return response()->json(['pesan' => "Gambar \"{$media->judul}\" berhasil diperbarui.", 'data' => $media->fresh()->untukPemilih()]);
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

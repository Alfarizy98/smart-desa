<?php

namespace App\Http\Controllers;

use App\Http\Requests\PerpustakaanRequest;
use App\Models\Media;
use App\Models\PerpustakaanBuku;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Aplikasi Web → Perpustakaan Digital: kelola koleksi buku PDF. */
class PerpustakaanController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 15;

        return view('perpustakaan.index', [
            'buku' => PerpustakaanBuku::filter($request->query())->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => [
                'total' => PerpustakaanBuku::count(),
                'terbit' => PerpustakaanBuku::terbit()->count(),
                'dibaca' => (int) PerpustakaanBuku::sum('dibaca'),
                'diunduh' => (int) PerpustakaanBuku::sum('diunduh'),
            ],
            'activeKey' => 'perpustakaan',
        ]);
    }

    public function create(): View
    {
        return view('perpustakaan.form', ['buku' => new PerpustakaanBuku(['status' => 'Terbit']), 'activeKey' => 'perpustakaan']);
    }

    public function store(PerpustakaanRequest $request): RedirectResponse
    {
        $buku = $this->simpanAman(fn () => DB::transaction(function () use ($request) {
            $data = $request->dataBuku();

            return PerpustakaanBuku::create($data + $this->berkas($request, null) + [
                'slug' => PerpustakaanBuku::buatSlugUnik($data['judul']),
                'user_id' => $request->user()?->id,
            ]);
        }), 'buku');

        return redirect()->route('perpustakaan.index')->with('sukses', "Buku \"{$buku->judul}\" berhasil ditambahkan.");
    }

    public function edit(PerpustakaanBuku $perpustakaan): View
    {
        return view('perpustakaan.form', ['buku' => $perpustakaan, 'activeKey' => 'perpustakaan']);
    }

    public function update(PerpustakaanRequest $request, PerpustakaanBuku $perpustakaan): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request, $perpustakaan) {
            $data = $request->dataBuku() + $this->berkas($request, $perpustakaan);
            if ($perpustakaan->judul !== $data['judul']) {
                $data['slug'] = PerpustakaanBuku::buatSlugUnik($data['judul'], $perpustakaan->id);
            }
            $perpustakaan->update($data);
        }), 'buku');

        return redirect()->route('perpustakaan.index')->with('sukses', "Buku \"{$perpustakaan->judul}\" berhasil diperbarui.");
    }

    /** Berkas tetap ada di Media & Library (mungkin dipakai tempat lain); hapus dari sana bila perlu. */
    public function destroy(PerpustakaanBuku $perpustakaan): RedirectResponse
    {
        $judul = $perpustakaan->judul;
        $this->simpanAman(fn () => $perpustakaan->delete(), 'buku');

        return redirect()->route('perpustakaan.index')->with('sukses', "Buku \"{$judul}\" dihapus. Berkasnya masih tersimpan di Media & Library.");
    }

    /** Pratinjau PDF untuk petugas, termasuk buku draf. */
    public function berkasPdf(PerpustakaanBuku $perpustakaan): Response
    {
        abort_unless(Storage::disk('public')->exists($perpustakaan->file_pdf), 404, 'Berkas PDF tidak ditemukan.');

        return response()->file(Storage::disk('public')->path($perpustakaan->file_pdf), ['Content-Type' => 'application/pdf']);
    }

    /** Unggah dari komputer lewat jendela pilihan: berkas masuk Media & Library, lalu dipilih di formulir. */
    public function unggahMedia(Request $request): JsonResponse
    {
        $request->validate([
            'berkas' => ['required', 'array', 'max:1'],
            'berkas.*' => ['file', 'mimes:'.implode(',', Media::MIME_SEMUA), function (string $a, mixed $file, \Closure $fail) {
                $maks = $file->getMimeType() === 'application/pdf' ? PerpustakaanBuku::maksUnggahKb() : Media::MAKS_KB;
                if ($file->getSize() / 1024 > $maks) {
                    $fail('Ukuran berkas melebihi '.(int) ($maks / 1024).' MB.');
                }
            }],
            'folder' => ['required', Rule::in(Media::FOLDER)],
        ], [
            'berkas.*.mimes' => 'Berkas harus PDF atau gambar (JPG, PNG, WEBP, GIF).',
            'berkas.*.uploaded' => 'Berkas gagal diunggah. Ukuran maksimal di server ini '.(int) (PerpustakaanBuku::maksUnggahKb() / 1024).' MB.',
        ]);

        $baru = $this->simpanAman(fn () => DB::transaction(fn () => collect($request->file('berkas'))
            ->map(fn ($f) => Media::simpanUnggahan($f, $request->input('folder'), $request->user()?->id))), 'media');

        return response()->json(['data' => $baru->map->untukPemilih()->values()], 201);
    }

    /** Kolom berkas diambil dari Media & Library; yang tidak dipilih ulang tetap. */
    private function berkas(PerpustakaanRequest $request, ?PerpustakaanBuku $lama): array
    {
        $data = [];
        if ($request->filled('file_media')) {
            $pdf = Media::findOrFail($request->integer('file_media'));
            $data = ['file_pdf' => $pdf->path, 'file_nama_asli' => $pdf->nama_file ?: "{$pdf->judul}.pdf", 'file_ukuran' => $pdf->ukuran];
        }
        $data['sampul'] = match (true) {
            $request->filled('sampul_media') => Media::findOrFail($request->integer('sampul_media'))->path,
            $request->boolean('hapus_sampul') => null,
            default => $lama?->sampul,
        };

        return $data;
    }
}

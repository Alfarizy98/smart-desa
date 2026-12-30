<?php

namespace App\Http\Controllers;

use App\Models\PerpustakaanBuku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Perpustakaan Digital di web publik: katalog, rincian, baca online, unduh. Hanya buku berstatus Terbit. */
class WebPerpustakaanController extends Controller
{
    public function index(Request $request): View
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $kategori = (string) $request->query('kategori', '');
        $kategori = in_array($kategori, PerpustakaanBuku::KATEGORI, true) ? $kategori : '';
        $urut = $request->query('urut') === 'populer' ? 'populer' : 'terbaru';

        return view('web.perpustakaan', [
            'buku' => PerpustakaanBuku::terbit()->filter(['q' => $q, 'kategori' => $kategori])
                ->when($urut === 'populer', fn ($x) => $x->orderByDesc('dibaca'))->orderByDesc('id')
                ->paginate(12)->withQueryString(),
            'jumlah' => PerpustakaanBuku::terbit()->selectRaw('kategori, count(*) as n')->groupBy('kategori')->pluck('n', 'kategori'),
            'q' => $q,
            'kategoriAktif' => $kategori,
            'urut' => $urut,
        ]);
    }

    public function show(string $slug): View
    {
        $buku = $this->cari($slug);

        return view('web.perpustakaan-detail', [
            'buku' => $buku,
            'terkait' => PerpustakaanBuku::terbit()->whereKeyNot($buku->id)->where('kategori', $buku->kategori)->latest('id')->limit(4)->get(),
        ]);
    }

    public function baca(string $slug): View
    {
        $buku = $this->cari($slug);
        $this->hitung($buku, 'dibaca');

        return view('web.perpustakaan-baca', ['buku' => $buku]);
    }

    /** PDF untuk pembaca (inline) atau unduhan (?unduh=1). */
    public function berkas(Request $request, string $slug): Response
    {
        $buku = $this->cari($slug);
        abort_unless(Storage::disk('public')->exists($buku->file_pdf), 404, 'Berkas PDF tidak ditemukan.');
        $nama = $buku->slug.'.pdf';

        if ($request->boolean('unduh')) {
            $this->hitung($buku, 'diunduh');

            return Storage::disk('public')->download($buku->file_pdf, $nama);
        }

        return response()->file(Storage::disk('public')->path($buku->file_pdf), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nama}\"",
        ]);
    }

    private function cari(string $slug): PerpustakaanBuku
    {
        return PerpustakaanBuku::terbit()->where('slug', $slug)->firstOrFail();
    }

    /** Tambah penghitung tanpa mengubah updated_at. */
    private function hitung(PerpustakaanBuku $buku, string $kolom): void
    {
        PerpustakaanBuku::whereKey($buku->id)->toBase()->increment($kolom);
    }
}

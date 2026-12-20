<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArtikelRequest;
use App\Models\Artikel;
use App\Models\Media;
use App\Models\ArtikelKategori;
use App\Support\HtmlBersih;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Aplikasi Web → Artikel (berita/pengumuman web publik). */
class ArtikelController extends Controller
{
    private const PER_PAGE = [10, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 10;

        $artikel = Artikel::with('kategori')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        return view('artikel.index', [
            'artikel' => $artikel,
            'stats' => Artikel::stats(),
            'kategori' => ArtikelKategori::orderBy('nama')->get(),
            'penulis' => Artikel::whereNotNull('penulis')->distinct()->orderBy('penulis')->pluck('penulis'),
            'activeKey' => 'artikel',
        ]);
    }

    public function create(Request $request): View
    {
        return $this->formView(new Artikel([
            'status' => 'Draf',
            'penulis' => $request->user()?->name,
            'kategori_id' => ArtikelKategori::orderBy('id')->value('id'),
        ]));
    }

    public function edit(Artikel $artikel): View
    {
        return $this->formView($artikel);
    }

    private function formView(Artikel $artikel): View
    {
        return view('artikel.form', [
            'artikel' => $artikel,
            'kategori' => ArtikelKategori::orderBy('nama')->get(),
            'activeKey' => 'artikel',
        ]);
    }

    public function store(ArtikelRequest $request): RedirectResponse
    {
        $a = $this->simpanAman(fn () => DB::transaction(function () use ($request) {
            $artikel = new Artikel(['user_id' => $request->user()?->id]);
            $this->isi($artikel, $request);
            $artikel->save();

            return $artikel;
        }), 'artikel');

        return redirect()->route('artikel.index')->with('sukses', "Artikel \"{$a->judul}\" berhasil disimpan.");
    }

    public function update(ArtikelRequest $request, Artikel $artikel): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request, $artikel) {
            $this->isi($artikel, $request);
            $artikel->save();
        }), 'artikel');

        return redirect()->route('artikel.index')->with('sukses', "Artikel \"{$artikel->judul}\" berhasil diperbarui.");
    }

    /** Isi atribut dari request: HTML dibersihkan, tanggal terbit otomatis, gambar sampul. */
    private function isi(Artikel $artikel, ArtikelRequest $request): void
    {
        $d = $request->validated();

        $artikel->fill([
            'judul' => $d['judul'],
            'slug' => $d['slug'],
            'kategori_id' => $d['kategori_id'],
            'penulis' => ($d['penulis'] ?? null) ?: $request->user()?->name,
            'status' => $d['status'],
            'utama' => $d['utama'],
            'ringkasan' => ($d['ringkasan'] ?? null) ?: null,
            'isi' => HtmlBersih::bersihkan($d['isi']),
            // Terbit tanpa tanggal → hari ini. Draf boleh menyimpan tanggal rencana terbit.
            'tanggal_terbit' => ($d['tanggal_terbit'] ?? null) ?: ($d['status'] === 'Terbit' ? today()->toDateString() : null),
        ]);

        // Sampul: unggahan baru masuk Media Library (folder Artikel) · atau pilih dari Media Library · atau hapus.
        // File milik Media Library tidak pernah dihapus dari sini (bisa dipakai tempat lain).
        $lama = $artikel->gambar;
        if ($request->hasFile('gambar')) {
            $artikel->gambar = Media::simpanUnggahan($request->file('gambar'), 'Artikel', $request->user()?->id, $d['judul'])->path;
        } elseif (! empty($d['gambar_media'])) {
            $artikel->gambar = Media::findOrFail($d['gambar_media'])->path;
        } elseif ($d['hapus_gambar']) {
            $artikel->gambar = null;
        }
        if ($lama && $lama !== $artikel->gambar && ! Media::milikPustaka($lama)) {
            Storage::disk('public')->delete($lama);
        }
    }

    public function destroy(Artikel $artikel): RedirectResponse
    {
        DB::transaction(fn () => $artikel->delete());
        if ($artikel->gambar && ! Media::milikPustaka($artikel->gambar)) {
            Storage::disk('public')->delete($artikel->gambar);
        }

        return redirect()->back(fallback: route('artikel.index'))->with('sukses', "Artikel \"{$artikel->judul}\" berhasil dihapus.");
    }

    public function terbitkanTerpilih(Request $request): RedirectResponse
    {
        $ids = $this->idTerpilih($request);
        $n = DB::transaction(function () use ($ids) {
            $jumlah = 0;
            foreach (Artikel::whereIn('id', $ids)->where('status', 'Draf')->get() as $a) {
                $a->update(['status' => 'Terbit', 'tanggal_terbit' => $a->tanggal_terbit ?? today()]);
                $jumlah++;
            }

            return $jumlah;
        });

        return redirect()->back(fallback: route('artikel.index'))->with('sukses', "{$n} artikel diterbitkan.");
    }

    public function destroyTerpilih(Request $request): RedirectResponse
    {
        $artikel = Artikel::whereIn('id', $this->idTerpilih($request))->get();
        DB::transaction(fn () => Artikel::whereIn('id', $artikel->pluck('id'))->delete());
        Storage::disk('public')->delete($artikel->pluck('gambar')->filter()->reject(fn ($p) => Media::milikPustaka($p))->all());

        return redirect()->back(fallback: route('artikel.index'))->with('sukses', $artikel->count().' artikel dihapus.');
    }

    /** @return list<int> */
    private function idTerpilih(Request $request): array
    {
        return $request->validate(
            ['pilih' => ['required', 'array', 'min:1'], 'pilih.*' => ['integer']],
            ['pilih.required' => 'Pilih minimal satu artikel.'],
        )['pilih'];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Models\JdihDokumen;
use App\Models\Keluarga;
use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use App\Models\PengaturanWeb;
use App\Models\IdentitasDesa;
use App\Models\Media;
use App\Models\WebSection;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Situs web publik desa (tanpa login): beranda, daftar berita, detail artikel,
 * halaman statis. Hanya artikel "tayang" (Terbit, tanggal ≤ hari ini, kategori Aktif).
 */
class WebController extends Controller
{
    public function beranda(): View
    {
        $web = PengaturanWeb::ambil();
        $kategori = ArtikelKategori::aktif()->orderBy('id')
            ->withCount(['artikel as tayang_count' => fn ($q) => $q->tayang()])->get();

        // Hanya section aktif yang datanya diambil; section tanpa isi dilewati
        $data = [];
        $section = WebSection::tampil()->filter(function (WebSection $s) use (&$data, $web, $kategori) {
            $d = $this->dataSection($s, $web, $kategori);
            if ($d === null) {
                return false;
            }
            $data[$s->kunci] = $d;

            return true;
        })->values();

        return view('web.beranda', [
            'section' => $section,
            'data' => $data,
            'kategori' => $kategori,
            'pintasan' => $this->pintasan(),
        ]);
    }

    /** Data satu section; null = tidak dirender (tidak ada isi). */
    private function dataSection(WebSection $s, PengaturanWeb $web, $kategori): ?array
    {
        $tayang = fn () => Artikel::tayang()->with('kategori')->terbaru();

        switch ($s->kunci) {
            case 'kabar':
                $n = (int) $s->o('jumlah');
                $sorotan = $tayang()->where('utama', true)->limit(5)->get();
                if ($sorotan->isEmpty()) {
                    $sorotan = $tayang()->limit(5)->get();
                }
                $pengumuman = $kategori->firstWhere('slug', 'pengumuman');

                return [
                    'sorotan' => $sorotan,
                    'terbaru' => $tayang()->limit($n)->get(),
                    'pengumuman' => $pengumuman ? $tayang()->where('kategori_id', $pengumuman->id)->limit($n)->get() : collect(),
                    'kategoriPengumuman' => $pengumuman,
                ];
            case 'tentang':
                return ['statistik' => $web->tampil_statistik ? $this->statistik() : null];
            case 'aparatur':
                $aparatur = PemerintahDesa::aktif()->with('jabatan')->orderBy('urutan')->orderBy('id')->get();

                return $aparatur->isEmpty() ? null : ['aparatur' => $aparatur];
            case 'artikel':
                return ['grid' => $tayang()->limit((int) $s->o('jumlah'))->get()];
            case 'galeri':
                $foto = Media::query()->when($s->o('folder'), fn ($q, $f) => $q->where('folder', $f))
                    ->latest('id')->limit((int) $s->o('jumlah'))->get();

                return $foto->isEmpty() ? null : ['foto' => $foto];
            case 'peta':
                return $this->dataPeta($s);
            case 'apbdes':
            case 'umkm':
                return $s->perluIsi() ? null : [];
        }

        return null;
    }

    private function dataPeta(WebSection $s): ?array
    {
        $desa = IdentitasDesa::ambil();
        $peta = $besar = null;
        if ($desa->latitude && $desa->longitude) {
            $lat = (float) $desa->latitude;
            $lng = (float) $desa->longitude;
            $d = WebSection::ZOOM[$s->o('zoom')] ?? WebSection::ZOOM['sedang'];
            $peta = 'https://www.openstreetmap.org/export/embed.html?bbox='.($lng - $d * 1.6).'%2C'.($lat - $d).'%2C'.($lng + $d * 1.6).'%2C'.($lat + $d).'&layer=mapnik&marker='.$lat.'%2C'.$lng;
            $besar = "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=15/{$lat}/{$lng}";
        }

        $wilayah = null;
        if ($s->o('tampil_wilayah')) {
            $dusun = Wilayah::where('level', 'dusun')->where('locked', false)->orderBy('urutan')->orderBy('id')->get(['id', 'nama']);
            if ($dusun->isNotEmpty()) {
                $rekap = Wilayah::rekap();
                $daftar = $dusun->map(fn ($w) => ['nama' => (str_starts_with(strtolower($w->nama), 'dusun') ? '' : 'Dusun ').$w->nama] + ($rekap[$w->id] ?? []))->all();
                $wilayah = [
                    'dusun' => $dusun->count(),
                    'rw' => (int) collect($daftar)->sum('rw'),
                    'rt' => (int) collect($daftar)->sum('rt'),
                    'daftar' => $daftar,
                    'maks' => max(1, (int) collect($daftar)->max('jiwa')),
                ];
            }
        }

        return $peta || $wilayah ? ['peta' => $peta, 'petaBesar' => $besar, 'wilayah' => $wilayah] : null;
    }

    /** Ikon pintasan di hero: halaman statis yang terbit (urut menu) + Berita. */
    private function pintasan(): array
    {
        // [nama ikon di web/_ikon-desa, warna]; slug lain memakai ikon 'dokumen'
        $ikon = [
            'profil-desa' => ['profil-desa', '#e8590c'], 'sejarah-desa' => ['sejarah-desa', '#a0522d'],
            'visi-misi' => ['visi-misi', '#e03131'], 'struktur-organisasi' => ['struktur-organisasi', '#1c7ed6'],
            'layanan' => ['layanan', '#7048e8'], 'galeri' => ['galeri', '#2f9e44'],
            'kontak' => ['kontak', '#0c8599'],
        ];
        $hasil = HalamanStatis::terbit()->orderBy('id')->limit(7)->get(['judul', 'slug'])
            ->map(fn ($h) => [$h->judul, $h->url, ...($ikon[$h->slug] ?? ['dokumen', '#495057'])])->all();
        array_splice($hasil, min(3, count($hasil)), 0, [['Arsip Berita', route('web.berita'), 'arsip-berita', '#f08c00']]);

        return $hasil;
    }

    public function berita(Request $request, ?string $slug = null): View
    {
        $kategoriAktif = $slug ? ArtikelKategori::aktif()->where('slug', $slug)->firstOrFail() : null;
        $q = trim((string) $request->query('q'));

        $artikel = Artikel::tayang()->with('kategori')->terbaru()
            ->when($kategoriAktif, fn ($x) => $x->where('kategori_id', $kategoriAktif->id))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('judul', 'like', "%{$q}%")->orWhere('ringkasan', 'like', "%{$q}%")->orWhere('isi', 'like', "%{$q}%")->orWhere('tag', 'like', "%{$q}%")))
            ->paginate(PengaturanWeb::ambil()->artikel_per_halaman ?: 9)
            ->withQueryString();

        $sorotan = Artikel::tayang()->with('kategori')->terbaru()
            ->when($kategoriAktif, fn ($x) => $x->where('kategori_id', $kategoriAktif->id))
            ->where('utama', true)->limit(5)->get();

        return view('web.berita', [
            'artikel' => $artikel,
            'sorotan' => $q === '' && $artikel->onFirstPage() ? $sorotan : collect(),
            'populer' => Artikel::tayang()->with('kategori')->orderByDesc('dilihat')->orderByDesc('tanggal_terbit')->limit(4)->get(),
            'kategori' => ArtikelKategori::aktif()->orderBy('id')->get(),
            'kategoriAktif' => $kategoriAktif,
            'q' => $q,
        ]);
    }

    public function artikel(Request $request, string $slug): View
    {
        $artikel = Artikel::with('kategori')->where('slug', $slug)->firstOrFail();
        abort_unless($artikel->isTayang(), 404);

        // Hitung kunjungan sekali per sesi per artikel
        $sudah = $request->session()->get('artikel_dilihat', []);
        if (! in_array($artikel->id, $sudah, true)) {
            $artikel->increment('dilihat');
            $request->session()->put('artikel_dilihat', [...array_slice($sudah, -199), $artikel->id]);
        }

        $lain = fn () => Artikel::tayang()->with('kategori')->terbaru()->whereKeyNot($artikel->id);

        return view('web.artikel', [
            'artikel' => $artikel,
            'terkait' => $lain()->where('kategori_id', $artikel->kategori_id)->limit(5)->get(),
            'terkini' => $lain()->limit(5)->get(),
        ]);
    }

    public function halaman(string $slug): View
    {
        $halaman = HalamanStatis::terbit()->where('slug', $slug)->firstOrFail();

        return view('web.halaman', [
            'halaman' => $halaman,
            'terkini' => Artikel::tayang()->with('kategori')->terbaru()->limit(5)->get(),
        ]);
    }

    /** Daftar produk hukum JDIH publik (hanya status_publikasi = Terbit). */
    public function jdih(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', '');
        $tahun = (string) $request->query('tahun', '');
        $status = (string) $request->query('status_hukum', '');

        $dokumen = JdihDokumen::where('status_publikasi', 'Terbit')
            ->filter([
                'q' => $q,
                'jenis' => in_array($jenis, JdihDokumen::JENIS, true) ? $jenis : null,
                'tahun' => ctype_digit($tahun) ? $tahun : null,
                'status_hukum' => array_key_exists($status, JdihDokumen::STATUS_HUKUM) ? $status : null,
            ])
            ->urut(null, null)
            ->paginate(12)
            ->withQueryString();

        $daftarTahun = JdihDokumen::where('status_publikasi', 'Terbit')
            ->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');

        $ringkas = [
            'total' => JdihDokumen::where('status_publikasi', 'Terbit')->count(),
            'berlaku' => JdihDokumen::where('status_publikasi', 'Terbit')->where('status_hukum', 'Berlaku')->count(),
        ];

        return view('web.jdih', [
            'dokumen' => $dokumen,
            'daftarTahun' => $daftarTahun,
            'ringkas' => $ringkas,
            'q' => $q,
            'jenisAktif' => $jenis,
            'tahunAktif' => $tahun,
            'statusAktif' => $status,
            'terkini' => Artikel::tayang()->with('kategori')->terbaru()->limit(5)->get(),
        ]);
    }

    /** Rincian satu dokumen JDIH publik. */
    public function jdihDetail(string $slug): View
    {
        $dokumen = JdihDokumen::where('status_publikasi', 'Terbit')
            ->where('slug', $slug)
            ->firstOrFail();

        $terkait = JdihDokumen::where('status_publikasi', 'Terbit')
            ->whereKeyNot($dokumen->id)
            ->where('jenis', $dokumen->jenis)
            ->urut(null, null)
            ->limit(5)
            ->get();

        return view('web.jdih-detail', [
            'dokumen' => $dokumen,
            'terkait' => $terkait,
            'terkini' => Artikel::tayang()->with('kategori')->terbaru()->limit(5)->get(),
        ]);
    }

    /** Unduh atau pratinjau (?stream=1) PDF dokumen JDIH publik. */
    public function jdihUnduh(Request $request, string $slug): Response
    {
        $dokumen = JdihDokumen::where('status_publikasi', 'Terbit')
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $dokumen->file_pdf || ! Storage::disk('public')->exists($dokumen->file_pdf)) {
            abort(404, 'Berkas PDF dokumen JDIH belum tersedia.');
        }

        $namaUnduh = $dokumen->file_nama_asli ?: ($dokumen->slug.'.pdf');

        if ($request->boolean('stream')) {
            return response()->file(Storage::disk('public')->path($dokumen->file_pdf), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.addslashes($namaUnduh).'"',
            ]);
        }

        return Storage::disk('public')->download($dokumen->file_pdf, $namaUnduh);
    }

    /** Ringkasan kependudukan (data hidup) — angka agregat saja, tanpa data pribadi. */
    private function statistik(): array
    {
        $hidup = fn () => Penduduk::where('status_dasar', 'hidup');

        return [
            'penduduk' => $hidup()->count(),
            'laki' => $hidup()->where('jenis_kelamin', 'L')->count(),
            'perempuan' => $hidup()->where('jenis_kelamin', 'P')->count(),
            'keluarga' => Keluarga::where('status', 'Aktif')->count(),
            'dusun' => Wilayah::where('level', 'dusun')->where('locked', false)->count(),
        ];
    }
}

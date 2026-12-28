<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Models\JdihDokumen;
use App\Models\KeuanganApbdes;
use App\Models\Lembaga;
use App\Models\Keluarga;
use App\Models\PemerintahDesa;
use App\Models\Pembangunan;
use App\Models\Penduduk;
use App\Models\PengaturanWeb;
use App\Models\IdentitasDesa;
use App\Models\Media;
use App\Models\Sotk;
use App\Models\WebSection;
use App\Models\Wilayah;
use App\Support\PetaDesa;
use App\Support\StatistikKesehatan;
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

                return ['aparatur' => $aparatur->isNotEmpty() ? $aparatur : $this->dummyAparatur(), 'dummy' => $aparatur->isEmpty()];
            case 'artikel':
                // Terbaru dari semua kategori + terbaru tiap kategori, agar dropdown kategori bisa menyaring di tempat
                $n = (int) $s->o('jumlah');
                $terbaru = $tayang()->limit($n)->get();
                $grid = $kategori->where('tayang_count', '>', 0)
                    ->flatMap(fn ($k) => $tayang()->where('kategori_id', $k->id)->limit($n)->get())
                    ->concat($terbaru)->unique('id')
                    ->sortBy([['tanggal_terbit', 'desc'], ['id', 'desc']])->values();

                return ['grid' => $grid, 'terbaru' => $terbaru];
            case 'galeri':
                $foto = Media::query()->where('mime', 'like', 'image/%')
                    ->when($s->o('folder'), fn ($q, $f) => $q->where('folder', $f))
                    ->latest('id')->limit((int) $s->o('jumlah'))->get();

                return ['foto' => $foto->isNotEmpty() ? $foto : $this->dummyGaleri(), 'dummy' => $foto->isEmpty()];
            case 'peta':
                return $this->dataPeta($s);
            case 'apbdes':
                return $this->dataApbdes($s);
            case 'umkm':
                return $this->dataUmkm($s);
        }

        return null;
    }

    /**
     * Peta desa (tujuan tombol "Buka peta" di beranda & footer): kantor desa, objek peta
     * aktif (titik/area/garis per kategori), dan titik pembangunan terbit, dengan legenda.
     */
    public function peta(): View
    {
        $s = WebSection::where('kunci', 'peta')->first() ?? new WebSection(['kunci' => 'peta']);

        return view('web.peta', [
            'peta' => $this->dataPeta($s)['peta'],
            'petaDesa' => PetaDesa::data(publik: true),
            'desa' => IdentitasDesa::ambil(),
        ]);
    }

    /** Daftar kegiatan pembangunan terbit + ringkasan anggaran per tahun. */
    public function pembangunan(Request $request): View
    {
        $tahun = (string) $request->query('tahun', '');
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $filter = [
            'q' => mb_substr($q, 0, 100),
            'tahun' => ctype_digit($tahun) ? $tahun : null,
            'status' => array_key_exists($status, Pembangunan::STATUS) ? $status : null,
        ];

        $kegiatan = Pembangunan::terbit()->with('wilayah:id,nama')->filter($filter)->urut(null, null)
            ->paginate(9)->withQueryString();
        $ringkas = Pembangunan::terbit()->filter(['tahun' => $filter['tahun']]);

        return view('web.pembangunan', [
            'kegiatan' => $kegiatan,
            'daftarTahun' => Pembangunan::terbit()->select('tahun_anggaran')->distinct()->orderByDesc('tahun_anggaran')->pluck('tahun_anggaran'),
            'ringkas' => [
                'jumlah' => (clone $ringkas)->count(),
                'anggaran' => (int) (clone $ringkas)->sum('anggaran'),
                'selesai' => (clone $ringkas)->where('progres', '>=', 100)->count(),
                'berjalan' => (clone $ringkas)->whereBetween('progres', [1, 99])->count(),
            ],
            'q' => $q,
            'tahunAktif' => $tahun,
            'statusAktif' => $status,
        ]);
    }

    /** Rincian satu kegiatan: data anggaran, linimasa dokumentasi progres, dan lokasi di peta. */
    public function pembangunanDetail(string $slug): View
    {
        $kegiatan = Pembangunan::terbit()->with(['wilayah:id,nama', 'dokumentasi'])->where('slug', $slug)->firstOrFail();

        return view('web.pembangunan-detail', [
            'kegiatan' => $kegiatan,
            'lain' => Pembangunan::terbit()->whereKeyNot($kegiatan->id)->where('tahun_anggaran', $kegiatan->tahun_anggaran)
                ->orderByDesc('id')->limit(4)->get(),
            'peta' => $kegiatan->punya_koordinat ? ['lat' => (float) $kegiatan->latitude, 'lng' => (float) $kegiatan->longitude, 'd' => WebSection::ZOOM['dekat']] : null,
        ]);
    }

    /** Transparansi APBDes (hanya APBDes yang ditandai terbit): ringkasan, per bidang/sumber, dan rincian kegiatan. */
    public function keuangan(Request $request): View
    {
        $daftarTahun = KeuanganApbdes::terbit()->orderByDesc('tahun')->pluck('tahun');
        $tahun = (int) $request->query('tahun');
        $apbdes = KeuanganApbdes::terbit()->where('tahun', $daftarTahun->contains($tahun) ? $tahun : $daftarTahun->first())->first();
        $rincian = $apbdes?->rincian() ?? collect();

        return view('web.keuangan', [
            'apbdes' => $apbdes,
            'daftarTahun' => $daftarTahun,
            'ring' => $apbdes?->ringkasan($rincian),
            'kel' => $apbdes?->kelompokPublik($rincian),
            'kegiatan' => $rincian->where('kelompok', 'belanja')->sortBy([['rekening', 'asc'], ['kode', 'asc']])->values(),
            'pembiayaan' => $rincian->whereIn('kelompok', ['pembiayaan_terima', 'pembiayaan_keluar'])->values(),
            'desa' => IdentitasDesa::ambil(),
        ]);
    }

    /** Daftar lembaga kemasyarakatan aktif + ketuanya. */
    public function lembaga(Request $request): View
    {
        $kategori = (string) $request->query('kategori', '');
        $semua = Lembaga::where('status', 'Aktif');

        return view('web.lembaga', [
            'lembaga' => (clone $semua)->when(in_array($kategori, Lembaga::KATEGORI, true), fn ($q) => $q->where('kategori', $kategori))
                ->withCount('anggota')->with('ketua.penduduk:id,nama')->orderBy('nama')->get(),
            'daftarKategori' => collect(Lembaga::KATEGORI)->intersect((clone $semua)->distinct()->pluck('kategori'))->values(),
            'kategoriAktif' => $kategori,
            'desa' => IdentitasDesa::ambil(),
        ]);
    }

    /** Profil satu lembaga: data SK/kontak, pengurus (nama & jabatan), dan jumlah anggota. */
    public function lembagaDetail(Lembaga $lembaga): View
    {
        abort_unless($lembaga->status === 'Aktif', 404);
        $anggota = $lembaga->anggota()->with('penduduk:id,nama,jenis_kelamin,status_dasar')->get()
            ->filter(fn ($a) => $a->penduduk?->status_dasar === 'hidup');

        return view('web.lembaga-detail', [
            'lembaga' => $lembaga,
            'pengurus' => $anggota->where('jabatan', '!=', 'Anggota')->values(),
            'jumlah' => [
                'anggota' => $anggota->count(),
                'l' => $anggota->filter(fn ($a) => $a->penduduk->jenis_kelamin === 'L')->count(),
                'p' => $anggota->filter(fn ($a) => $a->penduduk->jenis_kelamin === 'P')->count(),
            ],
            'lain' => Lembaga::where('status', 'Aktif')->whereKeyNot($lembaga->id)->where('kategori', $lembaga->kategori)->orderBy('nama')->limit(4)->get(),
        ]);
    }

    /**
     * Data kesehatan desa — AGREGAT saja (tanpa nama/NIK): prevalensi stunting, wasting,
     * underweight, tren, per dusun (dusun dengan sedikit balita disamarkan), ibu hamil, posyandu.
     */
    public function kesehatan(): View
    {
        abort_unless(PengaturanWeb::ambil()->tampil_kesehatan, 404);

        $s = StatistikKesehatan::hitung();

        return view('web.kesehatan', [
            'stats' => $s['stats'],
            'trenBulan' => $s['trenBulan'],
            'perDusun' => $s['perDusun']->map(fn ($d) => $d + ['samar' => $d['terukur'] < StatistikKesehatan::MIN_SEL_PUBLIK]),
            'posyandu' => Lembaga::posyandu()->get(['id', 'nama', 'alamat', 'telepon']),
            'desa' => IdentitasDesa::ambil(),
        ]);
    }

    private function dataPeta(WebSection $s): array
    {
        $desa = IdentitasDesa::ambil();
        $lat = $desa->latitude ? (float) $desa->latitude : -6.9175;
        $lng = $desa->longitude ? (float) $desa->longitude : 107.6191;
        $d = WebSection::ZOOM[$s->o('zoom')] ?? WebSection::ZOOM['sedang'];
        $peta = ['lat' => $lat, 'lng' => $lng, 'd' => $d];

        $wilayah = null;
        if ($s->o('tampil_wilayah')) {
            $dusun = Wilayah::where('level', 'dusun')->where('locked', false)->orderBy('urutan')->orderBy('id')->get(['id', 'nama']);
            if ($dusun->isNotEmpty()) {
                $rekap = Wilayah::rekap();
                $daftar = $dusun->map(fn ($w) => ['nama' => (str_starts_with(strtolower($w->nama), 'dusun') ? '' : 'Dusun ').$w->nama] + ($rekap[$w->id] ?? []))->all();
            } else {
                $daftar = [
                    ['nama' => 'Dusun Melati', 'rw' => 2, 'rt' => 6, 'kk' => 145, 'jiwa' => 482],
                    ['nama' => 'Dusun Kenanga', 'rw' => 2, 'rt' => 5, 'kk' => 128, 'jiwa' => 416],
                    ['nama' => 'Dusun Mawar', 'rw' => 2, 'rt' => 5, 'kk' => 112, 'jiwa' => 368],
                    ['nama' => 'Dusun Cempaka', 'rw' => 1, 'rt' => 4, 'kk' => 94, 'jiwa' => 305],
                ];
            }
            $wilayah = [
                'dusun' => count($daftar),
                'rw' => (int) collect($daftar)->sum('rw'),
                'rt' => (int) collect($daftar)->sum('rt'),
                'daftar' => $daftar,
                'maks' => max(1, (int) collect($daftar)->max('jiwa')),
            ];
        }

        return ['peta' => $peta, 'wilayah' => $wilayah];
    }

    private function dataApbdes(WebSection $s): array
    {
        // Utamakan APBDes terbit dari modul Keuangan Desa; isian manual section = cadangan
        $apbdes = KeuanganApbdes::terbit()->whereHas('anggaran')->orderByDesc('tahun')->first();
        if ($apbdes) {
            $rincian = $apbdes->rincian();
            $ring = $apbdes->ringkasan($rincian);
            $kel = $apbdes->kelompokPublik($rincian);

            return [
                'dummy' => false,
                'tahun' => $apbdes->tahun,
                'sumber' => "APBDes {$apbdes->tahun} ({$apbdes->status})".($apbdes->nomor_perdes ? ", Perdes No. {$apbdes->nomor_perdes}" : ''),
                'pendapatan' => $kel['pendapatan'],
                'belanja' => $kel['belanja'],
                'rekap' => [
                    'pendapatan' => $ring['pendapatan'],
                    'belanja' => $ring['belanja'],
                    'selisih' => $ring['surplus']['anggaran'],
                ],
                'tautan' => route('web.keuangan', ['tahun' => $apbdes->tahun]),
            ];
        }

        $pendapatan = $s->o('pendapatan') ?: [];
        $belanja = $s->o('belanja') ?: [];
        $dummy = empty($pendapatan) && empty($belanja);

        if ($dummy) {
            $pendapatan = [
                ['uraian' => 'Dana Desa (DD)', 'anggaran' => 1050000000, 'realisasi' => 820000000],
                ['uraian' => 'Alokasi Dana Desa (ADD)', 'anggaran' => 480000000, 'realisasi' => 360000000],
                ['uraian' => 'Pendapatan Asli Desa (PADes)', 'anggaran' => 120000000, 'realisasi' => 85000000],
            ];
            $belanja = [
                ['uraian' => 'Bidang Penyelenggaraan Pemerintahan Desa', 'anggaran' => 490000000, 'realisasi' => 380000000],
                ['uraian' => 'Bidang Pelaksanaan Pembangunan Desa', 'anggaran' => 680000000, 'realisasi' => 520000000],
                ['uraian' => 'Bidang Pemberdayaan Masyarakat', 'anggaran' => 260000000, 'realisasi' => 195000000],
                ['uraian' => 'Bidang Pembinaan Kemasyarakatan', 'anggaran' => 140000000, 'realisasi' => 110000000],
            ];
        }

        $hitung = function (array $rows): array {
            $a = (float) collect($rows)->sum(fn ($r) => (float) ($r['anggaran'] ?? 0));
            $r = (float) collect($rows)->sum(fn ($r) => (float) ($r['realisasi'] ?? 0));

            return ['anggaran' => $a, 'realisasi' => $r, 'persen' => $a > 0 ? round($r / $a * 100, 1) : 0];
        };

        $rekap = [
            'pendapatan' => $hitung($pendapatan),
            'belanja' => $hitung($belanja),
        ];
        $rekap['selisih'] = $rekap['pendapatan']['anggaran'] - $rekap['belanja']['anggaran'];

        return [
            'dummy' => $dummy,
            'tahun' => $s->o('tahun') ?: ($dummy ? (int) now()->year : null),
            'sumber' => $s->o('sumber') ?: ($dummy ? 'Data contoh — perbarui angka resmi melalui Admin → Section Beranda' : null),
            'pendapatan' => $pendapatan,
            'belanja' => $belanja,
            'rekap' => $rekap,
        ];
    }

    private function dataUmkm(WebSection $s): array
    {
        $item = $s->o('item') ?: [];
        $dummy = empty($item);

        if ($dummy) {
            $item = [
                ['nama' => 'Keripik Singkong Balado', 'pemilik' => 'UMKM Ibu Siti', 'kategori' => 'Kuliner', 'harga' => 'Rp 15.000', 'wa' => '081234567890', 'gambar' => null, 'deskripsi' => 'Olahan singkong pilihan hasil kebun warga dengan bumbu balado renyah.'],
                ['nama' => 'Kopi Robusta Sangrai Desa', 'pemilik' => 'Kelompok Tani Makmur', 'kategori' => 'Minuman', 'harga' => 'Rp 35.000', 'wa' => '081234567891', 'gambar' => null, 'deskripsi' => 'Biji kopi robusta petik merah disangrai tradisional khas pegunungan desa.'],
                ['nama' => 'Anyaman Bambu Tradisional', 'pemilik' => 'Pengrajin Dusun Melati', 'kategori' => 'Kerajinan', 'harga' => 'Rp 45.000', 'wa' => '081234567892', 'gambar' => null, 'deskripsi' => 'Keranjang dan tampah bambu buatan tangan yang rapi dan tahan lama.'],
                ['nama' => 'Madu Hutan Asli 250ml', 'pemilik' => 'Koperasi Tani Lestari', 'kategori' => 'Hasil Alam', 'harga' => 'Rp 75.000', 'wa' => '081234567893', 'gambar' => null, 'deskripsi' => 'Madu murni hasil panen lestari warga tanpa campuran pemanis buatan.'],
            ];
        }

        return ['item' => $item, 'dummy' => $dummy];
    }

    /** Contoh aparatur desa saat tabel pemerintah_desa masih kosong. */
    private function dummyAparatur()
    {
        $avatar = fn (string $inisial, string $warna) => "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='240' height='240'><rect width='240' height='240' fill='%23e6ebe8'/><text x='50%' y='54%' font-family='Arial,sans-serif' font-size='48' font-weight='600' fill='%235f6f66' text-anchor='middle' dominant-baseline='middle'>{$inisial}</text></svg>";

        return collect([
            ['H. Sudirman, S.Sos', 'Kepala Desa', $avatar('HS', '%23198754')],
            ['Ujang Suherman', 'Sekretaris Desa', $avatar('US', '%23146c43')],
            ['Siti Nurjanah', 'Kaur Keuangan', $avatar('SN', '%230f5132')],
            ['Asep Sunarya', 'Kepala Dusun I', $avatar('AS', '%2320c997')],
        ])->map(fn ($r) => (object) [
            'nama_lengkap' => $r[0],
            'foto_url' => $r[2],
            'jabatan' => (object) ['nama' => $r[1]],
        ]);
    }

    /** Contoh galeri kegiatan saat Media Library masih kosong. */
    private function dummyGaleri()
    {
        $svg = fn (string $judul, string $c1, string $c2) => "data:image/svg+xml;utf8,".rawurlencode(
            "<svg xmlns='http://www.w3.org/2000/svg' width='800' height='600'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0%' stop-color='{$c1}'/><stop offset='100%' stop-color='{$c2}'/></linearGradient></defs><rect width='800' height='600' fill='url(#g)'/><circle cx='660' cy='120' r='90' fill='rgba(255,255,255,0.12)'/><circle cx='140' cy='480' r='130' fill='rgba(255,255,255,0.08)'/><text x='50%' y='50%' font-family='Arial,sans-serif' font-size='32' font-weight='bold' fill='white' text-anchor='middle' dominant-baseline='middle'>{$judul}</text></svg>"
        );

        return collect([
            ['Musyawarah Perencanaan Pembangunan Desa', '#198754', '#0f5132'],
            ['Gotong Royong Kebersihan Dusun', '#0d6efd', '#084298'],
            ['Pelayanan Administrasi Terpadu', '#20c997', '#146c43'],
            ['Kegiatan Posyandu & Kesehatan Warga', '#6f42c1', '#432874'],
        ])->map(fn ($r) => (object) [
            'judul' => $r[0],
            'alt' => $r[0],
            'url' => $svg($r[0], $r[1], $r[2]),
        ]);
    }

    /** Ikon pintasan di hero: halaman statis yang terbit (urut menu) + Berita + Pengaduan. */
    private function pintasan(): array
    {
        // [nama ikon di web/_ikon-desa, warna]; slug lain memakai ikon 'dokumen'
        $ikon = [
            'profil-desa' => ['profil-desa', '#e8590c'], 'sejarah-desa' => ['sejarah-desa', '#a0522d'],
            'visi-misi' => ['visi-misi', '#e03131'], 'struktur-organisasi' => ['struktur-organisasi', '#1c7ed6'],
            'layanan' => ['layanan', '#7048e8'], 'galeri' => ['galeri', '#2f9e44'],
            'kontak' => ['kontak', '#0c8599'],
        ];
        $hasil = HalamanStatis::terbit()->orderBy('id')->limit(7)->get(['judul', 'slug', 'tipe_tautan', 'target', 'buka_tab_baru'])
            ->map(fn ($h) => [$h->judul, $h->href_tujuan, ...($ikon[$h->slug] ?? ['dokumen', '#495057'])])->all();
        array_splice($hasil, min(3, count($hasil)), 0, [['Arsip Berita', route('web.berita'), 'arsip-berita', '#f08c00']]);
        $hasil[] = ['Pengaduan', route('web.pengaduan'), 'pengaduan', '#c2255c'];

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

    public function halaman(string $slug): View|\Illuminate\Http\RedirectResponse
    {
        $halaman = HalamanStatis::terbit()->where('slug', $slug)->firstOrFail();

        if ($halaman->isTautan()) {
            return $halaman->tipe_tautan === HalamanStatis::LUAR
                ? redirect()->away((string) $halaman->target)
                : redirect($halaman->target ?: '/');
        }

        return view('web.halaman', [
            'halaman' => $halaman,
            'terkini' => Artikel::tayang()->with('kategori')->terbaru()->limit(5)->get(),
        ]);
    }

    /** Bagan Struktur Organisasi & Tata Kerja (SOTK) Pemerintah Desa — dikelola di Admin → Info Desa → SOTK. */
    public function sotk(): View
    {
        return view('web.sotk', ['slot' => Sotk::semua()]);
    }

    /** Halaman produk UMKM; tidak bergantung pada tampil/tidaknya section UMKM di beranda. */
    public function umkm(): View
    {
        $s = WebSection::where('kunci', 'umkm')->first() ?? new WebSection(['kunci' => 'umkm']);

        return view('web.umkm', ['s' => $s, 'item' => $s->o('item', []), 'desa' => IdentitasDesa::ambil()]);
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

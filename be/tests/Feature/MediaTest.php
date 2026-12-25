<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\ArtikelKategori;
use App\Models\Media;
use App\Models\PengaturanWeb;
use Database\Seeders\AplikasiWebSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Modul Media Library: unggah, ubah, hapus (dilindungi bila dipakai), pemilih JSON, integrasi artikel & hero. */
class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([\Database\Seeders\IdentitasDesaSeeder::class, AplikasiWebSeeder::class]);
    }

    private function unggah(int $n = 1, string $folder = 'Gambar'): void
    {
        $berkas = collect(range(1, $n))->map(fn ($i) => UploadedFile::fake()->image("kerja-bakti-{$i}.jpg", 1200, 800))->all();
        $this->post(route('media.store'), ['berkas' => $berkas, 'folder' => $folder])->assertSessionHas('sukses');
    }

    private function dataArtikel(array $ubah = []): array
    {
        return $ubah + [
            'judul' => 'Panen Raya Padi', 'slug' => '', 'kategori_id' => ArtikelKategori::where('slug', 'kegiatan')->value('id'),
            'penulis' => 'Admin Uji', 'tanggal_terbit' => '2026-12-01', 'status' => 'Terbit', 'isi' => '<p>Panen.</p>',
        ];
    }

    public function test_halaman_media_dan_unggah_banyak(): void
    {
        $this->get(route('media.index'))->assertOk()->assertSee('Media &amp; Library', false)->assertSee('Belum ada berkas');

        $this->unggah(3);
        $this->assertSame(3, Media::where('folder', 'Gambar')->count());
        $m = Media::first();
        $this->assertSame('Kerja Bakti 1', $m->judul);
        $this->assertSame([1200, 800], [$m->lebar, $m->tinggi]);
        $this->assertSame($this->admin->id, $m->user_id);
        Storage::disk('public')->assertExists($m->path);

        $this->get(route('media.index', ['folder' => 'Gambar']))->assertOk()->assertSee('Kerja Bakti 2');
        $this->assertSame(0, $this->get(route('media.index', ['folder' => 'PDF']))->viewData('media')->total());
        $this->assertSame(1, $this->get(route('media.index', ['q' => 'bakti 3']))->viewData('media')->total());
    }

    public function test_unggah_ditolak_bila_bukan_gambar_atau_terlalu_besar(): void
    {
        $this->post(route('media.store'), [
            'berkas' => [UploadedFile::fake()->create('script.txt', 100, 'text/plain'), UploadedFile::fake()->image('besar.jpg')->size(5000)],
            'folder' => 'Rahasia',
        ])->assertSessionHasErrors(['berkas.0', 'berkas.1', 'folder']);
        $this->post(route('media.store'), ['folder' => 'Gambar'])->assertSessionHasErrors('berkas');
        $this->assertSame(0, Media::count());
    }

    public function test_unggah_pdf_dan_pilih_dari_media_untuk_jdih(): void
    {
        $pdf = UploadedFile::fake()->create('perdes-apbdes-2026.pdf', 200, 'application/pdf');
        $this->post(route('media.store'), [
            'berkas' => [$pdf],
            'judul' => ['Perdes APBDes 2026'],
            'folder' => 'PDF',
            'jenis_unggah' => 'pdf',
        ])->assertSessionHas('sukses');

        $m = Media::where('judul', 'Perdes APBDes 2026')->firstOrFail();
        $this->assertTrue($m->isPdf());
        $this->assertSame('PDF', $m->folder);

        // Endpoint pilih dengan jenis=pdf hanya mengembalikan PDF
        $this->unggah(1, 'Gambar');
        $this->getJson(route('media.pilih', ['jenis' => 'pdf']))->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $m->id)
            ->assertJsonPath('data.0.is_pdf', true);

        // Pakai PDF tersebut pada dokumen JDIH
        $this->post(route('jdih.store'), [
            'tipe_dokumen' => 'Peraturan Perundang-undangan',
            'jenis' => 'Peraturan Desa (Perdes)',
            'nomor' => '07 Tahun 2026',
            'tahun' => 2026,
            'judul' => 'Perdes APBDes dari Media Library',
            'status_hukum' => 'Berlaku',
            'status_publikasi' => 'Terbit',
            'file_media' => $m->id,
        ])->assertSessionHas('sukses');

        // PDF yang dipakai JDIH terlindungi dari penghapusan di Media & Library
        $this->assertContains('Dokumen JDIH "Perdes APBDes dari Media Library"', $m->pemakaian());
        $this->delete(route('media.destroy', $m))->assertSessionHas('gagal');
        $this->assertModelExists($m);

        // Menghapus dokumen JDIH tidak menghapus file milik Media & Library
        $dok = \App\Models\JdihDokumen::where('nomor', '07 Tahun 2026')->firstOrFail();
        $this->delete(route('jdih.destroy', $dok))->assertSessionHas('sukses');
        Storage::disk('public')->assertExists($m->path);
    }

    public function test_unggah_campuran_gambar_dan_pdf_dalam_satu_form(): void
    {
        $this->get(route('media.index'))->assertOk()->assertSee('id="unggahForm"', false)->assertDontSee('unggahPdfForm');

        $this->post(route('media.store'), [
            'berkas' => [UploadedFile::fake()->image('rapat.jpg'), UploadedFile::fake()->create('perdes.pdf', 2048, 'application/pdf')],
            'judul' => ['Rapat Desa', ''],
            'folder' => Media::FOLDER_OTOMATIS,
        ])->assertRedirect(route('media.index'))->assertSessionHas('sukses', '2 berkas berhasil diunggah ke folder Gambar dan PDF.');
        $this->assertSame(['Rapat Desa' => 'Gambar', 'Perdes' => 'PDF'], Media::orderBy('id')->pluck('folder', 'judul')->all());

        // Satu jenis saja → langsung ke foldernya; batas PDF 2 MB per file
        $this->post(route('media.store'), ['berkas' => [UploadedFile::fake()->create('apbdes.pdf', 10, 'application/pdf')], 'folder' => Media::FOLDER_OTOMATIS])
            ->assertRedirect(route('media.index', ['folder' => 'PDF']));
        $this->post(route('media.store'), ['berkas' => [UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf')], 'folder' => Media::FOLDER_OTOMATIS])
            ->assertSessionHasErrors('berkas.0');
    }

    public function test_pemilih_json_dan_unggah_via_fetch(): void
    {
        $this->unggah(2, 'Gambar');
        $this->getJson(route('media.pilih', ['folder' => 'Gambar']))->assertOk()
            ->assertJsonPath('total', 2)->assertJsonStructure(['data' => [['id', 'judul', 'alt', 'url', 'url_relatif', 'ukuran', 'dimensi']], 'berikutnya']);

        $res = $this->postJson(route('media.store'), ['berkas' => [UploadedFile::fake()->image('baru.png')], 'folder' => 'Gambar'])
            ->assertCreated()->assertJsonPath('data.0.judul', 'Baru');
        $this->assertStringStartsWith('/storage/media/', $res->json('data.0.url_relatif'));

        $this->postJson(route('media.store'), ['berkas' => [UploadedFile::fake()->create('x.txt', 1)], 'folder' => 'Gambar'])->assertUnprocessable();
    }

    public function test_ubah_judul_alt_folder(): void
    {
        $this->unggah();
        $m = Media::first();
        $this->put(route('media.update', $m), ['judul' => 'Gotong Royong RT 03', 'alt' => 'Warga membersihkan saluran', 'folder' => 'PDF'])
            ->assertSessionHas('sukses');
        $this->assertSame(['Gotong Royong RT 03', 'Warga membersihkan saluran', 'PDF'], [$m->fresh()->judul, $m->fresh()->alt, $m->fresh()->folder]);
        $this->put(route('media.update', $m), ['judul' => '', 'folder' => 'X'])->assertSessionHasErrors(['judul', 'folder']);
    }

    public function test_artikel_pakai_media_dan_media_terlindungi(): void
    {
        $this->unggah();
        $m = Media::first();

        // Sampul artikel dipilih dari Media Library
        $this->post(route('artikel.store'), $this->dataArtikel(['gambar_media' => $m->id]))->assertSessionHas('sukses');
        $a = Artikel::where('judul', 'Panen Raya Padi')->first();
        $this->assertSame($m->path, $a->gambar);

        // Media yang dipakai tidak bisa dihapus (satuan & massal)
        $this->delete(route('media.destroy', $m))->assertSessionHas('gagal');
        $this->delete(route('media.destroy-terpilih'), ['pilih' => [$m->id]])->assertSessionHas('gagal');
        $this->assertModelExists($m);

        // Hapus artikel → file milik Media Library tetap ada
        $this->delete(route('artikel.destroy', $a));
        Storage::disk('public')->assertExists($m->path);

        // Setelah tidak dipakai → bisa dihapus, file ikut terhapus
        $this->delete(route('media.destroy', $m))->assertSessionHas('sukses');
        $this->assertModelMissing($m);
        Storage::disk('public')->assertMissing($m->path);
    }

    public function test_gambar_di_isi_artikel_juga_dihitung_dipakai(): void
    {
        $this->unggah();
        $m = Media::first();
        $this->post(route('artikel.store'), $this->dataArtikel(['isi' => '<p>Foto:</p><img src="'.$m->url_relatif.'" alt="x">']));
        $this->assertStringContainsString($m->url_relatif, Artikel::where('judul', 'Panen Raya Padi')->value('isi'));
        $this->assertNotEmpty($m->pemakaian());
        $this->delete(route('media.destroy', $m))->assertSessionHas('gagal');
    }

    public function test_unggah_sampul_dari_form_artikel_masuk_media_library(): void
    {
        $this->post(route('artikel.store'), $this->dataArtikel(['gambar' => UploadedFile::fake()->image('sampul.jpg', 800, 500)]));
        $a = Artikel::where('judul', 'Panen Raya Padi')->first();
        $m = Media::where('path', $a->gambar)->first();
        $this->assertNotNull($m);
        $this->assertSame(['Gambar', 'Panen Raya Padi'], [$m->folder, $m->judul]);
    }

    public function test_hero_pengaturan_web_dari_media(): void
    {
        $this->unggah();
        $m = Media::first();
        $this->put(route('pengaturan-web.update'), ['judul_hero' => 'Sistem Informasi Desa', 'artikel_per_halaman' => 9, 'gambar_hero_media' => $m->id])
            ->assertSessionHas('sukses');
        $this->assertSame($m->path, PengaturanWeb::ambil()->gambar_hero);
        $this->assertContains('Gambar hero beranda', $m->pemakaian());
    }

    public function test_unggah_hasil_editor_dengan_judul_per_berkas(): void
    {
        $this->post(route('media.store'), [
            'berkas' => [UploadedFile::fake()->image('musdes.webp', 1280, 720), UploadedFile::fake()->image('b.jpg')],
            'judul' => ['Musyawarah Desa: APBDes 2027', ''],
            'folder' => 'Gambar',
        ])->assertSessionHas('sukses');
        $this->assertSame(['Musyawarah Desa: APBDes 2027', 'B'], Media::orderBy('id')->pluck('judul')->all());
        $this->assertSame([1280, 720], [Media::first()->lebar, Media::first()->tinggi]);
    }

    public function test_edit_gambar_timpa_mengalihkan_tautan_dan_simpan_baru(): void
    {
        $this->unggah();
        $m = Media::first();
        $lama = $m->path;
        // Dipakai sebagai sampul + di isi artikel + hero
        $this->post(route('artikel.store'), $this->dataArtikel(['gambar_media' => $m->id, 'isi' => '<p>x</p><img src="'.$m->url_relatif.'" alt="">']));
        $this->put(route('pengaturan-web.update'), ['judul_hero' => 'Sistem Informasi Desa', 'artikel_per_halaman' => 9, 'gambar_hero_media' => $m->id]);

        $this->postJson(route('media.ganti-gambar', $m), [
            'berkas' => UploadedFile::fake()->image('hasil.webp', 973, 407), 'judul' => 'Kerja Bakti (crop)', 'mode' => 'timpa',
        ])->assertOk()->assertJsonPath('data.dimensi', '973×407');

        $m->refresh();
        $this->assertNotSame($lama, $m->path);
        $this->assertSame('Kerja Bakti (crop)', $m->judul);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($m->path);
        $a = Artikel::where('judul', 'Panen Raya Padi')->first();
        $this->assertSame($m->path, $a->gambar);
        $this->assertStringContainsString($m->path, $a->isi);
        $this->assertStringNotContainsString($lama, $a->isi);
        $this->assertSame($m->path, PengaturanWeb::ambil()->gambar_hero);

        // Simpan sebagai media baru → media lama tidak berubah
        $this->postJson(route('media.ganti-gambar', $m), [
            'berkas' => UploadedFile::fake()->image('bw.jpg', 800, 800), 'judul' => 'Kerja Bakti B&W', 'mode' => 'baru',
        ])->assertCreated();
        $this->assertSame(2, Media::count());
        $this->assertSame('Kerja Bakti (crop)', $m->fresh()->judul);
        $this->assertSame('Gambar', Media::latest('id')->first()->folder);

        $this->postJson(route('media.ganti-gambar', $m), ['judul' => '', 'mode' => 'x'])->assertUnprocessable()
            ->assertJsonValidationErrors(['berkas', 'judul', 'mode']);
    }

    public function test_halaman_media_memuat_editor(): void
    {
        $this->unggah();
        $this->get(route('media.index'))->assertOk()
            ->assertSee('id="editorGambar"', false)->assertSee('Rasio Crop')->assertSee('Watermark Desa')
            ->assertSee('© Desa Sukamaju', false)->assertSee('Edit Gambar');
    }

    public function test_form_memuat_pemilih_dan_izin(): void
    {
        $this->get(route('artikel.create'))->assertOk()->assertSee('id="mediaPemilih"', false)->assertSee('Pilih dari Media &amp; Library', false);
        $this->get(route('halaman-statis.create'))->assertOk()->assertSee('id="mediaPemilih"', false);
        $this->get(route('pengaturan-web.edit'))->assertOk()->assertSee('id="mediaPemilih"', false);

        // Izin mengikuti modul Artikel
        $baca = $this->buatPengguna($this->buatPeran('Pembaca', ['artikel' => ['lihat']]));
        $this->actingAs($baca);
        $this->get(route('media.index'))->assertOk()->assertDontSee('Unggah Gambar</button>', false);
        $this->getJson(route('media.pilih'))->assertOk();
        $this->post(route('media.store'), ['folder' => 'Gambar'])->assertForbidden();
        $contoh = Media::create(['judul' => 'Contoh', 'path' => 'media/contoh.jpg', 'nama_file' => 'contoh.jpg', 'mime' => 'image/jpeg', 'ukuran' => 1]);
        $this->post(route('media.ganti-gambar', $contoh), [])->assertForbidden();

        $lain = $this->buatPengguna($this->buatPeran('Lain', ['penduduk' => ['lihat']]));
        $this->actingAs($lain);
        $this->get(route('media.index'))->assertForbidden();
    }
}

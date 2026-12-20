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

/** Aplikasi Web → Media Library: unggah, ubah, hapus (dilindungi bila dipakai), pemilih JSON, integrasi artikel & hero. */
class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(AplikasiWebSeeder::class);
    }

    private function unggah(int $n = 1, string $folder = 'Kegiatan'): void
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
        $this->get(route('media.index'))->assertOk()->assertSee('Media Library')->assertSee('Belum ada gambar');

        $this->unggah(3);
        $this->assertSame(3, Media::where('folder', 'Kegiatan')->count());
        $m = Media::first();
        $this->assertSame('Kerja Bakti 1', $m->judul);
        $this->assertSame([1200, 800], [$m->lebar, $m->tinggi]);
        $this->assertSame($this->admin->id, $m->user_id);
        Storage::disk('public')->assertExists($m->path);

        $this->get(route('media.index', ['folder' => 'Kegiatan']))->assertOk()->assertSee('Kerja Bakti 2');
        $this->assertSame(0, $this->get(route('media.index', ['folder' => 'Artikel']))->viewData('media')->total());
        $this->assertSame(1, $this->get(route('media.index', ['q' => 'bakti 3']))->viewData('media')->total());
    }

    public function test_unggah_ditolak_bila_bukan_gambar_atau_terlalu_besar(): void
    {
        $this->post(route('media.store'), [
            'berkas' => [UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'), UploadedFile::fake()->image('besar.jpg')->size(5000)],
            'folder' => 'Rahasia',
        ])->assertSessionHasErrors(['berkas.0', 'berkas.1', 'folder']);
        $this->post(route('media.store'), ['folder' => 'Umum'])->assertSessionHasErrors('berkas');
        $this->assertSame(0, Media::count());
    }

    public function test_pemilih_json_dan_unggah_via_fetch(): void
    {
        $this->unggah(2, 'Artikel');
        $this->getJson(route('media.pilih', ['folder' => 'Artikel']))->assertOk()
            ->assertJsonPath('total', 2)->assertJsonStructure(['data' => [['id', 'judul', 'alt', 'url', 'url_relatif', 'ukuran', 'dimensi']], 'berikutnya']);

        $res = $this->postJson(route('media.store'), ['berkas' => [UploadedFile::fake()->image('baru.png')], 'folder' => 'Umum'])
            ->assertCreated()->assertJsonPath('data.0.judul', 'Baru');
        $this->assertStringStartsWith('/storage/media/', $res->json('data.0.url_relatif'));

        $this->postJson(route('media.store'), ['berkas' => [UploadedFile::fake()->create('x.txt', 1)], 'folder' => 'Umum'])->assertUnprocessable();
    }

    public function test_ubah_judul_alt_folder(): void
    {
        $this->unggah();
        $m = Media::first();
        $this->put(route('media.update', $m), ['judul' => 'Gotong Royong RT 03', 'alt' => 'Warga membersihkan saluran', 'folder' => 'Artikel'])
            ->assertSessionHas('sukses');
        $this->assertSame(['Gotong Royong RT 03', 'Warga membersihkan saluran', 'Artikel'], [$m->fresh()->judul, $m->fresh()->alt, $m->fresh()->folder]);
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
        $this->assertSame(['Artikel', 'Panen Raya Padi'], [$m->folder, $m->judul]);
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

    public function test_form_memuat_pemilih_dan_izin(): void
    {
        $this->get(route('artikel.create'))->assertOk()->assertSee('id="mediaPemilih"', false)->assertSee('Pilih dari Media Library');
        $this->get(route('halaman-statis.create'))->assertOk()->assertSee('id="mediaPemilih"', false);
        $this->get(route('pengaturan-web.edit'))->assertOk()->assertSee('id="mediaPemilih"', false);

        // Izin mengikuti modul Artikel
        $baca = $this->buatPengguna($this->buatPeran('Pembaca', ['artikel' => ['lihat']]));
        $this->actingAs($baca);
        $this->get(route('media.index'))->assertOk()->assertDontSee('Unggah Gambar</button>', false);
        $this->getJson(route('media.pilih'))->assertOk();
        $this->post(route('media.store'), ['folder' => 'Umum'])->assertForbidden();

        $lain = $this->buatPengguna($this->buatPeran('Lain', ['penduduk' => ['lihat']]));
        $this->actingAs($lain);
        $this->get(route('media.index'))->assertForbidden();
    }
}

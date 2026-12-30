<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\PerpustakaanBuku;
use App\Models\WebMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerpustakaanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function pdf(string $nama = 'buku.pdf', int $kb = 120): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $kb, 'application/pdf');
    }

    private function input(array $ubah = []): array
    {
        return array_merge([
            'judul' => 'Budidaya Padi Organik',
            'penulis' => 'Tim Penyuluh',
            'kategori' => 'Pertanian & Peternakan',
            'tahun' => 2025,
            'deskripsi' => 'Panduan praktis menanam padi organik.',
            'status' => 'Terbit',
        ], $ubah);
    }

    /** Unggah dari komputer lewat jendela pilihan → id media. */
    private function unggah(UploadedFile $file, string $folder = 'PDF'): int
    {
        return $this->postJson(route('perpustakaan.media.unggah'), ['berkas' => [$file], 'folder' => $folder])
            ->assertCreated()->json('data.0.id');
    }

    private function buatBuku(array $ubah = []): PerpustakaanBuku
    {
        $ubah += ['file_media' => $this->unggah($this->pdf())];
        $this->post(route('perpustakaan.store'), $this->input($ubah))->assertSessionHasNoErrors();

        return PerpustakaanBuku::latest('id')->firstOrFail();
    }

    public function test_unggah_dari_komputer_tersimpan_di_library_lalu_dipakai_buku(): void
    {
        $this->get(route('perpustakaan.index'))->assertOk()->assertSee('Perpustakaan <span>Digital</span>', false);
        $this->get(route('perpustakaan.create'))->assertOk()->assertSee('Pilih dari Media')
            ->assertSee(route('perpustakaan.media.unggah'), false)->assertDontSee('type="file" class="form-control', false);

        // 3 MB: di atas batas unggah Media & Library biasa (2 MB), di bawah batas buku
        $pdf = $this->unggah($this->pdf('padi.pdf', 3000));
        $sampul = $this->unggah(UploadedFile::fake()->image('sampul.jpg'), 'Gambar');
        $this->getJson(route('perpustakaan.media', ['jenis' => 'pdf']))->assertOk()->assertJsonPath('total', 1);

        $buku = $this->buatBuku(['file_media' => $pdf, 'sampul_media' => $sampul]);

        $this->assertSame('budidaya-padi-organik', $buku->slug);
        $this->assertSame('padi.pdf', $buku->file_nama_asli);
        $this->assertSame(Media::find($pdf)->path, $buku->file_pdf);
        $this->assertSame(Media::find($sampul)->path, $buku->sampul);
        Storage::disk('public')->assertExists($buku->file_pdf);
        $this->assertNotEmpty(Media::find($pdf)->pemakaian());

        $this->get(route('perpustakaan.index'))->assertSee('Budidaya Padi Organik');
        $this->get(route('perpustakaan.edit', $buku))->assertOk()->assertSee('padi.pdf');
        $this->get(route('perpustakaan.berkas', $buku))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('budidaya-padi-organik-2', $this->buatBuku()->slug);
    }

    public function test_validasi_berkas_dari_library(): void
    {
        $gambar = $this->unggah(UploadedFile::fake()->image('foto.jpg'), 'Gambar');
        $pdf = $this->unggah($this->pdf('dari-pustaka.pdf'));

        $this->post(route('perpustakaan.store'), $this->input())->assertSessionHasErrors('file_media');
        $this->post(route('perpustakaan.store'), $this->input(['file_media' => $gambar]))->assertSessionHasErrors('file_media');
        $this->post(route('perpustakaan.store'), $this->input(['file_media' => $pdf, 'sampul_media' => $pdf]))->assertSessionHasErrors('sampul_media');
        $this->assertSame(0, PerpustakaanBuku::count());

        $this->postJson(route('perpustakaan.media.unggah'), ['berkas' => [UploadedFile::fake()->create('a.docx', 10)], 'folder' => 'PDF'])->assertStatus(422);
        $this->postJson(route('perpustakaan.media.unggah'), ['berkas' => [$this->pdf('besar.pdf', PerpustakaanBuku::maksUnggahKb() + 100)], 'folder' => 'PDF'])->assertStatus(422);
        $this->assertSame(2, Media::count());

        $buku = $this->buatBuku(['file_media' => $pdf, 'sampul_media' => $gambar]);
        $path = $buku->file_pdf;

        // Ubah tanpa memilih ulang: PDF lama dipertahankan, sampul bisa dilepas
        $this->put(route('perpustakaan.update', $buku), $this->input(['judul' => 'Padi Organik Edisi 2', 'hapus_sampul' => '1']))->assertSessionHasNoErrors();
        $buku->refresh();
        $this->assertSame($path, $buku->file_pdf);
        $this->assertNull($buku->sampul);
        $this->assertSame('padi-organik-edisi-2', $buku->slug);

        // Hapus buku tidak menghapus berkas di library
        $this->delete(route('perpustakaan.destroy', $buku))->assertRedirect(route('perpustakaan.index'));
        $this->assertModelMissing($buku);
        $this->assertModelExists(Media::find($pdf));
        Storage::disk('public')->assertExists($path);
    }

    public function test_web_publik_katalog_baca_unduh_dan_draf_tersembunyi(): void
    {
        $buku = $this->buatBuku();
        $draf = $this->buatBuku(['judul' => 'Naskah Rahasia', 'status' => 'Draf']);
        auth()->logout();

        $this->get(route('web.perpustakaan'))->assertOk()->assertSee('Budidaya Padi Organik')->assertDontSee('Naskah Rahasia');
        $this->get(route('web.perpustakaan', ['q' => 'penyuluh']))->assertSee('Budidaya Padi Organik');
        $this->get(route('web.perpustakaan', ['kategori' => 'Agama']))->assertDontSee('Budidaya Padi Organik');
        $this->get(route('web.perpustakaan.detail', $buku->slug))->assertOk()->assertSee('Baca Online')->assertSee('Unduh PDF');
        $this->get(route('web.perpustakaan.baca', $buku->slug))->assertOk()->assertSee('ppKanvas', false);
        $this->get(route('web.perpustakaan.berkas', $buku->slug))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(0, $buku->fresh()->diunduh);
        $this->get(route('web.perpustakaan.berkas', ['slug' => $buku->slug, 'unduh' => 1]))->assertOk()->assertDownload($buku->slug.'.pdf');

        $this->assertSame(1, $buku->fresh()->dibaca);
        $this->assertSame(1, $buku->fresh()->diunduh);
        $this->assertEquals($buku->updated_at, $buku->fresh()->updated_at);

        foreach (['detail', 'baca', 'berkas'] as $r) {
            $this->get(route("web.perpustakaan.{$r}", $draf->slug))->assertNotFound();
        }
    }

    public function test_hak_akses_dan_menu_navbar(): void
    {
        $this->post(route('menu-web.store'), ['judul' => 'Perpustakaan', 'tipe_tautan' => WebMenu::PERPUSTAKAAN, 'status' => 'Aktif'])
            ->assertSessionHasNoErrors();
        $menu = WebMenu::where('judul', 'Perpustakaan')->firstOrFail();
        $this->assertSame('/perpustakaan', $menu->target);
        $this->assertTrue($menu->di_tab_baru);
        $this->assertSame(url('/perpustakaan'), $menu->href);
        $this->get(route('web.beranda'))->assertSee('href="'.url('/perpustakaan').'" target=_blank', false);

        $tanpa = $this->buatPeran('Tanpa Pustaka', ['penduduk' => ['lihat']]);
        $this->actingAs($this->buatPengguna($tanpa, ['username' => 'op1']));
        $this->get(route('perpustakaan.index'))->assertForbidden();

        $lihat = $this->buatPeran('Pustaka Lihat', ['perpustakaan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'op2']));
        $this->get(route('perpustakaan.index'))->assertOk()->assertDontSee('Tambah Buku');
        $this->post(route('perpustakaan.store'), $this->input())->assertForbidden();
        // jendela library: lihat daftar boleh, unggah butuh izin tambah — tanpa perlu izin Artikel
        $this->getJson(route('perpustakaan.media'))->assertOk();
        $this->postJson(route('perpustakaan.media.unggah'), ['berkas' => [$this->pdf()], 'folder' => 'PDF'])->assertForbidden();
    }
}

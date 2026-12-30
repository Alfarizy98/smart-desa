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

    private function buatBuku(array $ubah = []): PerpustakaanBuku
    {
        $this->post(route('perpustakaan.store'), $this->input($ubah + ['file_pdf' => $this->pdf()]))->assertSessionHasNoErrors();

        return PerpustakaanBuku::latest('id')->firstOrFail();
    }

    public function test_tambah_buku_dengan_unggahan_masuk_media_library(): void
    {
        $this->get(route('perpustakaan.index'))->assertOk()->assertSee('Perpustakaan <span>Digital</span>', false);
        $this->get(route('perpustakaan.create'))->assertOk()->assertSee('Pilih PDF dari Media');

        $buku = $this->buatBuku(['file_pdf' => $this->pdf('padi.pdf', 3000), 'sampul' => UploadedFile::fake()->image('sampul.jpg')]);

        $this->assertSame('budidaya-padi-organik', $buku->slug);
        $this->assertSame('padi.pdf', $buku->file_nama_asli);
        Storage::disk('public')->assertExists($buku->file_pdf);
        Storage::disk('public')->assertExists($buku->sampul);
        $this->assertTrue(Media::where('path', $buku->file_pdf)->first()->isPdf());
        $this->assertNotEmpty(Media::where('path', $buku->file_pdf)->first()->pemakaian());

        $this->get(route('perpustakaan.index'))->assertSee('Budidaya Padi Organik');
        $this->get(route('perpustakaan.berkas', $buku))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('budidaya-padi-organik-2', $this->buatBuku()->slug);
    }

    public function test_pilih_pdf_dari_library_dan_validasi_berkas(): void
    {
        $gambar = Media::simpanUnggahan(UploadedFile::fake()->image('foto.jpg'), 'Gambar');
        $pdf = Media::simpanUnggahan($this->pdf('dari-pustaka.pdf'), 'PDF');

        $this->post(route('perpustakaan.store'), $this->input())->assertSessionHasErrors('file_pdf');
        $this->post(route('perpustakaan.store'), $this->input(['file_media' => $gambar->id]))->assertSessionHasErrors('file_media');
        $this->post(route('perpustakaan.store'), $this->input(['file_pdf' => UploadedFile::fake()->image('x.jpg')]))->assertSessionHasErrors('file_pdf');
        $this->assertSame(0, PerpustakaanBuku::count());

        $this->post(route('perpustakaan.store'), $this->input(['file_media' => $pdf->id]))->assertSessionHasNoErrors();
        $buku = PerpustakaanBuku::firstOrFail();
        $this->assertSame($pdf->path, $buku->file_pdf);

        // Ubah tanpa berkas baru: PDF lama dipertahankan
        $this->put(route('perpustakaan.update', $buku), $this->input(['judul' => 'Padi Organik Edisi 2']))->assertSessionHasNoErrors();
        $buku->refresh();
        $this->assertSame($pdf->path, $buku->file_pdf);
        $this->assertSame('padi-organik-edisi-2', $buku->slug);

        // Hapus buku tidak menghapus berkas di library
        $this->delete(route('perpustakaan.destroy', $buku))->assertRedirect(route('perpustakaan.index'));
        $this->assertModelMissing($buku);
        $this->assertModelExists($pdf);
        Storage::disk('public')->assertExists($pdf->path);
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
        $this->assertSame('/perpustakaan', WebMenu::where('judul', 'Perpustakaan')->value('target'));

        $tanpa = $this->buatPeran('Tanpa Pustaka', ['penduduk' => ['lihat']]);
        $this->actingAs($this->buatPengguna($tanpa, ['username' => 'op1']));
        $this->get(route('perpustakaan.index'))->assertForbidden();

        $lihat = $this->buatPeran('Pustaka Lihat', ['perpustakaan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'op2']));
        $this->get(route('perpustakaan.index'))->assertOk()->assertDontSee('Tambah Buku');
        $this->post(route('perpustakaan.store'), $this->input(['file_pdf' => $this->pdf()]))->assertForbidden();
    }
}

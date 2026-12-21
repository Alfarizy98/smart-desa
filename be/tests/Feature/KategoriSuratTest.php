<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriSuratTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_kategori_surat_di_pengaturan(): void
    {
        $this->get(route('kategori-surat.index'))->assertOk()
            ->assertSee('Kategori <span>Surat</span>', false)
            ->assertSee('Surat Keterangan')
            ->assertSee('Surat Pengantar');

        $this->post(route('kategori-surat.store'), [
            'nama' => 'Surat Rekomendasi',
            'deskripsi' => 'Rekomendasi pendidikan dan usaha',
            'urutan' => 5,
            'status' => 'Aktif',
        ])->assertRedirect(route('kategori-surat.index'))->assertSessionHas('sukses');

        $kat = KategoriSurat::where('nama', 'Surat Rekomendasi')->firstOrFail();

        $this->put(route('kategori-surat.update', $kat), [
            'nama' => 'Rekomendasi & Izin',
            'deskripsi' => 'Diperbarui',
            'urutan' => 2,
            'status' => 'Aktif',
        ])->assertRedirect(route('kategori-surat.index'))->assertSessionHas('sukses');

        $this->assertSame('Rekomendasi & Izin', $kat->fresh()->nama);

        // Kaitkan jenis surat ke kategori lalu pastikan hapus kategori tidak menghapus suratnya
        $jenis = JenisSurat::create([
            'nama' => 'Surat Rekomendasi Beasiswa',
            'kode_klasifikasi' => '422',
            'kategori_surat_id' => $kat->id,
            'sumber' => JenisSurat::KUSTOM,
            'aktif' => true,
            'template_html' => '<p>Isi surat</p>',
        ]);

        $this->delete(route('kategori-surat.destroy', $kat))
            ->assertRedirect(route('kategori-surat.index'))->assertSessionHas('sukses');

        $this->assertModelMissing($kat);
        $this->assertNull($jenis->fresh()->kategori_surat_id);
    }

    public function test_cetak_surat_mengelompokkan_surat_per_kategori(): void
    {
        $kat = KategoriSurat::where('nama', 'Surat Keterangan')->firstOrFail();
        JenisSurat::create([
            'nama' => 'Surat Keterangan Penghasilan',
            'kode_klasifikasi' => '470/SKP',
            'kategori_surat_id' => $kat->id,
            'sumber' => JenisSurat::KUSTOM,
            'aktif' => true,
            'template_html' => '<p>Isi</p>',
        ]);

        $this->get(route('cetak-surat.index'))->assertOk()
            ->assertSee('data-cat-card', false)
            ->assertSee('Surat Keterangan')
            ->assertSee('Surat Keterangan Penghasilan')
            ->assertSee('Atur Kategori');

        // Filter di Pengaturan Surat berdasarkan kategori
        $this->get(route('jenis-surat.index', ['kategori' => $kat->id]))->assertOk()
            ->assertSee('Surat Keterangan Penghasilan');
    }
}

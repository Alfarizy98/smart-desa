<?php

namespace Tests\Feature;

use App\Models\IdentitasDesa;
use App\Models\Media;
use App\Models\WebSection;
use Database\Seeders\AplikasiWebSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Aplikasi Web → Section Beranda: urutan, aktif, isi tiap section, dan tampilannya di web publik. */
class WebSectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AplikasiWebSeeder::class);
    }

    private function urutanSekarang(): array
    {
        return WebSection::query()->urut()->pluck('kunci')->all();
    }

    /** Posisi id section di HTML beranda (urutan tampil). */
    private function posisi(string $html, array $kunci): array
    {
        return collect($kunci)->mapWithKeys(fn ($k) => [$k => strpos($html, 'id="sec-'.$k.'"')])->all();
    }

    public function test_bawaan_semua_section_aktif_kecuali_umkm(): void
    {
        $semua = ['kabar', 'tentang', 'aparatur', 'artikel', 'galeri', 'peta', 'apbdes', 'umkm'];
        $this->assertSame($semua, $this->urutanSekarang());
        // UMKM punya halaman sendiri (/umkm) lewat menu navbar
        $tampil = array_values(array_diff($semua, ['umkm']));
        $this->assertSame($tampil, WebSection::tampil()->pluck('kunci')->all());

        // Section aktif tetap dirender di beranda (pakai data dummy bila belum diisi)
        $html = $this->get('/')->assertOk()->getContent();
        foreach ($tampil as $k) {
            $this->assertStringContainsString('id="sec-'.$k.'"', $html);
        }
        $this->assertStringNotContainsString('id="sec-umkm"', $html);

        $this->get(route('section-beranda.index'))->assertOk()
            ->assertSee('Susunan Halaman Depan')->assertSee('Transparansi APBDes')->assertSee('Produk UMKM')
            ->assertSee(route('section-beranda.edit', 'umkm'), false);
        foreach (array_keys(WebSection::JENIS) as $k) {
            $this->get(route('section-beranda.edit', $k))->assertOk()->assertSee('Isi Section');
        }
        $this->get(route('section-beranda.edit', 'hero'))->assertNotFound();
    }

    public function test_urutan_dan_aktif_mengubah_beranda(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $p = $this->posisi($html, ['kabar', 'tentang', 'artikel']);
        $this->assertTrue($p['kabar'] < $p['tentang'] && $p['tentang'] < $p['artikel']);

        $urutan = ['artikel', 'kabar', 'tentang', 'aparatur', 'galeri', 'peta', 'apbdes', 'umkm'];
        $this->put(route('section-beranda.simpan'), ['urutan' => $urutan, 'aktif' => ['artikel', 'kabar']])
            ->assertRedirect(route('section-beranda.index'))->assertSessionHas('sukses');
        $this->assertSame($urutan, $this->urutanSekarang());

        $html = $this->get('/')->getContent();
        $p = $this->posisi($html, ['artikel', 'kabar']);
        $this->assertTrue($p['artikel'] < $p['kabar']);
        $this->assertStringNotContainsString('id="sec-tentang"', $html);
        $this->assertStringNotContainsString('id="sec-aparatur"', $html);

        // Daftar urutan harus lengkap & unik
        $this->put(route('section-beranda.simpan'), ['urutan' => ['kabar', 'kabar']])->assertSessionHasErrors('urutan');
        $this->put(route('section-beranda.simpan'), ['urutan' => [...array_slice($urutan, 0, 7), 'hero']])->assertSessionHasErrors('urutan.7');
    }

    public function test_judul_alis_deskripsi_dan_jumlah_berita(): void
    {
        $this->put(route('section-beranda.update', 'kabar'), [
            'aktif' => '1', 'judul' => 'Warta Sukamaju', 'alis' => 'Kabar Terkini', 'deskripsi' => 'Kabar terbaru dari kantor desa.', 'jumlah' => 3,
        ])->assertRedirect(route('section-beranda.index'))->assertSessionHas('sukses');

        $s = WebSection::where('kunci', 'kabar')->first();
        $this->assertSame(['jumlah' => 3], $s->opsi);
        $r = $this->get('/')->assertSee('Warta Sukamaju')->assertSee('Kabar Terkini')->assertSee('Kabar terbaru dari kantor desa.');
        $this->assertCount(3, $r->viewData('data')['kabar']['terbaru']);

        // Judul kosong → bawaan; jumlah di luar pilihan ditolak
        $this->put(route('section-beranda.update', 'artikel'), ['aktif' => '1', 'jumlah' => 10])->assertSessionHas('sukses');
        $this->get('/')->assertSee('Berita Desa');
        $this->put(route('section-beranda.update', 'artikel'), ['aktif' => '1', 'jumlah' => 7])->assertSessionHasErrors('jumlah');
        $this->put(route('section-beranda.update', 'kabar'), ['aktif' => '1', 'jumlah' => 20, 'judul' => str_repeat('x', 121)])->assertSessionHasErrors(['jumlah', 'judul']);
    }

    public function test_apbdes_menyimpan_angka_dan_tampil_ringkasan(): void
    {
        // Kosong → tetap dirender dengan data dummy
        $this->put(route('section-beranda.update', 'apbdes'), ['aktif' => '1'])->assertSessionHas('sukses');
        $this->get('/')->assertSee('id="sec-apbdes"', false)->assertSee('Dana Desa (DD)');

        $this->put(route('section-beranda.update', 'apbdes'), [
            'aktif' => '1', 'tahun' => 2026, 'sumber' => 'Perdes APBDes 2026',
            'pendapatan' => [
                ['uraian' => 'Dana Desa', 'anggaran' => '1.000.000.000', 'realisasi' => '750.000.000'],
                ['uraian' => 'Alokasi Dana Desa', 'anggaran' => '500.000.000', 'realisasi' => ''],
                ['uraian' => '', 'anggaran' => '', 'realisasi' => ''], // baris kosong dibuang
            ],
            'belanja' => [['uraian' => 'Bidang Pembangunan', 'anggaran' => 'Rp 1.200.000.000', 'realisasi' => '600000000']],
        ])->assertSessionHas('sukses');

        $s = WebSection::where('kunci', 'apbdes')->first();
        $this->assertSame([
            ['uraian' => 'Dana Desa', 'anggaran' => 1000000000, 'realisasi' => 750000000],
            ['uraian' => 'Alokasi Dana Desa', 'anggaran' => 500000000, 'realisasi' => null],
        ], $s->opsi['pendapatan']);
        $rk = $s->rekapApbdes();
        $this->assertSame(1500000000.0, $rk['pendapatan']['anggaran']);
        $this->assertEquals(50, $rk['pendapatan']['persen']);
        $this->assertEquals(300000000, $rk['selisih']);

        $this->get('/')->assertSee('id="sec-apbdes"', false)->assertSee('Transparansi APBDes 2026')
            ->assertSee('Rp 1,5 M')->assertSee('Surplus')->assertSee('Realisasi belum dilaporkan')->assertSee('Perdes APBDes 2026');

        // Uraian & anggaran wajib per baris
        $this->put(route('section-beranda.update', 'apbdes'), ['aktif' => '1', 'belanja' => [['uraian' => '', 'anggaran' => '', 'realisasi' => '5']]])
            ->assertSessionHasErrors(['belanja.0.uraian', 'belanja.0.anggaran']);
    }

    public function test_umkm_gambar_dari_media_library_dan_tombol_whatsapp(): void
    {
        Storage::fake('public');
        $m = Media::simpanUnggahan(UploadedFile::fake()->image('keripik.jpg', 800, 600), 'Gambar', null, 'Keripik');

        $this->put(route('section-beranda.update', 'umkm'), ['aktif' => '1', 'item' => [
            ['nama' => 'Keripik Singkong', 'pemilik' => 'Bu Siti', 'kategori' => 'Kuliner', 'harga' => 'Rp 15.000', 'wa' => '0812-3456-7890', 'gambar' => $m->path, 'deskripsi' => 'Renyah'],
            ['nama' => '', 'pemilik' => '', 'kategori' => '', 'harga' => '', 'wa' => '', 'gambar' => '', 'deskripsi' => ''], // kosong dibuang
        ]])->assertSessionHas('sukses');

        $this->get('/')->assertSee('id="sec-umkm"', false)->assertSee('Keripik Singkong')->assertSee('Bu Siti')
            ->assertSee('https://wa.me/6281234567890?text=', false)->assertSee('storage/'.$m->path, false);

        // Media yang dipakai produk tercatat (tidak boleh dihapus sembarangan)
        $this->assertContains('Produk UMKM "Keripik Singkong"', $m->pemakaian());

        // Gambar bukan dari Media Library / WA tidak valid / nama kosong → ditolak
        $this->put(route('section-beranda.update', 'umkm'), ['aktif' => '1', 'item' => [
            ['nama' => 'Batik', 'gambar' => 'https://contoh.id/x.jpg', 'wa' => 'abc'],
            ['nama' => '', 'kategori' => 'Kerajinan'],
        ]])->assertSessionHasErrors(['item.0.gambar', 'item.0.wa', 'item.1.nama']);
    }

    public function test_galeri_dan_peta(): void
    {
        Storage::fake('public');
        // Galeri tanpa foto → tetap dirender dengan data dummy
        $this->put(route('section-beranda.update', 'galeri'), ['aktif' => '1', 'folder' => 'Gambar', 'jumlah' => 4]);
        $this->get('/')->assertSee('id="sec-galeri"', false)->assertSee('Musyawarah Perencanaan Pembangunan Desa');
        foreach (['a', 'b', 'c'] as $n) {
            Media::simpanUnggahan(UploadedFile::fake()->image("{$n}.jpg"), 'Gambar', null, "Kegiatan {$n}");
        }
        Media::simpanUnggahan(UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'), 'PDF', null, 'Dokumen PDF');
        $r = $this->get('/')->assertSee('id="sec-galeri"', false)->assertSee('data-galeri', false)->assertSee('Kegiatan c')->assertDontSee('Dokumen PDF');
        $this->assertCount(3, $r->viewData('data')['galeri']['foto']);

        // Peta: koordinat dari Identitas Desa + rekap wilayah
        IdentitasDesa::query()->updateOrCreate([], ['nama_desa' => 'Sukamaju', 'kode_desa' => '3203', 'latitude' => -7.1234567, 'longitude' => 107.1234567]);
        $this->put(route('section-beranda.update', 'peta'), ['aktif' => '1', 'zoom' => 'dekat', 'tampil_wilayah' => '1'])->assertSessionHas('sukses');
        $this->get('/')->assertSee('id="sec-peta"', false)->assertSee('data-lat="-7.1234567"', false)->assertSee('assets/js/peta.js', false)
            ->assertSee(route('web.peta'), false)->assertDontSee('openstreetmap.org/?mlat', false)
            ->assertSee('openstreetmap.org/export/embed.html', false)->assertSee('marker=-7.1234567', false);
        $this->get(route('web.peta'))->assertOk()->assertSee('data-lat="-7.1234567"', false)->assertSee('Kantor Desa Sukamaju');
        $this->put(route('section-beranda.update', 'peta'), ['aktif' => '1', 'zoom' => 'sangat-dekat'])->assertSessionHasErrors('zoom');
    }

    public function test_izin_modul_menu_web(): void
    {
        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Lihat Web', ['web_menu' => ['lihat']])));
        $this->get(route('section-beranda.index'))->assertOk()->assertDontSee('Simpan Susunan')->assertSee('Tampil');
        $this->put(route('section-beranda.simpan'), ['urutan' => array_keys(WebSection::JENIS)])->assertForbidden();
        $this->get(route('section-beranda.edit', 'kabar'))->assertForbidden();
        $this->put(route('section-beranda.update', 'kabar'), ['jumlah' => 5])->assertForbidden();

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Penduduk', ['penduduk' => ['lihat']])));
        $this->get(route('section-beranda.index'))->assertForbidden();
    }
}

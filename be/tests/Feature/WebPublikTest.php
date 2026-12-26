<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\HalamanStatis;
use App\Models\PengaturanWeb;
use App\Models\WebMenu;
use App\Support\HtmlBersih;
use Database\Seeders\AplikasiWebSeeder;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Situs publik (tanpa login): beranda, berita, kategori, artikel, halaman statis + sanitasi HTML. */
class WebPublikTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([IdentitasDesaSeeder::class, AplikasiWebSeeder::class]);
    }

    public function test_beranda_publik_tanpa_login(): void
    {
        WebMenu::create(['judul' => 'Situs Luar', 'tipe_tautan' => WebMenu::LUAR, 'target' => 'https://contoh.example.id', 'buka_tab_baru' => true, 'urutan' => 9, 'status' => 'Aktif']);
        $res = $this->get('/')->assertOk()
            ->assertSee('Sukamaju')
            ->assertSee('Berita &amp; Pengumuman', false)
            ->assertSee('Musyawarah Desa Bahas APBDes 2026')
            ->assertDontSee(route('login'), false)   // tanpa tautan login di situs publik
            ->assertDontSee('Peringatan HUT RI ke-81');   // draf tidak tampil

        // Navbar dari web_menu: aktif saja, submenu di dropdown, tautan luar tab baru
        $res->assertSee('Profil Desa')->assertSee('Sejarah Desa')
            ->assertSee('href="https://contoh.example.id" target=_blank rel=noopener', false)
            ->assertDontSee('class="nav-link " href="'.url('/halaman/galeri').'"', false);

        // Sekilas info dari pengaturan
        foreach (PengaturanWeb::ambil()->daftarInfo() as $baris) {
            $res->assertSee($baris);
        }
    }

    public function test_daftar_berita_dibuka_di_tab_baru(): void
    {
        $induk = WebMenu::create(['judul' => 'Informasi', 'tipe_tautan' => WebMenu::TANPA, 'target' => '#', 'urutan' => 8, 'status' => 'Aktif']);
        WebMenu::create(['judul' => 'Kabar', 'tipe_tautan' => WebMenu::KATEGORI, 'target' => '/kategori/berita', 'induk_id' => $induk->id, 'urutan' => 1, 'status' => 'Aktif']);

        $html = $this->get('/')->assertOk()
            ->assertSee('class="dropdown-item " href="'.url('/kategori/berita').'" target=_blank rel=noopener', false)
            ->assertDontSee('href="'.url('/halaman/kontak').'" target=_blank', false)->getContent();
        preg_match_all('~<a [^>]*>Lihat Semua Berita~', $html, $tombol);
        $this->assertNotEmpty($tombol[0]);
        foreach ($tombol[0] as $t) {
            $this->assertStringContainsString('href="'.route('web.berita').'"', $t);
            $this->assertStringContainsString('target="_blank"', $t);
        }
    }

    public function test_section_berita_slide_dengan_dropdown_kategori(): void
    {
        $res = $this->get('/')->assertOk()->assertSee('data-berita-kategori', false)
            ->assertSee('data-url="'.route('web.kategori', 'pengumuman').'"', false);
        $d = $res->viewData('data')['artikel'];
        $this->assertCount(8, $d['terbaru']);
        $this->assertSame($d['grid']->pluck('id')->unique()->count(), $d['grid']->count());
        // Tiap kategori tayang punya kartu, termasuk yang tidak masuk 8 terbaru
        $this->assertEqualsCanonicalizing(Artikel::tayang()->distinct()->pluck('kategori_id')->all(), $d['grid']->pluck('kategori_id')->unique()->values()->all());
        $this->assertSame($d['terbaru']->pluck('id')->all(), $d['grid']->whereIn('id', $d['terbaru']->pluck('id'))->pluck('id')->values()->all());
    }

    public function test_umkm_lewat_menu_navbar_bukan_beranda(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="sec-umkm"', false)
            ->assertSeeInOrder(['href="'.url('/umkm').'"', 'target=_blank rel=noopener'], false);
        $this->get('/umkm')->assertOk()->assertSee('Belum ada produk UMKM.');

        \App\Models\WebSection::where('kunci', 'umkm')->first()->update(['opsi' => ['item' => [['nama' => 'Kopi Desa', 'harga' => 'Rp 35.000', 'wa' => '081234567890']]]]);
        $this->get(route('web.umkm'))->assertOk()->assertSee('Kopi Desa')->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_admin_dan_tamu(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get(route('artikel.index'))->assertRedirect(route('login'));
    }

    public function test_daftar_berita_hanya_tayang_dan_kategori_aktif(): void
    {
        $res = $this->get(route('web.berita'))->assertOk();
        $this->assertSame(11, $res->viewData('artikel')->total());   // 13 terbit − 2 kategori nonaktif
        $res->assertDontSee('Potensi Wisata Curug');

        $this->get(route('web.kategori', 'pengumuman'))->assertOk()->assertSee('Jadwal Posyandu');
        $this->get(route('web.kategori', 'potensi-desa'))->assertNotFound();

        $cari = $this->get(route('web.berita', ['q' => 'rabies']))->assertOk();
        $this->assertSame(1, $cari->viewData('artikel')->total());
    }

    public function test_artikel_detail_menghitung_kunjungan_sekali_per_sesi(): void
    {
        $a = Artikel::where('slug', 'musyawarah-desa-bahas-apbdes-2026')->first();
        $awal = $a->dilihat;

        $this->get(route('web.artikel', $a->slug))->assertOk()
            ->assertSee($a->judul)->assertSee('Bagikan Berita')->assertSee('Berita Terkait');
        $this->get(route('web.artikel', $a->slug))->assertOk();
        $this->assertSame($awal + 1, $a->fresh()->dilihat);
    }

    public function test_artikel_draf_terjadwal_atau_kategori_nonaktif_404(): void
    {
        $this->get(route('web.artikel', 'sejarah-singkat-desa-sukamaju'))->assertNotFound();
        $this->get(route('web.artikel', 'potensi-wisata-curug-cibeureum-mulai-ditata'))->assertNotFound();

        $a = Artikel::where('slug', 'jadwal-posyandu-bulan-agustus-2026')->first();
        $a->update(['tanggal_terbit' => now()->addDays(3)]);
        $this->get(route('web.artikel', $a->slug))->assertNotFound();
        $this->get(route('web.artikel', 'tidak-ada'))->assertNotFound();
    }

    public function test_halaman_statis_publik(): void
    {
        $this->get(route('web.halaman', 'profil-desa'))->assertOk()->assertSee('Profil Desa');
        HalamanStatis::where('slug', 'kontak')->update(['status' => 'Draf']);
        $this->get(route('web.halaman', 'kontak'))->assertNotFound();
    }

    public function test_bagian_beranda_mengikuti_pengaturan(): void
    {
        PengaturanWeb::query()->first()->update(['tampil_statistik' => false, 'sekilas_info' => null]);
        $this->get('/')->assertOk()->assertDontSee('Statistik Desa')->assertDontSee('Sekilas Info');
    }

    public function test_menu_nonaktif_tidak_tampil_di_navbar(): void
    {
        WebMenu::where('judul', 'Kontak')->update(['status' => 'Nonaktif']);
        $this->assertNotContains('Kontak', WebMenu::navbar()->pluck('judul'));
    }

    public function test_html_bersih_menolak_xss(): void
    {
        $kotor = '<p style="color:red;background:url(javascript:x)" onmouseover="x()">Halo</p>'
            .'<script>alert(1)</script><iframe src="https://evil"></iframe><style>body{}</style>'
            .'<a href="javascript:alert(1)">a</a><a href="https://desa.id" target="_blank">b</a>'
            .'<img src="x" onerror="alert(1)"><img src="data:image/svg+xml;base64,PHN2Zz4=">'
            .'<svg><script>1</script></svg><custom>teks</custom>';
        $bersih = HtmlBersih::bersihkan($kotor);

        foreach (['<script', 'onmouseover', 'onerror', '<iframe', '<style', 'javascript:', 'url(', '<svg', 'image/svg', '<custom'] as $x) {
            $this->assertStringNotContainsStringIgnoringCase($x, $bersih, "lolos: {$x}");
        }
        $this->assertStringContainsString('color:red', str_replace(' ', '', $bersih));
        $this->assertStringContainsString('rel="noopener noreferrer"', $bersih);
        $this->assertStringContainsString('teks', $bersih);
        $this->assertSame('', HtmlBersih::bersihkan(null));
    }
}

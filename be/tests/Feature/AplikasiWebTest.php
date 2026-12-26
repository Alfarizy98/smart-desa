<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Models\PengaturanWeb;
use App\Models\WebMenu;
use Database\Seeders\AplikasiWebSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Modul Aplikasi Web (admin): artikel, kategori, halaman statis, menu navbar, pengaturan web. */
class AplikasiWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AplikasiWebSeeder::class);
    }

    private function kat(string $slug): ArtikelKategori
    {
        return ArtikelKategori::where('slug', $slug)->firstOrFail();
    }

    private function dataArtikel(array $ubah = []): array
    {
        return $ubah + [
            'judul' => 'Gotong Royong Perbaikan Jembatan',
            'slug' => '',
            'kategori_id' => $this->kat('kegiatan')->id,
            'penulis' => 'Admin Uji',
            'tanggal_terbit' => '2026-12-01',
            'status' => 'Terbit',
            'ringkasan' => 'Warga memperbaiki jembatan bersama.',
            'isi' => '<p>Warga <strong>bergotong royong</strong>.</p>',
        ];
    }

    public function test_seeder_sesuai_json(): void
    {
        foreach (['artikel', 'artikel-kategori', 'web-menu', 'halaman-statis'] as $f) {
            $this->assertFileEquals(base_path("../assets/data/{$f}.json"), database_path("seeders/data/{$f}.json"), "{$f}.json beda dengan FE");
        }
        $this->assertSame(['total' => 16, 'terbit' => 13, 'draf' => 3], array_intersect_key(Artikel::stats(), array_flip(['total', 'terbit', 'draf'])));
        $this->assertSame(4, ArtikelKategori::count());
        $this->assertSame(7, HalamanStatis::count());
        $this->assertSame(12, WebMenu::count());
        $this->assertSame('Profil Desa', WebMenu::where('judul', 'Sejarah Desa')->first()->induk->judul);
        $this->assertSame(1, PengaturanWeb::count());
    }

    public function test_semua_halaman_admin_tampil(): void
    {
        $a = Artikel::first();
        $h = HalamanStatis::first();
        foreach ([
            route('artikel.index'), route('artikel.create'), route('artikel.edit', $a),
            route('kategori-artikel.index'), route('halaman-statis.index'), route('halaman-statis.create'),
            route('halaman-statis.edit', $h), route('menu-web.index'), route('menu-web.submenu', WebMenu::where('judul', 'Layanan')->first()), route('pengaturan-web.edit'),
        ] as $url) {
            $this->get($url)->assertOk()->assertSee(route('web.beranda'), false);
        }
    }

    public function test_menu_bertingkat_halaman_submenu_kunci_dan_tanpa_tautan(): void
    {
        $profil = WebMenu::where('judul', 'Profil Desa')->first();

        // Halaman utama hanya menu utama; submenu di halaman Sub Menu induknya
        $utama = $this->get(route('menu-web.index'))->assertOk()
            ->assertSee(route('menu-web.submenu', $profil), false)->viewData('menu');
        $this->assertTrue($utama->every(fn ($m) => $m->induk_id === null));
        $sub = $this->get(route('menu-web.submenu', $profil))->assertOk()
            ->assertSee('Submenu')->assertSee('Sejarah Desa')->viewData('menu');
        $this->assertSame(['Sejarah Desa', 'Visi & Misi', 'Struktur Organisasi'], $sub->pluck('judul')->all());
        $this->get(route('menu-web.submenu', WebMenu::where('judul', 'Sejarah Desa')->first()))->assertNotFound();

        // Tambah submenu dari halaman Sub Menu → kembali ke halaman itu
        $this->post(route('menu-web.store'), [
            'judul' => 'Peta Desa', 'tipe_tautan' => WebMenu::LUAR, 'url_luar' => 'https://peta.example.id',
            'induk_id' => $profil->id, 'status' => 'Aktif', '_modal' => 'tambah',
        ])->assertRedirect(route('menu-web.submenu', $profil));

        // Kunci / buka
        $sejarah = WebMenu::where('judul', 'Sejarah Desa')->first();
        $this->put(route('menu-web.status', $sejarah))->assertSessionHas('sukses');
        $this->assertSame('Nonaktif', $sejarah->fresh()->status);
        $this->assertNotContains('Sejarah Desa', WebMenu::navbar()->firstWhere('id', $profil->id)->anak->pluck('judul'));
        $this->put(route('menu-web.status', $sejarah));
        $this->assertSame('Aktif', $sejarah->fresh()->status);

        // Menu utama "Tanpa Tautan": target '#', tetap tampil di navbar walau belum punya submenu
        $this->post(route('menu-web.store'), ['judul' => 'Data Desa', 'tipe_tautan' => WebMenu::TANPA, 'status' => 'Aktif', '_modal' => 'tambah'])
            ->assertRedirect(route('menu-web.index'));
        $data = WebMenu::where('judul', 'Data Desa')->first();
        $this->assertSame('#', $data->target);
        $this->assertContains('Data Desa', WebMenu::navbar()->pluck('judul'));
        $this->get('/')->assertSee('Data Desa');
        $this->post(route('menu-web.store'), [
            'judul' => 'Statistik', 'tipe_tautan' => WebMenu::KATEGORI, 'kategori_id' => $this->kat('berita')->id,
            'induk_id' => $data->id, 'status' => 'Aktif', '_modal' => 'tambah',
        ]);
        $this->assertContains('Data Desa', WebMenu::navbar()->pluck('judul'));
        $this->get('/')->assertSee('Statistik')->assertDontSee('href="#" >Data Desa', false);

        // Submenu wajib punya tujuan
        $this->post(route('menu-web.store'), ['judul' => 'X', 'tipe_tautan' => WebMenu::TANPA, 'induk_id' => $data->id, 'status' => 'Aktif', '_modal' => 'tambah'])
            ->assertSessionHasErrors('tipe_tautan');
    }

    public function test_daftar_artikel_dan_filter(): void
    {
        $this->get(route('artikel.index'))->assertOk()->assertSee('Musyawarah Desa Bahas APBDes 2026');
        $res = $this->get(route('artikel.index', ['status' => 'Draf']))->assertOk();
        $this->assertSame(3, $res->viewData('artikel')->total());
        $this->assertSame(1, $this->get(route('artikel.index', ['q' => 'rabies']))->viewData('artikel')->total());
    }

    public function test_tambah_artikel_slug_otomatis_dan_html_dibersihkan(): void
    {
        Storage::fake('public');
        $this->post(route('artikel.store'), $this->dataArtikel([
            'isi' => '<p onclick="alert(1)">Aman</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>',
            'gambar' => UploadedFile::fake()->image('sampul.jpg', 800, 500),
        ]))->assertRedirect(route('artikel.index'))->assertSessionHas('sukses');

        $a = Artikel::where('judul', 'Gotong Royong Perbaikan Jembatan')->firstOrFail();
        $this->assertSame('gotong-royong-perbaikan-jembatan', $a->slug);
        $this->assertSame($this->admin->id, $a->user_id);
        $this->assertStringNotContainsString('script', $a->isi);
        $this->assertStringNotContainsString('onclick', $a->isi);
        $this->assertStringNotContainsString('javascript:', $a->isi);
        Storage::disk('public')->assertExists($a->gambar);
    }

    public function test_tambah_artikel_ditolak_bila_tidak_valid(): void
    {
        $musyawarah = Artikel::where('slug', 'musyawarah-desa-bahas-apbdes-2026')->first();
        $this->from(route('artikel.create'))->post(route('artikel.store'), $this->dataArtikel([
            'judul' => '', 'slug' => $musyawarah->slug, 'status' => 'Tayang', 'isi' => '<p> </p>',
        ]))->assertRedirect(route('artikel.create'))
            ->assertSessionHasErrors(['judul', 'slug', 'status', 'isi']);
        $this->assertSame(16, Artikel::count());
    }

    public function test_terbit_tanpa_tanggal_memakai_hari_ini_dan_ubah(): void
    {
        $a = Artikel::where('slug', 'sejarah-singkat-desa-sukamaju')->first();
        $this->put(route('artikel.update', $a), $this->dataArtikel([
            'judul' => $a->judul, 'slug' => $a->slug, 'tanggal_terbit' => '', 'kategori_id' => $a->kategori_id,
        ]))->assertRedirect(route('artikel.index'));
        $a->refresh();
        $this->assertSame('Terbit', $a->status);
        $this->assertTrue($a->tanggal_terbit->isToday());
    }

    public function test_aksi_massal_terbit_dan_hapus(): void
    {
        $draf = Artikel::where('status', 'Draf')->pluck('id')->all();
        $this->put(route('artikel.terbit-terpilih'), ['pilih' => $draf])->assertSessionHas('sukses');
        $this->assertSame(0, Artikel::where('status', 'Draf')->count());

        $this->delete(route('artikel.destroy-terpilih'), ['pilih' => array_slice($draf, 0, 2)])->assertSessionHas('sukses');
        $this->assertSame(14, Artikel::count());
    }

    public function test_simpan_artikel_gagal_sistem_flash_gagal(): void
    {
        Artikel::creating(fn () => throw new \RuntimeException('DB down'));
        $this->from(route('artikel.create'))->post(route('artikel.store'), $this->dataArtikel())
            ->assertRedirect(route('artikel.create'))->assertSessionHas('gagal');
        $this->assertSame(16, Artikel::count());
    }

    public function test_kategori_ganti_slug_memperbarui_menu_dan_hapus_ditolak_bila_dipakai(): void
    {
        $berita = $this->kat('berita');
        $this->put(route('kategori-artikel.update', $berita), [
            'nama' => 'Kabar Desa', 'slug' => 'kabar-desa', 'warna' => '#198754', 'status' => 'Aktif', '_modal' => 'edit:'.$berita->id,
        ])->assertSessionHas('sukses');
        $this->assertSame('/kategori/kabar-desa', WebMenu::where('judul', 'Berita')->first()->target);

        $this->delete(route('kategori-artikel.destroy', $berita))->assertSessionHas('gagal');
        $this->assertModelExists($berita);

        $kosong = ArtikelKategori::create(['nama' => 'Uji', 'slug' => 'uji', 'warna' => '#000000', 'status' => 'Aktif']);
        $this->delete(route('kategori-artikel.destroy', $kosong))->assertSessionHas('sukses');
        $this->assertModelMissing($kosong);
    }

    public function test_kategori_tambah_validasi(): void
    {
        $this->post(route('kategori-artikel.store'), ['nama' => 'Berita', 'warna' => 'hijau', 'status' => 'Aktif', '_modal' => 'tambah'])
            ->assertSessionHasErrors(['nama', 'warna']);
        $this->post(route('kategori-artikel.store'), ['nama' => 'Budaya', 'warna' => '#AA00CC', 'status' => 'Aktif', '_modal' => 'tambah'])
            ->assertSessionHas('sukses');
        $this->assertSame('#aa00cc', $this->kat('budaya')->warna);
    }

    public function test_halaman_statis_crud_dan_sinkron_menu(): void
    {
        $this->get(route('halaman-statis.index'))->assertOk()->assertSee('Profil Desa');
        $this->post(route('halaman-statis.store'), ['judul' => 'Peta Desa', 'slug' => '', 'status' => 'Terbit', 'isi' => '<p>Peta</p>'])
            ->assertRedirect(route('halaman-statis.index'));
        $this->assertTrue(HalamanStatis::where('slug', 'peta-desa')->exists());

        $profil = HalamanStatis::where('slug', 'profil-desa')->first();
        $this->put(route('halaman-statis.update', $profil), ['judul' => 'Profil', 'slug' => 'profil', 'status' => 'Terbit', 'isi' => $profil->isi])
            ->assertSessionHas('sukses');
        $this->assertSame('/halaman/profil', WebMenu::where('judul', 'Profil Desa')->first()->target);

        $this->delete(route('halaman-statis.destroy', $profil))->assertSessionHas('gagal');
        $peta = HalamanStatis::where('slug', 'peta-desa')->first();
        $this->delete(route('halaman-statis.destroy', $peta))->assertSessionHas('sukses');
    }

    public function test_menu_tambah_ubah_urutan_dan_aturan(): void
    {
        $profil = WebMenu::where('judul', 'Profil Desa')->first();
        $halaman = HalamanStatis::where('slug', 'kontak')->first();

        $this->post(route('menu-web.store'), [
            'judul' => 'Hubungi', 'tipe_tautan' => WebMenu::HALAMAN, 'halaman_id' => $halaman->id,
            'induk_id' => $profil->id, 'status' => 'Aktif', '_modal' => 'tambah',
        ])->assertSessionHas('sukses');
        $baru = WebMenu::where('judul', 'Hubungi')->first();
        $this->assertSame('/halaman/kontak', $baru->target);
        $this->assertSame($profil->id, $baru->induk_id);

        // Tautan luar wajib URL; menu ber-submenu tidak boleh jadi submenu
        $this->post(route('menu-web.store'), ['judul' => 'X', 'tipe_tautan' => WebMenu::LUAR, 'url_luar' => 'bukan-url', 'status' => 'Aktif', '_modal' => 'tambah'])
            ->assertSessionHasErrors('url_luar');
        $layanan = WebMenu::where('judul', 'Layanan')->first();
        $this->put(route('menu-web.update', $profil), [
            'judul' => 'Profil Desa', 'tipe_tautan' => WebMenu::HALAMAN, 'halaman_id' => HalamanStatis::where('slug', 'profil-desa')->value('id'),
            'induk_id' => $layanan->id, 'status' => 'Aktif', '_modal' => 'edit:'.$profil->id,
        ])->assertSessionHasErrors('induk_id');

        // Beranda tetap: tidak bisa dihapus; menu ber-submenu tidak bisa dihapus
        $beranda = WebMenu::where('tipe_tautan', WebMenu::BERANDA)->first();
        $this->delete(route('menu-web.destroy', $beranda))->assertSessionHas('gagal');
        $this->delete(route('menu-web.destroy', $profil))->assertSessionHas('gagal');
        $this->delete(route('menu-web.destroy', $baru))->assertSessionHas('sukses');

        // Urutan naik
        $kontak = WebMenu::where('judul', 'Kontak')->first();
        $utama = fn () => WebMenu::utama()->orderBy('urutan')->orderBy('id')->pluck('judul')->all();
        $sebelum = $utama();
        $this->put(route('menu-web.urutan', $kontak), ['arah' => 'naik'])->assertRedirect();
        $sesudah = $utama();
        $this->assertSame('Kontak', $sesudah[array_search('Kontak', $sebelum) - 1]);
        $this->assertSame(range(1, count($sesudah)), WebMenu::utama()->orderBy('urutan')->pluck('urutan')->all());
    }

    public function test_pengaturan_web_simpan(): void
    {
        Storage::fake('public');
        $this->get(route('pengaturan-web.edit'))->assertOk()->assertSee('Spanduk Utama');

        $this->put(route('pengaturan-web.update'), [
            'judul_hero' => 'Selamat Datang', 'artikel_per_halaman' => 6, 'sekilas_info' => "Info A\n\nInfo B",
            'tampil_statistik' => '1', 'whatsapp' => '0812 3456 7890', 'facebook' => 'https://facebook.com/desa',
            'gambar_hero' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
        ])->assertRedirect(route('pengaturan-web.edit'))->assertSessionHas('sukses');

        $web = PengaturanWeb::ambil();
        $this->assertSame('Selamat Datang', $web->judul_hero);
        $this->assertSame(['Info A', 'Info B'], $web->daftarInfo());
        $this->assertSame('https://wa.me/6281234567890', $web->mediaSosial()['WhatsApp'][0]);
        Storage::disk('public')->assertExists($web->gambar_hero);

        $this->put(route('pengaturan-web.update'), ['judul_hero' => '', 'artikel_per_halaman' => 7, 'youtube' => 'youtube.com'])
            ->assertSessionHasErrors(['judul_hero', 'artikel_per_halaman', 'youtube']);
    }

    public function test_izin_modul_web(): void
    {
        $penulis = $this->buatPengguna($this->buatPeran('Penulis', ['artikel' => ['lihat', 'tambah']]));
        $this->actingAs($penulis);
        $this->get(route('artikel.index'))->assertOk();
        $this->get(route('kategori-artikel.index'))->assertOk();
        $this->get(route('menu-web.index'))->assertForbidden();
        $this->get(route('pengaturan-web.edit'))->assertForbidden();
        $a = Artikel::first();
        $this->delete(route('artikel.destroy', $a))->assertForbidden();
    }
    public function test_editor_artikel_seo_tag_pratinjau_dan_tetap_di_editor(): void
    {
        $this->get(route('artikel.create'))->assertOk()
            ->assertSee('Analisis Konten')->assertSee('Publikasi &amp; SEO', false)->assertSee('id="aePratinjau"', false)
            // Builder blok + panel kanan bertab
            ->assertSee('id="abBuilder"', false)->assertSee('data-ae-tab="komponen"', false)->assertSee('assets/js/artikel-blok.js', false)
            ->assertDontSee('tinymce.min.js', false);

        // Simpan dengan SEO + tag (tag dirapikan & unik) → tetap di editor
        $this->post(route('artikel.store'), $this->dataArtikel([
            'tag' => ' Gotong Royong, jembatan ,gotong royong,,Infrastruktur ',
            'kata_kunci' => 'gotong royong', 'meta_judul' => 'Gotong Royong Jembatan Desa Sukamaju',
            'meta_deskripsi' => 'Warga desa bergotong royong memperbaiki jembatan penghubung dusun.',
            'keterangan_gambar' => 'Warga bekerja bakti', 'tetap_di_editor' => '1',
        ]))->assertSessionHas('sukses');
        $a = Artikel::where('slug', 'gotong-royong-perbaikan-jembatan')->firstOrFail();
        $this->assertSame(['Gotong Royong', 'jembatan', 'Infrastruktur'], $a->tag);
        $this->assertSame('gotong royong', $a->kata_kunci);
        $this->assertSame('Gotong Royong Jembatan Desa Sukamaju', $a->judul_seo);

        // Halaman publik: judul & deskripsi SEO, tag, keterangan; pencarian tag
        $this->get(route('web.artikel', $a->slug))->assertOk()
            ->assertSee('<title>Gotong Royong Jembatan Desa Sukamaju', false)
            ->assertSee('content="Warga desa bergotong royong memperbaiki jembatan penghubung dusun."', false)
            ->assertSee('#Infrastruktur');
        $this->get(route('web.berita', ['q' => 'Infrastruktur']))->assertOk()->assertSee('Gotong Royong Perbaikan Jembatan');

        // Ubah + tetap_di_editor → kembali ke halaman edit; tanpa → ke daftar
        $this->put(route('artikel.update', $a), $this->dataArtikel(['judul' => $a->judul, 'slug' => $a->slug, 'tetap_di_editor' => '1']))
            ->assertRedirect(route('artikel.edit', $a));
        $this->assertNull($a->fresh()->tag);
        $this->put(route('artikel.update', $a), $this->dataArtikel(['judul' => $a->judul, 'slug' => $a->slug]))
            ->assertRedirect(route('artikel.index'));

        // Validasi: maks 10 tag, judul SEO maks 70
        $this->from(route('artikel.create'))->post(route('artikel.store'), $this->dataArtikel([
            'judul' => 'Lain', 'tag' => implode(',', range(1, 11)), 'meta_judul' => str_repeat('a', 71),
        ]))->assertSessionHasErrors(['tag', 'meta_judul']);

        // Pratinjau: dirender dengan tampilan web, TIDAK menyimpan, draf pun bisa
        $jumlah = Artikel::count();
        $this->post(route('artikel.pratinjau'), $this->dataArtikel([
            'judul' => 'Draf Rahasia Belum Terbit', 'status' => 'Draf', 'isi' => '<p>Isi draf</p><script>alert(1)</script>', 'tag' => 'Uji',
        ]))->assertOk()->assertSee('Mode Pratinjau')->assertSee('Draf Rahasia Belum Terbit')
            ->assertSee('noindex', false)->assertDontSee('<script>alert(1)</script>', false)->assertSee('#Uji');
        $this->put(route('artikel.pratinjau'), $this->dataArtikel(['artikel_id' => $a->id, 'judul' => 'Judul Ubahan']))
            ->assertOk()->assertSee('Judul Ubahan');
        $this->assertSame($jumlah, Artikel::count());
        $this->assertSame('Gotong Royong Perbaikan Jembatan', $a->fresh()->judul);
    }
    public function test_komponen_editor_lolos_pembersih_dan_tampil_di_web(): void
    {
        $this->get(route('artikel.create'))->assertOk()
            ->assertSee('assets/js/artikel-blok.js', false)->assertSee('assets/css/konten.css', false);
        $this->get(route('halaman-statis.create'))->assertOk()->assertSee('assets/js/editor-komponen.js', false);

        $isi = '<p>Pembuka</p>'
            .'<div class="sd-k sd-kotak sd-kotak--penting" onclick="alert(1)"><p class="sd-kotak__judul">Penting</p><p>Batas 31 Januari</p></div>'
            .'<details class="sd-k sd-faq" open ontoggle="alert(2)"><summary>Syarat?</summary><p>KTP dan KK.</p></details>'
            .'<ul class="sd-k sd-acara"><li><span class="sd-acara__label">Tempat</span><span>Balai Desa</span></li></ul>'
            .'<p class="sd-k sd-tombol-wrap"><a class="sd-tombol" href="javascript:alert(3)">Daftar</a></p>'
            // Komponen builder blok
            .'<p class="sd-dropcap">Dropcap</p><h2 class="sd-aksen">Subjudul</h2>'
            .'<figure class="sd-k sd-foto"><img src="/storage/a.jpg" alt="A" /><figcaption>Ket<span class="sd-kredit">Foto: Humas</span></figcaption></figure>'
            .'<div class="sd-k sd-split sd-split--balik"><figure><img src="/storage/b.jpg" alt="B" /></figure><div><h3>Judul</h3><p>Teks</p></div></div>'
            .'<blockquote class="sd-k sd-kutipan sd-kutipan--besar"><p>Kutipan</p></blockquote>';
        $this->post(route('artikel.store'), $this->dataArtikel(['judul' => 'Uji Komponen', 'isi' => $isi]))->assertSessionHas('sukses');
        $a = Artikel::where('slug', 'uji-komponen')->firstOrFail();

        $this->assertStringContainsString('class="sd-k sd-kotak sd-kotak--penting"', $a->isi);
        $this->assertStringContainsString('<details class="sd-k sd-faq" open', $a->isi);
        $this->assertStringContainsString('<summary>Syarat?</summary>', $a->isi);
        $this->assertStringNotContainsString('onclick', $a->isi);
        $this->assertStringNotContainsString('ontoggle', $a->isi);
        $this->assertStringNotContainsString('javascript:', $a->isi);
        foreach (['<p class="sd-dropcap">', '<h2 class="sd-aksen">', '<span class="sd-kredit">', 'class="sd-k sd-split sd-split--balik"', 'sd-kutipan--besar'] as $k) {
            $this->assertStringContainsString($k, $a->isi);
        }

        $this->get(route('web.artikel', $a->slug))->assertOk()
            ->assertSee('assets/css/konten.css', false)
            ->assertSee('<div class="ws-isi">', false)
            ->assertSee('sd-kotak--penting', false)->assertSee('Balai Desa');
    }
    public function test_web_artikel_menampilkan_lead_ringkasan(): void
    {
        $this->post(route('artikel.store'), $this->dataArtikel(['judul' => 'Uji Lead', 'ringkasan' => 'Ringkasan lead untuk pembaca.']))->assertSessionHas('sukses');
        $this->get(route('web.artikel', 'uji-lead'))->assertOk()
            ->assertSee('<p class="ws-artikel__lead">Ringkasan lead untuk pembaca.</p>', false)
            ->assertSee('menit baca');

        // Tanpa ringkasan → tidak ada lead kosong
        $this->post(route('artikel.store'), $this->dataArtikel(['judul' => 'Uji Tanpa Lead', 'ringkasan' => '']));
        $this->get(route('web.artikel', 'uji-tanpa-lead'))->assertOk()->assertDontSee('ws-artikel__lead', false);
    }
}

<?php

namespace Tests\Feature;

use App\Models\TemaWeb;
use App\Support\Tema\KatalogTema;
use App\Support\Tema\LisensiTema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/** Pengaturan → Tema Web: pilih, lisensi premium, pratinjau, sesuaikan, pasang .zip. */
class TemaWebTest extends TestCase
{
    use RefreshDatabase;

    private string $folderUnggahan;

    private static ?array $kunci = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folderUnggahan = storage_path('framework/testing/tema-'.bin2hex(random_bytes(3)));
        config(['tema.folder_unggahan' => $this->folderUnggahan]);
        self::$kunci ??= LisensiTema::buatPasanganKunci();
        config(['tema.kunci_publik' => self::$kunci['publik'], 'tema.kunci_privat' => self::$kunci['privat']]);
        KatalogTema::lupakan();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folderUnggahan);
        KatalogTema::lupakan();
        parent::tearDown();
    }

    private function lisensi(string $slug, string $domain = 'localhost', ?string $sampai = null): string
    {
        return LisensiTema::buat($slug, $domain, 'Desa Uji', $sampai);
    }

    private function zip(array $berkas): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'tm').'.zip';
        $z = new ZipArchive;
        $z->open($jalur, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($berkas as $n => $isi) {
            $z->addFromString($n, $isi);
        }
        $z->close();

        return new UploadedFile($jalur, 'tema.zip', 'application/zip', null, true);
    }

    private function manifest(array $ubah = []): string
    {
        return json_encode($ubah + ['nama' => 'Hutan Pinus', 'slug' => 'pinus', 'versi' => '1.2.0', 'warna' => ['utama' => '#2f855a']]);
    }

    public function test_halaman_tema_tampil_dengan_koleksi_dan_tema_aktif(): void
    {
        $r = $this->get(route('tema.index'))->assertOk()
            ->assertSee('Koleksi Tema')->assertSee('Hijau Desa')->assertSee('Senja Nusantara')->assertSee('Keraton Emas')
            ->assertSee('Sesuaikan Hijau Desa')->assertSee(route('tema.pratinjau', 'senja'), false);
        $this->assertSame('bawaan', $r->viewData('aktif')['tema']->slug);
        $this->assertSame(['total' => 4, 'premium' => 2, 'berlisensi' => 0], $r->viewData('stats'));
        // Menu sidebar Pengaturan → Tema Web
        $r->assertSee(route('tema.index'), false)->assertSee(route('pengaturan.edit'), false);
    }

    public function test_aktifkan_tema_gratis_mengubah_web_publik(): void
    {
        $this->put(route('tema.aktifkan', 'samudra'))->assertRedirect(route('tema.index'))->assertSessionHas('sukses');
        $this->assertSame('samudra', TemaWeb::where('aktif', true)->value('slug'));
        $this->assertSame(1, TemaWeb::where('aktif', true)->count());

        $this->get('/')->assertOk()->assertSee('tema-samudra', false)->assertSee(route('web.tema.css', 'samudra'), false)
            ->assertSee('--ws-green: #', false);
        $this->get(route('web.tema.css', 'samudra'))->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        // CSS tema lain tidak disajikan
        $this->get(route('web.tema.css', 'senja'))->assertNotFound();
    }

    public function test_tema_premium_butuh_lisensi_sah_untuk_domain(): void
    {
        $this->put(route('tema.aktifkan', 'senja'))->assertSessionHas('gagal');
        $this->assertSame('bawaan', TemaWeb::where('aktif', true)->value('slug'));

        // Kode rusak, tema lain, domain lain, kedaluwarsa → ditolak & modal dibuka lagi
        foreach ([
            'SDT1.palsu.palsu' => null,
            $this->lisensi('keraton') => 'untuk tema',
            $this->lisensi('senja', 'desa-lain.id') => 'desa-lain.id',
            $this->lisensi('senja', 'localhost', '2020-01-01') => null,
        ] as $kode => $potongan) {
            $r = $this->from(route('tema.index'))->put(route('tema.lisensi', 'senja'), ['kode' => $kode])
                ->assertSessionHasErrors('kode')->assertSessionHas('modal_lisensi', 'senja');
            if ($potongan) {
                $this->assertStringContainsString($potongan, session('errors')->first('kode'));
            }
        }
        $this->assertNull(TemaWeb::where('slug', 'senja')->value('lisensi'));

        // Kode sah (spasi/baris baru dari email dibersihkan)
        $kode = $this->lisensi('senja');
        $this->put(route('tema.lisensi', 'senja'), ['kode' => "  ".chunk_split($kode, 40, "\n")])->assertSessionHas('sukses');
        $this->assertSame($kode, TemaWeb::where('slug', 'senja')->value('lisensi'));
        $this->put(route('tema.aktifkan', 'senja'))->assertSessionHas('sukses');
        $this->get('/')->assertSee('tema-senja', false)->assertSee('Playfair+Display', false);
        $this->get(route('tema.index'))->assertSee('Berlisensi')->assertViewHas('stats', fn ($s) => $s['berlisensi'] === 1);

        // Lisensi dipakai di domain lain → web kembali ke bawaan
        $this->get('http://desa-lain.id/')->assertSee('tema-bawaan', false)->assertDontSee('tema-senja', false);
    }

    public function test_pratinjau_hanya_untuk_admin_dan_tidak_mengubah_tema_aktif(): void
    {
        $this->get(route('tema.pratinjau', 'keraton'))->assertRedirect(route('web.beranda'));
        $this->get('/')->assertSee('tema-keraton', false)->assertSee('Pratinjau tema', false)->assertSee(route('tema.pratinjau-selesai'), false);
        $this->get(route('web.tema.css', 'keraton'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame('bawaan', TemaWeb::where('aktif', true)->value('slug'));

        // Pengunjung tamu tetap melihat tema aktif; CSS premium tidak bisa diunduh
        $this->app['auth']->forgetGuards();
        $this->withSession(['tema_pratinjau' => 'keraton']);
        $this->get('/')->assertSee('tema-bawaan', false);
        $this->get(route('web.tema.css', 'keraton'))->assertNotFound();
        $this->get(route('tema.pratinjau', 'keraton'))->assertRedirect(route('login'));
    }

    public function test_akhiri_pratinjau(): void
    {
        $this->get(route('tema.pratinjau', 'samudra'));
        $this->get(route('tema.pratinjau-selesai'))->assertRedirect(route('tema.index'));
        $this->get('/')->assertSee('tema-bawaan', false);
        $this->get(route('tema.pratinjau', 'tidak-ada'))->assertNotFound();
    }

    public function test_sesuaikan_menyimpan_selisih_dan_reset(): void
    {
        $data = ['warna' => ['utama' => '#AA3300', 'utama_2' => '#34b877', 'gelap' => '#0f3b2b', 'aksen' => '#f5a524', 'latar' => '#f5f7f8'],
            'font' => ['isi' => 'Inter', 'judul' => 'Lora'], 'radius' => 8];
        $this->put(route('tema.opsi', 'bawaan'), $data)->assertSessionHas('sukses');
        $this->assertSame(['warna' => ['utama' => '#aa3300'], 'font' => ['judul' => 'Lora'], 'radius' => 8], TemaWeb::untuk('bawaan')->opsi);
        $this->get('/')->assertSee('--ws-green: #aa3300', false)->assertSee('family=Lora', false)->assertSee('--ws-radius: 8px', false);
        $this->get(route('tema.index'))->assertSee('Disesuaikan');

        // Validasi: hex, font di luar daftar, radius
        $this->put(route('tema.opsi', 'bawaan'), ['warna' => ['utama' => 'red;}body{'] + $data['warna'], 'font' => ['isi' => 'Comic Sans', 'judul' => 'Lora'], 'radius' => 99])
            ->assertSessionHasErrors(['warna.utama', 'font.isi', 'radius']);

        $this->put(route('tema.reset', 'bawaan'))->assertSessionHas('sukses');
        $this->assertNull(TemaWeb::untuk('bawaan')->opsi);
    }

    public function test_pasang_tema_zip_lalu_perbarui_dan_hapus(): void
    {
        $this->post(route('tema.unggah'), ['paket' => $this->zip([
            'pinus/theme.json' => $this->manifest(),
            'pinus/tema.css' => '.tema-pinus .ws-nav{background:url(aset/daun.svg)}',
            'pinus/aset/daun.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>',
            '__MACOSX/pinus/._theme.json' => 'x',
        ])])->assertSessionHas('sukses');
        $this->assertFileExists($this->folderUnggahan.'/pinus/aset/daun.svg');
        $this->get(route('tema.index'))->assertSee('Hutan Pinus')->assertSee('v1.2.0');

        $this->put(route('tema.aktifkan', 'pinus'));
        $this->get(route('web.tema.aset', ['pinus', 'daun.svg']))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('web.tema.aset', ['pinus', 'tidak-ada.svg']))->assertNotFound();
        // Tema aktif tidak bisa dihapus
        $this->delete(route('tema.destroy', 'pinus'))->assertSessionHas('gagal');

        // Pasang ulang slug sama → diperbarui
        $this->post(route('tema.unggah'), ['paket' => $this->zip(['theme.json' => $this->manifest(['versi' => '2.0.0'])])])->assertSessionHas('sukses');
        $this->assertSame('2.0.0', KatalogTema::cari('pinus')->versi);
        $this->assertFileDoesNotExist($this->folderUnggahan.'/pinus/aset/daun.svg');

        $this->put(route('tema.aktifkan', 'bawaan'));
        $this->delete(route('tema.destroy', 'pinus'))->assertSessionHas('sukses');
        $this->assertDirectoryDoesNotExist($this->folderUnggahan.'/pinus');
        $this->assertNull(TemaWeb::where('slug', 'pinus')->first());

        // Tema bawaan tidak bisa dihapus
        $this->delete(route('tema.destroy', 'senja'))->assertSessionHas('gagal');
        $this->assertDirectoryExists(resource_path('themes/senja'));
    }

    public function test_paket_berbahaya_ditolak(): void
    {
        foreach ([
            [['theme.json' => $this->manifest(), 'shell.php' => '<?php echo 1;'], 'Jenis berkas'],
            [['theme.json' => $this->manifest(), 'aset/x.js' => 'alert(1)'], 'Jenis berkas'],
            [['theme.json' => $this->manifest(), '../luar.css' => 'a{}'], 'Nama berkas'],
            [['theme.json' => $this->manifest(), 'tema.css' => '@import "https://jahat.id/x.css";'], '@import'],
            [['theme.json' => $this->manifest(), 'tema.css' => 'a{background:url(javascript:alert(1))}'], 'javascript'],
            [['theme.json' => $this->manifest(['slug' => 'senja'])], 'bawaan'],
            [['theme.json' => $this->manifest(['slug' => '../X'])], 'theme.json tidak valid'],
            [['readme.txt' => 'hai'], 'theme.json tidak ditemukan'],
        ] as [$isi, $pesan]) {
            $this->from(route('tema.index'))->post(route('tema.unggah'), ['paket' => $this->zip($isi)])
                ->assertSessionHasErrors('paket');
            $this->assertStringContainsString($pesan, session('errors')->first('paket'));
        }
        $this->post(route('tema.unggah'), ['paket' => UploadedFile::fake()->create('tema.rar', 10)])->assertSessionHasErrors('paket');
        $this->assertSame([], glob($this->folderUnggahan.'/*') ?: []);
        // @import Google Fonts tetap boleh
        $this->post(route('tema.unggah'), ['paket' => $this->zip(['theme.json' => $this->manifest(), 'tema.css' => "@import url('https://fonts.googleapis.com/css2?family=Lora');"])])
            ->assertSessionHas('sukses');
    }

    public function test_izin_pengaturan(): void
    {
        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Lihat', ['pengaturan' => ['lihat']])));
        $this->get(route('tema.index'))->assertOk()->assertDontSee('Sesuaikan Hijau Desa')->assertDontSee('Pasang Tema (.zip)');
        $this->put(route('tema.aktifkan', 'samudra'))->assertForbidden();
        $this->put(route('tema.opsi', 'bawaan'), [])->assertForbidden();
        $this->post(route('tema.unggah'))->assertForbidden();
        $this->delete(route('tema.destroy', 'samudra'))->assertForbidden();
        // Pratinjau boleh dengan izin lihat (tidak mengubah tema aktif)
        $this->get(route('tema.pratinjau', 'keraton'))->assertRedirect(route('web.beranda'));
        $this->get('/')->assertSee('tema-keraton', false);
        $this->assertSame('bawaan', TemaWeb::where('aktif', true)->value('slug'));

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Penduduk', ['penduduk' => ['lihat']])));
        $this->get(route('tema.index'))->assertForbidden();
    }
}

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

        // Tema premium TIDAK ada di repo → pasang dua tema premium uji di folder unggahan
        $this->tulisTema('mewah', ['nama' => 'Mewah Uji', 'premium' => true, 'harga' => 'Rp 1', 'font' => ['isi' => 'Inter', 'judul' => 'Playfair Display'], 'pratinjau' => ['navbar' => 'terang']], '.tema-mewah .ws-nav{color:var(--ws-green)}');
        $this->tulisTema('klasik', ['nama' => 'Klasik Uji', 'premium' => true, 'pratinjau' => ['bingkai' => true]], '.tema-klasik .ws-title{letter-spacing:.1em}');
        KatalogTema::lupakan();
    }

    private function tulisTema(string $slug, array $manifest, ?string $css = null): string
    {
        $dir = $this->folderUnggahan.'/'.$slug;
        File::ensureDirectoryExists($dir);
        file_put_contents($dir.'/theme.json', json_encode($manifest + ['slug' => $slug, 'versi' => '1.0.0']));
        if ($css !== null) {
            file_put_contents($dir.'/tema.css', $css);
        }

        return $dir;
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
            ->assertSee('Koleksi Tema')->assertSee('Hijau Desa')->assertSee('Mewah Uji')->assertSee('Klasik Uji')
            ->assertSee('Sesuaikan Hijau Desa')->assertSee(route('tema.pratinjau', 'mewah'), false);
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
        $this->get(route('web.tema.css', 'mewah'))->assertNotFound();
    }

    public function test_tema_premium_butuh_lisensi_sah_untuk_domain(): void
    {
        $this->put(route('tema.aktifkan', 'mewah'))->assertSessionHas('gagal');
        $this->assertSame('bawaan', TemaWeb::where('aktif', true)->value('slug'));

        // Kode rusak, tema lain, domain lain, kedaluwarsa → ditolak & modal dibuka lagi
        foreach ([
            'SDT1.palsu.palsu' => null,
            $this->lisensi('klasik') => 'untuk tema',
            $this->lisensi('mewah', 'desa-lain.id') => 'desa-lain.id',
            $this->lisensi('mewah', 'localhost', '2020-01-01') => null,
        ] as $kode => $potongan) {
            $r = $this->from(route('tema.index'))->put(route('tema.lisensi', 'mewah'), ['kode' => $kode])
                ->assertSessionHasErrors('kode')->assertSessionHas('modal_lisensi', 'mewah');
            if ($potongan) {
                $this->assertStringContainsString($potongan, session('errors')->first('kode'));
            }
        }
        $this->assertNull(TemaWeb::where('slug', 'mewah')->value('lisensi'));

        // Kode sah (spasi/baris baru dari email dibersihkan)
        $kode = $this->lisensi('mewah');
        $this->put(route('tema.lisensi', 'mewah'), ['kode' => "  ".chunk_split($kode, 40, "\n")])->assertSessionHas('sukses');
        $this->assertSame($kode, TemaWeb::where('slug', 'mewah')->value('lisensi'));
        $this->put(route('tema.aktifkan', 'mewah'))->assertSessionHas('sukses');
        $this->get('/')->assertSee('tema-mewah', false)->assertSee('Playfair+Display', false);
        $this->get(route('tema.index'))->assertSee('Berlisensi')->assertViewHas('stats', fn ($s) => $s['berlisensi'] === 1);

        // Lisensi dipakai di domain lain → web kembali ke bawaan
        $this->get('http://desa-lain.id/')->assertSee('tema-bawaan', false)->assertDontSee('tema-mewah', false);
    }

    public function test_pratinjau_hanya_untuk_admin_dan_tidak_mengubah_tema_aktif(): void
    {
        $this->get(route('tema.pratinjau', 'klasik'))->assertRedirect(route('web.beranda'));
        $this->get('/')->assertSee('tema-klasik', false)->assertSee('Pratinjau tema', false)->assertSee(route('tema.pratinjau-selesai'), false);
        $this->get(route('web.tema.css', 'klasik'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame('bawaan', TemaWeb::where('aktif', true)->value('slug'));

        // Pengunjung tamu tetap melihat tema aktif; CSS premium tidak bisa diunduh
        $this->app['auth']->forgetGuards();
        $this->withSession(['tema_pratinjau' => 'klasik']);
        $this->get('/')->assertSee('tema-bawaan', false);
        $this->get(route('web.tema.css', 'klasik'))->assertNotFound();
        $this->get(route('tema.pratinjau', 'klasik'))->assertRedirect(route('login'));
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
        $this->delete(route('tema.destroy', 'samudra'))->assertSessionHas('gagal');
        $this->assertDirectoryExists(resource_path('themes/samudra'));
    }

    public function test_paket_berbahaya_ditolak(): void
    {
        foreach ([
            [['theme.json' => $this->manifest(), 'shell.php' => '<?php echo 1;'], 'Jenis berkas'],
            [['theme.json' => $this->manifest(), 'aset/x.js' => 'alert(1)'], 'Jenis berkas'],
            [['theme.json' => $this->manifest(), '../luar.css' => 'a{}'], 'Nama berkas'],
            [['theme.json' => $this->manifest(), 'tema.css' => '@import "https://jahat.id/x.css";'], '@import'],
            [['theme.json' => $this->manifest(), 'tema.css' => 'a{background:url(javascript:alert(1))}'], 'javascript'],
            [['theme.json' => $this->manifest(['slug' => 'samudra'])], 'bawaan'],
            [['theme.json' => $this->manifest(['slug' => '../X'])], 'theme.json tidak valid'],
            [['readme.txt' => 'hai'], 'theme.json tidak ditemukan'],
        ] as [$isi, $pesan]) {
            $this->from(route('tema.index'))->post(route('tema.unggah'), ['paket' => $this->zip($isi)])
                ->assertSessionHasErrors('paket');
            $this->assertStringContainsString($pesan, session('errors')->first('paket'));
        }
        $this->post(route('tema.unggah'), ['paket' => UploadedFile::fake()->create('tema.rar', 10)])->assertSessionHasErrors('paket');
        $this->assertSame(['klasik', 'mewah'], array_map('basename', glob($this->folderUnggahan.'/*') ?: []));
        // @import Google Fonts tetap boleh
        $this->post(route('tema.unggah'), ['paket' => $this->zip(['theme.json' => $this->manifest(), 'tema.css' => "@import url('https://fonts.googleapis.com/css2?family=Lora');"])])
            ->assertSessionHas('sukses');
    }

    public function test_repo_tidak_berisi_tema_premium(): void
    {
        // Penjaga: tema premium dijual sebagai .zip, sumbernya di luar repo (lihat tema:paket)
        foreach (glob(resource_path('themes/*/theme.json')) as $f) {
            $m = json_decode((string) file_get_contents($f), true);
            $this->assertFalse((bool) ($m['premium'] ?? false), 'Tema premium tidak boleh ada di resources/themes: '.basename(dirname($f)));
        }
        $this->assertSame(['bawaan', 'samudra'], KatalogTema::semua()->where('sumber', 'bawaan')->keys()->values()->all());
    }

    public function test_petunjuk_miniatur_dari_theme_json(): void
    {
        $this->get(route('tema.index'))->assertOk()
            ->assertSee('tm-mock tm-mock--nav-terang', false)->assertSee('tm-mock tm-mock--bingkai', false);
    }

    public function test_perintah_tema_paket_membuat_zip_yang_bisa_dipasang(): void
    {
        $sumber = storage_path('framework/testing/sumber-'.bin2hex(random_bytes(3)));
        $keluar = $sumber.'/dist';
        try {
            File::ensureDirectoryExists($sumber.'/pinus/aset');
            file_put_contents($sumber.'/pinus/theme.json', $this->manifest(['premium' => true, 'harga' => 'Rp 500.000']));
            file_put_contents($sumber.'/pinus/tema.css', '.tema-pinus .ws-nav{background:url(aset/daun.svg)}');
            file_put_contents($sumber.'/pinus/aset/daun.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
            file_put_contents($sumber.'/pinus/.catatan-pribadi.md', 'rahasia');

            $this->artisan('tema:paket', ['folder' => $sumber.'/pinus', '--keluar' => $keluar])
                ->expectsOutputToContain('Paket siap')->expectsOutputToContain('tema:lisensi pinus')->assertSuccessful();
            $zip = new ZipArchive;
            $zip->open($keluar.'/pinus-1.2.0.zip');
            $isi = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $isi[] = $zip->getNameIndex($i);
            }
            $zip->close();
            sort($isi);
            $this->assertSame(['pinus/aset/daun.svg', 'pinus/tema.css', 'pinus/theme.json'], $isi); // berkas tersembunyi tidak ikut

            // Paket hasil bisa dipasang lewat admin
            $this->post(route('tema.unggah'), ['paket' => new UploadedFile($keluar.'/pinus-1.2.0.zip', 'pinus-1.2.0.zip', 'application/zip', null, true)])
                ->assertSessionHas('sukses');
            $this->assertTrue(KatalogTema::cari('pinus')->premium);

            // Berkas terlarang → ditolak, zip tidak dibuat; nama folder harus = slug
            file_put_contents($sumber.'/pinus/skrip.js', 'alert(1)');
            $this->artisan('tema:paket', ['folder' => $sumber.'/pinus', '--keluar' => $keluar.'2'])
                ->expectsOutputToContain('Jenis berkas tidak diizinkan')->assertFailed();
            $this->assertFileDoesNotExist($keluar.'2/pinus-1.2.0.zip');
            File::copyDirectory($sumber.'/pinus', $sumber.'/salah');
            $this->artisan('tema:paket', ['folder' => $sumber.'/salah'])->expectsOutputToContain('harus sama dengan slug')->assertFailed();
        } finally {
            File::deleteDirectory($sumber);
        }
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
        $this->get(route('tema.pratinjau', 'klasik'))->assertRedirect(route('web.beranda'));
        $this->get('/')->assertSee('tema-klasik', false);
        $this->assertSame('bawaan', TemaWeb::where('aktif', true)->value('slug'));

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Penduduk', ['penduduk' => ['lihat']])));
        $this->get(route('tema.index'))->assertForbidden();
    }
}

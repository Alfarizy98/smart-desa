<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\IdentitasDesa;
use App\Models\PengaturanBmkg;
use App\Models\Penduduk;
use App\Models\PeringatanWarga;
use App\Models\WargaAkun;
use App\Services\BmkgService;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Modul BMKG: ambil data, siarkan ke Layanan Mandiri, izin, dan ketahanan saat BMKG mati. */
class BmkgTest extends TestCase
{
    use RefreshDatabase;

    private const CAP = 'https://www.bmkg.go.id/alerts/nowcast/id/CJB001_alert.xml';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(IdentitasDesaSeeder::class);
        Http::preventStrayRequests();
    }

    private function palsukanBmkg(string $potensi = 'Tidak berpotensi tsunami'): void
    {
        $gempa = ['Tanggal' => '30 Des 2026', 'Jam' => '10:00:00 WIB', 'DateTime' => now()->subHour()->toIso8601String(), 'Coordinates' => '-7.50,107.00',
            'Magnitude' => '5.6', 'Kedalaman' => '10 km', 'Wilayah' => 'Selatan Cianjur', 'Potensi' => $potensi, 'Shakemap' => 'x.jpg'];
        $mulai = now()->subHour()->toIso8601String();
        $akhir = now()->addHours(3)->toIso8601String();

        Http::fake([
            '*/publik/cuaca/*' => Http::response(['lokasi' => ['desa' => 'Sukamaju', 'kecamatan' => 'Sukanagara', 'provinsi' => 'Jawa Barat', 'lat' => -7.1, 'lon' => 107.1],
                'data' => [['cuaca' => [[['local_datetime' => now()->format('Y-m-d H:00:00'), 'datetime' => now()->toIso8601String(), 'weather' => 63, 'weather_desc' => 'Hujan Sedang', 't' => 24, 'hu' => 90, 'ws' => 5, 'wd' => 'W']]]]]]),
            '*/alerts/nowcast/id' => Http::response('<?xml version="1.0"?><rss version="2.0"><channel>'
                .'<item><title>Hujan Lebat disertai Petir di Jawa Barat</title><link>'.self::CAP.'</link><description>x</description></item>'
                .'<item><title>Hujan Lebat di Papua Barat</title><link>https://www.bmkg.go.id/alerts/nowcast/id/PB1_alert.xml</link><description>x</description></item>'
                .'</channel></rss>'),
            '*/CJB001_alert.xml' => Http::response('<?xml version="1.0"?><alert xmlns="urn:oasis:names:tc:emergency:cap:1.2"><info><event>Hujan Lebat</event><severity>Severe</severity>'
                ."<effective>{$mulai}</effective><expires>{$akhir}</expires><headline>Hujan Lebat disertai Petir di Jawa Barat</headline>"
                .'<description>Hujan lebat di sebagian Jawa Barat, khususnya di CIBEBER.</description><web>https://nowcasting.bmkg.go.id/a.jpg</web>'
                .'<area><polygon>-7.0,107.0 -7.0,107.3 -7.2,107.3 -7.2,107.0 -7.0,107.0</polygon></area></info></alert>'),
            '*/publik/gempa' => Http::response(['Infogempa' => ['gempa' => $gempa]]),
            '*/publik/gempa/*' => Http::response(['Infogempa' => ['gempa' => [$gempa]]]),
            '*/publik/maritim' => Http::response([['code' => 'P.J.03', 'name' => 'Teluk Jakarta', 'province' => 'Jakarta']]),
            '*/publik/maritim/perairan.geojson' => Http::response(['features' => [['properties' => ['code' => 'P.J.03'], 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[106.0, -6.0], [107.0, -6.0], [107.0, -5.0], [106.0, -6.0]]]]]]]),
            '*/publik/maritim/P.J.03' => Http::response(['name' => 'Teluk Jakarta', 'forecast' => [['utc_datetime' => now('UTC')->addHour()->format('Y-m-d\TH:i:s'), 'wave_cat' => 'Sangat Tinggi', 'wave_height' => 4.5, 'wind_speed' => 25]]]),
        ]);
    }

    private function isian(array $ubah = []): array
    {
        return array_merge(['jenis' => 'cuaca', 'tingkat' => 'siaga', 'judul' => 'Waspada hujan petir', 'pesan' => 'Jangan berteduh di bawah pohon.',
            'anjuran' => "Amankan jemuran\nMatikan alat listrik", 'berakhir_pada' => now()->addHours(2)->format('Y-m-d\TH:i')], $ubah);
    }

    public function test_data_bmkg_dinormalkan(): void
    {
        $this->palsukanBmkg();
        PengaturanBmkg::create(['perairan' => ['P.J.03'], 'radius_gempa' => 300]);
        $b = new BmkgService;

        $this->assertSame('32.03.07.2008', BmkgService::formatKode('3203072008'));
        $cuaca = $b->cuaca();
        $this->assertCount(1, $cuaca);                                  // Papua Barat tidak ikut
        $this->assertSame(['siaga', true], [$cuaca[0]['tingkat'], $cuaca[0]['terdampak']]);
        $this->assertSame([107.0, -7.0], $cuaca[0]['poligon'][0][0]);   // lintang,bujur → bujur,lintang
        $gempa = $b->gempa();
        $this->assertCount(1, $gempa);                                  // tiga sumber tidak kembar
        $this->assertSame(['gempa', 'siaga', true], [$gempa[0]['jenis'], $gempa[0]['tingkat'], $gempa[0]['terdampak']]);
        $this->assertSame(['gelombang', 'siaga'], [$b->gelombang()[0]['jenis'], $b->gelombang()[0]['tingkat']]);
        $this->assertNotEmpty($b->prakiraan());
        $this->assertSame([], $b->gagal());
    }

    public function test_potensi_tsunami_menjadi_peringatan_awas(): void
    {
        $this->palsukanBmkg('Berpotensi tsunami untuk diteruskan pada masyarakat');
        $k = (new BmkgService)->gempa()[0];
        $this->assertSame(['tsunami', 'awas'], [$k['jenis'], $k['tingkat']]);
    }

    public function test_halaman_modul_dan_kirim_ke_warga(): void
    {
        $this->palsukanBmkg();
        $this->get(route('bmkg.index'))->assertOk()->assertSee('Hujan Lebat disertai Petir di Jawa Barat')
            ->assertSee('Siklon Tropis')->assertSee('Banjir Pesisir (Rob)')->assertSee('Kekeringan Meteorologis')->assertSee('Gelombang Tinggi')->assertSee('Tsunami');

        $this->post(route('bmkg.siaran.store'), $this->isian(['kunci_sumber' => 'nowcast:CJB001']))->assertSessionHas('sukses');
        $p = PeringatanWarga::sole();
        $this->assertNotEmpty($p->data_sumber['poligon']);
        $this->assertSame('Waspada hujan petir', $p->judul);             // teks buatan petugas, bukan teks BMKG

        // tidak bisa dikirim dua kali; waktu lampau ditolak
        $this->post(route('bmkg.siaran.store'), $this->isian(['kunci_sumber' => 'nowcast:CJB001']))->assertSessionHasErrors('judul');
        $this->post(route('bmkg.siaran.store'), $this->isian(['berakhir_pada' => now()->subHour()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('berakhir_pada');

        // ditarik → tidak berlaku lagi
        $this->put(route('bmkg.siaran.update', $p), $this->isian())->assertSessionHas('sukses');
        $this->assertSame(0, PeringatanWarga::berlaku()->count());
        $this->delete(route('bmkg.siaran.destroy', $p));
        $this->assertSame(0, PeringatanWarga::count());
    }

    public function test_bmkg_mati_halaman_tetap_terbuka_dan_data_lama_dipakai(): void
    {
        $this->palsukanBmkg();
        $b = new BmkgService;
        $this->assertNotEmpty($b->gempa());

        $b->segarkan();
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response('down', 500)]);
        $baru = new BmkgService;
        $this->assertNotEmpty($baru->gempa());                           // cadangan
        $this->assertNotEmpty($baru->gagal());

        Cache::flush();
        $this->get(route('bmkg.index'))->assertOk()->assertSee('BMKG sedang tidak bisa dihubungi');
    }

    /** Modal di dalam konten tertimpa lapisan gelapnya sendiri sehingga tidak bisa diklik. */
    public function test_modal_berada_di_luar_konten_halaman(): void
    {
        $html = $this->get(route('bmkg.index'))->assertOk()->getContent();
        foreach (['aturModal', 'siarModal'] as $id) {
            $this->assertSame(1, substr_count($html, "id=\"{$id}\""));
            $this->assertGreaterThan(strpos($html, '</main>'), strpos($html, "id=\"{$id}\""));
        }
    }

    public function test_pengaturan_dan_izin(): void
    {
        $this->palsukanBmkg();
        $this->put(route('bmkg.pengaturan.update'), ['kode_wilayah' => '3203072008', 'radius_gempa' => 200, 'perairan' => ['P.J.03']])->assertSessionHas('sukses');
        $this->assertSame(['32.03.07.2008', ['P.J.03']], [PengaturanBmkg::sole()->kode_wilayah, PengaturanBmkg::sole()->perairan]);
        $this->put(route('bmkg.pengaturan.update'), ['kode_wilayah' => '../../x', 'radius_gempa' => 200])->assertSessionHasErrors('kode_wilayah');

        $this->assertSame(['lihat'], HakAkses::denganIzinBmkg(['pesan_warga' => ['lihat']])['bmkg']);
        $this->assertContains('tambah', HakAkses::denganIzinBmkg(['pesan_warga' => ['lihat', 'tambah']])['bmkg']);

        $this->actingAs($this->buatPengguna($this->buatPeran('Pemantau', ['bmkg' => ['lihat']])));
        $this->get(route('bmkg.index'))->assertOk()->assertDontSee('data-kirim-jenis', false);
        $this->post(route('bmkg.siaran.store'), $this->isian())->assertForbidden();
    }

    public function test_warga_melihat_peringatan_di_layanan_mandiri(): void
    {
        $this->palsukanBmkg();
        $this->post(route('bmkg.siaran.store'), $this->isian());
        PeringatanWarga::create(['jenis' => 'rob', 'tingkat' => 'info', 'judul' => 'Sudah lewat', 'pesan' => 'x', 'mulai_pada' => now()->subDays(2), 'berakhir_pada' => now()->subDay()]);

        Penduduk::create(['nama' => 'Siti Aminah', 'nik' => '3203015708900002', 'no_kk' => '3203010101100001', 'tempat_lahir' => 'Cianjur', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '1990-08-17', 'agama' => 'Islam']);
        $akun = (new WargaAkun)->forceFill(['nik' => '3203015708900002', 'nama_pendaftar' => 'Siti Aminah', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-08-17',
            'no_hp' => '08123456789', 'diminta_at' => now()->subHour(), 'sandi' => Hash::make('583920')]);
        $akun->selesaikanPendaftaran();
        auth()->guard('web')->logout();
        $this->post(route('web.mandiri.masuk.proses'), ['nik' => '3203015708900002', 'password' => '583920']);

        $this->get(route('web.mandiri.cuaca'))->assertOk()->assertSee('Waspada hujan petir')->assertSee('Amankan jemuran')->assertSee('Hujan Sedang')->assertDontSee('Sudah lewat');
        $this->get(route('web.mandiri.beranda'))->assertOk()->assertSee('bm-pita', false)->assertSee('Waspada hujan petir');
    }
}

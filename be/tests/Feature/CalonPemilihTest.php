<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use Database\Seeders\PendudukSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CalonPemilihTest extends TestCase
{
    use RefreshDatabase;

    private const TGL = '2026-07-18';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, WilayahSeeder::class, PendudukSeeder::class]);
    }

    private function nikCalon(string $tanggal = self::TGL): array
    {
        return Penduduk::calonPemilih(Carbon::parse($tanggal))->pluck('nik')->sort()->values()->all();
    }

    /** Set atribut satu warga hidup (dipakai menyusun kasus batas). */
    private function warga(int $urut, array $attr): Penduduk
    {
        $p = Penduduk::where('status_dasar', 'hidup')->orderBy('id')->skip($urut)->firstOrFail();
        $p->forceFill($attr)->save();

        return $p->fresh();
    }

    public function test_hasil_sama_dengan_data_fe(): void
    {
        $fe = json_decode(file_get_contents(base_path('../assets/data/calon-pemilih.json')), true);
        $this->assertSame(self::TGL, $fe['tanggal_pemilihan']);
        $this->assertSame(collect($fe['calon'])->pluck('nik')->sort()->values()->all(), $this->nikCalon());

        $umurFe = collect($fe['calon'])->pluck('umur_pada_pemilihan', 'nik');
        foreach (Penduduk::calonPemilih(Carbon::parse(self::TGL))->get() as $p) {
            $this->assertSame($umurFe[$p->nik], $p->umurPada(Carbon::parse(self::TGL)), $p->nik);
        }
    }

    public function test_syarat_umur_kawin_status_dasar_dan_non_warga(): void
    {
        $tgl = Carbon::parse(self::TGL);
        $tepat17 = $this->warga(0, ['tanggal_lahir' => '2009-07-18', 'status_kawin' => 'Belum Kawin']);
        $kurangSehari = $this->warga(1, ['tanggal_lahir' => '2009-07-19', 'status_kawin' => 'Belum Kawin']);
        $mudaKawin = $this->warga(2, ['tanggal_lahir' => '2010-01-01', 'status_kawin' => 'Kawin']);
        $mati = $this->warga(3, ['tanggal_lahir' => '1980-01-01', 'status_kawin' => 'Kawin', 'status_dasar' => 'mati']);
        $nonWarga = $this->warga(4, ['tanggal_lahir' => '1980-01-01', 'status_warga' => Penduduk::NON_WARGA]);

        $nik = $this->nikCalon();
        $this->assertContains($tepat17->nik, $nik);           // ulang tahun ke-17 tepat di hari pemilihan
        $this->assertNotContains($kurangSehari->nik, $nik);   // 16 th, belum kawin
        $this->assertContains($mudaKawin->nik, $nik);          // < 17 tapi sudah kawin
        $this->assertNotContains($mati->nik, $nik);
        $this->assertNotContains($nonWarga->nik, $nik);
        $this->assertSame(17, $tepat17->umurPada($tgl));

        // Tanggal pemilihan sehari kemudian → yang kurang sehari kini memenuhi
        $this->assertContains($kurangSehari->nik, $this->nikCalon('2026-07-19'));
    }

    public function test_halaman_statistik_filter_dan_urut(): void
    {
        $this->get(route('calon-pemilih.index', ['tanggal_pemilihan' => self::TGL]))->assertOk()
            ->assertSee('Daftar Calon Pemilih untuk Tanggal Pemilihan 18-07-2026')
            ->assertSeeInOrder(['>Umur <', 'Pekerjaan', '>Status<'], false)
            ->assertSeeInOrder(['20', 'Total Calon Pemilih', '12', 'Laki-laki', '8', 'Perempuan', '12', 'Sudah/Pernah Kawin'])
            ->assertSee(route('penduduk.index', ['q' => '3203040404040021']), false)
            ->assertSee('20 data');

        $r = $this->get(route('calon-pemilih.index', ['tanggal_pemilihan' => self::TGL, 'jenis_kelamin' => 'P']));
        $r->assertOk()->assertSee('8 data')->assertDontSee('gender-pill l', false);

        $this->get(route('calon-pemilih.index', ['tanggal_pemilihan' => self::TGL, 'status_kawin' => 'Cerai Mati', 'q' => '3203040404040021']))
            ->assertOk()->assertSee('1 data')->assertSee('Rina Halimah');

        $dusun = Penduduk::calonPemilih(Carbon::parse(self::TGL))->get()->countBy('dusun');
        [$namaDusun, $n] = [$dusun->keys()->first(), $dusun->first()];
        $this->get(route('calon-pemilih.index', ['tanggal_pemilihan' => self::TGL, 'dusun' => $namaDusun]))
            ->assertOk()->assertSee("{$n} data");

        // Urut umur menurun: tertua (70) lebih dulu dari termuda (22)
        $this->get(route('calon-pemilih.index', ['tanggal_pemilihan' => self::TGL, 'sort' => 'umur', 'dir' => 'desc']))
            ->assertOk()->assertSeeInOrder(['text-center">70', 'text-center">22'], false);
        $this->get(route('calon-pemilih.index', ['sort' => 'no_kk', 'dir' => 'asc']))->assertOk();
    }

    public function test_tanggal_tidak_valid_jatuh_ke_hari_ini(): void
    {
        $this->get(route('calon-pemilih.index', ['tanggal_pemilihan' => '2026-02-31']))->assertOk()
            ->assertSee('Tanggal Pemilihan '.now()->format('d-m-Y'));
        $this->get(route('calon-pemilih.index'))->assertOk()
            ->assertSee('value="'.now()->toDateString().'"', false);
    }

    public function test_ekspor_dan_menu(): void
    {
        $this->get(route('calon-pemilih.ekspor', ['format' => 'excel', 'tanggal_pemilihan' => self::TGL]))->assertOk()
            ->assertDownload('calon-pemilih-20260718.xlsx');

        $pdf = $this->get(route('calon-pemilih.ekspor', ['format' => 'pdf', 'tanggal_pemilihan' => self::TGL, 'stream' => 1]));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->get(route('calon-pemilih.index'))
            ->assertSee('href="'.route('calon-pemilih.index').'" class="sidebar__link  active', false)
            ->assertSee('aria-expanded="true" aria-controls="popMenu"', false);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Keluarga;
use App\Models\Penduduk;
use App\Models\Surat;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_beranda_tampil_dengan_angka_dari_database(): void
    {
        $hidup = Penduduk::where('status_dasar', 'hidup');
        $total = (clone $hidup)->count();
        $laki = (clone $hidup)->where('jenis_kelamin', 'L')->count();

        $this->get('/admin')->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('Dasbor')
            ->assertSee('data-count="'.$total.'"', false)
            ->assertSee('data-count="'.Keluarga::where('status', 'Aktif')->count().'"', false)
            ->assertSee('data-count="'.$laki.'"', false)
            ->assertSee('Sukamaju, Cianjur')
            ->assertSee('H. Sudirman, S.Sos')
            ->assertSee(route('penduduk.create'), false)
            ->assertDontSee('.html"', false);
    }

    public function test_data_pribadi_hanya_untuk_yang_berizin_dan_nik_disamarkan(): void
    {
        $p = Penduduk::latest('id')->firstOrFail();
        $this->get('/admin')->assertOk()->assertSee('Penduduk Terbaru')
            ->assertSee($p->nama)->assertSee($p->nik_tersamar)->assertDontSee($p->nik);

        $jdih = $this->buatPeran('Petugas JDIH', ['jdih' => ['lihat']]);
        $this->actingAs($this->buatPengguna($jdih, ['username' => 'jdih']));
        $this->get('/admin')->assertOk()->assertSee('Total Penduduk')
            ->assertDontSee('Penduduk Terbaru')->assertDontSee('Aktivitas Terbaru')->assertDontSee('perlu tindakan')
            ->assertDontSee($p->nama)->assertDontSee('Indah Setiawan');

        // Hanya arsip surat: aktivitas surat tampil, aktivitas penduduk tidak
        $arsip = $this->buatPeran('Petugas Arsip', ['surat_arsip' => ['lihat']]);
        $this->actingAs($this->buatPengguna($arsip, ['username' => 'arsip']));
        $this->get('/admin')->assertOk()->assertSee('Surat dibuat')->assertDontSee('Penduduk terdaftar')->assertDontSee('Penduduk Terbaru');
    }

    public function test_penduduk_mati_dan_non_warga_tidak_dihitung(): void
    {
        $awal = Penduduk::where('status_dasar', 'hidup')->count();
        Penduduk::where('status_dasar', 'hidup')->first()->update(['status_dasar' => 'mati']);

        $this->get('/admin')->assertOk()->assertSee('data-count="'.($awal - 1).'"', false);
        // Non-warga ada di DB (status hidup) tapi WargaScope menyaringnya
        $this->assertGreaterThan(0, Penduduk::semua()->where('status_warga', Penduduk::NON_WARGA)->count());
    }

    public function test_permohonan_terbuka_tampil_yang_selesai_tidak(): void
    {
        $this->get('/admin')->assertOk()
            ->assertSee('7 perlu tindakan')
            ->assertSee('Indah Setiawan')
            ->assertDontSee('Sudah Diambil ·');
    }

    public function test_surat_tercetak_sama_dengan_arsip_dan_bertaut_ke_arsip(): void
    {
        $tahun = (int) now()->year;
        $this->travelTo(now()->setDate($tahun, 3, 20));
        Surat::query()->delete();
        $buat = fn (string $tgl, string $jenis) => Surat::create([
            'nama_surat' => $jenis, 'nama_pemohon' => 'Uji', 'tanggal' => $tgl, 'status' => 'Selesai',
            'tahun' => (int) substr($tgl, 0, 4),
        ]);
        $buat("$tahun-03-02", 'Surat Keterangan Domisili');
        $buat("$tahun-03-15", 'Surat Keterangan Domisili');
        $buat("$tahun-01-10", 'Surat Keterangan Usaha');
        $buat(($tahun - 1).'-11-05', 'Surat Keterangan Usaha');

        $res = $this->get('/admin')->assertOk();
        $s = $res->viewData('surat');
        $this->assertSame($tahun, $s['tahun']);
        $this->assertSame(3, $s['total_tahun']);
        $this->assertSame(2, $s['bulan_ini']);
        $this->assertSame(4, $s['total']);
        $this->assertSame([1 => 1, 2 => 0, 3 => 2], array_slice($s['per_bulan'], 0, 3, true));
        $this->assertSame(['Surat Keterangan Domisili' => 2, 'Surat Keterangan Usaha' => 1], $s['per_jenis']->all());

        $res->assertSee(route('surat.index'), false)
            ->assertSee(e(route('surat.index', ['tahun' => $tahun, 'bulan' => 3])), false)
            ->assertSee(e(route('surat.index', ['tahun' => $tahun, 'jenis_surat' => 'Surat Keterangan Domisili'])), false);

        // Angka sama dengan halaman arsip yang dituju
        $this->get(route('surat.index', ['tahun' => $tahun, 'bulan' => 3]))->assertSee('2 arsip surat');

        // Tahun lain yang punya arsip bisa dipilih; tahun tanpa arsip → tahun berjalan
        $lalu = $this->get('/admin?tahun_surat='.($tahun - 1))->viewData('surat');
        $this->assertSame([$tahun - 1, 1], [$lalu['tahun'], $lalu['total_tahun']]);
        $this->assertSame($tahun, $this->get('/admin?tahun_surat=1999')->viewData('surat')['tahun']);
    }

    public function test_database_kosong_tetap_tampil(): void
    {
        Penduduk::semua()->delete();

        $this->get('/admin')->assertOk()->assertSee('Belum ada data penduduk.');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Keluarga;
use App\Models\Penduduk;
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

        $this->get('/')->assertOk()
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

    public function test_penduduk_mati_dan_non_warga_tidak_dihitung(): void
    {
        $awal = Penduduk::where('status_dasar', 'hidup')->count();
        Penduduk::where('status_dasar', 'hidup')->first()->update(['status_dasar' => 'mati']);

        $this->get('/')->assertOk()->assertSee('data-count="'.($awal - 1).'"', false);
        // Non-warga ada di DB (status hidup) tapi WargaScope menyaringnya
        $this->assertGreaterThan(0, Penduduk::semua()->where('status_warga', Penduduk::NON_WARGA)->count());
    }

    public function test_permohonan_terbuka_tampil_yang_selesai_tidak(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('7 perlu tindakan')
            ->assertSee('Indah Setiawan')
            ->assertDontSee('Sudah Diambil ·');
    }

    public function test_database_kosong_tetap_tampil(): void
    {
        Penduduk::semua()->delete();

        $this->get('/')->assertOk()->assertSee('Belum ada data penduduk.');
    }
}

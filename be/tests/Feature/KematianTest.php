<?php

namespace Tests\Feature;

use App\Models\Kematian;
use App\Models\Keluarga;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KematianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, WilayahSeeder::class]);
    }

    private function penduduk(string $nik, array $ubah = []): Penduduk
    {
        $rt = Wilayah::cariRt('Dusun Melati', '001', '001');

        return Penduduk::create(array_merge([
            'nama' => 'Warga '.substr($nik, -3),
            'nik' => $nik,
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'tanggal_lahir' => '1960-01-01',
            'status_dasar' => 'hidup',
            'wilayah_id' => $rt?->id,
        ], $ubah));
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nik' => '3203110101110001',
            'nama' => 'Almarhum Uji',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1960-01-01',
            'tanggal_mati' => '2026-06-01',
            'sebab' => 'Sakit',
            'tempat_mati' => 'Rumah',
            'dusun' => 'Dusun Melati',
            'pelapor' => 'Keluarga',
            'status' => 'Tercatat',
        ], $ubah);
    }

    public function test_index_menampilkan_daftar(): void
    {
        $p = $this->penduduk('3203110101110001', ['nama' => 'Pak Wafat']);
        app(\App\Services\KematianService::class)->buat($this->dataValid(['nik' => $p->nik, 'nama' => $p->nama]));

        $this->get(route('kematian.index'))
            ->assertOk()->assertSee('Kematian')->assertSee('Pak Wafat');
    }

    public function test_store_mengubah_status_dasar_mati_dan_log(): void
    {
        $p = $this->penduduk('3203110101110001');
        $this->assertSame('hidup', $p->status_dasar);

        $this->post(route('kematian.store'), $this->dataValid(['nik' => $p->nik]))
            ->assertRedirect(route('kematian.index'))->assertSessionHas('sukses');

        $this->assertSame('mati', $p->fresh()->status_dasar);
        $kematian = Kematian::first();
        $this->assertSame($p->id, $kematian->penduduk_id);
        $this->assertDatabaseHas('log_penduduk', ['penduduk_id' => $p->id, 'peristiwa' => 'mati']);
    }

    public function test_kepala_keluarga_wafat_ditandai_di_flash(): void
    {
        $rt = Wilayah::cariRt('Dusun Melati', '001', '001');
        $kk = Keluarga::create(['no_kk' => '3203000000000001', 'wilayah_id' => $rt?->id, 'kelas_sosial' => 'Mampu', 'status' => 'Aktif']);
        $kepala = $this->penduduk('3203110101110001', ['shdk' => 'Kepala Keluarga', 'keluarga_id' => $kk->id]);

        $this->post(route('kematian.store'), $this->dataValid(['nik' => $kepala->nik]))
            ->assertSessionHas('sukses', fn ($p) => str_contains($p, 'Kepala Keluarga'));
    }

    public function test_destroy_mengembalikan_status_hidup(): void
    {
        $p = $this->penduduk('3203110101110001');
        app(\App\Services\KematianService::class)->buat($this->dataValid(['nik' => $p->nik]));
        $kematian = Kematian::first();
        $this->assertSame('mati', $p->fresh()->status_dasar);

        $this->delete(route('kematian.destroy', $kematian))->assertRedirect(route('kematian.index'));

        $this->assertSame('hidup', $p->fresh()->status_dasar);
        $this->assertDatabaseMissing('kematian', ['id' => $kematian->id]);
        $this->assertDatabaseMissing('log_penduduk', ['ref_type' => 'kematian', 'ref_id' => $kematian->id]);
    }

    public function test_store_menolak_penduduk_tidak_hidup(): void
    {
        $this->penduduk('3203110101110001', ['status_dasar' => 'mati']);
        $this->post(route('kematian.store'), $this->dataValid())
            ->assertSessionHasErrors('nik');
    }

    public function test_store_menolak_nik_tidak_terdaftar(): void
    {
        $this->post(route('kematian.store'), $this->dataValid(['nik' => '3203999999999999']))
            ->assertSessionHasErrors('nik');
    }

    public function test_store_menolak_tanggal_mati_masa_depan(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('kematian.store'), $this->dataValid(['tanggal_mati' => now()->addYear()->toDateString()]))
            ->assertSessionHasErrors('tanggal_mati');
    }

    public function test_store_menolak_tanggal_mati_sebelum_lahir(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('kematian.store'), $this->dataValid(['tanggal_lahir' => '2000-01-01', 'tanggal_mati' => '1990-01-01']))
            ->assertSessionHasErrors('tanggal_mati');
    }

    public function test_store_menolak_sebab_di_luar_daftar(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('kematian.store'), $this->dataValid(['sebab' => 'Diculik Alien']))
            ->assertSessionHasErrors('sebab');
    }

    public function test_filter_sebab(): void
    {
        $this->penduduk('3203110101110001', ['nama' => 'Mati Sakit']);
        $this->penduduk('3203220202220002', ['nama' => 'Mati Tua']);
        $svc = app(\App\Services\KematianService::class);
        $svc->buat($this->dataValid(['nik' => '3203110101110001', 'nama' => 'Mati Sakit', 'sebab' => 'Sakit']));
        $svc->buat($this->dataValid(['nik' => '3203220202220002', 'nama' => 'Mati Tua', 'sebab' => 'Usia Tua']));

        $this->get(route('kematian.index', ['sebab' => 'Usia Tua']))
            ->assertSee('Mati Tua')->assertDontSee('Mati Sakit');
    }

    public function test_store_gagal_sistem_rollback_dan_flash_gagal(): void
    {
        $p = $this->penduduk('3203110101110001');
        \App\Models\LogPenduduk::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('kematian.create'))
            ->post(route('kematian.store'), $this->dataValid(['nik' => $p->nik]))
            ->assertRedirect(route('kematian.create'))
            ->assertSessionHas('gagal');

        $this->assertDatabaseCount('kematian', 0);
        $this->assertSame('hidup', $p->fresh()->status_dasar);
    }

    public function test_error_validasi_tampil_sebagai_popup_di_form(): void
    {
        $this->from(route('kematian.create'))
            ->followingRedirects()
            ->post(route('kematian.store'), $this->dataValid(['nik' => '3203999999999999']))
            ->assertOk()
            ->assertSee('id="sdServerErrors"', false);
    }
}

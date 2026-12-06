<?php

namespace Tests\Feature;

use App\Models\LogPenduduk;
use App\Models\Mutasi;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MutasiTest extends TestCase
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
            'tanggal_lahir' => '1990-01-01',
            'status_dasar' => 'hidup',
            'wilayah_id' => $rt?->id,
        ], $ubah));
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'jenis_mutasi' => 'Pindah Keluar',
            'tanggal' => '2026-06-01',
            'status' => 'Tercatat',
            'nik' => '3203110101110001',
            'nama' => 'Warga Uji',
            'jenis_kelamin' => 'L',
            'dusun' => 'Dusun Melati',
            'tujuan' => 'Kota Bandung',
            'alasan' => 'Pekerjaan',
        ], $ubah);
    }

    public function test_index_menampilkan_daftar(): void
    {
        $this->penduduk('3203110101110001', ['nama' => 'Budi Pindah']);
        app(\App\Services\MutasiService::class)->buat($this->dataValid(['nama' => 'Budi Pindah']));

        $this->get(route('mutasi.index'))
            ->assertOk()
            ->assertSee('Mutasi')
            ->assertSee('Budi Pindah')
            ->assertSee('Pindah Keluar');
    }

    public function test_store_pindah_keluar_mengubah_status_dasar_dan_log(): void
    {
        $p = $this->penduduk('3203110101110001', ['nama' => 'Sang Warga']);
        $this->assertSame('hidup', $p->status_dasar);

        $this->post(route('mutasi.store'), $this->dataValid(['nik' => $p->nik, 'nama' => $p->nama]))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('sukses');

        $this->assertSame('pindah', $p->fresh()->status_dasar);
        $this->assertDatabaseHas('log_penduduk', ['penduduk_id' => $p->id, 'peristiwa' => 'pindah_keluar']);
        $mutasi = Mutasi::first();
        $this->assertSame($p->id, $mutasi->penduduk_id);
    }

    public function test_store_pindah_masuk_status_hidup(): void
    {
        $p = $this->penduduk('3203110101110001', ['status_dasar' => 'pindah']);

        $this->post(route('mutasi.store'), $this->dataValid([
            'jenis_mutasi' => 'Pindah Masuk', 'nik' => $p->nik, 'nama' => $p->nama,
            'asal' => 'Desa Lain', 'tujuan' => null,
        ]))->assertRedirect(route('mutasi.index'));

        $this->assertSame('hidup', $p->fresh()->status_dasar);
        $this->assertDatabaseHas('log_penduduk', ['penduduk_id' => $p->id, 'peristiwa' => 'pindah_masuk']);
    }

    public function test_destroy_mengembalikan_status_dan_hapus_log(): void
    {
        $p = $this->penduduk('3203110101110001');
        app(\App\Services\MutasiService::class)->buat($this->dataValid(['nik' => $p->nik, 'nama' => $p->nama]));
        $mutasi = Mutasi::first();
        $this->assertSame('pindah', $p->fresh()->status_dasar);

        $this->delete(route('mutasi.destroy', $mutasi))->assertRedirect(route('mutasi.index'));

        $this->assertSame('hidup', $p->fresh()->status_dasar);
        $this->assertDatabaseMissing('mutasi', ['id' => $mutasi->id]);
        $this->assertDatabaseMissing('log_penduduk', ['ref_type' => 'mutasi', 'ref_id' => $mutasi->id]);
    }

    public function test_update_mengganti_jenis_membalik_efek(): void
    {
        $p = $this->penduduk('3203110101110001');
        app(\App\Services\MutasiService::class)->buat($this->dataValid(['nik' => $p->nik, 'nama' => $p->nama]));
        $mutasi = Mutasi::first();
        $this->assertSame('pindah', $p->fresh()->status_dasar);

        // ubah jadi Pindah Masuk → status kembali hidup
        $this->put(route('mutasi.update', $mutasi), $this->dataValid([
            'nik' => $p->nik, 'nama' => $p->nama,
            'jenis_mutasi' => 'Pindah Masuk', 'asal' => 'Desa Lain', 'tujuan' => null,
        ]))->assertRedirect(route('mutasi.index'));

        $this->assertSame('hidup', $p->fresh()->status_dasar);
    }

    public function test_filter_jenis_mutasi(): void
    {
        $this->penduduk('3203110101110001', ['nama' => 'Yang Keluar']);
        $this->penduduk('3203220202220002', ['nama' => 'Yang Masuk']);
        $svc = app(\App\Services\MutasiService::class);
        $svc->buat($this->dataValid(['nik' => '3203110101110001', 'nama' => 'Yang Keluar']));
        $svc->buat($this->dataValid(['nik' => '3203220202220002', 'nama' => 'Yang Masuk', 'jenis_mutasi' => 'Pindah Masuk', 'asal' => 'X', 'tujuan' => null]));

        $this->get(route('mutasi.index', ['jenis_mutasi' => 'Pindah Masuk']))
            ->assertSee('Yang Masuk')->assertDontSee('Yang Keluar');
    }

    public function test_store_menolak_tanggal_masa_depan(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('mutasi.store'), $this->dataValid(['tanggal' => now()->addYear()->toDateString()]))
            ->assertSessionHasErrors('tanggal');
    }

    public function test_store_menolak_tujuan_kosong_saat_pindah_keluar(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('mutasi.store'), $this->dataValid(['tujuan' => null]))
            ->assertSessionHasErrors('tujuan');
    }

    public function test_store_menolak_jenis_di_luar_referensi(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('mutasi.store'), $this->dataValid(['jenis_mutasi' => 'Kelahiran']))
            ->assertSessionHasErrors('jenis_mutasi');
    }

    public function test_store_gagal_sistem_rollback_dan_flash_gagal(): void
    {
        $p = $this->penduduk('3203110101110001');
        // Gagal saat menulis log → perubahan status_dasar harus ikut dibatalkan
        \App\Models\LogPenduduk::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('mutasi.create'))
            ->post(route('mutasi.store'), $this->dataValid(['nik' => $p->nik, 'nama' => $p->nama]))
            ->assertRedirect(route('mutasi.create'))
            ->assertSessionHas('gagal');

        $this->assertDatabaseCount('mutasi', 0);
        $this->assertSame('hidup', $p->fresh()->status_dasar);
    }
}

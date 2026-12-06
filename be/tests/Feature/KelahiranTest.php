<?php

namespace Tests\Feature;

use App\Models\Kelahiran;
use App\Models\Keluarga;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelahiranTest extends TestCase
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
            'jenis_kelamin' => 'P',
            'agama' => 'Kristen',
            'tanggal_lahir' => '1990-01-01',
            'status_dasar' => 'hidup',
            'wilayah_id' => $rt?->id,
        ], $ubah));
    }

    /** Ibu ber-KK (agar bayi bisa gabung KK). */
    private function ibuBerKk(): Penduduk
    {
        $rt = Wilayah::cariRt('Dusun Melati', '001', '001');
        $kk = Keluarga::create(['no_kk' => '3203000000000001', 'wilayah_id' => $rt?->id, 'kelas_sosial' => 'Mampu', 'status' => 'Aktif']);

        return $this->penduduk('3203222202220002', ['nama' => 'Ibu Bayi', 'keluarga_id' => $kk->id, 'no_kk' => $kk->no_kk, 'agama' => 'Kristen']);
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'no_akta' => '474/001/2026',
            'nik_anak' => '3203509999990001',
            'nama_anak' => 'Bayi Uji',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2026-06-01',
            'jam_lahir' => '08:30',
            'anak_ke' => 2,
            'berat_kg' => 3.2,
            'panjang_cm' => 49,
            'penolong' => 'Bidan',
            'nik_ibu' => '3203222202220002',
            'nama_ibu' => 'Ibu Bayi',
            'dusun' => 'Dusun Melati',
            'status' => 'Tercatat',
        ], $ubah);
    }

    public function test_index_menampilkan_daftar(): void
    {
        $this->ibuBerKk();
        app(\App\Services\KelahiranService::class)->buat($this->dataValid());

        $this->get(route('kelahiran.index'))
            ->assertOk()->assertSee('Kelahiran')->assertSee('Bayi Uji')->assertSee('Bidan');
    }

    public function test_store_membuat_bayi_sebagai_penduduk_gabung_kk_ibu(): void
    {
        $ibu = $this->ibuBerKk();
        $sebelum = Penduduk::count();

        $this->post(route('kelahiran.store'), $this->dataValid())
            ->assertRedirect(route('kelahiran.index'))->assertSessionHas('sukses');

        // bayi jadi penduduk baru
        $this->assertSame($sebelum + 1, Penduduk::count());
        $bayi = Penduduk::where('nik', '3203509999990001')->first();
        $this->assertNotNull($bayi);
        $this->assertSame('Anak', $bayi->shdk);
        $this->assertSame('hidup', $bayi->status_dasar);
        $this->assertSame($ibu->keluarga_id, $bayi->keluarga_id);  // gabung KK ibu
        $this->assertSame('Kristen', $bayi->agama);                 // warisi agama ibu
        // kelahiran ter-link ke bayi + log lahir
        $kelahiran = Kelahiran::first();
        $this->assertSame($bayi->id, $kelahiran->anak_id);
        $this->assertDatabaseHas('log_penduduk', ['penduduk_id' => $bayi->id, 'peristiwa' => 'lahir']);
    }

    public function test_destroy_menghapus_bayi_dan_log(): void
    {
        $this->ibuBerKk();
        app(\App\Services\KelahiranService::class)->buat($this->dataValid());
        $kelahiran = Kelahiran::first();
        $bayiId = $kelahiran->anak_id;

        $this->delete(route('kelahiran.destroy', $kelahiran))->assertRedirect(route('kelahiran.index'));

        $this->assertDatabaseMissing('kelahiran', ['id' => $kelahiran->id]);
        $this->assertDatabaseMissing('penduduk', ['id' => $bayiId]);
        $this->assertDatabaseMissing('log_penduduk', ['penduduk_id' => $bayiId]);
    }

    public function test_store_menolak_ibu_tidak_terdaftar(): void
    {
        $this->post(route('kelahiran.store'), $this->dataValid(['nik_ibu' => '3203999999999999']))
            ->assertSessionHasErrors('nik_ibu');
    }

    public function test_store_menolak_nik_anak_duplikat(): void
    {
        $this->ibuBerKk();
        $this->penduduk('3203509999990001', ['nama' => 'Sudah Ada']);

        $this->post(route('kelahiran.store'), $this->dataValid())
            ->assertSessionHasErrors('nik_anak');
    }

    public function test_store_menolak_tanggal_masa_depan(): void
    {
        $this->ibuBerKk();
        $this->post(route('kelahiran.store'), $this->dataValid(['tanggal_lahir' => now()->addYear()->toDateString()]))
            ->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_filter_jenis_kelamin(): void
    {
        $this->ibuBerKk();
        $svc = app(\App\Services\KelahiranService::class);
        $svc->buat($this->dataValid(['nik_anak' => '3203509999990001', 'nama_anak' => 'Bayi L', 'jenis_kelamin' => 'L']));
        $svc->buat($this->dataValid(['nik_anak' => '3203509999990002', 'nama_anak' => 'Bayi P', 'jenis_kelamin' => 'P', 'no_akta' => '474/002/2026']));

        $this->get(route('kelahiran.index', ['jenis_kelamin' => 'P']))
            ->assertSee('Bayi P')->assertDontSee('Bayi L');
    }

    public function test_store_gagal_sistem_rollback_dan_flash_gagal(): void
    {
        $this->ibuBerKk();
        $sebelum = Penduduk::count();
        \App\Models\LogPenduduk::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('kelahiran.create'))
            ->post(route('kelahiran.store'), $this->dataValid())
            ->assertRedirect(route('kelahiran.create'))
            ->assertSessionHas('gagal');

        $this->assertDatabaseCount('kelahiran', 0);
        $this->assertSame($sebelum, Penduduk::count()); // bayi tidak jadi dibuat
    }
}

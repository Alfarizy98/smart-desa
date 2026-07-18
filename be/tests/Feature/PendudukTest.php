<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\Wilayah;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendudukTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, WilayahSeeder::class]);
    }

    /** Data POST minimal yang valid (field wajib form). */
    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Tes Warga',
            'nik' => '3203990101990001',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1999-01-01',
            'agama' => 'Islam',
            'ktp_el' => 'SUDAH REKAM',
            'status_kawin' => 'Belum Kawin',
            'shdk' => 'Anak',
            'kewarganegaraan' => 'WNI',
            'dusun' => 'Dusun Melati',
            'rw' => '001',
            'rt' => '001',
            'status_penduduk' => 'Tetap',
            'status_dasar' => 'hidup',
        ], $ubah);
    }

    private function buatPenduduk(array $ubah = []): Penduduk
    {
        $rt = Wilayah::cariRt('Dusun Melati', '001', '001');

        return Penduduk::create(array_merge([
            'nama' => 'Warga Contoh',
            'nik' => '3203880202880002',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1988-02-02',
            'agama' => 'Islam',
            'wilayah_id' => $rt?->id,
        ], $ubah));
    }

    public function test_halaman_list_tampil(): void
    {
        $this->buatPenduduk();

        $this->get(route('penduduk.index'))
            ->assertOk()
            ->assertSee('Data')
            ->assertSee('Warga Contoh');
    }

    public function test_filter_dusun_menyaring_data(): void
    {
        $this->buatPenduduk(['nama' => 'Warga Melati']);
        $rtLain = Wilayah::cariRt('Dusun Mawar', '001', '001')
            ?? Wilayah::cariRt('Dusun Mawar', '003', '001');
        $this->buatPenduduk(['nama' => 'Warga Mawar', 'nik' => '3203770303770003', 'wilayah_id' => $rtLain?->id]);

        $this->get(route('penduduk.index', ['dusun' => 'Dusun Melati']))
            ->assertOk()
            ->assertSee('Warga Melati')
            ->assertDontSee('Warga Mawar');
    }

    public function test_pencarian_q_menemukan_nik(): void
    {
        $this->buatPenduduk(['nama' => 'Target Cari', 'nik' => '3203660404660004']);
        $this->buatPenduduk(['nama' => 'Bukan Target', 'nik' => '3203550505550005']);

        $this->get(route('penduduk.index', ['q' => '3203660404660004']))
            ->assertOk()
            ->assertSee('Target Cari')
            ->assertDontSee('Bukan Target');
    }

    public function test_store_valid_menyimpan_dan_meresolve_wilayah(): void
    {
        $this->post(route('penduduk.store'), $this->dataValid())
            ->assertRedirect(route('penduduk.index'))
            ->assertSessionHas('sukses');

        $p = Penduduk::where('nik', '3203990101990001')->first();
        $this->assertNotNull($p);
        $this->assertSame('Dusun Melati', $p->dusun);
        $this->assertSame('001', $p->rt);
        $this->assertSame('hidup', $p->status_dasar);
    }

    public function test_store_menolak_nik_bukan_16_digit(): void
    {
        $this->post(route('penduduk.store'), $this->dataValid(['nik' => '12345']))
            ->assertSessionHasErrors('nik');

        $this->assertDatabaseCount('penduduk', 0);
    }

    public function test_store_menolak_nilai_di_luar_referensi(): void
    {
        $this->post(route('penduduk.store'), $this->dataValid(['agama' => 'Jedi']))
            ->assertSessionHasErrors('agama');
    }

    public function test_store_menolak_tanggal_lahir_masa_depan(): void
    {
        $this->post(route('penduduk.store'), $this->dataValid(['tanggal_lahir' => now()->addYear()->toDateString()]))
            ->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_store_menolak_nik_duplikat(): void
    {
        $this->buatPenduduk(['nik' => '3203990101990001']);

        $this->post(route('penduduk.store'), $this->dataValid())
            ->assertSessionHasErrors('nik');
    }

    public function test_update_mengubah_data(): void
    {
        $p = $this->buatPenduduk();

        $this->put(route('penduduk.update', $p), $this->dataValid([
            'nik' => $p->nik,
            'nama' => 'Nama Baru',
        ]))->assertRedirect(route('penduduk.index'));

        $this->assertSame('Nama Baru', $p->fresh()->nama);
    }

    public function test_destroy_menghapus_data(): void
    {
        $p = $this->buatPenduduk();

        $this->delete(route('penduduk.destroy', $p))
            ->assertRedirect(route('penduduk.index'));

        $this->assertDatabaseMissing('penduduk', ['id' => $p->id]);
    }

    public function test_sort_dir_liar_tidak_error(): void
    {
        $this->buatPenduduk();

        $this->get(route('penduduk.index', ['sort' => 'drop table', 'dir' => 'x']))
            ->assertOk();
    }
}

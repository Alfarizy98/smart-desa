<?php

namespace Tests\Feature;

use App\Models\Keluarga;
use App\Models\LogPenduduk;
use App\Models\Penduduk;
use App\Models\Wilayah;
use App\Services\KeluargaService;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeluargaTest extends TestCase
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
            'wilayah_id' => $rt?->id,
        ], $ubah));
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'no_kk' => '3203990000000001',
            'kelas_sosial' => 'Prasejahtera',
            'status' => 'Aktif',
            'nik_kepala' => '3203110101110001',
            'dusun' => 'Dusun Melati',
            'rw' => '001',
            'rt' => '001',
            'alamat' => 'Jl. Contoh No. 1',
            'tanggal_terbit' => '2020-01-01',
        ], $ubah);
    }

    private function service(): KeluargaService
    {
        return app(KeluargaService::class);
    }

    /** KK dengan kepala + beberapa anggota untuk uji aksi. */
    private function keluargaLengkap(): Keluarga
    {
        $kepala = $this->penduduk('3203110101110001', ['nama' => 'Kepala KK']);
        $anggota = $this->penduduk('3203220202220002', ['nama' => 'Anggota Satu']);

        $kk = $this->service()->buat($this->dataValid([
            'anggota' => [['nik' => $anggota->nik, 'shdk' => 'Anak']],
        ]));

        return $kk->fresh();
    }

    public function test_index_menampilkan_daftar_kk(): void
    {
        $this->keluargaLengkap();

        $this->get(route('kartu-keluarga.index'))
            ->assertOk()
            ->assertSee('Kartu')
            ->assertSee('3203990000000001')
            ->assertSee('Kepala KK');
    }

    public function test_store_membuat_kk_dan_menautkan_kepala(): void
    {
        $this->penduduk('3203110101110001', ['nama' => 'Calon Kepala']);

        $this->post(route('kartu-keluarga.store'), $this->dataValid())
            ->assertRedirect(route('kartu-keluarga.index'))
            ->assertSessionHas('sukses');

        $kk = Keluarga::where('no_kk', '3203990000000001')->first();
        $this->assertNotNull($kk);
        $this->assertSame('Calon Kepala', $kk->kepala->nama);
        $this->assertSame('Dusun Melati', $kk->dusun);
        $this->assertSame('001', $kk->rt);
    }

    public function test_store_menautkan_anggota_dengan_shdk_benar(): void
    {
        $kepala = $this->penduduk('3203110101110001', ['nama' => 'Sang Kepala']);
        $anak = $this->penduduk('3203220202220002', ['nama' => 'Si Anak']);
        $istri = $this->penduduk('3203330303330003', ['nama' => 'Sang Istri']);

        $this->post(route('kartu-keluarga.store'), $this->dataValid([
            'nik_kepala' => $kepala->nik,
            // pasangan nik+shdk berindeks eksplisit (spt dikirim JS setelah perbaikan)
            'anggota' => [
                ['nik' => $anak->nik, 'shdk' => 'Anak'],
                ['nik' => $istri->nik, 'shdk' => 'Istri'],
            ],
        ]))->assertRedirect(route('kartu-keluarga.index'));

        $this->assertSame('Kepala Keluarga', $kepala->fresh()->shdk);
        $this->assertSame('Anak', $anak->fresh()->shdk);   // BUKAN default Famili Lain
        $this->assertSame('Istri', $istri->fresh()->shdk);
    }

    public function test_anggota_yang_juga_kepala_tidak_diduplikasi(): void
    {
        $kepala = $this->penduduk('3203110101110001', ['nama' => 'Sang Kepala']);

        // kepala ikut dikirim sbg anggota → harus diabaikan (tetap 1 kepala)
        $this->post(route('kartu-keluarga.store'), $this->dataValid([
            'nik_kepala' => $kepala->nik,
            'anggota' => [['nik' => $kepala->nik, 'shdk' => 'Anak']],
        ]))->assertRedirect(route('kartu-keluarga.index'));

        $kk = Keluarga::where('no_kk', '3203990000000001')->first();
        $this->assertSame(1, $kk->anggota()->count());
        $this->assertSame('Kepala Keluarga', $kepala->fresh()->shdk);
    }

    public function test_store_menolak_no_kk_bukan_16_digit(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('kartu-keluarga.store'), $this->dataValid(['no_kk' => '123']))
            ->assertSessionHasErrors('no_kk');
    }

    public function test_store_menolak_alamat_kosong(): void
    {
        $this->penduduk('3203110101110001');
        $this->post(route('kartu-keluarga.store'), $this->dataValid(['alamat' => '']))
            ->assertSessionHasErrors('alamat');
    }

    public function test_store_menolak_no_kk_duplikat(): void
    {
        $this->keluargaLengkap();
        $this->penduduk('3203330303330003');

        $this->post(route('kartu-keluarga.store'), $this->dataValid([
            'no_kk' => '3203990000000001', 'nik_kepala' => '3203330303330003',
        ]))->assertSessionHasErrors('no_kk');
    }

    public function test_update_tanpa_ganti_no_kk_berhasil(): void
    {
        $kk = $this->keluargaLengkap();

        // Update field lain, no_kk TETAP sama → tidak boleh kena "No. KK sudah ada".
        $this->put(route('kartu-keluarga.update', $kk), $this->dataValid([
            'no_kk' => $kk->no_kk,
            'kelas_sosial' => 'Mampu',
            'status' => 'Arsip',
        ]))
            ->assertSessionDoesntHaveErrors()
            ->assertRedirect(route('kartu-keluarga.index'));

        $this->assertSame('Mampu', $kk->fresh()->kelas_sosial);
        $this->assertSame('Arsip', $kk->fresh()->status);
    }

    public function test_update_menambah_anggota_baru_dgn_shdk_benar(): void
    {
        $kk = $this->keluargaLengkap();
        $baru = $this->penduduk('3203660606660006', ['nama' => 'Anggota Update']);
        $jumlahAwal = $kk->anggota()->count();

        $this->put(route('kartu-keluarga.update', $kk), $this->dataValid([
            'no_kk' => $kk->no_kk,
            'nik_kepala' => $kk->kepala->nik,
            'anggota' => [['nik' => $baru->nik, 'shdk' => 'Cucu']],
        ]))->assertRedirect(route('kartu-keluarga.index'));

        $this->assertSame($kk->id, $baru->fresh()->keluarga_id);
        $this->assertSame('Cucu', $baru->fresh()->shdk);
        $this->assertSame($jumlahAwal + 1, $kk->fresh()->anggota()->count());
    }

    public function test_update_menolak_no_kk_milik_kk_lain(): void
    {
        $kk = $this->keluargaLengkap();
        $lain = $this->penduduk('3203550505550005');
        $kkLain = $this->service()->buat($this->dataValid([
            'no_kk' => '3203990000000002', 'nik_kepala' => $lain->nik,
        ]));

        // Pakai no_kk milik KK lain → harus ditolak
        $this->put(route('kartu-keluarga.update', $kk), $this->dataValid([
            'no_kk' => $kkLain->no_kk,
        ]))->assertSessionHasErrors('no_kk');
    }

    public function test_jadikan_kepala_mempertahankan_tepat_satu_kepala(): void
    {
        $kk = $this->keluargaLengkap();
        $anggota = $kk->anggota()->where('shdk', '!=', 'Kepala Keluarga')->first();

        $this->put(route('kartu-keluarga.anggota.jadikan-kepala', [$kk, $anggota->nik]))
            ->assertRedirect();

        $kk->refresh();
        $this->assertSame(1, $kk->anggota()->where('shdk', 'Kepala Keluarga')->count());
        $this->assertSame($anggota->nik, $kk->kepala->nik);
    }

    public function test_keluarkan_kepala_ditolak(): void
    {
        $kk = $this->keluargaLengkap();

        $this->delete(route('kartu-keluarga.anggota.destroy', [$kk, $kk->kepala->nik]))
            ->assertSessionHasErrors('nik');

        $this->assertSame(2, $kk->anggota()->count());
    }

    public function test_keluarkan_anggota_biasa_melepas_dari_kk(): void
    {
        $kk = $this->keluargaLengkap();
        $anggota = $kk->anggota()->where('shdk', '!=', 'Kepala Keluarga')->first();

        $this->delete(route('kartu-keluarga.anggota.destroy', [$kk, $anggota->nik]))
            ->assertRedirect();

        $this->assertNull($anggota->fresh()->keluarga_id);
        $this->assertSame(1, $kk->anggota()->count());
    }

    public function test_pecah_membuat_kk_baru_dengan_anggota_sebagai_kepala(): void
    {
        $kk = $this->keluargaLengkap();
        $anggota = $kk->anggota()->where('shdk', '!=', 'Kepala Keluarga')->first();

        $this->post(route('kartu-keluarga.anggota.pecah', [$kk, $anggota->nik]), [
            'no_kk_baru' => '3203990000000099',
        ])->assertRedirect();

        $baru = Keluarga::where('no_kk', '3203990000000099')->first();
        $this->assertNotNull($baru);
        $this->assertSame($anggota->nik, $baru->kepala->nik);
        $this->assertSame($baru->id, $anggota->fresh()->keluarga_id);
    }

    public function test_ubah_shdk_anggota(): void
    {
        $kk = $this->keluargaLengkap();
        $anggota = $kk->anggota()->where('shdk', '!=', 'Kepala Keluarga')->first();

        $this->put(route('kartu-keluarga.anggota.shdk', [$kk, $anggota->nik]), ['shdk' => 'Cucu'])
            ->assertRedirect();

        $this->assertSame('Cucu', $anggota->fresh()->shdk);
    }

    public function test_tambah_anggota_dan_mencatat_log(): void
    {
        $kk = $this->keluargaLengkap();
        $baru = $this->penduduk('3203440404440004', ['nama' => 'Anggota Baru']);

        $this->post(route('kartu-keluarga.anggota.store', $kk), ['nik' => $baru->nik, 'shdk' => 'Anak'])
            ->assertRedirect();

        $this->assertSame($kk->id, $baru->fresh()->keluarga_id);
        $this->assertDatabaseHas('log_penduduk', ['penduduk_id' => $baru->id, 'peristiwa' => 'ubah_data']);
    }

    public function test_destroy_melepas_anggota_tanpa_menghapus_penduduk(): void
    {
        $kk = $this->keluargaLengkap();
        $ids = $kk->anggota()->pluck('id');

        $this->delete(route('kartu-keluarga.destroy', $kk))
            ->assertRedirect(route('kartu-keluarga.index'));

        $this->assertDatabaseMissing('keluarga', ['id' => $kk->id]);
        foreach ($ids as $id) {
            $this->assertDatabaseHas('penduduk', ['id' => $id, 'keluarga_id' => null]);
        }
    }

    public function test_store_gagal_sistem_kembali_ke_form_dengan_flash_gagal(): void
    {
        $this->penduduk('3203110101110001');
        Keluarga::saving(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('kartu-keluarga.create'))
            ->post(route('kartu-keluarga.store'), $this->dataValid())
            ->assertRedirect(route('kartu-keluarga.create'))
            ->assertSessionHas('gagal');

        $this->assertDatabaseCount('keluarga', 0);
    }
}

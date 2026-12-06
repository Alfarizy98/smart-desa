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
            'alamat' => 'Jl. Contoh No. 1',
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

    public function test_store_menolak_alamat_kosong(): void
    {
        $this->post(route('penduduk.store'), $this->dataValid(['alamat' => '']))
            ->assertSessionHasErrors('alamat');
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

    public function test_error_validasi_tampil_sebagai_popup_di_form(): void
    {
        $this->from(route('penduduk.create'))
            ->followingRedirects()
            ->post(route('penduduk.store'), $this->dataValid(['nik' => '12345']))
            ->assertOk()
            ->assertSee('id="sdServerErrors"', false)
            ->assertSee('Data gagal disimpan');
    }

    public function test_store_gagal_sistem_rollback_dan_flash_gagal(): void
    {
        Penduduk::saving(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('penduduk.create'))
            ->post(route('penduduk.store'), $this->dataValid(['rt' => '009']))
            ->assertRedirect(route('penduduk.create'))
            ->assertSessionHas('gagal');

        $this->assertDatabaseCount('penduduk', 0);
        // Transaksi: node RT baru yang sempat dibuat ikut dibatalkan
        $this->assertNull(Wilayah::cariRt('Dusun Melati', '001', '009'));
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

    public function test_store_menormalisasi_rw_rt_dan_membuat_node_wilayah_baru(): void
    {
        $this->post(route('penduduk.store'), $this->dataValid([
            'dusun' => 'Dusun Mawar', 'rw' => '2', 'rt' => '9',
        ]))->assertSessionDoesntHaveErrors();

        $p = Penduduk::where('nik', '3203990101990001')->first();
        $this->assertSame('Dusun Mawar', $p->dusun);
        $this->assertSame('002', $p->rw); // "2" dinormalisasi
        $this->assertSame('009', $p->rt); // node RT baru dibuat otomatis
    }

    public function test_store_menyimpan_foto_unggahan(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $this->post(route('penduduk.store'), $this->dataValid([
            'foto' => \Illuminate\Http\UploadedFile::fake()->image('warga.jpg', 300, 300),
        ]))->assertSessionDoesntHaveErrors();

        $p = Penduduk::where('nik', '3203990101990001')->first();
        $this->assertNotNull($p->foto);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($p->foto);
    }

    public function test_store_menautkan_ayah_bila_nik_warga_terdaftar(): void
    {
        $ayah = $this->buatPenduduk(['nik' => '3203110101700010', 'jenis_kelamin' => 'L', 'nama' => 'Sang Ayah']);

        $this->post(route('penduduk.store'), $this->dataValid([
            'nik_ayah' => $ayah->nik, 'nama_ayah' => 'Sang Ayah',
        ]))->assertSessionDoesntHaveErrors();

        $p = Penduduk::where('nik', '3203990101990001')->first();
        $this->assertSame($ayah->id, $p->ayah_id);
    }

    public function test_halaman_rincian_menampilkan_biodata_dan_ektp(): void
    {
        $p = $this->buatPenduduk(['nama' => 'Warga Rincian', 'alamat' => 'Jl. Rincian 7']);

        $this->get(route('penduduk.show', $p))
            ->assertOk()
            ->assertSee('Biodata')
            ->assertSee('Warga Rincian')
            ->assertSee('Pratinjau e-KTP')
            ->assertSee('Jl. Rincian 7')
            ->assertSee($p->nik);
    }

    public function test_destroy_terpilih_menghapus_beberapa_sekaligus(): void
    {
        $a = $this->buatPenduduk(['nik' => '3203440101440001']);
        $b = $this->buatPenduduk(['nik' => '3203440101440002']);
        $tetap = $this->buatPenduduk(['nik' => '3203440101440003', 'nama' => 'Tidak Ikut']);

        $this->delete(route('penduduk.destroy-terpilih'), ['ids' => [$a->id, $b->id]])
            ->assertRedirect(route('penduduk.index'))
            ->assertSessionHas('sukses', '2 data penduduk terpilih dihapus.');

        $this->assertDatabaseMissing('penduduk', ['id' => $a->id]);
        $this->assertDatabaseMissing('penduduk', ['id' => $b->id]);
        $this->assertDatabaseHas('penduduk', ['id' => $tetap->id]);
    }

    public function test_destroy_terpilih_menolak_tanpa_ids(): void
    {
        $this->delete(route('penduduk.destroy-terpilih'), ['ids' => []])
            ->assertSessionHasErrors('ids');
    }

    public function test_ekspor_excel_mengunduh_xlsx(): void
    {
        $this->buatPenduduk();

        $res = $this->get(route('penduduk.ekspor.excel'));
        $res->assertOk();
        $this->assertStringContainsString('.xlsx', $res->headers->get('content-disposition'));
    }

    public function test_nik_disamarkan_untuk_ekspor(): void
    {
        $this->assertSame('3203********0000', Penduduk::samarkanNik('3203010101230000'));
        $this->assertNull(Penduduk::samarkanNik(null));
        // NIK tak lengkap dibiarkan apa adanya (jangan bocor pola palsu)
        $this->assertSame('123', Penduduk::samarkanNik('123'));

        // baris ekspor memakai NIK tersamar, bukan NIK asli
        $p = $this->buatPenduduk(['nik' => '3203010101230000']);
        $baris = (new \App\Exports\PendudukExport([], [$p->id]))->map($p);
        $this->assertContains('3203********0000', $baris);
        $this->assertNotContains('3203010101230000', $baris);
    }

    public function test_ekspor_pdf_mengunduh_pdf(): void
    {
        $this->buatPenduduk();

        $res = $this->get(route('penduduk.ekspor.pdf'));
        $res->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_ekspor_menghormati_ids_terpilih_dan_filter(): void
    {
        $masuk = $this->buatPenduduk(['nama' => 'Ikut Ekspor']);
        $this->buatPenduduk(['nama' => 'Tidak Ikut Ekspor', 'nik' => '3203330202330009']);

        // Ekspor Terpilih: hanya id yang dicentang
        $terpilih = (new \App\Exports\PendudukExport([], [$masuk->id]))->collection();
        $this->assertCount(1, $terpilih);
        $this->assertSame('Ikut Ekspor', $terpilih->first()->nama);

        // Ekspor biasa: mengikuti filter list (q)
        $terfilter = (new \App\Exports\PendudukExport(['q' => 'Tidak Ikut'], null))->collection();
        $this->assertCount(1, $terfilter);
        $this->assertSame('Tidak Ikut Ekspor', $terfilter->first()->nama);
    }

    public function test_sort_dir_liar_tidak_error(): void
    {
        $this->buatPenduduk();

        $this->get(route('penduduk.index', ['sort' => 'drop table', 'dir' => 'x']))
            ->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\IdentitasDesa;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdentitasDesaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IdentitasDesaSeeder::class);
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama_desa' => 'Sukamaju',
            'kode_desa' => '3203072008',
            'jenis' => 'Desa',
            'nama_kecamatan' => 'Sukanagara',
            'nama_kabupaten' => 'Cianjur',
            'nama_provinsi' => 'Jawa Barat',
            'kode_pos' => '43251',
            'email' => 'pemdes@desa.id',
        ], $ubah);
    }

    public function test_seeder_mengisi_satu_baris_dari_json(): void
    {
        $this->seed(IdentitasDesaSeeder::class); // dijalankan ulang → tetap satu baris

        $this->assertSame(1, IdentitasDesa::count());
        $i = IdentitasDesa::ambil();
        $this->assertSame('Sukamaju', $i->nama_desa);
        $this->assertSame('Cianjur', $i->nama_kabupaten);
        $this->assertNull($i->nip_kepala_desa); // "-" di JSON = kosong
        $this->assertSame('Desa', $i->sebutan_desa);
        $this->assertTrue($i->exists);

        // Cache WAJIB berisi array, bukan objek model: di cache file/DB Laravel 13
        // objek model kembali sbg __PHP_Incomplete_Class (serializable_classes=false).
        $this->assertIsArray(\Illuminate\Support\Facades\Cache::get('identitas_desa:atribut'));
    }

    public function test_halaman_identitas_tampil_dengan_data(): void
    {
        $this->get(route('identitas-desa.edit'))
            ->assertOk()
            ->assertSee('Identitas')
            ->assertSee('value="Sukamaju"', false)
            ->assertSee('value="3203072008"', false);
    }

    public function test_update_menyimpan_dan_cache_ikut_baru(): void
    {
        IdentitasDesa::ambil(); // isi cache dulu

        $this->put(route('identitas-desa.update'), $this->dataValid([
            'nama_desa' => 'Sukamakmur', 'jenis' => 'Kelurahan',
        ]))->assertRedirect(route('identitas-desa.edit'))->assertSessionHas('sukses');

        $this->assertSame(1, IdentitasDesa::count());
        $this->assertSame('Sukamakmur', IdentitasDesa::ambil()->nama_desa);
        $this->assertSame('Kelurahan', IdentitasDesa::ambil()->sebutan_desa);
    }

    public function test_update_menolak_isian_tidak_valid(): void
    {
        $this->put(route('identitas-desa.update'), $this->dataValid([
            'nama_desa' => '', 'kode_desa' => 'ABC', 'kode_pos' => '123',
            'email' => 'bukan-email', 'jenis' => 'Kota', 'latitude' => '200',
        ]))->assertSessionHasErrors(['nama_desa', 'kode_desa', 'kode_pos', 'email', 'jenis', 'latitude']);

        $this->assertSame('Sukamaju', IdentitasDesa::ambil()->nama_desa);
    }

    public function test_error_validasi_tampil_sebagai_popup(): void
    {
        $this->from(route('identitas-desa.edit'))
            ->followingRedirects()
            ->put(route('identitas-desa.update'), $this->dataValid(['nama_desa' => '']))
            ->assertOk()
            ->assertSee('id="sdServerErrors"', false);
    }

    public function test_unggah_logo_mengganti_logo_lama(): void
    {
        Storage::fake('public');

        $this->put(route('identitas-desa.update'), $this->dataValid([
            'logo' => UploadedFile::fake()->image('logo1.png', 200, 200),
        ]))->assertSessionDoesntHaveErrors();
        $lama = IdentitasDesa::ambil()->logo;
        Storage::disk('public')->assertExists($lama);

        $this->put(route('identitas-desa.update'), $this->dataValid([
            'logo' => UploadedFile::fake()->image('logo2.png', 200, 200),
        ]))->assertSessionDoesntHaveErrors();
        $baru = IdentitasDesa::ambil()->logo;

        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertExists($baru);
        Storage::disk('public')->assertMissing($lama);
    }

    public function test_update_gagal_sistem_kembali_dengan_flash_gagal(): void
    {
        IdentitasDesa::saving(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('identitas-desa.edit'))
            ->put(route('identitas-desa.update'), $this->dataValid(['nama_desa' => 'Gagal']))
            ->assertRedirect(route('identitas-desa.edit'))
            ->assertSessionHas('gagal');
    }

    public function test_rincian_penduduk_memakai_identitas_dari_tabel(): void
    {
        $this->seed([ReferensiSeeder::class, WilayahSeeder::class]);
        IdentitasDesa::query()->first()->update(['nama_kabupaten' => 'Kabupaten Uji']);

        $p = Penduduk::create([
            'nama' => 'Warga eKTP', 'nik' => '3203010101900001', 'jenis_kelamin' => 'L',
            'agama' => 'Islam', 'wilayah_id' => Wilayah::cariRt('Dusun Melati', '001', '001')?->id,
        ]);

        $this->get(route('penduduk.show', $p))->assertOk()->assertSee('Kabupaten Uji');
    }
}

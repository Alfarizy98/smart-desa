<?php

namespace Tests\Feature;

use App\Models\Pembangunan;
use App\Models\PetaKategori;
use App\Models\PetaObjek;
use App\Support\PetaDesa;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\PembangunanSeeder;
use Database\Seeders\PetaSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaDesaTest extends TestCase
{
    use RefreshDatabase;

    private function kat(string $nama): PetaKategori
    {
        return PetaKategori::where('nama', $nama)->firstOrFail();
    }

    public function test_kategori_bawaan_dari_migration(): void
    {
        $this->assertGreaterThanOrEqual(10, PetaKategori::count());
        $this->assertSame('titik', $this->kat('Pendidikan')->jenis);
        $this->assertSame('area', $this->kat('Lahan Pertanian')->jenis);
        $this->assertSame('garis', $this->kat('Jalan')->jenis);
    }

    public function test_tambah_titik_area_garis(): void
    {
        $this->get(route('peta.index'))->assertOk()->assertSee('Peta <span>Desa</span>', false)->assertSee('data-peta-desa', false);
        $this->get(route('peta.create', ['kategori' => $this->kat('Jalan')->id]))->assertOk()
            ->assertSee('data-mode="garis"', false);

        // Titik dari latitude/longitude
        $this->post(route('peta.store'), [
            'peta_kategori_id' => $this->kat('Pendidikan')->id, 'nama' => 'SD Negeri 1',
            'latitude' => '-7.1200000', 'longitude' => '107.2300000', 'status' => 'Aktif',
        ])->assertRedirect(route('peta.index'))->assertSessionHas('sukses');
        $sd = PetaObjek::where('nama', 'SD Negeri 1')->firstOrFail();
        $this->assertSame(['type' => 'Point', 'coordinates' => [107.23, -7.12]], $sd->geometri);

        // Area: poligon tidak tertutup → ditutup otomatis, titik tengah dihitung
        $this->post(route('peta.store'), [
            'peta_kategori_id' => $this->kat('Lahan Pertanian')->id, 'nama' => 'Sawah Blok A', 'status' => 'Aktif',
            'geometri' => json_encode(['type' => 'Polygon', 'coordinates' => [[[107.0, -7.0], [107.002, -7.0], [107.002, -7.002], [107.0, -7.002]]]]),
        ])->assertRedirect(route('peta.index'));
        $sawah = PetaObjek::where('nama', 'Sawah Blok A')->firstOrFail();
        $cincin = $sawah->geometri['coordinates'][0];
        $this->assertCount(5, $cincin);
        $this->assertSame($cincin[0], $cincin[4]);
        $this->assertEqualsWithDelta(-7.001, (float) $sawah->latitude, 1e-6);
        $this->assertStringEndsWith('ha', $sawah->ukuran_teks);   // ± 4,9 ha

        // Garis
        $this->post(route('peta.store'), [
            'peta_kategori_id' => $this->kat('Jalan')->id, 'nama' => 'Jalan Poros', 'status' => 'Nonaktif',
            'geometri' => json_encode(['type' => 'LineString', 'coordinates' => [[107.0, -7.0], [107.01, -7.0]]]),
        ])->assertRedirect(route('peta.index'));
        $this->assertStringEndsWith('km', PetaObjek::where('nama', 'Jalan Poros')->first()->ukuran_teks);

        $this->get(route('peta.index', ['jenis' => 'area']))->assertOk()->assertSee('Sawah Blok A')->assertDontSee('SD Negeri 1</span>', false);
        $this->get(route('peta.edit', $sawah))->assertOk()->assertSee('data-mode="area"', false);
    }

    public function test_geometri_tidak_sah_ditolak(): void
    {
        $area = $this->kat('Permukiman')->id;
        $kirim = fn ($geo) => $this->from(route('peta.create'))->post(route('peta.store'), [
            'peta_kategori_id' => $area, 'nama' => 'Uji', 'status' => 'Aktif', 'geometri' => is_string($geo) ? $geo : json_encode($geo),
        ]);

        $kirim(['type' => 'Polygon', 'coordinates' => [[[107, -7], [107.1, -7]]]])->assertSessionHasErrors('geometri');    // < 3 titik
        $kirim(['type' => 'LineString', 'coordinates' => [[107, -7], [107.1, -7], [107, -7.1]]])->assertSessionHasErrors('geometri'); // tipe salah
        $kirim(['type' => 'Polygon', 'coordinates' => [[[200, -7], [107.1, -7], [107, -7.1]]]])->assertSessionHasErrors('geometri'); // di luar rentang
        $kirim('bukan json')->assertSessionHasErrors('geometri');
        $kirim('')->assertSessionHasErrors('geometri');

        // titik tanpa koordinat
        $this->post(route('peta.store'), ['peta_kategori_id' => $this->kat('Kesehatan')->id, 'nama' => 'Poskesdes', 'status' => 'Aktif'])
            ->assertSessionHasErrors(['latitude', 'longitude']);
        $this->assertDatabaseCount('peta_objek', 0);
    }

    public function test_ubah_jenis_dan_hapus(): void
    {
        $this->post(route('peta.store'), [
            'peta_kategori_id' => $this->kat('Pendidikan')->id, 'nama' => 'TK Melati',
            'latitude' => '-7.1', 'longitude' => '107.2', 'status' => 'Aktif',
        ]);
        $o = PetaObjek::firstOrFail();
        $this->put(route('peta.update', $o), [
            'peta_kategori_id' => $this->kat('Permukiman')->id, 'nama' => 'Komplek TK Melati', 'status' => 'Aktif',
            'geometri' => json_encode(['type' => 'Polygon', 'coordinates' => [[[107.2, -7.1], [107.201, -7.1], [107.201, -7.101]]]]),
        ])->assertRedirect(route('peta.index'));
        $this->assertSame('Polygon', $o->refresh()->geometri['type']);

        $this->delete(route('peta.destroy', $o))->assertRedirect(route('peta.index'));
        $this->assertDatabaseCount('peta_objek', 0);
    }

    public function test_kategori_crud_dan_tidak_bisa_dihapus_bila_dipakai(): void
    {
        $this->get(route('peta-kategori.index'))->assertOk()->assertSee('Kategori <span>Peta</span>', false);

        $this->post(route('peta-kategori.store'), ['nama' => 'Bank Sampah', 'jenis' => 'titik', 'warna' => '#22AA44', 'ikon' => 'recycle'])
            ->assertRedirect(route('peta-kategori.index'));
        $k = PetaKategori::where('nama', 'Bank Sampah')->firstOrFail();
        $this->assertSame('#22aa44', $k->warna);

        $this->post(route('peta-kategori.store'), ['nama' => 'Bank Sampah', 'jenis' => 'titik', 'warna' => '#22aa44', 'ikon' => 'recycle'])
            ->assertSessionHasErrors('nama');
        $this->post(route('peta-kategori.store'), ['nama' => 'X', 'jenis' => 'kubus', 'warna' => 'hijau', 'ikon' => '<script>'])
            ->assertSessionHasErrors(['jenis', 'warna', 'ikon']);

        PetaObjek::create(['peta_kategori_id' => $k->id, 'nama' => 'BS Dusun 1', 'geometri' => ['type' => 'Point', 'coordinates' => [107, -7]], 'latitude' => -7, 'longitude' => 107]);
        $this->put(route('peta-kategori.update', $k), ['nama' => 'Bank Sampah', 'jenis' => 'area', 'warna' => '#22aa44', 'ikon' => 'recycle'])
            ->assertSessionHasErrors('jenis');
        $this->delete(route('peta-kategori.destroy', $k))->assertSessionHas('gagal');
        $this->assertModelExists($k);
    }

    public function test_peta_publik_berlapis_hanya_data_terbit(): void
    {
        $this->seed(IdentitasDesaSeeder::class); // koordinat kantor -7.123456, 107.234567
        $pend = $this->kat('Pendidikan');
        PetaObjek::create(['peta_kategori_id' => $pend->id, 'nama' => 'SD Tampil', 'geometri' => ['type' => 'Point', 'coordinates' => [107.23, -7.12]], 'latitude' => -7.12, 'longitude' => 107.23, 'status' => 'Aktif']);
        PetaObjek::create(['peta_kategori_id' => $pend->id, 'nama' => 'SD Tersembunyi', 'geometri' => ['type' => 'Point', 'coordinates' => [107.24, -7.12]], 'latitude' => -7.12, 'longitude' => 107.24, 'status' => 'Nonaktif']);
        Pembangunan::create(['judul' => 'Jembatan Terbit', 'slug' => 'jembatan-terbit', 'tahun_anggaran' => 2026, 'sumber_dana' => 'Dana Desa (DDS)', 'anggaran' => 1, 'latitude' => -7.121, 'longitude' => 107.231, 'status_publikasi' => 'Terbit']);
        Pembangunan::create(['judul' => 'Jembatan Draf', 'slug' => 'jembatan-draf', 'tahun_anggaran' => 2026, 'sumber_dana' => 'Dana Desa (DDS)', 'anggaran' => 1, 'latitude' => -7.122, 'longitude' => 107.232, 'status_publikasi' => 'Draf']);

        $publik = PetaDesa::data(publik: true);
        $judul = collect($publik['fitur']['features'])->pluck('properties.judul');
        $this->assertTrue($judul->contains('SD Tampil'));
        $this->assertFalse($judul->contains('SD Tersembunyi'));
        $this->assertTrue($judul->contains('Jembatan Terbit'));
        $this->assertFalse($judul->contains('Jembatan Draf'));
        $this->assertSame(['kantor', 'k'.$pend->id, 'pembangunan'], array_column($publik['lapisan'], 'id'));

        $admin = PetaDesa::data(publik: false);
        $this->assertCount(5, $admin['fitur']['features']); // kantor + 2 objek + 2 pembangunan

        auth()->logout();
        $this->get(route('web.peta'))->assertOk()
            ->assertSee('data-peta-desa', false)->assertSee('data-pd-lapisan="pembangunan"', false)
            ->assertSee('SD Tampil')->assertDontSee('SD Tersembunyi');
    }

    public function test_menu_navbar_bertipe_pembangunan_dan_peta(): void
    {
        $this->post(route('menu-web.store'), ['judul' => 'Pembangunan', 'tipe_tautan' => 'Pembangunan', 'status' => 'Aktif'])->assertSessionHasNoErrors();
        $this->post(route('menu-web.store'), ['judul' => 'Peta', 'tipe_tautan' => 'Peta Desa', 'status' => 'Aktif'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('web_menu', ['judul' => 'Pembangunan', 'target' => '/pembangunan']);
        $this->assertDatabaseHas('web_menu', ['judul' => 'Peta', 'target' => '/peta']);
    }

    public function test_seeder_contoh_pembangunan_dan_peta(): void
    {
        $this->seed([IdentitasDesaSeeder::class, WilayahSeeder::class, PembangunanSeeder::class, PetaSeeder::class]);

        $this->assertSame(6, Pembangunan::count());
        $this->assertSame(100, Pembangunan::where('judul', 'like', 'Pengaspalan%')->value('progres'));
        $this->assertSame(65, Pembangunan::where('judul', 'like', 'Pembangunan Drainase%')->value('progres'));
        $this->assertSame(10, PetaObjek::count());
        $this->assertSame(['Point', 'Polygon', 'LineString'], PetaObjek::get()->pluck('geometri.type')->unique()->values()->all());

        // dijalankan ulang tidak menggandakan data
        $this->seed([PembangunanSeeder::class, PetaSeeder::class]);
        $this->assertSame(6, Pembangunan::count());
    }
}

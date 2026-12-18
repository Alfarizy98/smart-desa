<?php

namespace Tests\Feature;

use App\Models\IndeksDesa;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\IndeksDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndeksDesaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([IdentitasDesaSeeder::class, IndeksDesaSeeder::class]);
    }

    private function data(array $ubah = []): array
    {
        return array_merge([
            'tahun' => 2026, 'skor' => '70,55', 'status' => 'Maju', 'sumber' => 'Manual',
            'skor_layanan_dasar' => '75,1', 'skor_ekonomi' => '60', 'keterangan' => 'Uji',
        ], $ubah);
    }

    public function test_seeder_sama_dengan_json_fe(): void
    {
        $fe = json_decode(file_get_contents(base_path('../assets/data/statistik-indeks-desa.json')), true)['data'];
        $this->assertSame(
            file_get_contents(base_path('../assets/data/statistik-indeks-desa.json')),
            file_get_contents(database_path('seeders/data/statistik-indeks-desa.json')),
        );
        $this->assertSame(count($fe), IndeksDesa::count());
        $this->assertSame(66.14, IndeksDesa::where('tahun', 2025)->value('skor'));
    }

    public function test_index_menampilkan_tahun_terbaru_dan_bisa_pilih_tahun(): void
    {
        $this->get(route('statistik.index'))->assertOk()
            ->assertViewHas('terpilih', fn ($t) => $t->tahun === 2025)
            ->assertSee('66,14')->assertSee('Berkembang')
            ->assertSee('+4,77')                       // 66,14 − 61,37
            ->assertSee('Layanan Dasar')               // dimensi tertinggi 2025
            ->assertSee('Indeks Desa', false);

        $this->get(route('statistik.index', ['tahun' => 2024]))->assertOk()
            ->assertViewHas('terpilih', fn ($t) => $t->tahun === 2024)
            ->assertViewHas('selisih', null);

        // Tahun tak ada → tahun terbaru
        $this->get(route('statistik.index', ['tahun' => 1990]))
            ->assertViewHas('terpilih', fn ($t) => $t->tahun === 2025);
    }

    public function test_index_kosong_menampilkan_ajakan_isi_data(): void
    {
        IndeksDesa::query()->delete();

        $this->get(route('statistik.index'))->assertOk()->assertSee('Belum ada data Indeks Desa');
    }

    public function test_simpan_dengan_koma_desimal(): void
    {
        $this->post(route('statistik.store'), $this->data())
            ->assertRedirect(route('statistik.index', ['tahun' => 2026]))
            ->assertSessionHas('sukses');

        $i = IndeksDesa::where('tahun', 2026)->first();
        $this->assertSame([70.55, 'Maju', 75.1, 60.0, null], [$i->skor, $i->status, $i->skor_layanan_dasar, $i->skor_ekonomi, $i->skor_sosial]);
    }

    public function test_validasi_menolak_isian_salah(): void
    {
        $this->from(route('statistik.create'))
            ->post(route('statistik.store'), $this->data([
                'tahun' => 2025,            // sudah ada
                'skor' => '100,5',          // > 100
                'status' => 'Swasembada',   // status lama IDM / tak dikenal
                'skor_sosial' => '12,345',  // > 2 desimal
            ]))
            ->assertRedirect(route('statistik.create'))
            ->assertSessionHasErrors(['tahun', 'skor', 'status', 'skor_sosial']);

        $this->post(route('statistik.store'), $this->data(['tahun' => 2023]))
            ->assertSessionHasErrors('tahun');   // sebelum Indeks Desa berlaku

        $this->followingRedirects()->from(route('statistik.create'))
            ->post(route('statistik.store'), $this->data(['skor' => '']))
            ->assertSee('id="sdServerErrors"', false);

        $this->assertSame(2, IndeksDesa::count());
    }

    public function test_ubah_tahun_sendiri_boleh_tahun_lain_ditolak(): void
    {
        $i = IndeksDesa::where('tahun', 2025)->first();

        $this->put(route('statistik.update', $i), $this->data(['tahun' => 2025, 'skor' => '67']))
            ->assertRedirect(route('statistik.index', ['tahun' => 2025]));
        $this->assertSame(67.0, $i->fresh()->skor);

        $this->put(route('statistik.update', $i), $this->data(['tahun' => 2024]))
            ->assertSessionHasErrors('tahun');
    }

    public function test_hapus(): void
    {
        $i = IndeksDesa::where('tahun', 2024)->first();

        $this->delete(route('statistik.destroy', $i))->assertRedirect(route('statistik.index'))->assertSessionHas('sukses');
        $this->assertDatabaseMissing('indeks_desa', ['tahun' => 2024]);
    }

    public function test_gagal_sistem_kembali_ke_form_dengan_flash_gagal(): void
    {
        IndeksDesa::creating(fn () => throw new \RuntimeException('DB mati'));

        $this->from(route('statistik.create'))->post(route('statistik.store'), $this->data())
            ->assertRedirect(route('statistik.create'))
            ->assertSessionHas('gagal');
        $this->assertDatabaseMissing('indeks_desa', ['tahun' => 2026]);
    }

    public function test_form_create_menyarankan_tahun_yang_belum_ada(): void
    {
        $this->get(route('statistik.create'))->assertOk()
            ->assertViewHas('indeks', fn ($i) => $i->tahun === (int) now()->year);
        $this->get(route('statistik.edit', IndeksDesa::first()))->assertOk()->assertSee('Perbarui Data');
    }
}

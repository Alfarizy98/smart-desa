<?php

namespace Tests\Feature;

use App\Models\KesehatanPengukuran;
use App\Models\Lembaga;
use App\Models\LembagaAnggota;
use App\Models\Penduduk;
use App\Models\PengaturanWeb;
use App\Models\WebMenu;
use App\Services\KesehatanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman publik: Lembaga Desa, Data Kesehatan (agregat), dan tautan menunya. */
class WebDataDesaTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lembaga_publik(): void
    {
        $aktif = Lembaga::create(['kode' => 'LMB-001', 'nama' => 'Karang Taruna Tunas Harapan', 'kategori' => 'Karang Taruna', 'status' => 'Aktif', 'deskripsi' => 'Wadah pemuda.']);
        $non = Lembaga::create(['kode' => 'LMB-002', 'nama' => 'Kelompok Lama', 'kategori' => 'Lainnya', 'status' => 'Nonaktif']);
        $ketua = Penduduk::create(['nama' => 'Rudi Hartono', 'nik' => '7604010101900001', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1990-01-01']);
        $anggota = Penduduk::create(['nama' => 'Sinta Anggota', 'nik' => '7604014101950002', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '1995-01-01']);
        LembagaAnggota::create(['lembaga_id' => $aktif->id, 'penduduk_id' => $ketua->id, 'jabatan' => 'Ketua']);
        LembagaAnggota::create(['lembaga_id' => $aktif->id, 'penduduk_id' => $anggota->id, 'jabatan' => 'Anggota']);

        $this->get(route('web.lembaga'))->assertOk()->assertSee('Karang Taruna Tunas Harapan')->assertSee('Rudi Hartono')->assertDontSee('Kelompok Lama');
        $this->get(route('web.lembaga.detail', $aktif))->assertOk()
            ->assertSee('Rudi Hartono')->assertSee('Wadah pemuda.')
            ->assertDontSee('Sinta Anggota')          // anggota biasa hanya dihitung
            ->assertDontSee('7604010101900001');      // tanpa NIK
        $this->get(route('web.lembaga.detail', $non))->assertNotFound();
    }

    public function test_halaman_kesehatan_publik_agregat_tanpa_identitas(): void
    {
        $this->get(route('web.kesehatan'))->assertOk()->assertSee('Data pemantauan balita belum tersedia');

        $anak = Penduduk::create(['nama' => 'Anak Rahasia', 'nik' => '7604010101230001', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => today()->subDays(500)->toDateString(), 'nama_ibu' => 'Ibu']);
        app(KesehatanService::class)->simpanPengukuran([
            'penduduk_id' => $anak->id, 'tanggal_ukur' => today()->toDateString(), 'berat_badan' => 7.0, 'tinggi_badan' => 70.0, 'cara_ukur' => 'Telentang',
        ], null);
        $this->assertTrue(KesehatanPengukuran::firstOrFail()->stunting);
        Lembaga::create(['kode' => 'LMB-001', 'nama' => 'Posyandu Melati', 'kategori' => 'Posyandu', 'status' => 'Aktif', 'alamat' => 'Dusun I']);

        $this->get(route('web.kesehatan'))->assertOk()
            ->assertSee('100%')                       // 1 dari 1 balita stunting
            ->assertSee('disamarkan')                 // dusun < 5 balita terukur
            ->assertSee('Posyandu Melati')
            ->assertDontSee('Anak Rahasia')->assertDontSee('7604010101230001');
        // dasbor admin tetap sama setelah refaktor statistik
        $this->get(route('kesehatan.index'))->assertOk()->assertSee('Anak Rahasia');
    }

    public function test_tipe_menu_baru(): void
    {
        foreach ([WebMenu::KEUANGAN => '/keuangan', WebMenu::LEMBAGA => '/lembaga', WebMenu::KESEHATAN => '/kesehatan'] as $tipe => $target) {
            $this->post(route('menu-web.store'), ['judul' => $tipe, 'tipe_tautan' => $tipe, 'status' => 'Aktif'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('web_menu', ['judul' => $tipe, 'target' => $target]);
        }
        $this->get(route('web.keuangan'))->assertOk();
    }

    public function test_halaman_kesehatan_bisa_dimatikan(): void
    {
        WebMenu::create(['judul' => 'Data Kesehatan', 'tipe_tautan' => WebMenu::KESEHATAN, 'target' => '/kesehatan', 'status' => 'Aktif', 'urutan' => 99]);
        $this->get(route('web.beranda'))->assertOk()->assertSee('Data Kesehatan');

        $web = PengaturanWeb::query()->first() ?? new PengaturanWeb(PengaturanWeb::STANDAR);
        $web->fill(['tampil_kesehatan' => false])->save();

        $this->get(route('web.kesehatan'))->assertNotFound();
        $this->get(route('web.beranda'))->assertOk()->assertDontSee('Data Kesehatan');   // menu ikut tersembunyi
        $this->get(route('kesehatan.index'))->assertOk()->assertSee('Tidak Tampil di Web');
    }
}

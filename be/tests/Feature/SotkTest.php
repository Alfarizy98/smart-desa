<?php

namespace Tests\Feature;

use App\Models\Sotk;
use Database\Seeders\AplikasiWebSeeder;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\PemerintahDesaSeeder;
use Database\Seeders\PendudukSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\SotkSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Info Desa → SOTK (form admin) + bagan publik /sotk. */
class SotkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class,
            PendudukSeeder::class, JabatanSeeder::class, PemerintahDesaSeeder::class, SotkSeeder::class,
            AplikasiWebSeeder::class]);
    }

    /** Payload lengkap dari isi DB saat ini, dengan perubahan per slot. */
    private function payload(array $ubah = []): array
    {
        $slot = [];
        foreach (Sotk::semua() as $kode => $s) {
            $slot[$kode] = array_merge([
                'jabatan' => $s->jabatan, 'nama' => $s->nama, 'nipd' => $s->nipd, 'hp' => $s->hp,
                'kosong' => $s->kosong ? '1' : '0', 'pemerintah_desa_id' => $s->pemerintah_desa_id,
            ], $ubah[$kode] ?? []);
        }

        return ['slot' => $slot];
    }

    public function test_seeder_membuat_semua_slot_dan_mengisi_dari_perangkat(): void
    {
        $this->seed(SotkSeeder::class); // ulang → tidak menggandakan

        $this->assertSame(count(Sotk::SLOT), Sotk::count());
        $kades = Sotk::where('slot', 'kades')->first();
        $this->assertSame('H. Sudirman, S.Sos', $kades->nama);
        $this->assertFalse($kades->kosong);
        $this->assertNotNull($kades->pemerintah_desa_id);
        $this->assertSame('Asep Sunarya', Sotk::where('slot', 'kadus_l1')->value('nama'));
        $this->assertTrue(Sotk::where('slot', 'kadus_r7')->first()->isLowong());
    }

    public function test_halaman_admin_tampil_dengan_form_dan_pratinjau(): void
    {
        $this->get(route('sotk.edit'))
            ->assertOk()
            ->assertSee('name="slot[kades][nama]"', false)
            ->assertSee('name="foto[kadus_r7]"', false)
            ->assertSee('data-node-id="badge_kadus"', false)
            ->assertSee('id="connectorSvg"', false)
            ->assertSee(route('sotk.edit'), false); // menu sidebar
    }

    public function test_update_menyimpan_semua_slot_dan_foto(): void
    {
        Storage::fake('public');

        $this->put(route('sotk.update'), $this->payload([
            'kades' => ['nama' => 'Kornelius', 'hp' => '0852-2105-0953', 'pemerintah_desa_id' => null],
            'kadus_r7' => ['jabatan' => 'Kepala Dusun Tobadak Baru', 'nama' => 'Irvandy L. Bonggalotong, S.T.', 'kosong' => '0'],
        ]) + ['foto' => ['bpd' => UploadedFile::fake()->image('bpd.jpg', 160, 200)]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('sotk.edit'))
            ->assertSessionHas('sukses');

        $kades = Sotk::where('slot', 'kades')->first();
        $this->assertSame('Kornelius', $kades->nama);
        $this->assertSame('6285221050953', $kades->nomor_wa);
        $this->assertNull($kades->pemerintah_desa_id);
        $this->assertSame('Kepala Dusun Tobadak Baru', Sotk::where('slot', 'kadus_r7')->value('jabatan'));

        $bpd = Sotk::where('slot', 'bpd')->first();
        $this->assertNotNull($bpd->foto);
        Storage::disk('public')->assertExists($bpd->foto);

        // Hapus foto → file ikut terhapus
        $lama = $bpd->foto;
        $this->put(route('sotk.update'), $this->payload(['bpd' => ['hapus_foto' => '1']]))->assertSessionHasNoErrors();
        $this->assertNull($bpd->fresh()->foto);
        Storage::disk('public')->assertMissing($lama);
    }

    public function test_nama_wajib_kecuali_lowong_dan_error_tampil_sebagai_popup(): void
    {
        $this->from(route('sotk.edit'))
            ->put(route('sotk.update'), $this->payload([
                'sekdes' => ['nama' => '', 'kosong' => '0'],
                'cleaning' => ['nama' => '', 'kosong' => '1'],
                'kasi_left_1' => ['hp' => 'abc'],
            ]))
            ->assertRedirect(route('sotk.edit'))
            ->assertSessionHasErrors(['slot.sekdes.nama', 'slot.kasi_left_1.hp'])
            ->assertSessionDoesntHaveErrors(['slot.cleaning.nama']);

        $this->from(route('sotk.edit'))->followingRedirects()
            ->put(route('sotk.update'), $this->payload(['sekdes' => ['nama' => '', 'kosong' => '0']]))
            ->assertOk()->assertSee('id="sdServerErrors"', false)
            ->assertSee('wajib diisi, atau centang', false);
    }

    public function test_peran_tanpa_izin_ubah_pemdes_ditolak(): void
    {
        $pengamat = $this->buatPengguna($this->buatPeran('Pengamat', ['pemdes' => ['lihat']]));
        $this->actingAs($pengamat);

        $this->get(route('sotk.edit'))->assertOk();
        $this->put(route('sotk.update'), $this->payload())->assertForbidden();
    }

    public function test_bagan_publik_tanpa_login(): void
    {
        auth()->logout();

        $this->get(route('web.sotk'))
            ->assertOk()
            ->assertSee('Struktur Organisasi Pemerintah Desa')
            ->assertSee('data-node-id="kades"', false)
            ->assertSee('H. SUDIRMAN, S.SOS')
            ->assertSee('Pelaksana Kewilayahan (14 Kepala Dusun)')
            ->assertSee('(LOWONG)');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\PemerintahDesa;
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

    private function kadusBaru(int $n): void
    {
        for ($i = 1; $i <= $n; $i++) {
            $j = Jabatan::create(['urutan' => 100 + $i, 'nama' => "Kepala Dusun Uji $i", 'kode' => "KADUS-U$i", 'status' => 'Aktif']);
            PemerintahDesa::create(['urutan' => 100 + $i, 'jabatan_id' => $j->id, 'nama' => "Kadus $i", 'jenis_kelamin' => 'L', 'status_pegawai' => 'Aktif']);
        }
    }

    public function test_bagan_mengikuti_data_perangkat_desa(): void
    {
        $this->seed(SotkSeeder::class); // ulang → tidak menggandakan
        $this->assertSame(5, Sotk::count()); // hanya kotak manual yang disimpan

        $s = Sotk::semua();
        $this->assertSame('H. Sudirman, S.Sos', $s['kades']->nama);
        $this->assertSame('KAUR UMUM & TATA USAHA', $s['kaur_right_1']->jabatan);
        $this->assertTrue($s['kasi_left_2']->isLowong()); // Yanti Herawati nonaktif
        $this->assertSame(['Asep Sunarya', 'Ujang Solihin', 'Dadang Supriatna', 'Endang Kusnadi'],
            $s->filter->isKadus()->pluck('nama')->values()->all());

        // Perubahan di Perangkat Desa langsung terlihat tanpa menyimpan SOTK
        PemerintahDesa::pemegang('SEKDES')->update(['nama_dengan_gelar' => 'Sekdes Baru, S.H.']);
        PemerintahDesa::where('nama', 'Endang Kusnadi')->update(['status_pegawai' => 'Nonaktif']);
        $this->get(route('web.sotk'))->assertSee('SEKDES BARU, S.H.')->assertDontSee('ENDANG KUSNADI');
        $this->assertSame(4, Sotk::semua()->filter->isKadus()->count()); // jabatannya tetap ada → lowong

        // Kode jabatan diganti desa → dikenali dari namanya
        Jabatan::where('kode', 'KASI-PEM')->update(['kode' => 'KSP', 'nama' => 'Kepala Seksi Pemerintahan']);
        $this->assertSame('Asep Saepudin', Sotk::semua()['kasi_left_1']->nama);
    }

    public function test_kepala_dusun_seimbang_kiri_kanan_berapa_pun_jumlahnya(): void
    {
        PemerintahDesa::whereHas('jabatan', fn ($q) => $q->where('kode', 'like', 'KADUS%'))->delete();
        Jabatan::where('kode', 'like', 'KADUS%')->delete();
        $this->get(route('web.sotk'))->assertOk()->assertDontSee('badge_kadus');

        for ($n = 1; $n <= 15; $n++) {
            $this->kadusBaru(1 === $n ? 1 : 0);
            if ($n > 1) {
                $j = Jabatan::where('kode', 'KADUS-U1')->first(); // satu jabatan umum, banyak pemegang
                PemerintahDesa::create(['urutan' => 100 + $n, 'jabatan_id' => $j->id, 'nama' => "Kadus $n", 'jenis_kelamin' => 'L', 'status_pegawai' => 'Aktif']);
            }
            $baris = Sotk::barisKadus(Sotk::semua());
            $nama = [];
            foreach ($baris as $i => $b) {
                $this->assertCount(count($b['kiri']), $b['kanan'], "n=$n");
                $this->assertLessThanOrEqual(3, count($b['kiri']));
                $this->assertTrue($b['tengah'] === null || $i === count($baris) - 1);
                array_push($nama, ...array_map(fn ($s) => $s->nama, array_filter([...$b['kiri'], $b['tengah'], ...$b['kanan']])));
            }
            $this->assertSame(array_map(fn ($i) => "Kadus $i", range(1, $n)), $nama);
        }
    }

    public function test_hp_dan_foto_bagan_tidak_ikut_ke_pemegang_baru(): void
    {
        Storage::fake('public');
        $lama = PemerintahDesa::pemegang('KADES');
        $kadus = PemerintahDesa::where('nama', 'Asep Sunarya')->first();
        $this->put(route('sotk.update'), $this->payload([
            'kades' => ['hp' => '081211112222', 'nama' => 'Diabaikan'], "kadus_p{$kadus->id}" => ['hp' => '081233334444'],
        ]) + ['foto' => ['kades' => UploadedFile::fake()->image('k.jpg')]])->assertSessionHasNoErrors();
        $s = Sotk::semua();
        $this->assertSame(['H. Sudirman, S.Sos', '081211112222'], [$s['kades']->nama, $s['kades']->hp]);
        $this->assertSame('081233334444', $s["kadus_p{$kadus->id}"]->hp);
        $foto = $s['kades']->foto;
        Storage::disk('public')->assertExists($foto);

        $formLama = $this->payload();
        $lama->update(['status_pegawai' => 'Nonaktif']);
        $baru = PemerintahDesa::create(['urutan' => 50, 'jabatan_id' => $lama->jabatan_id, 'nama' => 'Kades Baru', 'jenis_kelamin' => 'P', 'status_pegawai' => 'Aktif']);
        $k = Sotk::semua()['kades'];
        $this->assertSame(['Kades Baru', null, null], [$k->nama, $k->hp, $k->foto]);

        // Form yang dibuka sebelum pergantian tidak menempelkan HP lama ke pemegang baru
        $this->put(route('sotk.update'), $formLama)->assertSessionHasNoErrors();
        $this->assertNull(Sotk::semua()['kades']->hp);
        Storage::disk('public')->assertExists($foto);

        $this->put(route('sotk.update'), $this->payload(['kades' => ['hp' => '081255556666']]))->assertSessionHasNoErrors();
        $this->assertSame([$baru->id, '081255556666'], [Sotk::semua()['kades']->pemerintah_desa_id, Sotk::semua()['kades']->hp]);
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_halaman_admin_tampil_dengan_form_dan_pratinjau(): void
    {
        $this->get(route('sotk.edit'))
            ->assertOk()
            ->assertDontSee('name="slot[kades][nama]"', false) // otomatis dari Perangkat Desa
            ->assertSee('name="slot[bpd][nama]"', false)
            ->assertSee('name="foto[kadus_p', false)
            ->assertSee('data-node-id="badge_kadus"', false)
            ->assertSee('id="connectorSvg"', false)
            ->assertSee(route('sotk.edit'), false); // menu sidebar
    }

    public function test_update_menyimpan_semua_slot_dan_foto(): void
    {
        Storage::fake('public');

        $this->put(route('sotk.update'), $this->payload([
            'bpd' => ['nama' => 'Kornelius', 'hp' => '0852-2105-0953', 'kosong' => '0'],
            'staff_left_1' => ['jabatan' => 'Staf Pemerintahan', 'nama' => 'Irvandy L. Bonggalotong, S.T.', 'kosong' => '0'],
        ]) + ['foto' => ['bpd' => UploadedFile::fake()->image('bpd.jpg', 160, 200)]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('sotk.edit'))
            ->assertSessionHas('sukses');

        $bpd = Sotk::where('slot', 'bpd')->first();
        $this->assertSame('Kornelius', $bpd->nama);
        $this->assertSame('6285221050953', $bpd->nomor_wa);
        $this->assertSame('Staf Pemerintahan', Sotk::where('slot', 'staff_left_1')->value('jabatan'));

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
                'bpd' => ['nama' => '', 'kosong' => '0'],
                'cleaning' => ['nama' => '', 'kosong' => '1'],
                'kasi_left_1' => ['hp' => 'abc'],
            ]))
            ->assertRedirect(route('sotk.edit'))
            ->assertSessionHasErrors(['slot.bpd.nama', 'slot.kasi_left_1.hp'])
            ->assertSessionDoesntHaveErrors(['slot.cleaning.nama']);

        $this->from(route('sotk.edit'))->followingRedirects()
            ->put(route('sotk.update'), $this->payload(['bpd' => ['nama' => '', 'kosong' => '0']]))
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
            ->assertSee('Pelaksana Kewilayahan (4 Kepala Dusun)')
            ->assertSee('(LOWONG)');
    }

    public function test_staf_kasi_dari_perangkat_desa_dan_yang_lowong_disembunyikan(): void
    {
        // Belum ada pemegang & belum diketik → staf lowong tersembunyi; kotak struktural lowong tetap tampil
        $s = Sotk::semua();
        $this->assertTrue($s['staff_left_1']->isTersembunyi());
        $this->assertFalse($s['kasi_left_2']->isTersembunyi());

        $j = Jabatan::where('kode', 'STF-PEM')->firstOrFail();
        foreach (['Staf Satu', 'Staf Dua'] as $i => $nama) {
            PemerintahDesa::create(['urutan' => 90 + $i, 'jabatan_id' => $j->id, 'nama' => $nama, 'jenis_kelamin' => 'L', 'status_pegawai' => 'Aktif']);
        }
        $dua = 'staff_left_1_p'.PemerintahDesa::where('nama', 'Staf Dua')->value('id');

        $s = Sotk::semua();
        $this->assertSame('Staf Satu', $s['staff_left_1']->nama);
        $this->assertSame('Staf Dua', $s[$dua]->nama);
        $this->assertTrue($s['staff_left_1']->isOtomatis());
        $this->get(route('web.sotk'))->assertSee('STAF SATU')->assertSee('STAF DUA');

        // Pemegang nonaktif → kartunya tersembunyi
        PemerintahDesa::where('jabatan_id', $j->id)->update(['status_pegawai' => 'Nonaktif']);
        $this->assertTrue(Sotk::semua()['staff_left_1']->isTersembunyi());
        $this->get(route('web.sotk'))->assertDontSee('STAF SATU')->assertDontSee('STAF DUA');
    }

    public function test_staf_ketikan_sotk_tampil_di_pemerintah_desa_sampai_terdaftar(): void
    {
        Sotk::where('slot', 'staff_left_1')->update(['nama' => 'Yohanis Uji', 'kosong' => false]);
        $j = Jabatan::where('kode', 'STF-PEM')->firstOrFail();
        $tautan = route('pemerintah-desa.create', ['nama' => 'Yohanis Uji', 'jabatan_id' => $j->id]);

        $this->get(route('pemerintah-desa.index'))->assertOk()->assertSee('Yohanis Uji')->assertSee($tautan);
        $this->get($tautan)->assertOk()->assertSee('value="Yohanis Uji"', false);

        PemerintahDesa::create(['urutan' => 90, 'jabatan_id' => $j->id, 'nama' => 'YOHANIS UJI', 'jenis_kelamin' => 'L', 'status_pegawai' => 'Aktif']);
        $this->assertCount(0, Sotk::stafBelumTerdaftar()->where('nama', 'Yohanis Uji'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Keluarga;
use App\Models\Kematian;
use App\Models\Mutasi;
use App\Models\Penduduk;
use App\Models\Wilayah;
use App\Services\KeluargaService;
use App\Services\KematianService;
use App\Services\MutasiService;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Status KK otomatis: Arsip saat tidak ada anggota yang hidup, Aktif lagi saat
 * anggotanya kembali hidup; KK Arsip dikunci untuk perubahan anggota/data.
 */
class KeluargaStatusOtomatisTest extends TestCase
{
    use RefreshDatabase;

    private Keluarga $kk;

    private Penduduk $kepala;

    private Penduduk $anak;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, WilayahSeeder::class]);

        $this->kepala = $this->penduduk('3203110101110001', 'Kepala KK');
        $this->anak = $this->penduduk('3203220202220002', 'Anak KK');
        $this->kk = app(KeluargaService::class)->buat($this->dataKk([
            'anggota' => [['nik' => $this->anak->nik, 'shdk' => 'Anak']],
        ]));
    }

    private function penduduk(string $nik, string $nama): Penduduk
    {
        return Penduduk::create([
            'nama' => $nama, 'nik' => $nik, 'jenis_kelamin' => 'L', 'agama' => 'Islam',
            'tanggal_lahir' => '1980-01-01', 'status_dasar' => 'hidup',
            'wilayah_id' => Wilayah::cariRt('Dusun Melati', '001', '001')?->id,
        ]);
    }

    private function dataKk(array $ubah = []): array
    {
        return array_merge([
            'no_kk' => '3203990000000001', 'kelas_sosial' => 'Prasejahtera', 'status' => 'Aktif',
            'nik_kepala' => '3203110101110001', 'dusun' => 'Dusun Melati', 'rw' => '001', 'rt' => '001',
            'alamat' => 'Jl. Contoh No. 1', 'tanggal_terbit' => '2020-01-01',
        ], $ubah);
    }

    private function mati(Penduduk $p): Kematian
    {
        app(KematianService::class)->buat([
            'nik' => $p->nik, 'nama' => $p->nama, 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01',
            'tanggal_mati' => '2026-06-01', 'sebab' => 'Sakit', 'tempat_mati' => 'Rumah',
            'dusun' => 'Dusun Melati', 'pelapor' => 'Keluarga', 'status' => 'Tercatat',
        ]);

        return Kematian::where('penduduk_id', $p->id)->firstOrFail();
    }

    private function statusKk(): string
    {
        return $this->kk->fresh()->status;
    }

    public function test_arsip_saat_anggota_hidup_terakhir_meninggal_dan_aktif_lagi_saat_dibatalkan(): void
    {
        $this->mati($this->anak);
        $this->assertSame('Aktif', $this->statusKk(), 'masih ada kepala yang hidup');

        $kematianKepala = $this->mati($this->kepala);
        $this->assertSame('Arsip', $this->statusKk());

        app(KematianService::class)->hapus($kematianKepala);
        $this->assertSame('Aktif', $this->statusKk());
    }

    public function test_arsip_saat_semua_pindah_keluar_dan_aktif_lagi_saat_pindah_masuk(): void
    {
        $mutasi = app(MutasiService::class);
        foreach ([$this->anak, $this->kepala] as $p) {
            $mutasi->buat([
                'jenis_mutasi' => 'Pindah Keluar', 'tanggal' => '2026-06-01', 'status' => 'Tercatat',
                'nik' => $p->nik, 'nama' => $p->nama, 'jenis_kelamin' => 'L', 'dusun' => 'Dusun Melati',
                'tujuan' => 'Kota Bandung', 'alasan' => 'Pekerjaan',
            ]);
        }
        $this->assertSame('Arsip', $this->statusKk());

        $mutasi->buat([
            'jenis_mutasi' => 'Pindah Masuk', 'tanggal' => '2026-07-01', 'status' => 'Tercatat',
            'nik' => $this->anak->nik, 'nama' => $this->anak->nama, 'jenis_kelamin' => 'L',
            'dusun' => 'Dusun Melati', 'asal' => 'Kota Bandung', 'alasan' => 'Kembali',
        ]);
        $this->assertSame('Aktif', $this->statusKk());
        $this->assertSame(1, Mutasi::where('jenis_mutasi', 'Pindah Masuk')->count());
    }

    public function test_arsip_saat_anggota_hidup_terakhir_pecah_ke_kk_baru(): void
    {
        $this->mati($this->kepala);
        $this->assertSame('Aktif', $this->statusKk());

        $baru = app(KeluargaService::class)->pecah($this->kk->fresh(), $this->anak->nik, '3203990000000002');
        $this->assertSame('Arsip', $this->statusKk());
        $this->assertSame('Aktif', $baru->fresh()->status);
    }

    public function test_kk_arsip_dikunci_untuk_aksi_anggota(): void
    {
        $this->mati($this->anak);
        $this->mati($this->kepala);
        $lain = $this->penduduk('3203330303330003', 'Calon Anggota');

        $this->from(route('kartu-keluarga.show', $this->kk))
            ->post(route('kartu-keluarga.anggota.store', $this->kk), ['nik' => $lain->nik, 'shdk' => 'Famili Lain'])
            ->assertSessionHasErrors('status');
        $this->assertNull($lain->fresh()->keluarga_id);

        $this->from(route('kartu-keluarga.show', $this->kk))
            ->put(route('kartu-keluarga.anggota.jadikan-kepala', [$this->kk, $this->anak->nik]))
            ->assertSessionHasErrors('status');
        $this->assertSame('Anak', Penduduk::semua()->find($this->anak->id)->shdk);

        $this->get(route('kartu-keluarga.show', $this->kk))->assertOk()
            ->assertSee('dikunci')->assertSee('tidak bisa diaktifkan kembali')
            ->assertDontSee('data-bs-target="#addAnggotaModal"', false);
    }

    public function test_kk_arsip_hanya_bisa_diubah_dengan_mengaktifkan_kembali(): void
    {
        $this->kk->update(['status' => 'Arsip']); // diarsipkan manual, anggota masih hidup

        $this->from(route('kartu-keluarga.edit', $this->kk))
            ->put(route('kartu-keluarga.update', $this->kk), $this->dataKk(['status' => 'Arsip', 'alamat' => 'Jl. Baru']))
            ->assertSessionHasErrors('status');
        $this->assertSame('Jl. Contoh No. 1', $this->kk->fresh()->alamat);

        $this->get(route('kartu-keluarga.edit', $this->kk))->assertOk()->assertSee('dikunci');
        $this->get(route('kartu-keluarga.show', $this->kk))->assertSee('ubah status KK menjadi Aktif');

        $this->put(route('kartu-keluarga.update', $this->kk), $this->dataKk(['status' => 'Aktif', 'alamat' => 'Jl. Baru']))
            ->assertSessionHasNoErrors();
        $this->assertSame(['Aktif', 'Jl. Baru'], [$this->statusKk(), $this->kk->fresh()->alamat]);
    }

    public function test_kk_tanpa_anggota_hidup_tidak_bisa_diaktifkan(): void
    {
        $this->mati($this->anak);
        $this->mati($this->kepala);

        $this->from(route('kartu-keluarga.edit', $this->kk))
            ->put(route('kartu-keluarga.update', $this->kk), $this->dataKk(['status' => 'Aktif']))
            ->assertSessionHasErrors(['status' => 'KK tidak bisa berstatus Aktif karena tidak ada anggota yang masih hidup.']);
        $this->assertSame('Arsip', $this->statusKk());
    }

    public function test_arsip_manual_dengan_anggota_hidup_tidak_diubah_otomatis(): void
    {
        $this->kk->update(['status' => 'Arsip']);
        $this->kepala->update(['pekerjaan' => 'Petani']); // perubahan biasa tidak memicu apa pun
        $this->mati($this->anak);
        $this->assertSame('Arsip', $this->statusKk());
    }
}

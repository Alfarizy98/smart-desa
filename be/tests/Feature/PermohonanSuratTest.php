<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PermohonanSurat as PS;
use App\Models\Surat;
use App\Models\Wilayah;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\KodeIsianSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Permohonan Surat (langkah 6 modul Surat). */
class PermohonanSuratTest extends TestCase
{
    use RefreshDatabase;

    private JenisSurat $domisili;   // boleh non-warga, bertemplate

    private JenisSurat $sktm;       // khusus warga

    private Penduduk $warga;

    private Penduduk $nonWarga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class,
            JenisSuratSeeder::class, KodeIsianSeeder::class]);

        $this->domisili = JenisSurat::where('nama', 'Surat Keterangan Domisili')->firstOrFail();
        $this->sktm = JenisSurat::where('nama', 'Surat Keterangan Tidak Mampu (SKTM)')->firstOrFail();
        $this->warga = Penduduk::create([
            'nama' => 'Siti Aminah', 'nik' => '3203010101900002', 'jenis_kelamin' => 'P',
            'wilayah_id' => Wilayah::cariRt('Dusun Melati', '001', '001')?->id,
        ]);
        $this->nonWarga = Penduduk::create(['nama' => 'Budi Luar', 'status_warga' => Penduduk::NON_WARGA]);
    }

    private function data(array $ubah = []): array
    {
        return array_merge([
            'jenis_surat_id' => $this->domisili->id,
            'penduduk_id' => $this->warga->id,
            'no_hp' => '0812 3456 789',
            'keperluan' => 'Pembukaan rekening bank',
        ], $ubah);
    }

    private function permohonan(array $ubah = []): PS
    {
        return PS::create(array_merge([
            'no_antrean' => PS::antreanBerikutnya(),
            'jenis_surat_id' => $this->domisili->id, 'nama_surat' => $this->domisili->nama,
            'penduduk_id' => $this->warga->id, 'nik_pemohon' => $this->warga->nik, 'nama_pemohon' => $this->warga->nama,
            'keperluan' => 'Pembukaan rekening bank', 'tanggal_kirim' => now(), 'status' => PS::DIPERIKSA,
        ], $ubah));
    }

    public function test_tambah_permohonan_memberi_antrean_dan_snapshot(): void
    {
        $this->post(route('permohonan-surat.store'), $this->data())
            ->assertRedirect(route('permohonan-surat.index'))->assertSessionHas('sukses');
        $this->post(route('permohonan-surat.store'), $this->data());

        $p = PS::orderBy('id')->first();
        $this->assertSame('A-001', $p->no_antrean);
        $this->assertSame('A-002', PS::orderByDesc('id')->value('no_antrean'));
        $this->assertSame(PS::DIPERIKSA, $p->status);
        $this->assertSame('08123456789', $p->no_hp);                    // spasi dibuang
        $this->assertSame('Siti Aminah', $p->nama_pemohon);
        $this->assertSame($this->domisili->nama, $p->nama_surat);
    }

    public function test_validasi_menolak_no_hp_salah_dan_non_warga_untuk_jenis_khusus_warga(): void
    {
        $this->from(route('permohonan-surat.create'))
            ->post(route('permohonan-surat.store'), $this->data(['no_hp' => '12345', 'keperluan' => '']))
            ->assertSessionHasErrors(['no_hp', 'keperluan']);
        $this->post(route('permohonan-surat.store'), $this->data(['jenis_surat_id' => $this->sktm->id, 'penduduk_id' => $this->nonWarga->id]))
            ->assertSessionHasErrors('penduduk_id');
        // non-warga boleh untuk jenis boleh_non_warga
        $this->post(route('permohonan-surat.store'), $this->data(['penduduk_id' => $this->nonWarga->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame(1, PS::count());

        // error validasi tampil sebagai popup server di form
        $this->followingRedirects()->from(route('permohonan-surat.create'))
            ->post(route('permohonan-surat.store'), [])
            ->assertSee('id="sdServerErrors"', false);
    }

    public function test_daftar_stats_filter_dan_pil_proses_mengarah_ke_cetak(): void
    {
        $diperiksa = $this->permohonan();
        $this->permohonan(['status' => PS::BELUM_LENGKAP, 'catatan' => 'Pengantar RT belum ada', 'nama_pemohon' => 'Rina']);

        $res = $this->get(route('permohonan-surat.index'))->assertOk()
            ->assertSee('Permohonan <span>Surat</span>', false)
            ->assertSee(route('cetak-surat.form', [$this->domisili->id, 'permohonan' => $diperiksa->id]), false)
            ->assertSee('Pengantar RT belum ada');
        $this->assertSame(1, $res->viewData('stats')[PS::BELUM_LENGKAP]);

        $nama = $this->get(route('permohonan-surat.index', ['status' => PS::BELUM_LENGKAP]))
            ->viewData('permohonan')->pluck('nama_pemohon')->all();
        $this->assertSame(['Rina'], $nama);
    }

    public function test_alur_penuh_permohonan_cetak_terbit_tandatangan_diambil(): void
    {
        $p = $this->permohonan();

        // Form cetak terisi dari permohonan
        $this->get(route('cetak-surat.form', [$this->domisili, 'permohonan' => $p->id]))->assertOk()
            ->assertSee('Memproses permohonan')
            ->assertSee('name="permohonan_id" value="'.$p->id.'"', false)
            ->assertSee('Pembukaan rekening bank');

        $this->post(route('cetak-surat.draf', $this->domisili), [
            'nomor_urut' => 5, 'tanggal_surat' => '2026-12-13', 'penduduk_id' => $this->warga->id,
            'keperluan' => 'Pembukaan rekening bank', 'ttd' => 'kades', 'permohonan_id' => $p->id,
        ])->assertRedirect(route('cetak-surat.editor', $this->domisili));
        $this->post(route('cetak-surat.terbit', $this->domisili), ['isi_html' => '<p>Isi</p>'])
            ->assertRedirect()->assertSessionHas('sukses', fn ($m) => str_contains($m, 'Menunggu Tandatangan'));

        $p->refresh();
        $this->assertSame(PS::MENUNGGU_TTD, $p->status);
        $this->assertSame(Surat::latest('id')->value('id'), $p->surat_id);

        $this->put(route('permohonan-surat.status', $p), ['status' => PS::SIAP_DIAMBIL])->assertSessionHas('sukses');
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::SUDAH_DIAMBIL])->assertSessionHas('sukses');
        $this->assertSame(PS::SUDAH_DIAMBIL, $p->fresh()->status);

        // Selesai = final
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::DIBATALKAN, 'catatan' => 'x'])
            ->assertSessionHasErrors('status');
    }

    public function test_permohonan_yang_sudah_diproses_tidak_bisa_dipakai_untuk_terbit_kedua(): void
    {
        $p = $this->permohonan();
        $draf = ['nomor_urut' => 1, 'tanggal_surat' => '2026-12-13', 'penduduk_id' => $this->warga->id,
            'keperluan' => 'A', 'ttd' => 'kades', 'permohonan_id' => $p->id];

        $this->post(route('cetak-surat.draf', $this->domisili), $draf);
        // Operator lain keburu menerbitkan → status berubah sebelum terbit
        $p->update(['status' => PS::MENUNGGU_TTD]);
        $this->post(route('cetak-surat.terbit', $this->domisili), ['isi_html' => '<p>Isi</p>'])
            ->assertRedirect(route('cetak-surat.form', $this->domisili))
            ->assertSessionHasErrors('permohonan_id');
        $this->assertSame(0, Surat::count());                          // rollback

        // Draf baru dgn permohonan yg bukan Sedang Diperiksa ditolak
        $this->post(route('cetak-surat.draf', $this->domisili), ['nomor_urut' => 2] + $draf)
            ->assertSessionHasErrors('permohonan_id');
    }

    public function test_transisi_status_dan_catatan_wajib(): void
    {
        $p = $this->permohonan();

        // Lompat langsung ke Siap Diambil tidak boleh (harus lewat terbit surat)
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::SIAP_DIAMBIL])->assertSessionHasErrors('status');
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::MENUNGGU_TTD])->assertSessionHasErrors('status');

        // Belum Lengkap wajib catatan
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::BELUM_LENGKAP])->assertSessionHasErrors('catatan');
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::BELUM_LENGKAP, 'catatan' => 'KK belum dilampirkan'])
            ->assertSessionHasNoErrors();
        $this->assertSame('KK belum dilampirkan', $p->fresh()->catatan);

        // Kembali diperiksa → catatan dikosongkan
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::DIPERIKSA])->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->catatan);
        $this->assertSame(PS::DIPERIKSA, $p->fresh()->status);
    }

    public function test_ubah_dan_hapus_hanya_sebelum_diproses(): void
    {
        $p = $this->permohonan();
        $this->get(route('permohonan-surat.edit', $p))->assertOk()->assertSee('Siti Aminah');
        $this->put(route('permohonan-surat.update', $p), $this->data(['keperluan' => 'Daftar sekolah']))
            ->assertRedirect(route('permohonan-surat.index'));
        $this->assertSame('Daftar sekolah', $p->fresh()->keperluan);

        $p->update(['status' => PS::SIAP_DIAMBIL]);
        $this->get(route('permohonan-surat.edit', $p))->assertRedirect(route('permohonan-surat.index'))->assertSessionHas('gagal');
        $this->from(route('permohonan-surat.index'))->delete(route('permohonan-surat.destroy', $p))->assertSessionHas('gagal');
        $this->assertModelExists($p);

        $p->update(['status' => PS::DIBATALKAN]);
        $this->from(route('permohonan-surat.index'))->delete(route('permohonan-surat.destroy', $p))->assertSessionHas('sukses');
        $this->assertModelMissing($p);
    }

    public function test_seeder_membuat_non_warga_untuk_nik_luar_dan_stats_sesuai_fe(): void
    {
        $this->seed([\Database\Seeders\PendudukSeeder::class, \Database\Seeders\PermohonanSuratSeeder::class]);

        $this->assertSame(10, PS::count());
        $this->assertSame([
            PS::BELUM_LENGKAP => 2, PS::DIPERIKSA => 2, PS::MENUNGGU_TTD => 1,
            PS::SIAP_DIAMBIL => 2, PS::SUDAH_DIAMBIL => 2, PS::DIBATALKAN => 1,
        ], PS::stats());
        $kadek = Penduduk::semua()->where('nik', '7602140301980002')->first();
        $this->assertTrue($kadek->isNonWarga());
        $this->assertSame('Surat Keterangan Usaha', PS::where('nik_pemohon', '7605083010880001')->value('nama_surat'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\PengaturanSurat;
use App\Models\SyaratSurat;
use App\Support\SuratMerge;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\PengaturanSuratSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\SyaratSuratSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengaturan umum surat (kop/footer) + Daftar Persyaratan (langkah 7 modul Surat). */
class PengaturanSyaratSuratTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, PengaturanSuratSeeder::class,
            JenisSuratSeeder::class, SyaratSuratSeeder::class]);
    }

    /* ---------------------------------------------------- Pengaturan umum */

    public function test_halaman_pengaturan_tampil_dengan_template_tersimpan(): void
    {
        $this->get(route('pengaturan-surat.edit'))->assertOk()
            ->assertSee('Pengaturan Umum <span>Surat</span>', false)
            ->assertSee('name="template_header"', false)
            ->assertSee('name="template_footer"', false)
            ->assertSee('[nama_kecamatan]', false)
            ->assertDontSee('"kode":"kop_surat"', false);           // kop tidak bisa disisipkan ke dirinya
    }

    public function test_simpan_header_hanya_mengubah_header_dan_dipakai_saat_merge(): void
    {
        $footerLama = PengaturanSurat::ambil()->template_footer;

        $this->put(route('pengaturan-surat.update'), [
            'bagian' => 'header', 'tinggi_header_cm' => 3.5,
            'template_header' => '<p>KOP BARU [nama_desa]</p>',
            'template_footer' => '<p>tidak boleh tersimpan</p>',
        ])->assertRedirect(route('pengaturan-surat.edit', ['tab' => 'header']))->assertSessionHas('sukses');

        $p = PengaturanSurat::ambil();                                // cache dibuang saat simpan
        $this->assertSame(3.5, $p->tinggi_header_cm);
        $this->assertSame('<p>KOP BARU [nama_desa]</p>', $p->template_header);
        $this->assertSame($footerLama, $p->template_footer);

        $html = (new SuratMerge)->gabung('[kop_surat]<p>isi</p>[footer_surat]');
        $this->assertStringContainsString('min-height:3.5cm', $html);
        $this->assertStringContainsString('KOP BARU Sukamaju', $html);   // kode di dalam kop ikut di-resolve
        $this->assertStringNotContainsString('[kop_surat]', $html);
    }

    public function test_validasi_tinggi_dan_bagian(): void
    {
        $this->from(route('pengaturan-surat.edit'))
            ->put(route('pengaturan-surat.update'), ['bagian' => 'footer', 'tinggi_footer_cm' => 20])
            ->assertSessionHasErrors('tinggi_footer_cm');
        $this->from(route('pengaturan-surat.edit'))
            ->put(route('pengaturan-surat.update'), ['bagian' => 'lain'])
            ->assertSessionHasErrors('bagian');

        $this->followingRedirects()->from(route('pengaturan-surat.edit'))
            ->put(route('pengaturan-surat.update'), ['bagian' => 'footer', 'tinggi_footer_cm' => ''])
            ->assertSee('id="sdServerErrors"', false);
    }

    public function test_template_bawaan_memakai_kode_kop_dan_footer(): void
    {
        $tpl = JenisSurat::where('nama', 'Surat Keterangan Domisili')->value('template_html');
        $this->assertStringStartsWith('[kop_surat]', $tpl);
        $this->assertStringEndsWith('[footer_surat]', $tpl);
    }

    public function test_merge_tanpa_baris_pengaturan_memakai_standar(): void
    {
        PengaturanSurat::query()->delete();

        $html = (new SuratMerge)->gabung('[kop_surat]');
        $this->assertStringContainsString('KECAMATAN', $html);
        $this->assertStringContainsString('min-height:4cm', $html);
    }

    /* --------------------------------------------------- Daftar persyaratan */

    public function test_daftar_persyaratan_dari_seeder(): void
    {
        $res = $this->get(route('persyaratan-surat.index'))->assertOk()
            ->assertSee('Daftar <span>Persyaratan</span>', false)
            ->assertSee('Fotokopi KTP Pemohon')
            ->assertSee(route('persyaratan-surat.index'));
        $this->assertSame(['total' => 8, 'wajib' => 4, 'aktif' => 7, 'nonaktif' => 1], $res->viewData('stats'));

        $ktp = SyaratSurat::where('kode', 'PS-01')->first();
        $this->assertSame(4, $ktp->jenisSurat()->count());            // "Keterangan Usaha" terpetakan
        $this->assertSame('PS-09', SyaratSurat::kodeBerikutnya());
    }

    public function test_tambah_ubah_hapus_persyaratan_dengan_relasi_jenis(): void
    {
        $domisili = JenisSurat::where('nama', 'Surat Keterangan Domisili')->first();
        $sktm = JenisSurat::where('nama', 'Surat Keterangan Tidak Mampu (SKTM)')->first();

        $this->post(route('persyaratan-surat.store'), [
            'nama' => 'Surat Pernyataan', 'kode' => 'ps-09', 'wajib' => '0', 'status' => 'Aktif',
            'jenis_surat' => [$domisili->id, $sktm->id],
        ])->assertRedirect(route('persyaratan-surat.index'))->assertSessionHas('sukses');
        $s = SyaratSurat::where('kode', 'PS-09')->firstOrFail();      // kode di-uppercase
        $this->assertFalse($s->wajib);
        $this->assertEqualsCanonicalizing([$domisili->id, $sktm->id], $s->jenisSurat->pluck('id')->all());

        $this->put(route('persyaratan-surat.update', $s), [
            'nama' => 'Surat Pernyataan Bermaterai', 'kode' => 'PS-09', 'wajib' => '1', 'status' => 'Nonaktif',
            'jenis_surat' => [$sktm->id],
        ])->assertSessionHasNoErrors();
        $s->refresh();
        $this->assertSame('Surat Pernyataan Bermaterai', $s->nama);
        $this->assertFalse($s->aktif);
        $this->assertSame([$sktm->id], $s->jenisSurat->pluck('id')->all());

        $this->delete(route('persyaratan-surat.destroy', $s))->assertSessionHas('sukses');
        $this->assertModelMissing($s);
        $this->assertDatabaseMissing('jenis_surat_syarat', ['syarat_surat_id' => $s->id]);
    }

    public function test_validasi_persyaratan_kode_unik_dan_modal_dibuka_ulang(): void
    {
        $this->from(route('persyaratan-surat.index'))->post(route('persyaratan-surat.store'), [
            'nama' => '', 'kode' => 'PS-01', 'wajib' => '1', 'status' => 'Aktif', 'form_mode' => 'tambah',
        ])->assertSessionHasErrors(['nama', 'kode']);

        $this->followingRedirects()->from(route('persyaratan-surat.index'))->post(route('persyaratan-surat.store'), [
            'nama' => '', 'kode' => 'PS-01', 'wajib' => '1', 'status' => 'Aktif', 'form_mode' => 'tambah',
        ])->assertSee('data-buka-ulang="tambah"', false)->assertSee('id="sdServerErrors"', false);

        // kode milik sendiri boleh saat ubah
        $ktp = SyaratSurat::where('kode', 'PS-01')->first();
        $this->put(route('persyaratan-surat.update', $ktp), [
            'nama' => $ktp->nama, 'kode' => 'PS-01', 'wajib' => '1', 'status' => 'Aktif',
        ])->assertSessionHasNoErrors();
    }

    public function test_form_permohonan_memuat_persyaratan_per_jenis(): void
    {
        $domisili = JenisSurat::where('nama', 'Surat Keterangan Domisili')->first();

        $data = $this->get(route('permohonan-surat.create'))->assertOk()
            ->assertSee('id="syaratData"', false)
            ->viewData('syaratPerJenis');
        $this->assertContains('Surat Pengantar RT/RW', collect($data[$domisili->id])->pluck('nama')->all());
    }
}

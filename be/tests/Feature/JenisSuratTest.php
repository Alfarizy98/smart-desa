<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use Database\Seeders\JenisSuratSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenisSuratTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JenisSuratSeeder::class);
    }

    private function jenis(string $nama): JenisSurat
    {
        return JenisSurat::where('nama', $nama)->firstOrFail();
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Surat Keterangan Penghasilan',
            'kode_klasifikasi' => 'S-50',
            'masa_berlaku' => '3 Bulan',
            'lampiran' => 'F-1.01, F-1.02 , F-1.01',
            'status' => 'Aktif',
            'boleh_non_warga' => '1',
        ], $ubah);
    }

    public function test_seeder_jenis_dan_template_contoh(): void
    {
        $this->assertSame(['total' => 12, 'aktif' => 10, 'nonaktif' => 2, 'favorit' => 4], JenisSurat::stats());

        $domisili = $this->jenis('Surat Keterangan Domisili');
        $this->assertTrue($domisili->boleh_non_warga);
        $this->assertFalse($this->jenis('Surat Keterangan Tidak Mampu (SKTM)')->boleh_non_warga);
        $this->assertStringContainsString('[nama_pemohon]', $domisili->template_html);
        $this->assertStringContainsString('[nama_desa]', $domisili->template_html); // kop terpasang
        $this->assertStringNotContainsString('{{KOP}}', $domisili->template_html);
        $this->assertSame(5, JenisSurat::whereNotNull('template_html')->count());
        $this->assertNull($this->jenis('Keterangan Kematian')->masa_berlaku); // "-" = kosong
    }

    public function test_halaman_list_dan_filter(): void
    {
        // Penanda baris tabel (teks nama juga muncul di placeholder modal)
        $baris = fn (string $nama) => 'aria-label="Pilih '.e($nama).'"';

        $this->get(route('jenis-surat.index'))
            ->assertOk()->assertSee('Pengaturan')->assertSee($baris('Surat Keterangan Domisili'), false);

        $this->get(route('jenis-surat.index', ['sumber' => 'Sistem']))
            ->assertOk()->assertSee($baris('Biodata Penduduk'), false)->assertDontSee($baris('Surat Keterangan Domisili'), false);

        $this->get(route('jenis-surat.index', ['status' => 'Nonaktif']))
            ->assertOk()->assertSee($baris('Keterangan Kepemilikan Tanah'), false)->assertDontSee($baris('Surat Keterangan Domisili'), false);

        $this->get(route('jenis-surat.index', ['q' => 'S-29']))
            ->assertOk()->assertSee($baris('Surat Keterangan Tidak Mampu (SKTM)'), false)->assertDontSee($baris('Surat Keterangan Domisili'), false);
    }

    public function test_store_membuat_jenis_kustom_lalu_ke_editor(): void
    {
        $res = $this->post(route('jenis-surat.store'), $this->dataValid());

        $baru = $this->jenis('Surat Keterangan Penghasilan');
        $res->assertRedirect(route('jenis-surat.template', $baru));
        $this->assertSame(JenisSurat::KUSTOM, $baru->sumber);
        $this->assertSame(['F-1.01', 'F-1.02'], $baru->lampiran); // dirapikan, tanpa duplikat
        $this->assertTrue($baru->aktif);
        $this->assertTrue($baru->boleh_non_warga);
    }

    public function test_store_menolak_isian_tidak_valid(): void
    {
        $this->post(route('jenis-surat.store'), $this->dataValid([
            'nama' => 'Surat Keterangan Domisili',   // sudah ada
            'kode_klasifikasi' => '',
            'masa_berlaku' => '7 Tahun',
            'status' => 'Mungkin',
        ]))->assertSessionHasErrors(['nama', 'kode_klasifikasi', 'masa_berlaku', 'status']);
    }

    public function test_error_validasi_popup_dan_modal_dibuka_ulang(): void
    {
        $this->from(route('jenis-surat.index'))
            ->followingRedirects()
            ->post(route('jenis-surat.store'), $this->dataValid(['_modal' => 'add', 'nama' => '']))
            ->assertOk()
            ->assertSee('id="sdServerErrors"', false)
            ->assertSee('data-auto-open', false);
    }

    public function test_update_kustom_dan_masa_berlaku_strip_jadi_kosong(): void
    {
        $j = $this->jenis('Surat Keterangan Usaha');

        $this->put(route('jenis-surat.update', $j), $this->dataValid([
            'nama' => 'Surat Keterangan Usaha Mikro', 'masa_berlaku' => '-', 'status' => 'Nonaktif',
        ]))->assertRedirect()->assertSessionHas('sukses');

        $j->refresh();
        $this->assertSame('Surat Keterangan Usaha Mikro', $j->nama);
        $this->assertNull($j->masa_berlaku);
        $this->assertFalse($j->aktif);
        $this->assertNotNull($j->template_html); // template tidak tersentuh
    }

    public function test_jenis_sistem_tidak_bisa_diubah_dihapus_atau_template_diganti(): void
    {
        $s = $this->jenis('Pengantar Permohonan KTP');

        $this->put(route('jenis-surat.update', $s), $this->dataValid())->assertForbidden();
        $this->delete(route('jenis-surat.destroy', $s))->assertForbidden();
        $this->put(route('jenis-surat.template.update', $s), ['template_html' => '<p>x</p>'])->assertForbidden();
        $this->get(route('jenis-surat.template', $s))->assertOk()->assertSee('hanya bisa dilihat');

        $this->assertSame('Pengantar Permohonan KTP', $s->fresh()->nama);
    }

    public function test_simpan_template_dan_tolak_kosong(): void
    {
        $j = $this->jenis('Keterangan Kematian');

        $this->get(route('jenis-surat.template', $j))
            ->assertOk()->assertSee('id="kodeIsianData"', false)->assertSee('nama_pemohon');

        $this->put(route('jenis-surat.template.update', $j), ['template_html' => '<p>Nama: [nama_pemohon]</p>'])
            ->assertRedirect(route('jenis-surat.template', $j))->assertSessionHas('sukses');
        $this->assertSame('<p>Nama: [nama_pemohon]</p>', $j->fresh()->template_html);

        $this->put(route('jenis-surat.template.update', $j), ['template_html' => ''])
            ->assertSessionHasErrors('template_html');
    }

    public function test_duplikat_menjadi_kustom_nonaktif_dengan_template(): void
    {
        $asal = $this->jenis('Pengantar Permohonan KTP');

        $this->post(route('jenis-surat.duplikat', $asal))->assertRedirect();
        $this->post(route('jenis-surat.duplikat', $asal))->assertRedirect();

        $salinan = $this->jenis('Pengantar Permohonan KTP (Salinan)');
        $this->assertSame(JenisSurat::KUSTOM, $salinan->sumber);
        $this->assertFalse($salinan->aktif);
        $this->assertFalse($salinan->favorit);
        $this->assertSame($asal->template_html, $salinan->template_html);
        $this->assertNotNull($this->jenis('Pengantar Permohonan KTP (Salinan 2)'));
    }

    public function test_favorit_toggle(): void
    {
        $j = $this->jenis('Keterangan Kematian');
        $this->assertFalse($j->favorit);

        $this->post(route('jenis-surat.favorit', $j));
        $this->assertTrue($j->fresh()->favorit);
        $this->post(route('jenis-surat.favorit', $j));
        $this->assertFalse($j->fresh()->favorit);
    }

    public function test_aksi_massal_nonaktif_dan_hapus_melewati_sistem(): void
    {
        $kustom = $this->jenis('Keterangan Kematian');
        $sistem = $this->jenis('Biodata Penduduk');

        $this->put(route('jenis-surat.nonaktif-terpilih'), ['ids' => [$kustom->id, $sistem->id]])
            ->assertSessionHas('sukses', '2 jenis surat dinonaktifkan.');
        $this->assertFalse($kustom->fresh()->aktif);

        $this->delete(route('jenis-surat.destroy-terpilih'), ['ids' => [$kustom->id, $sistem->id]])
            ->assertSessionHas('sukses', '1 jenis surat dihapus. 1 jenis bawaan Sistem dilewati.');
        $this->assertNull($kustom->fresh());
        $this->assertNotNull($sistem->fresh());
    }

    public function test_hapus_kustom(): void
    {
        $j = $this->jenis('Keterangan Kepemilikan Tanah');

        $this->delete(route('jenis-surat.destroy', $j))->assertRedirect(route('jenis-surat.index'));
        $this->assertNull($j->fresh());
    }

    /* ---------------------------------------------------- kategori surat */

    public function test_store_dan_update_menyimpan_kategori_atau_mengosongkannya(): void
    {
        $kat = KategoriSurat::where('nama', 'Surat Keterangan')->firstOrFail();

        $this->post(route('jenis-surat.store'), $this->dataValid(['kategori_surat_id' => $kat->id]))
            ->assertSessionDoesntHaveErrors();
        $baru = $this->jenis('Surat Keterangan Penghasilan');
        $this->assertSame($kat->id, $baru->kategori_surat_id);

        // Pilihan "- Tanpa Kategori -" mengirim string kosong -> null
        $this->put(route('jenis-surat.update', $baru), $this->dataValid(['kategori_surat_id' => '']))
            ->assertSessionHas('sukses');
        $this->assertNull($baru->fresh()->kategori_surat_id);
    }

    public function test_store_menolak_kategori_yang_tidak_ada(): void
    {
        $this->post(route('jenis-surat.store'), $this->dataValid(['kategori_surat_id' => 999999]))
            ->assertSessionHasErrors('kategori_surat_id');

        $this->assertNull(JenisSurat::where('nama', 'Surat Keterangan Penghasilan')->first());
    }

    public function test_filter_kategori_dan_tanpa_kategori(): void
    {
        $baris = fn (string $nama) => 'aria-label="Pilih '.e($nama).'"';
        $kat = KategoriSurat::where('nama', 'Surat Pengantar')->firstOrFail();
        $this->jenis('Pengantar Permohonan KTP')->update(['kategori_surat_id' => $kat->id]);

        $this->get(route('jenis-surat.index', ['kategori' => $kat->id]))->assertOk()
            ->assertSee($baris('Pengantar Permohonan KTP'), false)
            ->assertDontSee($baris('Surat Keterangan Domisili'), false)
            ->assertSee('<span class="badge-soft is-info">Surat Pengantar</span>', false);

        $this->get(route('jenis-surat.index', ['kategori' => 'kosong']))->assertOk()
            ->assertSee($baris('Surat Keterangan Domisili'), false)
            ->assertDontSee($baris('Pengantar Permohonan KTP'), false);
    }

    public function test_pratinjau_template_mengembalikan_html_hasil_merge(): void
    {
        $j = $this->jenis('Keterangan Kematian');

        $this->postJson(route('jenis-surat.pratinjau', $j), ['template_html' => '<p>Surat: [nama_surat]</p>'])
            ->assertOk()
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'Keterangan Kematian')
                && ! str_contains($html, '[nama_surat]'));

        // Aplikasi merender error validasi sebagai redirect + session (bukan 422) di luar api/*
        $this->post(route('jenis-surat.pratinjau', $j), ['nik' => '123'])
            ->assertSessionHasErrors('nik');
    }

    public function test_store_gagal_sistem_kembali_dengan_flash_gagal(): void
    {
        JenisSurat::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('jenis-surat.index'))
            ->post(route('jenis-surat.store'), $this->dataValid())
            ->assertRedirect(route('jenis-surat.index'))
            ->assertSessionHas('gagal');
    }
}

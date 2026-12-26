<?php

namespace Tests\Feature;

use App\Models\JdihDokumen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JdihTest extends TestCase
{
    use RefreshDatabase;

    private function inputValid(array $ubah = []): array
    {
        return array_merge([
            'tipe_dokumen' => 'Peraturan Perundang-undangan',
            'jenis' => 'Peraturan Desa (Perdes)',
            'nomor' => '05 Tahun 2026',
            'tahun' => 2026,
            'judul' => 'Pengelolaan Aset dan Kekayaan Desa',
            'teu_badan' => 'Pemerintah Desa Sukamaju',
            'tempat_penetapan' => 'Sukamaju',
            'tanggal_penetapan' => '2026-04-10',
            'tanggal_pengundangan' => '2026-04-11',
            'sumber' => 'Lembaran Desa Tahun 2026 Nomor 5',
            'bidang_hukum' => 'Keuangan & Aset Desa',
            'subjek' => 'Aset Desa, Inventarisasi',
            'bahasa' => 'Bahasa Indonesia',
            'abstrak' => 'Mengatur tata cara pencatatan, pemanfaatan, dan pengamanan aset desa.',
            'catatan' => 'Berlaku sejak diundangkan.',
            'status_hukum' => 'Berlaku',
            'status_publikasi' => 'Terbit',
        ], $ubah);
    }

    public function test_index_create_store_show_dan_unduh_pdf(): void
    {
        Storage::fake('public');

        $this->get(route('jdih.index'))->assertOk()->assertSee('JDIH <span>Produk Hukum</span>', false);
        $this->get(route('jdih.create'))->assertOk()->assertSee('Tambah <span>Dokumen JDIH</span>', false);

        $pdf = UploadedFile::fake()->create('perdes-aset-2026.pdf', 150, 'application/pdf');
        $res = $this->post(route('jdih.store'), $this->inputValid(['file_pdf' => $pdf]));

        $dok = JdihDokumen::where('nomor', '05 Tahun 2026')->firstOrFail();
        $res->assertRedirect(route('jdih.show', $dok))->assertSessionHas('sukses');
        $this->assertNotNull($dok->file_pdf);
        Storage::disk('public')->assertExists($dok->file_pdf);

        $this->get(route('jdih.show', $dok))->assertOk()
            ->assertSee('Pengelolaan Aset dan Kekayaan Desa')
            ->assertSee('Lembaran Desa Tahun 2026 Nomor 5')
            ->assertSee('perdes-aset-2026.pdf');

        $this->get(route('jdih.unduh', $dok))->assertOk();

        // Filter di index
        $this->get(route('jdih.index', ['tahun' => 2026, 'jenis' => 'Peraturan Desa (Perdes)', 'q' => 'Aset']))
            ->assertOk()->assertSee('Pengelolaan Aset dan Kekayaan Desa');
        $this->get(route('jdih.index', ['tahun' => 2020]))
            ->assertOk()->assertDontSee('Pengelolaan Aset dan Kekayaan Desa');
    }

    public function test_edit_update_hapus_berkas_dan_destroy(): void
    {
        Storage::fake('public');
        $pdf = UploadedFile::fake()->create('sk-kades.pdf', 80, 'application/pdf');
        $this->post(route('jdih.store'), $this->inputValid(['file_pdf' => $pdf]));
        $dok = JdihDokumen::firstOrFail();
        $fileLama = $dok->file_pdf;

        $this->get(route('jdih.edit', $dok))->assertOk()->assertSee('Ubah <span>Dokumen JDIH</span>', false);

        $this->put(route('jdih.update', $dok), $this->inputValid([
            'judul' => 'Pengelolaan Aset Desa (Perubahan)',
            'status_hukum' => 'Diubah',
            'hapus_file' => '1',
        ]))->assertRedirect(route('jdih.show', $dok))->assertSessionHas('sukses');

        $dok->refresh();
        $this->assertSame('Pengelolaan Aset Desa (Perubahan)', $dok->judul);
        $this->assertSame('Diubah', $dok->status_hukum);
        $this->assertNull($dok->file_pdf);
        Storage::disk('public')->assertMissing($fileLama);

        $this->delete(route('jdih.destroy', $dok))
            ->assertRedirect(route('jdih.index'))->assertSessionHas('sukses');
        $this->assertModelMissing($dok);
    }

    public function test_validasi_menolak_input_tidak_valid(): void
    {
        $this->from(route('jdih.create'))
            ->post(route('jdih.store'), [
                'tipe_dokumen' => 'Asal',
                'jenis' => 'Bukan Jenis',
                'nomor' => '',
                'tahun' => 1900,
                'judul' => '',
                'status_hukum' => 'Aneh',
                'status_publikasi' => 'Rahasia',
            ])
            ->assertRedirect(route('jdih.create'))
            ->assertSessionHasErrors(['tipe_dokumen', 'jenis', 'nomor', 'tahun', 'judul', 'status_hukum', 'status_publikasi']);
    }

    public function test_hak_akses_jdih_ditegakkan(): void
    {
        $tanpa = $this->buatPeran('Operator Biasa', ['penduduk' => ['lihat']]);
        $this->actingAs($this->buatPengguna($tanpa, ['username' => 'op1']));
        $this->get(route('jdih.index'))->assertForbidden();
        $this->get(route('jdih.create'))->assertForbidden();

        $lihat = $this->buatPeran('Pembaca JDIH', ['jdih' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'pembaca']));
        $this->get(route('jdih.index'))->assertOk()->assertDontSee('Tambah Dokumen JDIH');
        $this->get(route('jdih.create'))->assertForbidden();
        $this->post(route('jdih.store'), $this->inputValid())->assertForbidden();
    }

    public function test_jdih_tampil_di_web_publik_dan_bisa_ditambahkan_ke_menu_navbar(): void
    {
        Storage::fake('public');

        // Buat 1 dokumen Terbit (dengan PDF) & 1 dokumen Draf
        $pdf = UploadedFile::fake()->create('perdes-publik.pdf', 100, 'application/pdf');
        $this->post(route('jdih.store'), $this->inputValid([
            'judul' => 'Perdes Publik Transparansi Desa',
            'status_publikasi' => 'Terbit',
            'file_pdf' => $pdf,
        ]));
        $this->post(route('jdih.store'), $this->inputValid([
            'nomor' => '99 Tahun 2026',
            'judul' => 'Rancangan Draf Internal',
            'status_publikasi' => 'Draf',
        ]));

        $terbit = JdihDokumen::where('judul', 'Perdes Publik Transparansi Desa')->firstOrFail();
        $draf = JdihDokumen::where('judul', 'Rancangan Draf Internal')->firstOrFail();

        // Tambahkan menu navbar bertipe JDIH
        $this->post(route('menu-web.store'), [
            'judul' => 'Produk Hukum (JDIH)',
            'tipe_tautan' => 'JDIH',
            'status' => 'Aktif',
        ])->assertRedirect(route('menu-web.index'))->assertSessionHas('sukses');

        // Akses publik tanpa login
        auth()->logout();

        $this->get(route('web.jdih'))->assertOk()
            ->assertSee('Produk Hukum (JDIH)')
            ->assertSee('Perdes Publik Transparansi Desa')
            ->assertDontSee('Rancangan Draf Internal');

        $this->get(route('web.jdih.detail', $terbit->slug))->assertOk()
            ->assertSee('Perdes Publik Transparansi Desa')
            ->assertSee('perdes-publik.pdf');
        $this->get(route('web.jdih.unduh', $terbit->slug))->assertOk();

        // Draf tidak boleh diakses publik
        $this->get(route('web.jdih.detail', $draf->slug))->assertNotFound();
        $this->get(route('web.jdih.unduh', $draf->slug))->assertNotFound();
    }

    public function test_pdf_jdih_maksimal_2_mb(): void
    {
        Storage::fake('public');
        $pdf = fn (int $kb) => ['file_pdf' => UploadedFile::fake()->create('perdes.pdf', $kb, 'application/pdf')];
        $this->post(route('jdih.store'), $this->inputValid($pdf(2049)))->assertSessionHasErrors('file_pdf');
        $this->post(route('jdih.store'), $this->inputValid($pdf(2048)))->assertSessionHasNoErrors();
    }
}

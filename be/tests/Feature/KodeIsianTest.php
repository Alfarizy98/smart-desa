<?php

namespace Tests\Feature;

use App\Models\IdentitasDesa;
use App\Models\JenisSurat;
use App\Models\KodeIsian;
use App\Models\Penduduk;
use App\Models\Wilayah;
use App\Support\KodeIsianRegistry;
use App\Support\SuratMerge;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\KodeIsianSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KodeIsianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class,
            JenisSuratSeeder::class, KodeIsianSeeder::class]);
    }

    private function warga(array $ubah = []): Penduduk
    {
        return Penduduk::create(array_merge([
            'nama' => 'Siti Aminah', 'nik' => '3203010101900002', 'no_kk' => '3203010101900099',
            'jenis_kelamin' => 'P', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01',
            'agama' => 'Islam', 'status_kawin' => 'Kawin', 'pekerjaan' => 'Wiraswasta',
            'kewarganegaraan' => 'WNI', 'pendidikan_kk' => 'SLTA/Sederajat', 'alamat' => 'Jl. Melati 5',
            'wilayah_id' => Wilayah::cariRt('Dusun Melati', '001', '001')?->id,
        ], $ubah));
    }

    /* ------------------------------------------------------- SuratMerge */

    public function test_merge_kode_sistem_desa_surat_dan_pemohon(): void
    {
        $jenis = JenisSurat::where('nama', 'Surat Keterangan Usaha')->first();
        $html = '<p>[nama_desa]|[sebutan_desa]|[jabatan_kades]|[nama_surat]|[kode_surat]|[nomor_surat]|[tanggal_surat]|[keperluan]</p>'
            .'<p>[nama_pemohon]|[NIK_PEMOHON]|[jenis_kelamin_pemohon]|[ttl_pemohon]|[alamat_pemohon]</p>';

        $hasil = (new SuratMerge)->gabung($html, [
            'jenis' => $jenis, 'penduduk' => $this->warga(),
            'nomor_surat' => '470/001/DS/2026', 'tanggal' => Carbon::parse('2026-12-06'), 'keperluan' => '',
        ]);

        $this->assertStringContainsString('Sukamaju|Desa|Kepala Desa|Surat Keterangan Usaha|'.$jenis->kode_klasifikasi.'|470/001/DS/2026|6 Desember 2026|-', $hasil);
        $this->assertStringContainsString('Siti Aminah|3203010101900002|Perempuan|Cianjur, 1 Januari 1990|Jl. Melati 5 RT 001/RW 001, Dusun Melati', $hasil);
    }

    public function test_merge_kode_kustom_tipe_penduduk_desa_dan_manual(): void
    {
        IdentitasDesa::query()->first()->update(['nip_kepala_desa' => '197001012000031001']);
        $html = '[pendidikan_pemohon]|[nip_kades]|[nama_usaha]|[jenis_usaha]';

        $hasil = (new SuratMerge)->gabung($html, [
            'penduduk' => $this->warga(),
            'manual' => ['nama_usaha' => 'Warung <b>Sejahtera</b>'],
        ]);

        // manual di-escape; manual tanpa nilai → kode tetap tampil
        $this->assertSame('SLTA/Sederajat|197001012000031001|Warung &lt;b&gt;Sejahtera&lt;/b&gt;|[jenis_usaha]', $hasil);
    }

    public function test_merge_konteks_kosong_dan_kode_tak_dikenal_dibiarkan(): void
    {
        $hasil = (new SuratMerge)->gabung('[nama_pemohon]|[nomor_surat]|[kode_ngawur]|[nama_desa]', []);

        $this->assertSame('[nama_pemohon]|[nomor_surat]|[kode_ngawur]|Sukamaju', $hasil);
    }

    public function test_merge_pemohon_non_warga_satu_jalur(): void
    {
        $nonWarga = Penduduk::create([
            'nama' => 'Budi Luar', 'status_warga' => Penduduk::NON_WARGA, 'alamat' => 'Jl. Kota No. 9, Bandung',
        ]);

        $hasil = (new SuratMerge)->gabung('[nama_pemohon]|[nik_pemohon]|[jenis_kelamin_pemohon]|[alamat_pemohon]',
            ['penduduk' => $nonWarga]);

        $this->assertSame('Budi Luar|-|-|Jl. Kota No. 9, Bandung', $hasil);
    }

    public function test_registry_menggabung_sistem_kustom_dan_deteksi_manual(): void
    {
        $daftar = collect(KodeIsianRegistry::untukEditor());
        $this->assertTrue($daftar->contains('kode', 'nama_pemohon'));
        $this->assertSame('Kustom', $daftar->firstWhere('kode', 'nama_usaha')['kelompok']);

        $usaha = JenisSurat::where('nama', 'Surat Keterangan Usaha')->first();
        $this->assertSame(['nama_usaha', 'jenis_usaha', 'alamat_usaha'], // urut kemunculan di template
            KodeIsianRegistry::manualDalam($usaha->template_html)->pluck('kode')->all());
    }

    /* ------------------------------------------------- halaman & CRUD */

    public function test_halaman_list_dan_endpoint_daftar(): void
    {
        $this->get(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))
            ->assertOk()->assertSee('[nama_usaha]')->assertSee('[nama_pemohon]')->assertSee('1 template');

        $this->getJson(route('kode-isian.daftar'))
            ->assertOk()->assertJsonFragment(['kode' => 'nip_kades', 'kelompok' => 'Kustom', 'tipe' => 'desa']);
    }

    public function test_store_menormalkan_kode(): void
    {
        $this->post(route('kode-isian.store'), [
            'kode' => '[Nama Toko]', 'keterangan' => 'Nama toko', 'tipe' => 'manual', 'sumber_desa' => 'website',
        ])->assertRedirect(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))->assertSessionHas('sukses');

        $k = KodeIsian::where('kode', 'nama_toko')->firstOrFail();
        $this->assertNull($k->sumber_field); // manual → sumber diabaikan
    }

    public function test_bentuk_isian_manual(): void
    {
        $this->post(route('kode-isian.store'), ['kode' => 'letak', 'keterangan' => 'Letak', 'tipe' => 'manual', 'jenis_input' => 'pilihan', 'pilihan' => ''])
            ->assertSessionHasErrors('pilihan');
        $this->post(route('kode-isian.store'), ['kode' => 'letak', 'keterangan' => 'Letak', 'tipe' => 'manual', 'jenis_input' => 'pilihan',
            'pilihan' => " Darat \n\nSawah\nDarat", 'petunjuk' => 'Pilih letak'])->assertSessionHasNoErrors();
        $k = KodeIsian::where('kode', 'letak')->sole();
        $this->assertSame(['pilihan', "Darat\nSawah", 'Pilih letak'], [$k->jenis_input, $k->pilihan, $k->petunjuk]);
        $this->get(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))->assertSee('Diisi warga/operator · Pilihan');

        // Bukan manual → bentuk diabaikan
        $this->post(route('kode-isian.store'), ['kode' => 'kades2', 'keterangan' => 'X', 'tipe' => 'desa', 'sumber_desa' => 'website', 'jenis_input' => 'pilihan', 'pilihan' => 'A']);
        $this->assertSame(['teks', null], array_values(KodeIsian::where('kode', 'kades2')->sole()->only('jenis_input', 'pilihan')));
    }

    public function test_store_menolak_kode_sistem_duplikat_dan_sumber_tidak_valid(): void
    {
        $this->post(route('kode-isian.store'), [
            'kode' => 'nama_desa', 'keterangan' => 'x', 'tipe' => 'penduduk', 'sumber_penduduk' => 'password',
        ])->assertSessionHasErrors(['kode', 'sumber_field']);

        $this->post(route('kode-isian.store'), [
            'kode' => 'nama_usaha', 'keterangan' => 'x', 'tipe' => 'desa', 'sumber_desa' => '',
        ])->assertSessionHasErrors(['kode', 'sumber_field']);

        $this->post(route('kode-isian.store'), [
            'kode' => '9salah-kode', 'keterangan' => '', 'tipe' => 'lain',
        ])->assertSessionHasErrors(['kode', 'keterangan', 'tipe']);
    }

    public function test_error_validasi_popup_dan_modal_dibuka_ulang(): void
    {
        $this->from(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))
            ->followingRedirects()
            ->post(route('kode-isian.store'), ['_modal' => 'add', 'kode' => '', 'keterangan' => '', 'tipe' => 'desa', 'sumber_desa' => 'website'])
            ->assertOk()
            ->assertSee('id="sdServerErrors"', false)
            ->assertSee('data-auto-open', false)
            ->assertSee('<option value="website" selected', false);
    }

    public function test_update_dan_peringatan_ganti_kode_yang_dipakai(): void
    {
        $k = KodeIsian::where('kode', 'nama_usaha')->first();

        $this->put(route('kode-isian.update', $k), ['kode' => 'nama_usaha', 'keterangan' => 'Nama usaha/toko', 'tipe' => 'manual'])
            ->assertSessionHas('sukses', 'Kode isian [nama_usaha] diperbarui.');

        $this->put(route('kode-isian.update', $k), ['kode' => 'nama_toko', 'keterangan' => 'Nama toko', 'tipe' => 'manual'])
            ->assertSessionHas('sukses', fn ($p) => str_contains($p, '1 template masih memakai [nama_usaha]'));
        $this->assertSame('nama_toko', $k->fresh()->kode);
    }

    public function test_kode_isian_jadi_tab_di_pengaturan_umum_surat(): void
    {
        // URL lama dialihkan (filter ikut), menu terpisah di sidebar sudah tidak ada
        $this->get(route('kode-isian.index', ['q' => 'usaha']))
            ->assertRedirect(route('pengaturan-surat.edit', ['tab' => 'kode-isian', 'q' => 'usaha']));
        $this->get(route('pengaturan-surat.edit', ['tab' => 'kode-isian', 'q' => 'usaha']))->assertOk()
            ->assertSee('id="pane-kode-isian"', false)
            ->assertSee('[nama_usaha]')
            ->assertSee('id="addKodeModal"', false)
            ->assertDontSee('href="'.route('kode-isian.index').'"', false);
    }

    public function test_hapus_kode(): void
    {
        $k = KodeIsian::where('kode', 'jenis_usaha')->first();

        $this->delete(route('kode-isian.destroy', $k))
            ->assertRedirect(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))
            ->assertSessionHas('sukses', fn ($p) => str_contains($p, '1 template'));
        $this->assertNull($k->fresh());
    }

    public function test_store_gagal_sistem_kembali_dengan_flash_gagal(): void
    {
        KodeIsian::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))
            ->post(route('kode-isian.store'), ['kode' => 'uji', 'keterangan' => 'Uji', 'tipe' => 'manual'])
            ->assertRedirect(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))
            ->assertSessionHas('gagal');
    }

    /* ------------------------------------------------ pratinjau template */

    public function test_pratinjau_template_dengan_pemohon_contoh(): void
    {
        $p = $this->warga();
        $jenis = JenisSurat::where('nama', 'Surat Keterangan Domisili')->first();

        $this->postJson(route('jenis-surat.pratinjau', $jenis), [
            'template_html' => '<p>[nama_pemohon] — [nama_surat] — [nomor_surat]</p>', 'nik' => $p->nik,
        ])->assertOk()->assertJson(['html' => '<p>Siti Aminah — Surat Keterangan Domisili — [nomor_surat]</p>']);

        // Tanpa isi kiriman → template tersimpan; tanpa pemohon → kode pemohon tetap
        $html = $this->postJson(route('jenis-surat.pratinjau', $jenis))->assertOk()->json('html');
        $this->assertStringContainsString('[nama_pemohon]', $html);
        $this->assertStringNotContainsString('[nama_desa]', $html);
    }
}

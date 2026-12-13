<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\Surat;
use App\Models\Wilayah;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Arsip Layanan Surat (langkah 5 modul Surat). */
class ArsipSuratTest extends TestCase
{
    use RefreshDatabase;

    private Penduduk $warga;

    private Penduduk $nonWarga;

    private JenisSurat $domisili;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class, JenisSuratSeeder::class]);

        $this->domisili = JenisSurat::where('nama', 'Surat Keterangan Domisili')->firstOrFail();
        $this->warga = Penduduk::create([
            'nama' => 'Siti Aminah', 'nik' => '3203010101900002', 'jenis_kelamin' => 'P',
            'wilayah_id' => Wilayah::cariRt('Dusun Melati', '001', '001')?->id,
        ]);
        $this->nonWarga = Penduduk::create([
            'nama' => 'Budi Luar', 'nik' => '7602060705860001', 'status_warga' => Penduduk::NON_WARGA,
        ]);
    }

    private function surat(array $ubah = []): Surat
    {
        static $n = 0;
        $n++;

        return Surat::create(array_merge([
            'jenis_surat_id' => $this->domisili->id,
            'nama_surat' => $this->domisili->nama,
            'no_surat' => "S-09/".str_pad($n, 3, '0', STR_PAD_LEFT)."/DS/2026",
            'tahun' => 2026,
            'nomor_urut' => $n,
            'penduduk_id' => $this->warga->id,
            'nik_pemohon' => $this->warga->nik,
            'nama_pemohon' => $this->warga->nama,
            'tanggal' => '2026-07-20',
            'keperluan' => 'Kelengkapan berkas',
            'status' => 'Selesai',
            'isi_html' => '<p>Isi surat</p>',
        ], $ubah));
    }

    public function test_daftar_arsip_tampil_dengan_stats_dan_menu_aktif(): void
    {
        $this->surat();
        $this->surat(['penduduk_id' => $this->nonWarga->id, 'nama_pemohon' => 'Budi Luar', 'nik_pemohon' => $this->nonWarga->nik]);

        $this->get(route('surat.index'))
            ->assertOk()
            ->assertSee('Arsip <span>Layanan Surat</span>', false)
            ->assertSee('Siti Aminah')
            ->assertSee('Budi Luar')
            ->assertSee('Non-warga')
            ->assertSee('Dusun Melati')
            ->assertSee('S-09')                                        // kode surat dari jenis
            ->assertViewHas('stats', fn ($s) => $s['total'] === 2 && $s['warga'] === 1 && $s['non_warga'] === 1)
            ->assertSee(route('surat.index'));                         // menu sidebar
    }

    public function test_filter_tahun_bulan_jenis_dusun_dan_cari(): void
    {
        $this->surat(['tanggal' => '2026-07-01']);
        $this->surat(['tanggal' => '2025-03-01', 'tahun' => 2025, 'nama_pemohon' => 'Lama Sekali']);
        $this->surat(['nama_surat' => 'Surat Keterangan Belum Menikah', 'jenis_surat_id' => null, 'nama_pemohon' => 'Jenis Lain']);
        $this->surat(['penduduk_id' => $this->nonWarga->id, 'nama_pemohon' => 'Budi Luar', 'nik_pemohon' => $this->nonWarga->nik]);

        $nama = fn (array $q) => $this->get(route('surat.index', $q))->viewData('surat')->pluck('nama_pemohon')->sort()->values()->all();

        $this->assertSame(['Lama Sekali'], $nama(['tahun' => 2025]));
        $this->assertNotContains('Lama Sekali', $nama(['tahun' => 2026, 'bulan' => 7]));
        $this->assertSame(['Jenis Lain'], $nama(['jenis_surat' => 'Surat Keterangan Belum Menikah']));
        $this->assertSame(['Budi Luar'], $nama(['dusun' => Penduduk::LUAR_DESA]));
        $this->assertNotContains('Budi Luar', $nama(['dusun' => 'Dusun Melati']));
        $this->assertSame(['Budi Luar'], $nama(['q' => '7602060705860001']));
    }

    public function test_urut_no_urut_dan_statistik_per_jenis(): void
    {
        $this->surat();
        $this->surat();
        $this->surat(['nama_surat' => 'Surat Keterangan Usaha', 'jenis_surat_id' => null]);

        $res = $this->get(route('surat.index', ['sort' => 'no_urut', 'dir' => 'desc']));
        $urut = $res->viewData('surat')->pluck('nomor_urut')->all();
        $this->assertSame($urut, collect($urut)->sortDesc()->values()->all());
        $this->assertSame(2, $res->viewData('perJenis')['Surat Keterangan Domisili']);
        $this->assertSame(1, $res->viewData('perJenis')['Surat Keterangan Usaha']);
    }

    public function test_pdf_generate_inline_dan_unduh(): void
    {
        $s = $this->surat();

        $this->get(route('surat.pdf', [$s, 'inline' => 1]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', $this->get(route('surat.pdf', $s))->headers->get('content-disposition'));
    }

    public function test_arsip_tanpa_isi_tidak_bisa_pdf_tetapi_halaman_lihat_tetap_terbuka(): void
    {
        $s = $this->surat(['isi_html' => null]);

        $this->get(route('surat.pdf', $s))->assertNotFound();
        $this->get(route('surat.show', $s))->assertOk()->assertSee('Isi surat ini tidak tersimpan');
    }

    public function test_unggah_pdf_menggantikan_file_lama_dan_dipakai_untuk_unduh(): void
    {
        Storage::fake('public');
        $s = $this->surat(['isi_html' => null]);

        $this->post(route('surat.pdf.unggah', $s), ['file_pdf' => UploadedFile::fake()->create('ttd.pdf', 100, 'application/pdf')])
            ->assertRedirect()->assertSessionHas('sukses');
        $lama = $s->fresh()->file_pdf;
        Storage::disk('public')->assertExists($lama);

        $this->post(route('surat.pdf.unggah', $s), ['file_pdf' => UploadedFile::fake()->create('ttd2.pdf', 100, 'application/pdf')]);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($s->fresh()->file_pdf);

        $this->get(route('surat.pdf', $s))->assertOk();                // file unggahan, walau isi_html kosong
    }

    public function test_unggah_pdf_menolak_bukan_pdf_dan_terlalu_besar(): void
    {
        Storage::fake('public');
        $s = $this->surat();

        $this->from(route('surat.index'))
            ->post(route('surat.pdf.unggah', $s), ['file_pdf' => UploadedFile::fake()->create('a.docx', 10)])
            ->assertSessionHasErrors('file_pdf');
        $this->from(route('surat.index'))
            ->post(route('surat.pdf.unggah', $s), ['file_pdf' => UploadedFile::fake()->create('b.pdf', 11000, 'application/pdf')])
            ->assertSessionHasErrors('file_pdf');
        $this->assertNull($s->fresh()->file_pdf);

        // error validasi tampil sebagai popup server di halaman arsip
        $this->followingRedirects()->from(route('surat.index'))
            ->post(route('surat.pdf.unggah', $s), [])
            ->assertSee('id="sdServerErrors"', false);
    }

    public function test_hapus_arsip_tidak_memundurkan_counter_nomor(): void
    {
        $s = $this->surat();
        DB::table('surat_counter')->insert(['tahun' => 2026, 'nomor_terakhir' => $s->nomor_urut]);

        $this->from(route('surat.index'))->delete(route('surat.destroy', $s))
            ->assertRedirect(route('surat.index'))->assertSessionHas('sukses');

        $this->assertModelMissing($s);
        $this->assertSame($s->nomor_urut, (int) DB::table('surat_counter')->where('tahun', 2026)->value('nomor_terakhir'));
    }

    public function test_ekspor_excel_dan_pdf_daftar(): void
    {
        $this->surat();

        $this->get(route('surat.ekspor.excel'))->assertOk()->assertDownload();
        $this->get(route('surat.ekspor.pdf', ['stream' => 1]))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_seeder_arsip_memetakan_jenis_dan_menyinkronkan_counter(): void
    {
        $this->seed([\Database\Seeders\PendudukSeeder::class, \Database\Seeders\SuratSeeder::class]);

        $this->assertSame(18, Surat::count());
        $ktp = Surat::where('no_surat', '470/004/DS/2026')->first();
        $this->assertSame('Pengantar Permohonan KTP', $ktp->nama_surat);
        $this->assertNotNull($ktp->jenis_surat_id);
        $this->assertNull(Surat::where('nama_surat', 'Surat Keterangan Belum Menikah')->value('jenis_surat_id'));
        $this->assertSame(18, (int) DB::table('surat_counter')->where('tahun', 2026)->value('nomor_terakhir'));
    }
}

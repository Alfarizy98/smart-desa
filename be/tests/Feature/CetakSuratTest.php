<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Penduduk;
use App\Models\Surat;
use App\Models\Wilayah;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\KodeIsianSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CetakSuratTest extends TestCase
{
    use RefreshDatabase;

    private JenisSurat $usaha;

    private JenisSurat $sktm;

    private Penduduk $warga;

    private Penduduk $nonWarga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class,
            JenisSuratSeeder::class, KodeIsianSeeder::class]);

        $this->usaha = JenisSurat::where('nama', 'Surat Keterangan Usaha')->firstOrFail();   // boleh non-warga
        $this->sktm = JenisSurat::where('nama', 'Surat Keterangan Tidak Mampu (SKTM)')->firstOrFail(); // warga saja
        $this->warga = Penduduk::create([
            'nama' => 'Siti Aminah', 'nik' => '3203010101900002', 'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01', 'agama' => 'Islam',
            'pekerjaan' => 'Wiraswasta', 'alamat' => 'Jl. Melati 5',
            'wilayah_id' => Wilayah::cariRt('Dusun Melati', '001', '001')?->id,
        ]);
        $this->nonWarga = Penduduk::create([
            'nama' => 'Budi Luar', 'status_warga' => Penduduk::NON_WARGA, 'alamat' => 'Bandung',
        ]);
    }

    private function draf(array $ubah = []): array
    {
        return array_merge([
            'nomor_urut' => 1,
            'tanggal_surat' => '2026-12-06',
            'penduduk_id' => $this->warga->id,
            'keperluan' => 'Pengajuan kredit usaha',
            'ttd' => 'kades',
            'manual' => ['nama_usaha' => 'Warung Berkah', 'jenis_usaha' => 'Sembako', 'alamat_usaha' => 'Jl. Kenanga 23'],
        ], $ubah);
    }

    /** Langkah 2 → 3 → terbit, kembalikan surat terbit. */
    private function terbitkan(JenisSurat $jenis, array $draf, string $isi = '<p>Isi akhir</p>'): Surat
    {
        $this->post(route('cetak-surat.draf', $jenis), $draf)->assertRedirect(route('cetak-surat.editor', $jenis));
        $this->post(route('cetak-surat.terbit', $jenis), ['isi_html' => $isi])->assertRedirect();

        return Surat::latest('id')->firstOrFail();
    }

    public function test_daftar_hanya_jenis_aktif_dan_tanpa_template_diarahkan_ke_editor_template(): void
    {
        $this->get(route('cetak-surat.index'))
            ->assertOk()
            ->assertSee(route('cetak-surat.form', $this->usaha))
            ->assertSee('Susun Template')                                   // aktif tanpa template
            ->assertDontSee('Keterangan Kepemilikan Tanah');                // nonaktif

        $tanpaTemplate = JenisSurat::where('aktif', true)->whereNull('template_html')->first();
        $this->get(route('cetak-surat.form', $tanpaTemplate))->assertNotFound();
    }

    /** Nama grup di halaman Cetak Surat => nama-nama jenis di dalamnya, sesuai urutan tampil. */
    private function grupCetak(array $query = []): array
    {
        $grup = $this->get(route('cetak-surat.index', $query))->assertOk()->viewData('kategoriGrup');

        return $grup->mapWithKeys(fn ($g) => [$g['nama'] => $g['surat']->pluck('nama')->all()])->all();
    }

    public function test_index_mengelompokkan_per_kategori_aktif_sesuai_urutan(): void
    {
        $keterangan = KategoriSurat::where('nama', 'Surat Keterangan')->firstOrFail();
        $pengantar = KategoriSurat::where('nama', 'Surat Pengantar')->firstOrFail();
        $this->usaha->update(['kategori_surat_id' => $keterangan->id]);
        $this->sktm->update(['kategori_surat_id' => $keterangan->id]);
        $domisili = JenisSurat::where('nama', 'Surat Keterangan Domisili')->firstOrFail(); // aktif
        $domisili->update(['kategori_surat_id' => $pengantar->id]);

        // Pengantar dipindah ke paling atas
        $pengantar->update(['urutan' => 0]);
        $grup = $this->grupCetak();

        $this->assertSame(
            ['Surat Pengantar', 'Surat Keterangan', 'Kependudukan & Peristiwa', 'Lainnya', 'Tanpa Kategori'],
            array_keys($grup)
        );
        $this->assertSame(['Surat Keterangan Domisili'], $grup['Surat Pengantar']);
        $this->assertEqualsCanonicalizing([$this->usaha->nama, $this->sktm->nama], $grup['Surat Keterangan']);
        $this->assertSame([], $grup['Lainnya']); // kategori kosong tetap tampil tanpa pencarian
        $this->assertNotContains($this->usaha->nama, $grup['Tanpa Kategori']);
        $this->assertNotContains('Keterangan Kepemilikan Tanah', array_merge(...array_values($grup))); // jenis nonaktif
    }

    public function test_jenis_di_kategori_nonaktif_masuk_tanpa_kategori(): void
    {
        $pengantar = KategoriSurat::where('nama', 'Surat Pengantar')->firstOrFail();
        $domisili = JenisSurat::where('nama', 'Surat Keterangan Domisili')->firstOrFail(); // aktif
        $domisili->update(['kategori_surat_id' => $pengantar->id]);
        $pengantar->update(['aktif' => false]);

        $grup = $this->grupCetak();

        $this->assertArrayNotHasKey('Surat Pengantar', $grup);
        $this->assertContains('Surat Keterangan Domisili', $grup['Tanpa Kategori']);
    }

    public function test_pencarian_menyembunyikan_kategori_tanpa_hasil(): void
    {
        $keterangan = KategoriSurat::where('nama', 'Surat Keterangan')->firstOrFail();
        $this->sktm->update(['kategori_surat_id' => $keterangan->id]);

        $res = $this->get(route('cetak-surat.index', ['q' => 'Tidak Mampu']))->assertOk();
        $this->assertSame(1, $res->viewData('totalSurat'));
        $this->assertSame(['Surat Keterangan' => [$this->sktm->nama]], $this->grupCetak(['q' => 'Tidak Mampu']));

        $this->get(route('cetak-surat.index', ['q' => 'tidak-ada-surat-ini']))->assertOk()
            ->assertSee('Tidak ada jenis surat aktif yang cocok');
    }

    public function test_jenis_nonaktif_tidak_bisa_dicetak(): void
    {
        $this->usaha->update(['aktif' => false]);

        $this->get(route('cetak-surat.form', $this->usaha))->assertNotFound();
        $this->post(route('cetak-surat.draf', $this->usaha), $this->draf())->assertNotFound();
        $this->get(route('cetak-surat.editor', $this->usaha))->assertNotFound();
        $this->post(route('cetak-surat.terbit', $this->usaha), ['isi_html' => '<p>x</p>'])->assertNotFound();
        $this->assertSame(0, Surat::count());
    }

    public function test_draf_tersimpan_terisi_ulang_saat_kembali_ke_form(): void
    {
        $this->post(route('cetak-surat.draf', $this->usaha), $this->draf(['keperluan' => 'Syarat bantuan modal']));

        $this->get(route('cetak-surat.form', $this->usaha))->assertOk()
            ->assertSee('Syarat bantuan modal')
            ->assertSee('Siti Aminah');
    }

    public function test_buat_surat_dari_daftar_penduduk_membawa_pemohon(): void
    {
        $tautan = route('cetak-surat.index', ['penduduk' => $this->warga->id]);
        $this->get(route('penduduk.index'))->assertOk()->assertSee($tautan, false);
        $this->get($tautan)->assertOk()->assertSee('Membuat surat untuk')->assertSee('Siti Aminah')
            ->assertSee(route('cetak-surat.form', [$this->sktm, 'penduduk' => $this->warga->id]), false);
        $terpilih = '<option value="'.$this->warga->id.'" selected>';
        $form = route('cetak-surat.form', [$this->usaha, 'penduduk' => $this->warga->id]);
        $this->get($form)->assertOk()->assertSee($terpilih, false);

        // Draf orang yang sama dipertahankan; draf orang lain tidak bocor ke pemohon baru
        $this->post(route('cetak-surat.draf', $this->usaha), $this->draf());
        $this->get($form)->assertSee('Pengajuan kredit usaha')->assertSee('Warung Berkah');
        $this->get(route('cetak-surat.form', [$this->usaha, 'penduduk' => $this->nonWarga->id]))
            ->assertSee('Budi Luar')->assertDontSee('Pengajuan kredit usaha')->assertDontSee('Warung Berkah');

        // Non-warga: jenis khusus warga tidak ditawarkan; id ngawur diabaikan
        $this->get(route('cetak-surat.index', ['penduduk' => $this->nonWarga->id]))->assertSee('Khusus warga')
            ->assertDontSee(route('cetak-surat.form', $this->sktm), false);
        foreach (['999999', 'abc', ['1']] as $id) {
            $this->get(route('cetak-surat.index', ['penduduk' => $id]))->assertOk()->assertDontSee('Membuat surat untuk');
        }

        $this->actingAs($this->buatPengguna($this->buatPeran('Pendata', ['penduduk' => ['lihat']])));
        $this->get(route('penduduk.index'))->assertOk()->assertDontSee('Buat Surat');
    }

    public function test_form_menampilkan_nomor_berikutnya_dan_isian_manual_dari_template(): void
    {
        $this->get(route('cetak-surat.form', $this->usaha))
            ->assertOk()
            ->assertSee('value="1"', false)
            ->assertSee('name="manual[nama_usaha]"', false)
            ->assertSee('name="manual[alamat_usaha]"', false)
            ->assertSee('H. Sudirman, S.Sos');

        // SKTM tidak punya kode manual
        $this->get(route('cetak-surat.form', $this->sktm))->assertOk()->assertDontSee('name="manual[', false);
    }

    public function test_draf_menolak_isian_kosong_dan_manual_wajib(): void
    {
        $this->post(route('cetak-surat.draf', $this->usaha), $this->draf([
            'nomor_urut' => '', 'penduduk_id' => 999999, 'keperluan' => '', 'ttd' => 'camat',
            'manual' => ['nama_usaha' => ''],
        ]))->assertSessionHasErrors(['nomor_urut', 'penduduk_id', 'keperluan', 'ttd', 'manual.nama_usaha', 'manual.jenis_usaha']);
    }

    public function test_jenis_khusus_warga_menolak_pemohon_non_warga(): void
    {
        $this->post(route('cetak-surat.draf', $this->sktm), $this->draf(['penduduk_id' => $this->nonWarga->id]))
            ->assertSessionHasErrors(['penduduk_id' => 'Surat Keterangan Tidak Mampu (SKTM) hanya untuk warga desa; pemohon ini non-warga.']);

        // Usaha boleh non-warga
        $this->post(route('cetak-surat.draf', $this->usaha), $this->draf(['penduduk_id' => $this->nonWarga->id]))
            ->assertSessionDoesntHaveErrors();
    }

    public function test_editor_menampilkan_hasil_merge(): void
    {
        $this->post(route('cetak-surat.draf', $this->usaha), $this->draf());

        $this->get(route('cetak-surat.editor', $this->usaha))
            ->assertOk()
            ->assertSee('S-24/001/DS/2026')
            ->assertSee('Siti Aminah')
            ->assertSee('Warung Berkah')
            ->assertSee('Pengajuan kredit usaha')
            ->assertDontSee('[nama_pemohon]')
            ->assertDontSee('[nama_usaha]');
    }

    public function test_editor_tanpa_draf_kembali_ke_form(): void
    {
        $this->get(route('cetak-surat.editor', $this->usaha))
            ->assertRedirect(route('cetak-surat.form', $this->usaha))
            ->assertSessionHas('gagal');
    }

    public function test_terbit_menyimpan_arsip_snapshot_dan_counter(): void
    {
        $s = $this->terbitkan($this->usaha, $this->draf(['penduduk_id' => $this->nonWarga->id, 'ttd' => 'sekdes']));

        $this->assertSame('S-24/001/DS/2026', $s->no_surat);
        $this->assertSame('Budi Luar', $s->nama_pemohon);
        $this->assertNull($s->nik_pemohon);
        $this->assertSame('Surat Keterangan Usaha', $s->nama_surat);
        $this->assertSame('Sekretaris Desa', $s->jabatan_penandatangan);
        $this->assertSame('Warung Berkah', $s->isian_manual['nama_usaha']);
        $this->assertSame('<p>Isi akhir</p>', $s->isi_html);
        $this->assertSame(1, (int) DB::table('surat_counter')->where('tahun', 2026)->value('nomor_terakhir'));
        $this->assertNull(session('cetak_surat.'.$this->usaha->id)); // draf dibersihkan

        // Nomor berikutnya (lintas jenis) = 2
        $this->get(route('cetak-surat.form', $this->sktm))->assertSee('value="2"', false);
    }

    public function test_nomor_terpakai_ditolak_di_form_maupun_saat_terbit(): void
    {
        $this->terbitkan($this->usaha, $this->draf());

        // Di form
        $this->post(route('cetak-surat.draf', $this->sktm), $this->draf(['manual' => []]))
            ->assertSessionHasErrors('nomor_urut');

        // Balapan: draf dibuat sebelum nomor dipakai operator lain
        $this->post(route('cetak-surat.draf', $this->sktm), $this->draf(['nomor_urut' => 5, 'manual' => []]));
        Surat::create(['nama_surat' => 'Lain', 'nama_pemohon' => 'X', 'tanggal' => '2026-12-06', 'tahun' => 2026, 'nomor_urut' => 5]);

        $this->post(route('cetak-surat.terbit', $this->sktm), ['isi_html' => '<p>x</p>'])
            ->assertRedirect(route('cetak-surat.form', $this->sktm))
            ->assertSessionHasErrors('nomor_urut');
        $this->assertSame(2, Surat::count());
    }

    public function test_terbit_menolak_isi_kosong_dan_gagal_sistem_rollback(): void
    {
        $this->post(route('cetak-surat.draf', $this->usaha), $this->draf());
        $this->from(route('cetak-surat.editor', $this->usaha))
            ->post(route('cetak-surat.terbit', $this->usaha), ['isi_html' => ''])
            ->assertSessionHasErrors('isi_html');

        Surat::creating(fn () => throw new \RuntimeException('DB down'));
        $this->from(route('cetak-surat.editor', $this->usaha))
            ->post(route('cetak-surat.terbit', $this->usaha), ['isi_html' => '<p>x</p>'])
            ->assertRedirect(route('cetak-surat.editor', $this->usaha))
            ->assertSessionHas('gagal');

        $this->assertSame(0, Surat::count());
        $this->assertSame(0, (int) DB::table('surat_counter')->where('tahun', 2026)->value('nomor_terakhir')); // ikut rollback
    }

    public function test_halaman_surat_dan_unduh_pdf(): void
    {
        $s = $this->terbitkan($this->usaha, $this->draf(), '<p>Isi <strong>surat</strong> final</p>');

        $this->get(route('surat.show', $s))
            ->assertOk()->assertSee('S-24/001/DS/2026')->assertSee('<strong>surat</strong>', false);

        $this->get(route('surat.pdf', $s))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}

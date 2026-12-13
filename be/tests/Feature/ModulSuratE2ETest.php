<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PengaturanSurat;
use App\Models\PermohonanSurat as PS;
use App\Models\Surat;
use App\Models\SyaratSurat;
use App\Support\KodeIsianRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Langkah 8 modul Surat: uji ujung-ke-ujung di atas SELURUH data seeder
 * (DatabaseSeeder) + kegagalan sistem pada controller modul Surat yang baru.
 */
class ModulSuratE2ETest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Eksplisit (bukan $seed = true): $seed hanya berlaku saat migrasi pertama
        // di proses tes → di suite penuh data seeder tidak termuat.
        $this->seed();   // DatabaseSeeder lengkap
    }

    private function wargaContoh(): Penduduk
    {
        return Penduduk::whereNotNull('nik')->whereNotNull('wilayah_id')->where('status_dasar', 'hidup')->firstOrFail();
    }

    /** Isi kode manual dgn nilai contoh agar template lengkap. */
    private function manual(JenisSurat $j): array
    {
        return KodeIsianRegistry::manualDalam($j->template_html)
            ->mapWithKeys(fn ($k) => [$k->kode => "Nilai {$k->kode}"])->all();
    }

    public function test_semua_template_bawaan_ter_merge_tanpa_kode_tersisa_dan_pdf_terbentuk(): void
    {
        $warga = $this->wargaContoh();
        $jenisBertemplate = JenisSurat::where('aktif', true)->whereNotNull('template_html')->get();
        $this->assertGreaterThanOrEqual(3, $jenisBertemplate->count());

        foreach ($jenisBertemplate as $i => $jenis) {
            $this->post(route('cetak-surat.draf', $jenis), [
                'nomor_urut' => 900 + $i, 'tanggal_surat' => '2026-12-13', 'penduduk_id' => $warga->id,
                'keperluan' => 'Uji akhir modul', 'ttd' => 'kades', 'manual' => $this->manual($jenis),
            ])->assertSessionHasNoErrors()->assertRedirect(route('cetak-surat.editor', $jenis));

            $isi = $this->get(route('cetak-surat.editor', $jenis))->assertOk()->viewData('isi');

            // [kode] → nilai: tidak ada kode tersisa, nilai nyata masuk
            preg_match_all(KodeIsianRegistry::POLA, $isi, $sisa);
            $this->assertSame([], $sisa[0], "{$jenis->nama}: kode belum ter-resolve");
            $this->assertStringContainsString(e($warga->nama), $isi, $jenis->nama);
            $this->assertStringContainsString("{$jenis->kode_klasifikasi}/".(900 + $i).'/', $isi, $jenis->nama);
            $this->assertStringContainsString('class="kop-surat"', $isi, $jenis->nama);
            $this->assertStringContainsString('class="footer-surat"', $isi, $jenis->nama);

            $this->post(route('cetak-surat.terbit', $jenis), ['isi_html' => $isi])->assertRedirect();
            $surat = Surat::latest('id')->firstOrFail();

            // Lembar cetak (browser) = isi arsip = sumber PDF
            $this->get(route('surat.show', $surat))->assertOk()->assertSee($surat->isi_html, false);
            $pdf = $this->get(route('surat.pdf', $surat))->assertOk();
            $this->assertStringStartsWith('%PDF', $pdf->getContent(), $jenis->nama);
        }
    }

    public function test_perubahan_kop_di_pengaturan_berlaku_untuk_surat_berikutnya_saja(): void
    {
        $warga = $this->wargaContoh();
        $jenis = JenisSurat::where('nama', 'Surat Keterangan Domisili')->firstOrFail();
        $terbit = function (int $nomor) use ($jenis, $warga) {
            $this->post(route('cetak-surat.draf', $jenis), ['nomor_urut' => $nomor, 'tanggal_surat' => '2026-12-13',
                'penduduk_id' => $warga->id, 'keperluan' => 'x', 'ttd' => 'kades']);
            $isi = $this->get(route('cetak-surat.editor', $jenis))->viewData('isi');
            $this->post(route('cetak-surat.terbit', $jenis), ['isi_html' => $isi]);

            return Surat::latest('id')->first();
        };

        $lama = $terbit(901);
        $this->put(route('pengaturan-surat.update'), ['bagian' => 'header', 'tinggi_header_cm' => 4,
            'template_header' => '<p>KOP REVISI [nama_desa]</p>']);
        $baru = $terbit(902);

        $this->assertStringNotContainsString('KOP REVISI', $lama->fresh()->isi_html);   // arsip tidak berubah
        $this->assertStringContainsString('KOP REVISI', $baru->isi_html);
    }

    public function test_alur_layanan_lengkap_di_atas_data_seeder(): void
    {
        // Permohonan seeder yang Sedang Diperiksa & jenisnya bertemplate
        $p = PS::where('status', PS::DIPERIKSA)->whereHas('jenisSurat', fn ($q) => $q->whereNotNull('template_html'))->firstOrFail();
        $jenis = $p->jenisSurat;
        $nomor = app(\App\Services\SuratService::class)->nomorBerikutnya(2026);
        $this->assertSame(19, $nomor);                                   // lanjut dari 18 arsip seeder

        $this->get(route('cetak-surat.form', [$jenis, 'permohonan' => $p->id]))->assertOk()->assertSee($p->nama_pemohon);
        $this->post(route('cetak-surat.draf', $jenis), [
            'nomor_urut' => $nomor, 'tanggal_surat' => '2026-12-13', 'penduduk_id' => $p->penduduk_id,
            'keperluan' => $p->keperluan, 'ttd' => 'sekdes', 'manual' => $this->manual($jenis), 'permohonan_id' => $p->id,
        ])->assertSessionHasNoErrors();
        $isi = $this->get(route('cetak-surat.editor', $jenis))->viewData('isi');
        $this->post(route('cetak-surat.terbit', $jenis), ['isi_html' => $isi])->assertSessionHas('sukses');

        $surat = Surat::latest('id')->first();
        $this->assertSame("{$jenis->kode_klasifikasi}/019/DS/2026", $surat->no_surat);
        $this->assertSame(PS::MENUNGGU_TTD, $p->fresh()->status);
        $this->assertSame($surat->id, $p->fresh()->surat_id);

        // Arsip memuat surat baru; permohonan → Siap Diambil → Sudah Diambil
        $this->get(route('surat.index', ['q' => $surat->no_surat]))->assertOk()->assertSee($p->nama_pemohon);
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::SIAP_DIAMBIL])->assertSessionHasNoErrors();
        $this->put(route('permohonan-surat.status', $p), ['status' => PS::SUDAH_DIAMBIL])->assertSessionHasNoErrors();
        $this->assertSame(PS::SUDAH_DIAMBIL, $p->fresh()->status);
    }

    public function test_semua_halaman_modul_surat_terbuka_dan_menu_tidak_nyasar(): void
    {
        $surat = Surat::whereNotNull('isi_html')->first();
        $jenis = JenisSurat::whereNotNull('template_html')->where('sumber', JenisSurat::KUSTOM)->first()
            ?? JenisSurat::whereNotNull('template_html')->first();
        $p = PS::where('status', PS::DIPERIKSA)->first();

        $halaman = [
            route('jenis-surat.index'), route('jenis-surat.template', $jenis), route('kode-isian.index'),
            route('cetak-surat.index'), route('cetak-surat.form', $jenis),
            route('surat.index'), route('surat.show', $surat), route('surat.pdf', [$surat, 'inline' => 1]),
            route('surat.ekspor.excel'), route('surat.ekspor.pdf', ['stream' => 1]),
            route('permohonan-surat.index'), route('permohonan-surat.create'), route('permohonan-surat.edit', $p),
            route('pengaturan-surat.edit'), route('persyaratan-surat.index'), route('identitas-desa.edit'),
        ];
        foreach ($halaman as $url) {
            $this->get($url)->assertOk();
        }

        // Semua submenu Layanan Surat menunjuk route nyata (tidak ada href="#")
        $html = $this->get(route('surat.index'))->getContent();
        foreach (['jenis-surat.index', 'kode-isian.index', 'cetak-surat.index', 'permohonan-surat.index',
            'surat.index', 'persyaratan-surat.index'] as $rute) {
            $this->assertStringContainsString('href="'.route($rute).'"', $html, $rute);
        }
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\.html"/', $html);
    }

    /* ---------------------- kegagalan sistem → kembali ke form + flash 'gagal' */

    public function test_permohonan_store_gagal_sistem_rollback_dan_flash_gagal(): void
    {
        $jumlah = PS::count();
        PS::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('permohonan-surat.create'))->post(route('permohonan-surat.store'), [
            'jenis_surat_id' => JenisSurat::where('nama', 'Surat Keterangan Domisili')->value('id'),
            'penduduk_id' => $this->wargaContoh()->id, 'keperluan' => 'x',
        ])->assertRedirect(route('permohonan-surat.create'))->assertSessionHas('gagal');
        $this->assertSame($jumlah, PS::count());
    }

    public function test_persyaratan_store_gagal_sistem_rollback_relasi_dan_flash_gagal(): void
    {
        // gagal saat sync pivot (setelah baris syarat dibuat) → baris syarat ikut batal
        \Illuminate\Support\Facades\DB::listen(function ($q) {
            if (str_contains($q->sql, 'jenis_surat_syarat') && str_starts_with(strtolower($q->sql), 'insert')) {
                throw new \RuntimeException('DB down');
            }
        });

        $this->from(route('persyaratan-surat.index'))->post(route('persyaratan-surat.store'), [
            'nama' => 'Uji Gagal', 'kode' => 'PS-99', 'wajib' => '1', 'status' => 'Aktif',
            'jenis_surat' => [JenisSurat::value('id')],
        ])->assertRedirect(route('persyaratan-surat.index'))->assertSessionHas('gagal');
        $this->assertNull(SyaratSurat::where('kode', 'PS-99')->first());
    }

    public function test_pengaturan_update_gagal_sistem_flash_gagal(): void
    {
        PengaturanSurat::saving(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('pengaturan-surat.edit'))->put(route('pengaturan-surat.update'), [
            'bagian' => 'footer', 'tinggi_footer_cm' => 2, 'template_footer' => '<p>x</p>',
        ])->assertRedirect(route('pengaturan-surat.edit'))->assertSessionHas('gagal');
    }
}

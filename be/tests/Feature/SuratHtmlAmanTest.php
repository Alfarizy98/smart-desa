<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Surat;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JenisSuratSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Isi & template surat tampil sebagai HTML mentah di panel admin → skrip harus dibuang. */
class SuratHtmlAmanTest extends TestCase
{
    use RefreshDatabase;

    private const JAHAT = '<p style="font-size:9pt; line-height:1.4">Aman [nomor_surat]</p>'
        .'<img src="x" onerror="alert(1)"><script>alert(2)</script><a href="javascript:alert(3)">klik</a>'
        .'<!--><img src=y onerror=alert(4)>--><svg onload="alert(5)"></svg><iframe src="//contoh.test"></iframe>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([IdentitasDesaSeeder::class, JenisSuratSeeder::class]);
    }

    private function pastikanAman(string $html): void
    {
        foreach (['onerror', 'onload', '<script', 'javascript:', '<svg', '<iframe'] as $bahaya) {
            $this->assertStringNotContainsStringIgnoringCase($bahaya, $html);
        }
        $this->assertStringContainsString('font-size:9pt; line-height:1.4', $html);
        $this->assertStringContainsString('Aman', $html);
    }

    public function test_template_disimpan_dan_dipratinjau_tanpa_skrip(): void
    {
        $jenis = JenisSurat::where('nama', 'Surat Keterangan Domisili')->firstOrFail();
        $jenis->update(['sumber' => JenisSurat::KUSTOM]);

        $this->put(route('jenis-surat.template.update', $jenis), ['template_html' => self::JAHAT])->assertSessionHas('sukses');
        $this->pastikanAman($jenis->fresh()->template_html);
        $this->assertStringContainsString('[nomor_surat]', $jenis->fresh()->template_html);

        $this->pastikanAman($this->post(route('jenis-surat.pratinjau', $jenis), ['template_html' => self::JAHAT])->json('html'));
    }

    public function test_arsip_lama_ditampilkan_tanpa_skrip(): void
    {
        $surat = Surat::create([
            'nama_surat' => 'Surat Uji', 'no_surat' => 'S-1/2026', 'tahun' => 2026, 'nomor_urut' => 1,
            'nik_pemohon' => '3203010101900002', 'nama_pemohon' => 'Siti', 'tanggal' => '2026-07-20',
            'status' => 'Selesai', 'isi_html' => self::JAHAT,
        ]);

        $halaman = $this->get(route('surat.show', $surat))->assertOk()->getContent();
        preg_match('#<article class="letter-sheet mx-auto">(.*?)</article>#s', $halaman, $m);
        $this->pastikanAman($m[1]);
    }
}

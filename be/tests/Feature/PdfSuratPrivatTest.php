<?php

namespace Tests\Feature;

use App\Models\Surat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PDF surat memuat data pribadi: privat, hanya untuk pengguna yang diberi akses. */
class PdfSuratPrivatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake(Surat::DISK);
    }

    private function surat(): Surat
    {
        Storage::disk(Surat::DISK)->put('surat-pdf/a.pdf', '%PDF-1.4 a');

        return Surat::create(['nama_surat' => 'SKTM', 'no_surat' => '470/1/2026', 'nama_pemohon' => 'Siti', 'tanggal' => '2026-12-05', 'status' => 'Selesai', 'file_pdf' => 'surat-pdf/a.pdf']);
    }

    public function test_hanya_pengguna_berizin_yang_bisa_membuka(): void
    {
        $surat = $this->surat();
        $this->get(route('surat.pdf', $surat))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs(User::factory()->create(['status' => 'Aktif', 'izin_khusus' => [], 'hak_akses_id' => $this->peranTanpaIzin()]));
        $this->get(route('surat.pdf', $surat))->assertForbidden();

        Auth::logout();
        $this->get(route('surat.pdf', $surat))->assertRedirect(route('login'));
    }

    private function peranTanpaIzin(): int
    {
        return \App\Models\HakAkses::create(['nama' => 'Tanpa Izin', 'status' => 'Aktif', 'inti' => false, 'izin' => []])->id;
    }

    public function test_pdf_lama_dipindah_dari_folder_publik(): void
    {
        Storage::disk('public')->put('surat-pdf/lama.pdf', '%PDF-1.4 lama');

        Surat::pindahkanPdfKeDiskPrivat();

        Storage::disk('public')->assertMissing('surat-pdf/lama.pdf');
        $this->assertSame('%PDF-1.4 lama', Storage::disk(Surat::DISK)->get('surat-pdf/lama.pdf'));
    }
}
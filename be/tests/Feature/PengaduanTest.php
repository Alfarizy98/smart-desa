<?php

namespace Tests\Feature;

use App\Models\Pengaduan;
use App\Models\PengaduanTanggapan;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\PendudukSeeder;
use Database\Seeders\PengaduanSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaduanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class, PendudukSeeder::class, PengaduanSeeder::class]);
    }

    private function tiket(string $kode): Pengaduan
    {
        return Pengaduan::where('kode_tiket', $kode)->firstOrFail();
    }

    public function test_seeder_sama_dengan_json_fe(): void
    {
        $this->assertSame(
            file_get_contents(base_path('../assets/data/pengaduan.json')),
            file_get_contents(database_path('seeders/data/pengaduan.json')),
        );
        $fe = json_decode(file_get_contents(database_path('seeders/data/pengaduan.json')), true);
        $this->assertSame(count($fe), Pengaduan::count());
        $this->assertSame(collect($fe)->sum(fn ($p) => count($p['tanggapan'] ?? [])), PengaduanTanggapan::count());
        $this->assertSame(0, Pengaduan::whereNull('wilayah_id')->count());
        $this->assertSame(['Baru' => 3, 'Diproses' => 4, 'Selesai' => 3, 'Ditolak' => 2], Pengaduan::stats());
    }

    public function test_index_menampilkan_stat_dan_filter(): void
    {
        $this->get(route('pengaduan.index'))->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['Diproses'] === 4)
            ->assertSee('PGD-2026-001')->assertSee('Pelapor Anonim')
            ->assertSee('Pengaduan Warga');

        $this->get(route('pengaduan.index', ['status' => 'Baru']))->assertOk()
            ->assertViewHas('pengaduan', fn ($p) => $p->total() === 3 && $p->every(fn ($x) => $x->status === 'Baru'));
        $this->get(route('pengaduan.index', ['kategori' => 'Infrastruktur', 'dusun' => 'Dusun Melati']))
            ->assertViewHas('pengaduan', fn ($p) => $p->total() === 1 && $p->first()->kode_tiket === 'PGD-2026-001');
        $this->get(route('pengaduan.index', ['tanggal_lapor' => '2026-07-10']))
            ->assertViewHas('pengaduan', fn ($p) => $p->total() === 1);
        $this->get(route('pengaduan.index', ['sort' => 'tanggal_lapor', 'dir' => 'desc']))
            ->assertViewHas('pengaduan', fn ($p) => $p->first()->tanggal_lapor->gte($p->last()->tanggal_lapor));
    }

    public function test_nama_pelapor_anonim_tidak_bisa_dicari(): void
    {
        $this->tiket('PGD-2026-002')->update(['nama_pelapor' => 'Rahasia Sekali']);

        $this->get(route('pengaduan.index', ['q' => 'Rahasia']))
            ->assertViewHas('pengaduan', fn ($p) => $p->total() === 0)
            ->assertDontSee('Rahasia Sekali');
        $this->get(route('pengaduan.show', $this->tiket('PGD-2026-002')))->assertOk()
            ->assertSee('Pelapor Anonim')->assertDontSee('Rahasia Sekali');
        $this->get(route('pengaduan.index', ['q' => 'Siti']))
            ->assertViewHas('pengaduan', fn ($p) => $p->total() >= 1);
    }

    public function test_detail_menampilkan_riwayat_dan_lampiran_hilang(): void
    {
        $p = $this->tiket('PGD-2026-001');
        $this->get(route('pengaduan.show', $p))->assertOk()
            ->assertSee('Jalan Rusak di RT 03 Dusun Melati')
            ->assertSee('Tim Dinas PU sudah melakukan peninjauan lokasi', false)
            ->assertSee('jalan-rusak-melati.jpg')->assertSee('berkas tidak tersedia');
    }

    public function test_tanggapan_pertama_mengubah_baru_menjadi_diproses(): void
    {
        $p = $this->tiket('PGD-2026-002');
        $this->assertSame('Baru', $p->status);

        $this->post(route('pengaduan.tanggapan.store', $p), ['isi' => '  Sudah diteruskan ke Linmas.  '])
            ->assertRedirect(route('pengaduan.show', $p))
            ->assertSessionHas('sukses', fn ($m) => str_contains($m, 'Diproses'));

        $p->refresh();
        $this->assertSame('Diproses', $p->status);
        $t = $p->tanggapan->last();
        $this->assertSame('Sudah diteruskan ke Linmas.', $t->isi);
        $this->assertSame('Diproses', $t->status);
        $this->assertTrue($t->tanggal->isToday());

        // Tanggapan berikutnya tidak mengubah status
        $this->post(route('pengaduan.tanggapan.store', $p), ['isi' => 'Patroli malam dijadwalkan.']);
        $this->assertSame('Diproses', $p->fresh()->status);
        $this->assertNull($p->tanggapan()->get()->last()->status);
    }

    public function test_tanggapan_kosong_ditolak_dengan_popup_server(): void
    {
        $p = $this->tiket('PGD-2026-002');
        $this->from(route('pengaduan.show', $p))->post(route('pengaduan.tanggapan.store', $p), ['isi' => '   '])
            ->assertRedirect(route('pengaduan.show', $p))->assertSessionHasErrors('isi');
        $this->assertSame('Baru', $p->fresh()->status);
        $this->assertSame(0, $p->tanggapan()->count());

        $this->followingRedirects()->from(route('pengaduan.show', $p))
            ->post(route('pengaduan.tanggapan.store', $p), ['isi' => ''])
            ->assertSee('id="sdServerErrors"', false);
    }

    public function test_ubah_status_mencatat_riwayat(): void
    {
        $p = $this->tiket('PGD-2026-001');
        $jumlah = $p->tanggapan()->count();

        $this->put(route('pengaduan.status', $p), ['status' => 'Selesai', 'catatan' => 'Jalan sudah diaspal.'])
            ->assertRedirect(route('pengaduan.show', $p))->assertSessionHas('sukses');

        $p->refresh();
        $this->assertSame('Selesai', $p->status);
        $this->assertSame($jumlah + 1, $p->tanggapan()->count());
        $t = $p->tanggapan()->get()->last();
        $this->assertSame('Selesai', $t->status);
        $this->assertSame('Status diubah dari Diproses menjadi Selesai. Jalan sudah diaspal.', $t->isi);
    }

    public function test_status_sama_atau_tidak_dikenal_ditolak(): void
    {
        $p = $this->tiket('PGD-2026-001');
        $jumlah = $p->tanggapan()->count();

        $this->from(route('pengaduan.show', $p))->put(route('pengaduan.status', $p), ['status' => 'Diproses'])
            ->assertSessionHasErrors('status');
        $this->from(route('pengaduan.show', $p))->put(route('pengaduan.status', $p), ['status' => 'Dibatalkan'])
            ->assertSessionHasErrors('status');

        $this->assertSame('Diproses', $p->fresh()->status);
        $this->assertSame($jumlah, $p->tanggapan()->count());
    }

    public function test_gagal_sistem_rollback_dan_flash_gagal(): void
    {
        $p = $this->tiket('PGD-2026-002');
        PengaduanTanggapan::creating(fn () => throw new \RuntimeException('DB mati'));

        $this->from(route('pengaduan.show', $p))->put(route('pengaduan.status', $p), ['status' => 'Ditolak'])
            ->assertRedirect(route('pengaduan.show', $p))->assertSessionHas('gagal');
        $this->assertSame('Baru', $p->fresh()->status); // ikut ter-rollback

        $this->from(route('pengaduan.show', $p))->post(route('pengaduan.tanggapan.store', $p), ['isi' => 'Uji'])
            ->assertSessionHas('gagal');
        $this->assertSame('Baru', $p->fresh()->status);
    }

    public function test_hapus_menghapus_tanggapan_dan_berkas_lampiran(): void
    {
        Storage::fake('local');
        $p = $this->tiket('PGD-2026-001');
        $this->assertFalse($p->adaLampiran());
        $this->get(route('pengaduan.lampiran', $p))->assertNotFound();
        Storage::disk('local')->put($p->lampiran, UploadedFile::fake()->image('x.jpg')->getContent());
        $this->get(route('pengaduan.show', $p))->assertOk()->assertSee(route('pengaduan.lampiran', $p), false);
        $this->get(route('pengaduan.lampiran', $p))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->delete(route('pengaduan.destroy', $p))
            ->assertRedirect(route('pengaduan.index'))->assertSessionHas('sukses');

        $this->assertModelMissing($p);
        $this->assertSame(0, PengaduanTanggapan::where('pengaduan_id', $p->id)->count());
        Storage::disk('local')->assertMissing($p->lampiran);
    }

    public function test_ekspor_excel_dan_pdf_menyamarkan_pelapor(): void
    {
        $this->get(route('pengaduan.ekspor', ['format' => 'excel']))->assertOk()->assertDownload();
        $this->get(route('pengaduan.ekspor', ['format' => 'pdf', 'stream' => 1]))->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get('/admin/pengaduan/ekspor/csv')->assertNotFound();

        $this->tiket('PGD-2026-002')->update(['nama_pelapor' => 'Rahasia Sekali', 'nik_pelapor' => '3201010101010001']);
        $baris = (new \App\Exports\PengaduanExport(['status' => 'Baru']))->array();
        $this->assertCount(3, $baris);
        $anon = collect($baris)->firstWhere(1, 'PGD-2026-002');
        $this->assertSame(['Pelapor Anonim', '-', '-'], [$anon[3], $anon[4], $anon[5]]);
        $biasa = collect((new \App\Exports\PengaduanExport())->array())->firstWhere(1, 'PGD-2026-001');
        $this->assertStringNotContainsString('3201014503920001', $biasa[4]);
    }

    public function test_ekspor_excel_menulis_teks_berawalan_sama_dengan_bukan_sebagai_rumus(): void
    {
        $rumus = '=HYPERLINK("http://contoh.test","Lihat")';
        $this->tiket('PGD-2026-001')->update(['judul' => $rumus, 'nama_pelapor' => '=1+1']);
        $berkas = tempnam(sys_get_temp_dir(), 'pgd');
        file_put_contents($berkas, \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\PengaduanExport, \Maatwebsite\Excel\Excel::XLSX));
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx')->load($berkas)->getActiveSheet();
        unlink($berkas);

        $baris = collect(range(2, $sheet->getHighestRow()))->first(fn ($n) => $sheet->getCell("B{$n}")->getValue() === 'PGD-2026-001');
        foreach (["D{$baris}" => '=1+1', "I{$baris}" => $rumus] as $sel => $isi) {
            $this->assertSame('s', $sheet->getCell($sel)->getDataType());
            $this->assertSame($isi, $sheet->getCell($sel)->getValue());
        }
        $this->assertSame('n', $sheet->getCell('A2')->getDataType());
    }

    public function test_menu_sidebar_dan_breadcrumb(): void
    {
        $this->get(route('pengaduan.index'))->assertOk()
            ->assertSee('href="'.route('pengaduan.index').'"', false)
            ->assertSee('Layanan Mandiri');
    }
}

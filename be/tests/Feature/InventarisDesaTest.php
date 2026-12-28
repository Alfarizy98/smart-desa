<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\InventarisDesa;
use App\Support\RekapInventaris;
use Database\Seeders\InventarisDesaSeeder;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventarisDesaTest extends TestCase
{
    use RefreshDatabase;

    private function inventaris(array $ubah = []): array
    {
        return array_merge([
            'kode_barang' => 'inv-2026-001', 'nama_barang' => 'Laptop Operator', 'golongan' => 'Peralatan dan Mesin',
            'merk_tipe' => 'Core i5', 'jumlah' => 2, 'satuan' => 'Unit', 'tahun_perolehan' => 2024,
            'asal' => 'Dibeli Sendiri', 'harga' => '15.000.000', 'kondisi' => 'Baik', 'lokasi' => 'Ruang Pelayanan',
        ], $ubah);
    }

    public function test_data_contoh_dan_halaman_buku_inventaris(): void
    {
        $this->seed([IdentitasDesaSeeder::class, InventarisDesaSeeder::class]);

        $this->get(route('inventaris.index'))->assertOk()->assertSee('Buku Inventaris <span>Desa</span>', false)
            ->assertSee('Laptop Operator')->assertSee('Tanah Kas Desa — Sawah Bengkok');
        $this->get(route('inventaris.rekap'))->assertOk()->assertSee('Rekap <span>Buku Inventaris Desa</span>', false);
        $this->get(route('beranda'))->assertOk()->assertSee('Buku Inventaris Desa')->assertDontSee('Agenda Surat');
    }

    public function test_crud_inventaris_dan_penghapusan(): void
    {
        $this->get(route('inventaris.create'))->assertOk()->assertSee('INV-'.now()->year.'-001');

        $simpan = $this->post(route('inventaris.store'), $this->inventaris());
        $i = InventarisDesa::firstOrFail();
        $simpan->assertRedirect(route('inventaris.show', $i));
        $this->assertSame('INV-2026-001', $i->kode_barang);
        $this->assertSame(15000000, $i->harga);

        $this->post(route('inventaris.store'), $this->inventaris(['nama_barang' => 'Duplikat']))->assertSessionHasErrors('kode_barang');
        $this->post(route('inventaris.store'), $this->inventaris(['kode_barang' => 'INV-X', 'tanggal_hapus' => '2025-01-10']))
            ->assertSessionHasErrors('alasan_hapus');
        $this->post(route('inventaris.store'), $this->inventaris(['kode_barang' => 'INV-Y', 'tanggal_hapus' => '2023-01-10', 'alasan_hapus' => 'Rusak']))
            ->assertSessionHasErrors('tanggal_hapus');

        // dihapuskan tahun 2025: tampil di buku 2025 (kolom penghapusan), hilang dari buku 2026
        $this->put(route('inventaris.update', $i), $this->inventaris(['kode_barang' => 'INV-2026-001', 'kondisi' => 'Rusak Berat', 'tanggal_hapus' => '2025-06-01', 'alasan_hapus' => 'Rusak']))
            ->assertSessionHasNoErrors();
        $rekap2025 = RekapInventaris::hitung(2025);
        $this->assertSame('Rusak', $rekap2025['kurang'][0]->alasan_hapus);
        $this->assertSame(0, $rekap2025['total']['item']);                     // sudah dihapus akhir 2025
        $this->assertSame(15000000, $rekap2025['total']['nilai_awal']);
        $this->assertSame(0, RekapInventaris::hitung(2023)['total']['nilai_akhir']);   // belum diperoleh

        $this->get(route('inventaris.index', ['status' => 'dihapus']))->assertOk()->assertSee('Laptop Operator');

        // switch penghapusan di form: aktif tanpa tanggal/alasan = error; dimatikan = penghapusan dibatalkan
        $this->put(route('inventaris.update', $i), $this->inventaris(['kode_barang' => 'INV-2026-001', 'dihapuskan' => '1', 'tanggal_hapus' => '']))
            ->assertSessionHasErrors(['tanggal_hapus', 'alasan_hapus']);
        $this->put(route('inventaris.update', $i), $this->inventaris(['kode_barang' => 'INV-2026-001', 'dihapuskan' => '0', 'tanggal_hapus' => '2025-06-01', 'alasan_hapus' => 'Rusak']))
            ->assertSessionHasNoErrors();
        $this->assertNull($i->fresh()->tanggal_hapus);
        $this->assertNull($i->fresh()->alasan_hapus);
        $edit = $this->get(route('inventaris.edit', $i))->assertOk()->assertSee('Aset ini dihapuskan dari kekayaan desa');
        $this->assertMatchesRegularExpression('/id="blokHapus"\s+hidden/', $edit->getContent());   // isian penghapusan tersembunyi
        $this->delete(route('inventaris.destroy', $i))->assertRedirect(route('inventaris.index'));
        $this->assertDatabaseCount('inventaris_desa', 0);
    }

    public function test_tanah_kas_desa_dicatat_sebagai_inventaris_golongan_tanah(): void
    {
        $tanah = $this->inventaris([
            'kode_barang' => 'INV-2014-001', 'nama_barang' => 'Tanah Kas Desa — Sawah', 'golongan' => InventarisDesa::TANAH,
            'merk_tipe' => 'diabaikan', 'jumlah' => 9, 'kondisi' => 'Rusak Berat', 'asal' => 'Asli Milik Desa', 'harga' => '0',
            'luas' => '1.250', 'status_hak' => 'Hak Pakai', 'nomor_sertifikat' => '12.04.0045', 'penggunaan' => 'Sawah',
            'tanggal_perolehan' => '2014-03-01', 'tahun_perolehan' => 2020, 'patok_batas' => '1',
        ]);
        $this->post(route('inventaris.store'), ['luas' => '', 'penggunaan' => ''] + $tanah)->assertSessionHasErrors(['luas', 'penggunaan']);
        $this->post(route('inventaris.store'), $tanah)->assertSessionHasNoErrors();

        $kas = InventarisDesa::firstOrFail();
        $this->assertEquals(1250, (float) $kas->luas);                // "1.250" = seribu dua ratus lima puluh
        $this->assertSame(2014, $kas->tahun_perolehan);               // mengikuti tanggal perolehan
        $this->assertSame([1, 'Bidang', 'Baik', null], [$kas->jumlah, $kas->satuan, $kas->kondisi, $kas->merk_tipe]);
        $this->assertTrue($kas->patok_batas);
        $this->assertSame('1.250 m²', $kas->jumlah_teks);

        // barang biasa: kolom bidang dibuang
        $this->post(route('inventaris.store'), $this->inventaris(['luas' => '500', 'status_hak' => 'Hak Milik', 'patok_batas' => '1']))->assertSessionHasNoErrors();
        $laptop = InventarisDesa::where('golongan', 'Peralatan dan Mesin')->firstOrFail();
        $this->assertNull($laptop->luas);
        $this->assertFalse($laptop->patok_batas);

        $this->get(route('inventaris.index', ['golongan' => InventarisDesa::TANAH]))->assertOk()->assertSee('12.04.0045')->assertDontSee('Core i5');   // merk laptop tidak ada di golongan Tanah
    }

    public function test_detail_rekap_dan_pdf_inventaris(): void
    {
        $this->seed(IdentitasDesaSeeder::class);
        $th = (int) now()->year;
        $baru = InventarisDesa::create(['kode_barang' => 'INV-A', 'nama_barang' => 'Laptop Baru', 'golongan' => 'Peralatan dan Mesin', 'tahun_perolehan' => $th, 'asal' => 'Dibeli Sendiri', 'harga' => 10000000, 'jumlah' => 2, 'kondisi' => 'Baik']);
        InventarisDesa::create(['kode_barang' => 'INV-B', 'nama_barang' => 'Printer Lama', 'golongan' => 'Peralatan dan Mesin', 'tahun_perolehan' => $th - 3, 'asal' => 'Dibeli Sendiri', 'harga' => 3000000, 'kondisi' => 'Rusak Berat', 'tanggal_hapus' => now()->startOfYear(), 'alasan_hapus' => 'Rusak']);
        $tanah = InventarisDesa::create(['kode_barang' => 'INV-C', 'nama_barang' => 'Tanah Kantor Desa', 'golongan' => InventarisDesa::TANAH, 'tahun_perolehan' => $th - 10, 'asal' => 'Asli Milik Desa', 'harga' => 50000000, 'satuan' => 'Bidang', 'luas' => 1850, 'status_hak' => 'Hak Pakai', 'penggunaan' => 'Perkantoran']);

        $this->get(route('inventaris.show', $tanah))->assertOk()->assertSee('Tanah Kantor Desa')->assertSee('1.850 m²')->assertSee('Hak Pakai')->assertSee('KIB A');
        $this->get(route('inventaris.show', $baru))->assertOk()->assertSee('Rp 5.000.000');     // nilai per unit
        $this->get(route('inventaris.index', ['golongan' => InventarisDesa::TANAH]))->assertOk()->assertSee('Tanah Kantor Desa')->assertDontSee('Laptop Baru');

        $r = \App\Support\RekapInventaris::hitung($th);
        $this->assertSame(53000000, $r['total']['nilai_awal']);    // tanah + printer
        $this->assertSame(10000000, $r['total']['tambah']);
        $this->assertSame(3000000, $r['total']['kurang']);
        $this->assertSame(60000000, $r['total']['nilai_akhir']);   // awal + tambah − kurang
        $this->assertSame(1850.0, $r['golongan'][0]['luas']);

        $this->get(route('inventaris.rekap'))->assertOk()->assertSee('Rekapitulasi per Golongan')->assertSee('60.000.000')->assertSee('Printer Lama');
        $this->get(route('inventaris.rekap', ['tahun' => $th - 1]))->assertOk()->assertDontSee('Laptop Baru');

        foreach ([route('inventaris.pdf', $tanah), route('inventaris.rekap.pdf', ['tahun' => $th])] as $url) {
            $pdf = $this->get($url);
            $pdf->assertOk();
            $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
            $this->assertStringContainsString('inline', (string) $pdf->headers->get('content-disposition'));
        }
        $unduh = $this->get(route('inventaris.rekap.pdf', ['tahun' => $th, 'unduh' => 1]));
        $this->assertStringContainsString('attachment', (string) $unduh->headers->get('content-disposition'));
    }

    public function test_izin_modul_buku_inventaris(): void
    {
        $i = InventarisDesa::create(['kode_barang' => 'INV-1', 'nama_barang' => 'Meja', 'golongan' => 'Aset Tetap Lainnya', 'tahun_perolehan' => 2024, 'asal' => 'Dibeli Sendiri']);

        $lihat = $this->buatPeran('Pemantau', ['buku_administrasi' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'pantau']));
        $this->get(route('inventaris.rekap.pdf'))->assertOk();
        $this->get(route('inventaris.index'))->assertOk()->assertDontSee(route('inventaris.edit', $i));
        $this->get(route('inventaris.create'))->assertForbidden();
        $this->delete(route('inventaris.destroy', $i))->assertForbidden();

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Surat', ['surat_arsip' => ['lihat']]), ['username' => 'surat']));
        $this->get(route('inventaris.index'))->assertForbidden();
    }

    public function test_peran_lama_mendapat_izin_buku_dan_kesehatan(): void
    {
        $izin = HakAkses::denganIzinBukuKesehatan(['pemdes' => ['lihat', 'ubah'], 'penduduk' => ['lihat', 'tambah']]);
        $this->assertSame(['lihat', 'ubah'], $izin['buku_administrasi']);
        $this->assertSame(['lihat', 'tambah'], $izin['kesehatan']);
        $this->assertSame(['lihat'], HakAkses::denganIzinBukuKesehatan(['laporan' => ['lihat']])['buku_administrasi']);
        $this->assertArrayNotHasKey('kesehatan', HakAkses::denganIzinBukuKesehatan(['laporan' => ['lihat']]));
        $this->assertSame(['lihat'], HakAkses::denganIzinBukuKesehatan(['pemdes' => ['lihat', 'ubah'], 'buku_administrasi' => ['lihat']])['buku_administrasi']);
    }
}

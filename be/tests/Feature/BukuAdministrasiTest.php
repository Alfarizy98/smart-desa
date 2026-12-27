<?php

namespace Tests\Feature;

use App\Models\AgendaSurat;
use App\Models\HakAkses;
use App\Models\InventarisDesa;
use App\Models\Kelahiran;
use App\Models\Penduduk;
use App\Models\TanahDesa;
use App\Support\BukuAdministrasi;
use Database\Seeders\BukuAdministrasiSeeder;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BukuAdministrasiTest extends TestCase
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

    public function test_semua_buku_bisa_dibuka_dan_diekspor(): void
    {
        $this->seed([IdentitasDesaSeeder::class, BukuAdministrasiSeeder::class]);

        $this->get(route('buku-administrasi.index'))->assertOk()
            ->assertSee('Buku Administrasi <span>Desa</span>', false)->assertSee('Buku Tanah Kas Desa');
        foreach (array_keys(BukuAdministrasi::DAFTAR) as $kode) {
            $this->get(route('buku-administrasi.show', $kode))->assertOk()->assertSee(BukuAdministrasi::DAFTAR[$kode][0]);
        }
        $this->get(route('buku-administrasi.show', 'buku-rahasia'))->assertNotFound();

        $this->get(route('buku-administrasi.show', 'inventaris'))->assertSee('Laptop Operator')->assertSee('Rp 27.000.000');
        $this->get(route('buku-administrasi.show', 'tanah-kas'))->assertSee('12.04.03.2001.00045')->assertDontSee('Koperasi Tani Makmur');
        $this->get(route('buku-administrasi.show', 'tanah'))->assertSee('Koperasi Tani Makmur');

        $xlsx = $this->get(route('buku-administrasi.ekspor', ['buku' => 'inventaris', 'format' => 'excel']));
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('content-type'));
        $pdf = $this->get(route('buku-administrasi.ekspor', ['buku' => 'agenda-masuk', 'format' => 'pdf', 'tahun' => now()->year]));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
    }

    public function test_crud_inventaris_dan_penghapusan(): void
    {
        $this->get(route('inventaris.create'))->assertOk()->assertSee('INV-'.now()->year.'-001');

        $this->post(route('inventaris.store'), $this->inventaris())->assertRedirect(route('inventaris.index'));
        $i = InventarisDesa::firstOrFail();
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
        $buku2025 = BukuAdministrasi::data('inventaris', 2025)['baris'];
        $this->assertSame('Rusak', $buku2025[0][9]);
        $this->assertSame('Dihapus', $buku2025[0][11]);
        $this->assertSame([], BukuAdministrasi::data('inventaris', 2026)['baris']);
        $this->assertSame([], BukuAdministrasi::data('inventaris', 2023)['baris']);   // belum diperoleh

        $this->get(route('inventaris.index', ['status' => 'dihapus']))->assertOk()->assertSee('Laptop Operator');
        $this->delete(route('inventaris.destroy', $i))->assertRedirect(route('inventaris.index'));
        $this->assertDatabaseCount('inventaris_desa', 0);
    }

    public function test_tanah_kas_dan_tanah_di_desa(): void
    {
        $this->post(route('tanah-desa.store'), [
            'kategori' => TanahDesa::KAS_DESA, 'pemilik' => 'diabaikan', 'status_hak' => 'Hak Pakai', 'luas' => '1.250',
            'penggunaan' => 'Sawah', 'patok_batas' => '1',
        ])->assertSessionHasErrors('asal_perolehan');

        $this->post(route('tanah-desa.store'), [
            'kategori' => TanahDesa::KAS_DESA, 'pemilik' => 'diabaikan', 'status_hak' => 'Hak Pakai', 'luas' => '1.250',
            'asal_perolehan' => 'Asli Milik Desa', 'penggunaan' => 'Sawah', 'patok_batas' => '1',
        ])->assertRedirect(route('tanah-desa.index'));
        $kas = TanahDesa::firstOrFail();
        $this->assertSame('Pemerintah Desa', $kas->pemilik);
        $this->assertEquals(1250, (float) $kas->luas);           // "1.250" = seribu dua ratus lima puluh
        $this->assertTrue($kas->patok_batas);

        $this->post(route('tanah-desa.store'), ['kategori' => TanahDesa::DI_DESA, 'pemilik' => '', 'status_hak' => 'Hak Milik', 'luas' => '0', 'penggunaan' => 'Perumahan'])
            ->assertSessionHasErrors(['pemilik', 'luas']);
        $this->post(route('tanah-desa.store'), ['kategori' => TanahDesa::DI_DESA, 'pemilik' => 'Andi Baso', 'status_hak' => 'Hak Milik', 'luas' => '350,5', 'penggunaan' => 'Perumahan', 'asal_perolehan' => 'Hibah'])
            ->assertSessionHasNoErrors();
        $warga = TanahDesa::where('kategori', TanahDesa::DI_DESA)->firstOrFail();
        $this->assertEquals(350.5, (float) $warga->luas);
        $this->assertNull($warga->asal_perolehan);

        $this->assertCount(1, BukuAdministrasi::data('tanah-kas', 2026)['baris']);
        $this->assertSame('Andi Baso', BukuAdministrasi::data('tanah', 2026)['baris'][0][1]);

        $this->get(route('tanah-desa.edit', $kas))->assertOk();
        $this->delete(route('tanah-desa.destroy', $kas))->assertRedirect(route('tanah-desa.index'));
        $this->assertDatabaseCount('tanah_desa', 1);
    }

    public function test_agenda_surat_bernomor_otomatis(): void
    {
        $tgl = now()->subDays(3)->format('Y-m-d');
        $masuk = ['jenis' => 'Masuk', 'tanggal' => $tgl, 'nomor_surat' => '005/12/Kec', 'tanggal_surat' => $tgl, 'pihak' => 'Camat', 'perihal' => 'Undangan rapat'];

        $this->post(route('agenda-surat.store'), $masuk)->assertRedirect(route('agenda-surat.index', ['jenis' => 'Masuk']));
        $this->post(route('agenda-surat.store'), $masuk);
        $this->post(route('agenda-surat.store'), ['jenis' => 'Keluar'] + $masuk);
        $this->assertSame([1, 2], AgendaSurat::where('jenis', 'Masuk')->orderBy('id')->pluck('nomor_agenda')->all());
        $this->assertSame(1, AgendaSurat::where('jenis', 'Keluar')->value('nomor_agenda'));

        $this->post(route('agenda-surat.store'), ['tanggal_surat' => now()->format('Y-m-d')] + $masuk)->assertSessionHasErrors('tanggal_surat');
        $this->post(route('agenda-surat.store'), ['tanggal' => now()->addDay()->format('Y-m-d')] + $masuk)->assertSessionHasErrors('tanggal');

        // jenis tidak berubah saat diubah
        $a = AgendaSurat::where('jenis', 'Masuk')->firstOrFail();
        $this->put(route('agenda-surat.update', $a), ['jenis' => 'Keluar', 'perihal' => 'Undangan rapat (revisi)'] + $masuk)->assertSessionHasNoErrors();
        $this->assertSame('Masuk', $a->fresh()->jenis);
        $this->assertSame('Undangan rapat (revisi)', $a->fresh()->perihal);

        $th = (int) now()->year;
        $this->assertCount(2, BukuAdministrasi::data('agenda-masuk', $th)['baris']);
        $this->assertCount(1, BukuAdministrasi::data('agenda-keluar', $th)['baris']);
        $this->assertCount(1, BukuAdministrasi::data('ekspedisi', $th)['baris']);
        $this->get(route('agenda-surat.index', ['jenis' => 'Masuk']))->assertOk()->assertSee('1/'.$th);
    }

    public function test_rekap_penduduk_konsisten_dengan_peristiwa(): void
    {
        Penduduk::create(['nama' => 'Ayah', 'nik' => '7604010101800001', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01']);
        Penduduk::create(['nama' => 'Bayi', 'nik' => '7604010101260001', 'jenis_kelamin' => 'L', 'tanggal_lahir' => now()->startOfMonth()->addDay()]);
        Kelahiran::create(['nama_anak' => 'Bayi', 'jenis_kelamin' => 'L', 'tanggal_lahir' => now()->startOfMonth()->addDay(), 'status' => 'Tercatat']);

        $ini = BukuAdministrasi::data('rekap-penduduk', (int) now()->year, (int) now()->month)['baris'];
        // [No, Dusun, Awal L, Awal P, Lahir L, ...]
        $this->assertSame([1, 0, 1, 0], array_slice($ini[0], 2, 4));
        $this->assertSame(2, end($ini[0]));               // jumlah akhir bulan ini
        $lalu = now()->subMonthNoOverflow();
        $sebelum = BukuAdministrasi::data('rekap-penduduk', (int) $lalu->year, (int) $lalu->month)['baris'];
        $this->assertSame(1, end($sebelum[0]));           // bayi lahir setelah periode → belum terhitung
        $this->assertSame('JUMLAH', $ini[1][1]);
    }

    public function test_izin_modul_buku_administrasi(): void
    {
        $i = InventarisDesa::create(['kode_barang' => 'INV-1', 'nama_barang' => 'Meja', 'golongan' => 'Aset Tetap Lainnya', 'tahun_perolehan' => 2024, 'asal' => 'Dibeli Sendiri']);

        $lihat = $this->buatPeran('Pemantau', ['buku_administrasi' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'pantau']));
        $this->get(route('buku-administrasi.index'))->assertOk()->assertDontSee(route('inventaris.create'));
        $this->get(route('buku-administrasi.ekspor', ['buku' => 'inventaris', 'format' => 'excel']))->assertOk();
        $this->get(route('inventaris.index'))->assertOk()->assertDontSee(route('inventaris.edit', $i));
        $this->get(route('inventaris.create'))->assertForbidden();
        $this->delete(route('inventaris.destroy', $i))->assertForbidden();

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Surat', ['surat_arsip' => ['lihat']]), ['username' => 'surat']));
        $this->get(route('buku-administrasi.index'))->assertForbidden();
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

<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\KeuanganAnggaran;
use App\Models\KeuanganApbdes;
use App\Models\KeuanganRealisasi;
use App\Models\WebSection;
use Database\Seeders\KeuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganTest extends TestCase
{
    use RefreshDatabase;

    private function apbdes(array $ubah = []): KeuanganApbdes
    {
        $this->post(route('keuangan.store'), array_merge([
            'tahun' => now()->year, 'status' => 'Ditetapkan', 'nomor_perdes' => '2 Tahun '.now()->year,
            'tanggal_penetapan' => today()->format('Y-m-d'), 'terbit' => '1',
        ], $ubah))->assertSessionHasNoErrors();

        return KeuanganApbdes::latest('id')->firstOrFail();
    }

    private function rincian(KeuanganApbdes $a, array $ubah = []): KeuanganAnggaran
    {
        $this->post(route('keuangan.anggaran.store', $a), array_merge([
            'kelompok' => 'belanja', 'rekening' => '2', 'kode' => '2.2.01', 'uraian' => 'Jalan Usaha Tani',
            'sumber_dana' => 'DDS', 'anggaran' => '1.000.000',
        ], $ubah))->assertSessionHasNoErrors();

        return KeuanganAnggaran::latest('id')->firstOrFail();
    }

    private function catat(KeuanganApbdes $a, KeuanganAnggaran $r, string $jumlah, ?string $tgl = null)
    {
        return $this->post(route('keuangan.realisasi.store', $a), [
            'anggaran_id' => $r->id, 'tanggal' => $tgl ?? today()->format('Y-m-d'), 'uraian' => 'Transaksi', 'jumlah' => $jumlah,
        ]);
    }

    public function test_apbdes_rincian_dan_ringkasan(): void
    {
        $this->get(route('keuangan.index'))->assertOk()->assertSee('Belum ada APBDes');
        $a = $this->apbdes();
        $this->assertTrue($a->terbit);

        $p = $this->rincian($a, ['kelompok' => 'pendapatan', 'rekening' => '4.2.1', 'kode' => '', 'uraian' => 'Dana Desa', 'anggaran' => '1.500.000', 'sumber_dana' => 'DDS']);
        $this->assertNull($p->sumber_dana, 'sumber dana hanya untuk belanja');
        $this->assertSame(1500000, $p->anggaran);
        $b = $this->rincian($a);
        $this->rincian($a, ['kelompok' => 'pembiayaan_keluar', 'rekening' => '6.2.2', 'kode' => '', 'uraian' => 'Modal BUMDes', 'anggaran' => '200.000']);

        // rekening harus sesuai kelompok; belanja wajib sumber dana
        $this->post(route('keuangan.anggaran.store', $a), ['kelompok' => 'belanja', 'rekening' => '4.2.1', 'uraian' => 'X', 'anggaran' => '1', 'sumber_dana' => 'DDS'])->assertSessionHasErrors('rekening');
        $this->post(route('keuangan.anggaran.store', $a), ['kelompok' => 'belanja', 'rekening' => '1', 'uraian' => 'X', 'anggaran' => '1'])->assertSessionHasErrors('sumber_dana');

        $ring = $a->ringkasan();
        $this->assertSame(1500000, $ring['pendapatan']['anggaran']);
        $this->assertSame(500000, $ring['surplus']['anggaran']);
        $this->assertSame(-200000, $ring['netto']['anggaran']);
        $this->assertSame(300000, $ring['silpa']['anggaran']);

        $this->get(route('keuangan.show', $a))->assertOk()
            ->assertSee('Jalan Usaha Tani')->assertSee('Rp 1.500.000')->assertSee('2. Bidang Pelaksanaan Pembangunan Desa');
        $this->get(route('keuangan.index'))->assertOk()->assertSee((string) now()->year);

        // ubah rincian: kelompok tetap
        $this->put(route('keuangan.anggaran.update', [$a, $b]), ['kelompok' => 'pendapatan', 'rekening' => '3', 'uraian' => 'Pembinaan', 'sumber_dana' => 'ADD', 'anggaran' => '750.000'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['belanja', '3', 750000], [$b->fresh()->kelompok, $b->fresh()->rekening, $b->fresh()->anggaran]);

        // tahun unik; status selain Rancangan wajib nomor & tanggal Perdes
        $this->post(route('keuangan.store'), ['tahun' => now()->year, 'status' => 'Rancangan'])->assertSessionHasErrors('tahun');
        $this->post(route('keuangan.store'), ['tahun' => now()->year + 1, 'status' => 'Ditetapkan'])->assertSessionHasErrors(['nomor_perdes', 'tanggal_penetapan']);
    }

    public function test_realisasi_mengikuti_aturan_anggaran(): void
    {
        $a = $this->apbdes(['status' => 'Rancangan', 'nomor_perdes' => '', 'tanggal_penetapan' => '']);
        $b = $this->rincian($a);
        $p = $this->rincian($a, ['kelompok' => 'pendapatan', 'rekening' => '4.2.3', 'kode' => '', 'uraian' => 'ADD', 'anggaran' => '500.000']);

        // Rancangan → belum boleh realisasi
        $this->catat($a, $b, '100.000')->assertSessionHasErrors('anggaran_id');
        $this->put(route('keuangan.update', $a), ['tahun' => $a->tahun, 'status' => 'Ditetapkan', 'nomor_perdes' => '1/2026', 'tanggal_penetapan' => today()->format('Y-m-d')])->assertSessionHasNoErrors();
        $a->refresh();

        // tanggal harus di tahun anggaran
        $this->catat($a, $b, '100.000', now()->subYear()->format('Y-m-d'))->assertSessionHasErrors('tanggal');
        // belanja tidak boleh melebihi sisa anggaran
        $this->catat($a, $b, '800.000')->assertSessionHasNoErrors();
        $this->catat($a, $b, '300.000')->assertSessionHasErrors('jumlah');
        $t = KeuanganRealisasi::firstOrFail();
        $this->put(route('keuangan.realisasi.update', [$a, $t]), ['anggaran_id' => $b->id, 'tanggal' => today()->format('Y-m-d'), 'uraian' => 'Lunas', 'jumlah' => '1.000.000'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1000000, $t->fresh()->jumlah);
        // pendapatan boleh melampaui target
        $this->catat($a, $p, '600.000')->assertSessionHasNoErrors();
        // rincian milik APBDes lain ditolak
        $lain = KeuanganApbdes::create(['tahun' => now()->year - 1, 'status' => 'Ditetapkan']);
        $this->post(route('keuangan.realisasi.store', $lain), ['anggaran_id' => $b->id, 'tanggal' => today()->format('Y-m-d'), 'uraian' => 'X', 'jumlah' => '1'])
            ->assertSessionHasErrors('anggaran_id');

        $ring = $a->ringkasan();
        $this->assertSame([1000000, 600000, 120.0], [$ring['belanja']['realisasi'], $ring['pendapatan']['realisasi'], $ring['pendapatan']['persen']]);
        $this->get(route('keuangan.realisasi.index', $a))->assertOk()->assertSee('Rp 600.000')->assertSee('Lunas');
        $this->get(route('keuangan.realisasi.index', [$a, 'kelompok' => 'pendapatan']))->assertOk()->assertDontSee('Lunas');

        // anggaran tidak boleh di bawah realisasi; rincian bertransaksi tidak bisa dihapus; tahun & status dikunci
        $this->put(route('keuangan.anggaran.update', [$a, $b]), ['rekening' => '2', 'uraian' => 'Jalan', 'sumber_dana' => 'DDS', 'anggaran' => '900.000'])->assertSessionHasErrors('anggaran');
        $this->delete(route('keuangan.anggaran.destroy', [$a, $b]))->assertSessionHas('gagal');
        $this->assertModelExists($b);
        $this->put(route('keuangan.update', $a), ['tahun' => $a->tahun + 1, 'status' => 'Rancangan'])->assertSessionHasErrors(['tahun', 'status']);

        $this->delete(route('keuangan.realisasi.destroy', [$a, $t]))->assertSessionHas('sukses');
        $this->assertModelMissing($t);
        $this->delete(route('keuangan.destroy', $a))->assertRedirect(route('keuangan.index'));
        $this->assertSame(0, KeuanganAnggaran::where('apbdes_id', $a->id)->count());
    }

    public function test_salin_rincian_dari_tahun_lain(): void
    {
        $lama = $this->apbdes(['tahun' => now()->year - 1]);
        $this->rincian($lama);
        $this->rincian($lama, ['kelompok' => 'pendapatan', 'rekening' => '4.2.1', 'kode' => '', 'uraian' => 'Dana Desa']);

        $this->post(route('keuangan.store'), ['tahun' => now()->year, 'status' => 'Rancangan', 'salin_dari' => $lama->id])->assertSessionHas('sukses');
        $baru = KeuanganApbdes::where('tahun', now()->year)->firstOrFail();
        $this->assertSame(2, $baru->anggaran()->count());
        $this->assertSame(0, KeuanganRealisasi::milik($baru)->count());
    }

    public function test_buku_keuangan_dan_publikasi(): void
    {
        $this->seed(KeuanganSeeder::class);
        $a = KeuanganApbdes::firstOrFail();
        $this->assertTrue(KeuanganRealisasi::milik($a)->exists());

        $this->get(route('buku-administrasi.index'))->assertOk()->assertSee('Buku Kas Umum')->assertSee('Administrasi Keuangan');
        $this->get(route('buku-administrasi.show', ['buku' => 'apbdes', 'tahun' => $a->tahun, 'per_page' => 100]))->assertOk()
            ->assertSee('JUMLAH PENDAPATAN')->assertSee('SURPLUS / (DEFISIT)')->assertSee('Penyertaan Modal BUMDes');
        $this->get(route('buku-administrasi.show', ['buku' => 'kas-umum', 'tahun' => $a->tahun, 'bulan' => 3]))->assertOk()->assertSee('Saldo awal bulan');
        $this->get(route('buku-administrasi.ekspor', ['buku' => 'apbdes', 'format' => 'pdf', 'tahun' => $a->tahun]))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('buku-administrasi.ekspor', ['buku' => 'kas-umum', 'format' => 'excel', 'tahun' => $a->tahun]))->assertOk();

        // saldo akhir Buku Kas Umum = sisa kas realisasi
        $data = \App\Support\BukuAdministrasi::data('kas-umum', $a->tahun);
        $this->assertSame(number_format($a->ringkasan()['silpa']['realisasi'], 0, ',', '.'), end($data['baris'])[7]);

        // publik: hanya APBDes terbit; section beranda memakai data modul
        $this->get(route('web.keuangan'))->assertOk()->assertSee('Transparansi APBDes '.$a->tahun)->assertSee('Pembangunan Jalan Usaha Tani Dusun I');
        $s = WebSection::where('kunci', 'apbdes')->first() ?? new WebSection(['kunci' => 'apbdes']);
        $d = (fn () => $this->dataApbdes($s))->call(app(\App\Http\Controllers\WebController::class));
        $this->assertFalse($d['dummy']);
        $this->assertSame($a->ringkasan()['belanja']['anggaran'], $d['rekap']['belanja']['anggaran']);

        $a->update(['terbit' => false]);
        $this->get(route('web.keuangan'))->assertOk()->assertSee('belum dipublikasikan')->assertDontSee('Pembangunan Jalan Usaha Tani');
    }

    public function test_hak_akses_keuangan(): void
    {
        $a = $this->apbdes();
        $lihat = $this->buatPeran('Pemantau', ['keuangan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'pantau']));
        $this->get(route('keuangan.show', $a))->assertOk()->assertDontSee('Tambah Rincian');
        $this->post(route('keuangan.anggaran.store', $a), ['kelompok' => 'belanja'])->assertForbidden();
        $this->post(route('keuangan.store'), ['tahun' => 2030])->assertForbidden();

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Surat', ['surat_arsip' => ['lihat']]), ['username' => 'surat']));
        $this->get(route('keuangan.index'))->assertForbidden();

        // peran lama: ikut izin Pemerintah Desa, atau lihat saja bila punya Laporan
        $this->assertSame(['lihat', 'ubah'], HakAkses::denganIzinKeuanganBantuan(['pemdes' => ['lihat', 'ubah']])['keuangan']);
        $this->assertSame(['lihat'], HakAkses::denganIzinKeuanganBantuan(['laporan' => ['lihat']])['keuangan']);
    }
}

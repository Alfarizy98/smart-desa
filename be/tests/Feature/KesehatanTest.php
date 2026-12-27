<?php

namespace Tests\Feature;

use App\Models\KesehatanKehamilan;
use App\Models\KesehatanPengukuran;
use App\Models\Lembaga;
use App\Models\Penduduk;
use App\Support\Antropometri;
use Database\Seeders\KesehatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KesehatanTest extends TestCase
{
    use RefreshDatabase;

    private function penduduk(string $nama, string $nik, array $ubah = []): Penduduk
    {
        return Penduduk::create(array_merge(['nama' => $nama, 'nik' => $nik, 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1990-01-01'], $ubah));
    }

    /** Balita laki-laki berumur tepat $hari hari pada hari ini. */
    private function balita(int $hari = 400, string $jk = 'L'): Penduduk
    {
        return $this->penduduk('Balita Uji', '76040101'.str_pad((string) $hari, 8, '0', STR_PAD_LEFT), [
            'jenis_kelamin' => $jk, 'tanggal_lahir' => today()->subDays($hari)->toDateString(), 'nama_ibu' => 'Ibu Uji',
        ]);
    }

    public function test_pengukuran_menghitung_status_gizi(): void
    {
        $anak = $this->balita(400);
        $posyandu = Lembaga::create(['kode' => 'LMB-001', 'nama' => 'Posyandu Melati', 'kategori' => 'Posyandu', 'status' => 'Aktif']);
        $median = fn (string $t) => round(Antropometri::nilaiPadaZ($t, 1, 400, 0), 1);

        $this->post(route('kesehatan.pengukuran.store'), [
            'penduduk_id' => $anak->id, 'tanggal_ukur' => today()->format('Y-m-d'), 'posyandu_id' => $posyandu->id,
            'berat_badan' => str_replace('.', ',', (string) $median('bb_u')), 'tinggi_badan' => (string) $median('pb_tb_u'), 'cara_ukur' => 'Telentang',
        ])->assertRedirect(route('kesehatan.balita.show', $anak))->assertSessionHas('sukses');

        $p = KesehatanPengukuran::firstOrFail();
        $this->assertSame(400, $p->umur_hari);
        $this->assertEqualsWithDelta(0, $p->z_tbu, 0.1);
        $this->assertSame('Normal', $p->status_tbu);
        $this->assertSame('Normal', $p->status_bbu);
        $this->assertNotNull($p->status_bbtb);

        // tinggi jauh di bawah −2 SD → stunting
        $pendek = round(Antropometri::nilaiPadaZ('pb_tb_u', 1, 400, -2.6), 1);
        $this->put(route('kesehatan.pengukuran.update', $p), ['tanggal_ukur' => today()->format('Y-m-d'), 'berat_badan' => '8,9', 'tinggi_badan' => (string) $pendek, 'cara_ukur' => 'Telentang'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Pendek', $p->fresh()->status_tbu);

        $this->get(route('kesehatan.balita.show', $anak))->assertOk()->assertSee('<svg', false)->assertSee('Pendek');
        $this->get(route('kesehatan.balita.index', ['status' => 'stunting']))->assertOk()->assertSee('Balita Uji');
        $this->get(route('kesehatan.balita.index', ['status' => 'belum-pernah']))->assertOk()->assertDontSee('Balita Uji</a>', false);
        $this->get(route('kesehatan.index'))->assertOk()->assertSee('100%')->assertSee('Balita Uji');
        $this->assertStringContainsString('spreadsheetml', $this->get(route('kesehatan.balita.ekspor'))->headers->get('content-type'));

        $this->delete(route('kesehatan.pengukuran.destroy', $p))->assertRedirect(route('kesehatan.balita.show', $anak));
        $this->assertDatabaseCount('kesehatan_pengukuran', 0);
    }

    public function test_validasi_pengukuran(): void
    {
        $anak = $this->balita(400);
        $dewasa = $this->penduduk('Dewasa', '7604010101900001');
        $wafat = $this->penduduk('Almarhum', '7604010101900002', ['tanggal_lahir' => today()->subDays(200), 'status_dasar' => 'mati']);
        $data = ['tanggal_ukur' => today()->format('Y-m-d'), 'berat_badan' => '9', 'tinggi_badan' => '75', 'cara_ukur' => 'Telentang'];

        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $dewasa->id] + $data)->assertSessionHasErrors('tanggal_ukur');
        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $wafat->id] + $data)->assertSessionHasErrors('penduduk_id');
        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $anak->id, 'tanggal_ukur' => today()->subDays(500)->format('Y-m-d')] + $data)->assertSessionHasErrors('tanggal_ukur');
        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $anak->id, 'berat_badan' => '0,1', 'tinggi_badan' => '75', 'cara_ukur' => ''] + $data)
            ->assertSessionHasErrors('berat_badan');
        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $anak->id, 'cara_ukur' => ''] + $data)->assertSessionHasErrors('cara_ukur');

        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $anak->id] + $data)->assertSessionHasNoErrors();
        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $anak->id] + $data)->assertSessionHasErrors('tanggal_ukur');   // tanggal sama

        // tanpa tinggi tetap boleh: hanya BB/U yang terhitung
        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $anak->id, 'tanggal_ukur' => today()->subDays(30)->format('Y-m-d'), 'berat_badan' => '8,7', 'tinggi_badan' => ''])->assertSessionHasNoErrors();
        $tanpaTb = KesehatanPengukuran::whereNull('tinggi_badan')->firstOrFail();
        $this->assertNull($tanpaTb->status_tbu);
        $this->assertNotNull($tanpaTb->status_bbu);
        $this->assertSame(2, $anak->pengukuran()->count());
    }

    public function test_kehamilan_hpl_risiko_dan_sinkron_penduduk(): void
    {
        $muda = $this->penduduk('Siti Muda', '7604010101050001', ['jenis_kelamin' => 'P', 'tanggal_lahir' => today()->subYears(18)]);
        $pria = $this->penduduk('Pak Budi', '7604010101800003');
        $hpht = today()->subWeeks(12)->format('Y-m-d');

        $this->post(route('kesehatan.ibu-hamil.store'), ['penduduk_id' => $pria->id, 'hpht' => $hpht, 'kehamilan_ke' => 1, 'status' => 'Hamil'])
            ->assertSessionHasErrors('penduduk_id');

        $this->post(route('kesehatan.ibu-hamil.store'), [
            'penduduk_id' => $muda->id, 'hpht' => $hpht, 'kehamilan_ke' => 1, 'status' => 'Hamil', 'lila' => '22,5',
            'faktor_risiko' => ['Anemia', 'Usia ibu > 35 tahun*'],   // faktor otomatis kiriman form diabaikan
        ])->assertRedirect(route('kesehatan.ibu-hamil.index'));

        $k = KesehatanKehamilan::firstOrFail();
        $this->assertSame(today()->subWeeks(12)->addDays(280)->toDateString(), $k->hpl->toDateString());
        $this->assertSame(['Usia ibu < 20 tahun*', 'Kurang Energi Kronis (LiLA < 23,5 cm)*', 'Anemia'], $k->faktor_risiko);
        $this->assertTrue($k->risiko_tinggi);
        $this->assertSame(1, $k->trimester);   // 12 minggu = trimester 1 (< 14 minggu)
        $this->assertSame('Ya', Penduduk::find($muda->id)->hamil);

        // satu kehamilan aktif per ibu
        $this->post(route('kesehatan.ibu-hamil.store'), ['penduduk_id' => $muda->id, 'hpht' => $hpht, 'kehamilan_ke' => 2, 'status' => 'Hamil'])->assertSessionHasErrors('status');
        // melahirkan wajib tanggal
        $this->put(route('kesehatan.ibu-hamil.update', $k), ['hpht' => $hpht, 'kehamilan_ke' => 1, 'status' => 'Melahirkan'])->assertSessionHasErrors('tanggal_selesai');
        $this->put(route('kesehatan.ibu-hamil.update', $k), ['hpht' => $hpht, 'kehamilan_ke' => 1, 'status' => 'Melahirkan', 'tanggal_selesai' => today()->format('Y-m-d'), 'lila' => '24'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Tidak', Penduduk::find($muda->id)->hamil);
        $this->assertNotContains('Kurang Energi Kronis (LiLA < 23,5 cm)*', $k->fresh()->faktor_risiko);   // dihitung ulang

        $this->get(route('kesehatan.ibu-hamil.index'))->assertOk()->assertSee('Siti Muda');
        $this->get(route('kesehatan.ibu-hamil.edit', $k))->assertOk()->assertSee('Siti Muda');
        $this->delete(route('kesehatan.ibu-hamil.destroy', $k))->assertRedirect(route('kesehatan.ibu-hamil.index'));
        $this->assertDatabaseCount('kesehatan_kehamilan', 0);
    }

    public function test_pencarian_penduduk_untuk_kesehatan(): void
    {
        $this->balita(300);
        $this->penduduk('Ibu Ani', '7604010101900009', ['jenis_kelamin' => 'P']);
        $this->penduduk('Pak Ali', '7604010101900010');

        $this->getJson(route('penduduk.cari', ['balita' => 1]))->assertOk()->assertJsonCount(1)->assertJsonFragment(['id' => Penduduk::where('nama', 'Balita Uji')->value('id')]);
        $nama = collect($this->getJson(route('penduduk.cari', ['jenis_kelamin' => 'P', 'hidup' => 1]))->json())->pluck('text')->implode('|');
        $this->assertStringContainsString('Ibu Ani', $nama);
        $this->assertStringNotContainsString('Pak Ali', $nama);
    }

    public function test_izin_modul_kesehatan(): void
    {
        $anak = $this->balita(400);
        $lihat = $this->buatPeran('Kader', ['kesehatan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'kader']));
        $this->get(route('kesehatan.index'))->assertOk();
        $this->get(route('kesehatan.balita.index'))->assertOk()->assertDontSee('Catat Pengukuran');
        $this->post(route('kesehatan.pengukuran.store'), ['penduduk_id' => $anak->id, 'tanggal_ukur' => today()->format('Y-m-d'), 'berat_badan' => 9])->assertForbidden();
        $this->get(route('kesehatan.ibu-hamil.create'))->assertForbidden();

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Surat', ['surat_arsip' => ['lihat']]), ['username' => 'surat']));
        $this->get(route('kesehatan.index'))->assertForbidden();
    }

    public function test_seeder_kesehatan(): void
    {
        $this->balita(700);
        $this->balita(1200, 'P');
        $this->penduduk('Ibu Seeder', '7604010101950001', ['jenis_kelamin' => 'P', 'tanggal_lahir' => today()->subYears(28)]);

        $this->seed(KesehatanSeeder::class);
        $this->assertGreaterThanOrEqual(14, KesehatanPengukuran::count());
        $this->assertSame(1, KesehatanKehamilan::count());
        $this->assertSame('Pendek', Penduduk::where('jenis_kelamin', 'P')->balita()->firstOrFail()->pengukuranTerakhir->status_tbu);
        $this->seed(KesehatanSeeder::class);   // idempoten
        $this->assertSame(1, KesehatanKehamilan::count());
    }
}

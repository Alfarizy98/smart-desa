<?php

namespace Tests\Feature;

use App\Models\Keluarga;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Database\Seeders\KeluargaSeeder;
use Database\Seeders\PendudukSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WilayahTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, WilayahSeeder::class, PendudukSeeder::class, KeluargaSeeder::class]);
    }

    private function dusun(string $nama): Wilayah
    {
        return Wilayah::where('level', 'dusun')->where('nama', $nama)->firstOrFail();
    }

    /** Dusun baru tanpa penduduk: 1 RW + 1 RT kosong. */
    private function dusunKosong(): array
    {
        $d = Wilayah::create(['level' => 'dusun', 'nama' => 'Dusun Uji', 'urutan' => 99]);
        $rw = Wilayah::create(['level' => 'rw', 'nama' => '001', 'parent_id' => $d->id]);
        $rt = Wilayah::create(['level' => 'rt', 'nama' => '001', 'parent_id' => $rw->id]);

        return [$d, $rw, $rt];
    }

    public function test_rekap_agregat_dihitung_dari_penduduk_hidup_dan_kk(): void
    {
        $rekap = Wilayah::rekap();
        $dusun = Wilayah::where('level', 'dusun')->pluck('id');

        // Jumlah seluruh dusun = warga hidup beralamat & KK beralamat (bukan angka statis JSON)
        $this->assertSame(
            Penduduk::where('status_dasar', 'hidup')->whereNotNull('wilayah_id')->count(),
            $dusun->sum(fn ($id) => $rekap[$id]['jiwa'])
        );
        $this->assertSame(Keluarga::whereNotNull('wilayah_id')->count(), $dusun->sum(fn ($id) => $rekap[$id]['kk']));
        $this->assertSame(Wilayah::where('level', 'rt')->count(), $dusun->sum(fn ($id) => $rekap[$id]['rt']));

        foreach ($dusun as $id) {
            $this->assertSame($rekap[$id]['jiwa'], $rekap[$id]['l'] + $rekap[$id]['p']);
        }

        // Penduduk meninggal tidak lagi dihitung sebagai jiwa
        $melati = $this->dusun('Dusun Melati');
        $sebelum = $rekap[$melati->id]['jiwa'];
        Penduduk::where('status_dasar', 'hidup')->whereIn('wilayah_id', $melati->idRtTurunan())->first()
            ->update(['status_dasar' => 'mati']);
        $this->assertSame($sebelum - 1, Wilayah::rekap()[$melati->id]['jiwa']);
    }

    public function test_halaman_dusun_rw_rt_dan_pencarian(): void
    {
        $melati = $this->dusun('Dusun Melati');
        $rw = $melati->children()->where('nama', '001')->firstOrFail();

        $this->get(route('wilayah.index'))->assertOk()
            ->assertSee('DUSUN MELATI')->assertSee('LUAR DESA')
            ->assertSee(route('wilayah.show', $melati), false)
            ->assertSee('Wilayah Administratif');

        $this->get(route('wilayah.index', ['q' => 'kenanga']))->assertOk()
            ->assertSee('DUSUN KENANGA')->assertDontSee('DUSUN MELATI');

        // Cari lewat nama kepala dusun
        $kepala = $melati->ketua;
        $this->assertNotNull($kepala);
        $this->get(route('wilayah.index', ['q' => $kepala->nik]))->assertOk()->assertSee('DUSUN MELATI');

        $this->get(route('wilayah.show', $melati))->assertOk()
            ->assertSee('RW 001')->assertSee('Tambah RW')->assertSee('Daftar Dusun');

        // Link angka jiwa menuju penduduk terfilter alamat + hidup
        $this->get(route('wilayah.show', $rw))->assertOk()
            ->assertSee('RT 001')->assertSee('Tambah RT')
            ->assertSee(e(route('penduduk.index', ['dusun' => 'Dusun Melati', 'rw' => '001', 'rt' => '001', 'status_dasar' => 'hidup'])), false);

        $rt = $rw->children()->firstOrFail();
        $this->get(route('wilayah.show', $rt))->assertNotFound();
    }

    public function test_tambah_dusun_rw_rt_dengan_normalisasi_dan_ketua(): void
    {
        $warga = Penduduk::whereNotNull('nik')->firstOrFail();

        $this->post(route('wilayah.store'), ['dusun' => '  Dusun   Anggrek ', 'nik_ketua' => $warga->nik])
            ->assertRedirect(route('wilayah.index'))->assertSessionHas('sukses');
        $d = $this->dusun('Dusun Anggrek');
        $this->assertSame($warga->id, $d->ketua_id);
        $this->assertNull($d->parent_id);
        $this->assertSame(Wilayah::where('level', 'dusun')->max('urutan'), $d->urutan); // di akhir urutan

        $this->post(route('wilayah.store'), ['parent_id' => $d->id, 'rw' => '4'])
            ->assertRedirect(route('wilayah.show', $d));
        $rw = Wilayah::where('parent_id', $d->id)->firstOrFail();
        $this->assertSame(['rw', '004', null], [$rw->level, $rw->nama, $rw->ketua_id]);

        $this->post(route('wilayah.store'), ['parent_id' => $rw->id, 'rt' => '12'])
            ->assertRedirect(route('wilayah.show', $rw));
        $this->assertSame(['rt', '012'], [$rw->children()->first()->level, $rw->children()->first()->nama]);
    }

    public function test_tambah_ditolak_bila_duplikat_tidak_valid_atau_di_luar_desa(): void
    {
        $melati = $this->dusun('Dusun Melati');

        // Nama dusun kembar (beda huruf besar/kecil) ditolak
        $this->post(route('wilayah.store'), ['dusun' => 'dusun melati'])->assertSessionHasErrors('dusun');
        // RW 001 sudah ada di Melati ("1" dinormalisasi → "001") — tapi boleh di dusun lain yg belum punya
        $this->post(route('wilayah.store'), ['parent_id' => $melati->id, 'rw' => '1'])->assertSessionHasErrors('rw');
        $this->post(route('wilayah.store'), ['parent_id' => $melati->id, 'rw' => 'abc'])->assertSessionHasErrors('rw');
        $this->post(route('wilayah.store'), ['parent_id' => $melati->id, 'rw' => '0'])->assertSessionHasErrors('rw');
        $this->post(route('wilayah.store'), ['parent_id' => $melati->id, 'rw' => '1234'])->assertSessionHasErrors('rw');
        $this->post(route('wilayah.store'), ['dusun' => ''])->assertSessionHasErrors('dusun');

        // Induk terkunci (LUAR DESA) & induk level RT ditolak
        $luar = $this->dusun('LUAR DESA');
        $this->post(route('wilayah.store'), ['parent_id' => $luar->id, 'rw' => '009'])->assertSessionHasErrors('parent_id');
        $rt = Wilayah::where('level', 'rt')->firstOrFail();
        $this->post(route('wilayah.store'), ['parent_id' => $rt->id, 'rt' => '009'])->assertSessionHasErrors('parent_id');

        // Ketua: NIK tak terdaftar / non-warga ditolak
        $this->post(route('wilayah.store'), ['dusun' => 'Dusun Baru', 'nik_ketua' => '9999999999999999'])
            ->assertSessionHasErrors('nik_ketua');
        $nonWarga = Penduduk::whereNotNull('nik')->firstOrFail();
        Penduduk::semua()->whereKey($nonWarga->id)->update(['status_warga' => Penduduk::NON_WARGA]);
        $this->post(route('wilayah.store'), ['dusun' => 'Dusun Baru', 'nik_ketua' => $nonWarga->nik])
            ->assertSessionHasErrors('nik_ketua');

        $this->assertFalse(Wilayah::where('nama', 'Dusun Baru')->exists());
    }

    public function test_error_validasi_membuka_ulang_modal_dan_popup_server(): void
    {
        $this->from(route('wilayah.index'))
            ->followingRedirects()
            ->post(route('wilayah.store'), ['dusun' => 'Dusun Melati', '_modal' => 'add'])
            ->assertOk()
            ->assertSee('id="sdServerErrors"', false)
            ->assertSee('data-auto-open', false)
            ->assertSee('value="Dusun Melati"', false);
    }

    public function test_ubah_wilayah_dan_wilayah_terkunci_tidak_bisa_diubah(): void
    {
        $melati = $this->dusun('Dusun Melati');
        $rw = $melati->children()->where('nama', '002')->firstOrFail();

        // Ganti nomor RW + kosongkan ketua; penduduk tetap menunjuk simpul yg sama
        $this->put(route('wilayah.update', $rw), ['rw' => '7', 'nik_ketua' => ''])
            ->assertRedirect(route('wilayah.show', $melati));
        $this->assertSame(['007', null], [$rw->fresh()->nama, $rw->fresh()->ketua_id]);

        // Nama sama dengan dirinya sendiri boleh; sama dengan saudara ditolak
        $this->put(route('wilayah.update', $rw), ['rw' => '007'])->assertSessionHasNoErrors();
        $this->put(route('wilayah.update', $rw), ['rw' => '001'])->assertSessionHasErrors('rw');

        $this->put(route('wilayah.update', $melati), ['dusun' => 'Dusun Melati Raya'])->assertRedirect(route('wilayah.index'));
        $this->assertSame('Dusun Melati Raya', $melati->fresh()->nama);

        $luar = $this->dusun('LUAR DESA');
        $this->put(route('wilayah.update', $luar), ['dusun' => 'Luar'])->assertForbidden();
        $this->delete(route('wilayah.destroy', $luar))->assertForbidden();
        $this->assertSame('LUAR DESA', $luar->fresh()->nama);
    }

    public function test_hapus_ditolak_bila_masih_ada_penduduk_kk_atau_rt(): void
    {
        $melati = $this->dusun('Dusun Melati');
        $this->delete(route('wilayah.destroy', $melati))->assertSessionHas('gagal');
        $this->assertModelExists($melati);

        // RT berpenghuni ditolak
        $rtBerisi = Wilayah::find(Penduduk::whereNotNull('wilayah_id')->value('wilayah_id'));
        $this->delete(route('wilayah.destroy', $rtBerisi))->assertSessionHas('gagal');
        $this->assertModelExists($rtBerisi);

        // Penduduk berstatus mati tetap menahan penghapusan (alamat historis)
        [$d, $rw, $rt] = $this->dusunKosong();
        Penduduk::whereNotNull('nik')->firstOrFail()->update(['wilayah_id' => $rt->id, 'status_dasar' => 'mati']);
        $this->delete(route('wilayah.destroy', $rt))->assertSessionHas('gagal');
        $this->assertModelExists($rt);

        // RW kosong penduduk tapi masih punya RT → ditolak
        Penduduk::where('wilayah_id', $rt->id)->update(['wilayah_id' => null]);
        $this->delete(route('wilayah.destroy', $rw))->assertSessionHas('gagal');
        $this->assertModelExists($rw);
    }

    public function test_hapus_rt_kosong_dan_dusun_kosong_beserta_turunannya(): void
    {
        [$d, $rw, $rt] = $this->dusunKosong();
        $this->delete(route('wilayah.destroy', $rt))->assertRedirect(route('wilayah.show', $rw))->assertSessionHas('sukses');
        $this->assertModelMissing($rt);

        $rt2 = Wilayah::create(['level' => 'rt', 'nama' => '002', 'parent_id' => $rw->id]);
        $this->delete(route('wilayah.destroy', $d))->assertRedirect(route('wilayah.index'))->assertSessionHas('sukses');
        $this->assertModelMissing($d);
        $this->assertModelMissing($rw);
        $this->assertModelMissing($rt2);
    }

    public function test_urutan_naik_turun_tidak_melewati_wilayah_terkunci(): void
    {
        $urut = fn () => Wilayah::anakDari(null)->pluck('nama')->all();
        $this->assertSame(['LUAR DESA', 'Dusun Melati', 'Dusun Kenanga', 'Dusun Mawar', 'Dusun Cempaka'], $urut());

        $this->put(route('wilayah.urutan', $this->dusun('Dusun Mawar')), ['arah' => 'naik'])->assertRedirect();
        $this->assertSame(['LUAR DESA', 'Dusun Melati', 'Dusun Mawar', 'Dusun Kenanga', 'Dusun Cempaka'], $urut());

        $this->put(route('wilayah.urutan', $this->dusun('Dusun Melati')), ['arah' => 'turun']);
        $this->assertSame(['LUAR DESA', 'Dusun Mawar', 'Dusun Melati', 'Dusun Kenanga', 'Dusun Cempaka'], $urut());

        // Tidak bisa naik melewati LUAR DESA; LUAR DESA sendiri tak bergeser; ujung bawah diam
        $this->put(route('wilayah.urutan', $this->dusun('Dusun Mawar')), ['arah' => 'naik']);
        $this->put(route('wilayah.urutan', $this->dusun('LUAR DESA')), ['arah' => 'turun']);
        $this->put(route('wilayah.urutan', $this->dusun('Dusun Cempaka')), ['arah' => 'turun']);
        $this->assertSame(['LUAR DESA', 'Dusun Mawar', 'Dusun Melati', 'Dusun Kenanga', 'Dusun Cempaka'], $urut());

        $this->put(route('wilayah.urutan', $this->dusun('Dusun Mawar')), ['arah' => 'kiri'])->assertSessionHasErrors('arah');
    }

    public function test_rt_baru_dari_alamat_penduduk_ditaruh_di_akhir_urutan(): void
    {
        $rw = $this->dusun('Dusun Kenanga')->children()->where('nama', '001')->firstOrFail();
        $rt = Wilayah::resolveAtauBuatRt('Dusun Kenanga', '1', '9');

        $this->assertSame('009', $rt->nama);
        $this->assertSame('RT 009', Wilayah::anakDari($rw)->get()->last()->label);
    }

    public function test_simpan_gagal_sistem_flash_gagal_tanpa_data_tersimpan(): void
    {
        Wilayah::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('wilayah.index'))
            ->post(route('wilayah.store'), ['dusun' => 'Dusun Gagal'])
            ->assertRedirect(route('wilayah.index'))
            ->assertSessionHas('gagal');

        $this->assertFalse(Wilayah::withoutEvents(fn () => Wilayah::where('nama', 'Dusun Gagal')->exists()));
    }

    public function test_ekspor_excel_csv_pdf_dengan_nik_tersamar(): void
    {
        $melati = $this->dusun('Dusun Melati');

        $this->get(route('wilayah.ekspor', ['format' => 'excel']))->assertOk()->assertDownload();
        $this->get(route('wilayah.ekspor', ['format' => 'pdf', 'induk' => $melati->id]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('wilayah.ekspor', ['format' => 'doc']))->assertNotFound();

        $unduhan = $this->get(route('wilayah.ekspor', ['format' => 'csv']))->assertOk()->assertDownload();
        $csv = file_get_contents($unduhan->baseResponse->getFile()->getPathname());
        $this->assertStringContainsString('DUSUN MELATI', $csv);
        $this->assertStringContainsString(Penduduk::samarkanNik($melati->ketua->nik), $csv);
        $this->assertDoesNotMatchRegularExpression('/\b\d{16}\b/', $csv);
    }

    public function test_menu_sidebar_menuju_wilayah(): void
    {
        $this->get(route('penduduk.index'))->assertOk()
            ->assertSee('href="'.route('wilayah.index').'"', false);

        $this->get(route('wilayah.index'))->assertOk()
            ->assertSee('aria-current="page" ><span class="sidebar__link-text">Wilayah Administratif', false)
            ->assertSee('<li class="breadcrumb-item active" aria-current="page">Wilayah Administratif</li>', false);
    }
}

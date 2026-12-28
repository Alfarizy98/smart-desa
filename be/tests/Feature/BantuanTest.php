<?php

namespace Tests\Feature;

use App\Models\BantuanPenerima;
use App\Models\BantuanProgram;
use App\Models\Keluarga;
use App\Models\Penduduk;
use App\Support\BantuanSosial;
use Database\Seeders\BantuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BantuanTest extends TestCase
{
    use RefreshDatabase;

    private int $urut = 0;

    private function kk(): array
    {
        $this->urut++;
        $kk = Keluarga::create(['no_kk' => '760401000000'.str_pad((string) $this->urut, 4, '0', STR_PAD_LEFT), 'status' => 'Aktif']);
        $kepala = Penduduk::create(['nama' => "Kepala {$this->urut}", 'nik' => '760401010101'.str_pad((string) $this->urut, 4, '0', STR_PAD_LEFT),
            'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01', 'keluarga_id' => $kk->id, 'shdk' => 'Kepala Keluarga']);
        $istri = Penduduk::create(['nama' => "Istri {$this->urut}", 'nik' => '760401410101'.str_pad((string) $this->urut, 4, '0', STR_PAD_LEFT),
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1982-01-01', 'keluarga_id' => $kk->id, 'shdk' => 'Istri']);

        return [$kk, $kepala, $istri];
    }

    private function program(array $ubah = []): BantuanProgram
    {
        $this->post(route('bantuan.store'), array_merge([
            'nama' => 'Program Keluarga Harapan (PKH)', 'sasaran' => 'Keluarga', 'asal_dana' => 'Pemerintah Pusat',
            'bentuk' => 'Uang Tunai', 'nilai' => '750.000', 'tanggal_mulai' => now()->startOfYear()->format('Y-m-d'), 'status' => 'Aktif',
        ], $ubah))->assertSessionHasNoErrors();

        return BantuanProgram::latest('id')->firstOrFail();
    }

    public function test_crud_program_dan_penerima_keluarga(): void
    {
        $this->get(route('bantuan.index'))->assertOk()->assertSee('Belum ada program bantuan');
        $this->get(route('bantuan.create'))->assertOk();
        $pkh = $this->program();
        $this->assertSame(750000, $pkh->nilai);
        [$kk, $kepala, $istri] = $this->kk();

        $this->post(route('bantuan.penerima.store', $pkh), ['penduduk_id' => $kepala->id, 'nomor_kartu' => 'PKH-01'])->assertSessionHasNoErrors();
        $b = BantuanPenerima::firstOrFail();
        $this->assertSame($kk->id, $b->keluarga_id);

        // satu KK sekali per program (lewat anggota lain pun ditolak)
        $this->post(route('bantuan.penerima.store', $pkh), ['penduduk_id' => $istri->id])->assertSessionHasErrors('penduduk_id');
        $this->post(route('bantuan.penerima.store', $pkh), ['penduduk_id' => $kepala->id])->assertSessionHasErrors('penduduk_id');
        // sasaran keluarga: penduduk tanpa KK ditolak
        $lajang = Penduduk::create(['nama' => 'Tanpa KK', 'nik' => '7604010101990001', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1999-01-01']);
        $this->post(route('bantuan.penerima.store', $pkh), ['penduduk_id' => $lajang->id])->assertSessionHasErrors('penduduk_id');

        $this->get(route('bantuan.show', $pkh))->assertOk()->assertSee('Kepala 1')->assertSee($kk->no_kk)->assertSee('PKH-01');
        $this->put(route('bantuan.penerima.update', [$pkh, $b]), ['nomor_kartu' => 'PKH-99', 'penduduk_id' => $istri->id])->assertSessionHasNoErrors();
        $this->assertSame(['PKH-99', $kepala->id], [$b->fresh()->nomor_kartu, $b->fresh()->penduduk_id]);

        // sasaran tidak bisa diganti setelah ada penerima
        $this->put(route('bantuan.update', $pkh), ['nama' => 'PKH', 'sasaran' => 'Penduduk', 'asal_dana' => 'Pemerintah Pusat', 'bentuk' => 'Uang Tunai',
            'tanggal_mulai' => now()->startOfYear()->format('Y-m-d'), 'status' => 'Aktif'])->assertSessionHasErrors('sasaran');
        $this->get(route('bantuan.ekspor', $pkh))->assertOk();

        $this->delete(route('bantuan.penerima.destroy', [$pkh, $b]))->assertSessionHas('sukses');
        $this->assertModelMissing($b);
        $this->delete(route('bantuan.destroy', $pkh))->assertRedirect(route('bantuan.index'));
        $this->assertModelMissing($pkh);
    }

    public function test_deteksi_tumpang_tindih_dan_data_tidak_valid(): void
    {
        $pkh = $this->program();
        $blt = $this->program(['nama' => 'BLT Dana Desa', 'asal_dana' => 'Dana Desa']);
        $pip = $this->program(['nama' => 'PIP', 'sasaran' => 'Penduduk']);
        $lama = $this->program(['nama' => 'RTLH Lama', 'status' => 'Selesai']);
        [$kk1, $kepala1, $istri1] = $this->kk();
        [$kk2, $kepala2] = $this->kk();

        $this->post(route('bantuan.penerima.store', $pkh), ['penduduk_id' => $kepala1->id]);
        $this->post(route('bantuan.penerima.store', $blt), ['penduduk_id' => $istri1->id]);   // KK sama, wakil beda
        $this->post(route('bantuan.penerima.store', $pip), ['penduduk_id' => $istri1->id]);
        $this->post(route('bantuan.penerima.store', $blt), ['penduduk_id' => $kepala2->id]);
        $this->post(route('bantuan.penerima.store', $lama), ['penduduk_id' => $kepala2->id]); // program selesai: tidak dihitung
        $this->assertSame(5, BantuanPenerima::count());

        $cek = fn (BantuanProgram $p) => BantuanSosial::periksa($p->penerima()->with(['penduduk', 'keluarga'])->get())->keyBy('penduduk_id');
        $this->assertSame(['BLT Dana Desa', 'PIP'], $cek($pkh)[$kepala1->id]->catatan['program_lain']);
        $this->assertSame([], $cek($blt)[$kepala2->id]->catatan['program_lain']);
        $this->assertSame(['BLT Dana Desa', 'Program Keluarga Harapan (PKH)'], $cek($pip)[$istri1->id]->catatan['program_lain']);

        // penerima meninggal & perwakilan keluar KK ditandai
        $kepala2->update(['status_dasar' => 'mati']);
        $istri1->update(['keluarga_id' => null]);
        $this->assertSame(['Penduduk berstatus Mati'], $cek($blt)[$kepala2->id]->catatan['masalah']);
        $this->assertSame(['Perwakilan sudah tidak tercatat di KK ini'], $cek($blt)[$istri1->id]->catatan['masalah']);

        $ring = BantuanSosial::ringkasan();
        $this->assertSame([4, 2, 1], [$ring['penerima'], $ring['masalah'], $ring['kk_ganda']]);

        $this->get(route('bantuan.index'))->assertOk()->assertSee('KK di &gt;1 Program', false);
        $this->get(route('bantuan.show', [$blt, 'tanda' => 'masalah']))->assertOk()->assertSee('Penduduk berstatus Mati')->assertSee('Kepala 2');
        $this->get(route('bantuan.show', [$pkh, 'tanda' => 'lain']))->assertOk()->assertSee('Juga: BLT Dana Desa')->assertDontSee('Juga: BLT Dana Desa, PIP'); // istri sudah keluar KK → PIP tak lagi terkait
    }

    public function test_hak_akses_dan_seeder(): void
    {
        $pkh = $this->program();
        [, $kepala] = $this->kk();
        $this->actingAs($this->buatPengguna($this->buatPeran('Pemantau', ['bantuan' => ['lihat']]), ['username' => 'pantau']));
        $this->get(route('bantuan.show', $pkh))->assertOk()->assertDontSee('Tambah Penerima');
        $this->post(route('bantuan.penerima.store', $pkh), ['penduduk_id' => $kepala->id])->assertForbidden();
        $this->get(route('bantuan.create'))->assertForbidden();
        // pencarian penduduk untuk form penerima butuh izin ubah bantuan
        $this->get(route('penduduk.cari', ['q' => 'Kepala']))->assertForbidden();

        $this->actingAs($this->admin);
        $this->get(route('penduduk.cari', ['q' => 'a', 'ada_kk' => 1]))->assertOk()->assertJsonFragment(['id' => $kepala->id]);
        $this->assertSame(['lihat'], \App\Models\HakAkses::denganIzinKeuanganBantuan(['penduduk' => ['lihat']])['bantuan']);

        BantuanPenerima::query()->delete();
        BantuanProgram::query()->delete();
        foreach (range(1, 5) as $_) {
            $this->kk();
        }
        $this->seed(BantuanSeeder::class);
        $this->assertGreaterThan(0, BantuanPenerima::count());
        $this->assertGreaterThan(0, BantuanSosial::ringkasan()['kk_ganda']);
    }
}

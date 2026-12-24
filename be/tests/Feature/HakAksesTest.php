<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\Jabatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_tampil_dengan_matriks(): void
    {
        $this->buatPeran('Operator Desa', ['penduduk' => ['lihat']]);
        $this->get(route('hak-akses.index'))->assertOk()
            ->assertSee('Super Admin')->assertSee('Operator Desa')
            ->assertSee('name="perm[penduduk][]"', false)->assertSee('name="perm[pengaduan][]"', false)
            ->assertSee('Hak akses inti, tidak dapat dihapus');
    }

    public function test_tambah_menormalkan_matriks(): void
    {
        $this->post(route('hak-akses.store'), [
            'nama' => 'Kaur Keuangan', 'status' => 'Aktif', '_modal' => 'tambah',
            'perm' => ['penduduk' => ['ubah'], 'statistik' => ['lihat']],
        ])->assertRedirect(route('hak-akses.index'))->assertSessionHas('sukses');

        $h = HakAkses::where('nama', 'Kaur Keuangan')->firstOrFail();
        $this->assertSame(['penduduk' => ['lihat', 'ubah'], 'statistik' => ['lihat']], $h->izin);
        $this->assertFalse($h->inti);
    }

    public function test_modul_atau_aksi_tidak_dikenal_ditolak(): void
    {
        $this->post(route('hak-akses.store'), ['nama' => 'X', 'status' => 'Aktif', 'perm' => ['rahasia' => ['lihat']]])
            ->assertSessionHasErrors('perm');
        $this->post(route('hak-akses.store'), ['nama' => 'Y', 'status' => 'Aktif', 'perm' => ['penduduk' => ['hancurkan']]])
            ->assertSessionHasErrors('perm.penduduk.0');
    }

    public function test_peran_inti_selalu_penuh_dan_tidak_bisa_dinonaktifkan_atau_dihapus(): void
    {
        $inti = $this->admin->hakAkses;

        $this->put(route('hak-akses.update', $inti), ['nama' => 'Super Admin', 'status' => 'Nonaktif'])
            ->assertSessionHasErrors('status');

        $this->put(route('hak-akses.update', $inti), ['nama' => 'Super Admin', 'deskripsi' => 'Penuh', 'status' => 'Aktif', 'perm' => []])
            ->assertSessionHasNoErrors();
        $this->assertSame(HakAkses::izinPenuh(), $inti->fresh()->izin);

        $this->delete(route('hak-akses.destroy', $inti))->assertSessionHasErrors('hak_akses');
        $this->assertModelExists($inti);
    }

    public function test_tidak_bisa_hapus_peran_yang_masih_dipakai(): void
    {
        $op = $this->buatPeran('Operator Desa', ['penduduk' => ['lihat']]);
        $this->buatPengguna($op, ['username' => 'siti']);
        $this->delete(route('hak-akses.destroy', $op))->assertSessionHasErrors('hak_akses');

        $kosong = $this->buatPeran('Kosong', []);
        $this->delete(route('hak-akses.destroy', $kosong))->assertRedirect(route('hak-akses.index'));
        $this->assertModelMissing($kosong);
    }

    public function test_tidak_bisa_mengunci_diri_lewat_peran_sendiri(): void
    {
        $kelola = $this->buatPeran('Pengelola', ['pengguna' => ['lihat', 'ubah'], 'penduduk' => ['lihat']]);
        $this->actingAs($this->buatPengguna($kelola, ['username' => 'pengelola']));

        $this->put(route('hak-akses.update', $kelola), ['nama' => 'Pengelola', 'status' => 'Nonaktif', 'perm' => ['pengguna' => ['lihat', 'ubah']]])
            ->assertSessionHasErrors('status');
        $this->put(route('hak-akses.update', $kelola), ['nama' => 'Pengelola', 'status' => 'Aktif', 'perm' => ['pengguna' => ['lihat']]])
            ->assertSessionHasErrors('perm');
        $this->put(route('hak-akses.update', $kelola), ['nama' => 'Pengelola', 'status' => 'Aktif', 'perm' => ['pengguna' => ['ubah'], 'penduduk' => ['lihat']]])
            ->assertSessionHasNoErrors();
        $this->assertSame(['penduduk' => ['lihat'], 'pengguna' => ['lihat', 'ubah']], $kelola->fresh()->izin);
    }

    public function test_selain_super_admin_tidak_bisa_memberi_izin_melebihi_miliknya(): void
    {
        $kelola = $this->buatPeran('Pengelola', ['pengguna' => ['lihat', 'tambah', 'ubah', 'hapus'], 'jdih' => ['lihat']]);
        $kuat = $this->buatPeran('Lebih Kuat', ['penduduk' => ['lihat', 'hapus']]);
        $this->actingAs($this->buatPengguna($kelola, ['username' => 'pengelola']));

        // Melebarkan peran sendiri & membuat peran yang lebih kuat ditolak
        $this->put(route('hak-akses.update', $kelola), ['nama' => 'Pengelola', 'status' => 'Aktif', 'perm' => HakAkses::izinPenuh()])
            ->assertSessionHasErrors('perm');
        $this->post(route('hak-akses.store'), ['nama' => 'Baru', 'status' => 'Aktif', 'perm' => ['penduduk' => ['lihat']]])
            ->assertSessionHasErrors('perm');
        // Peran yang lebih kuat dan Super Admin tidak bisa disentuh
        $this->put(route('hak-akses.update', $kuat), ['nama' => 'Lemah', 'status' => 'Nonaktif'])->assertForbidden();
        $this->delete(route('hak-akses.destroy', $kuat))->assertForbidden();
        $this->put(route('hak-akses.update', $this->admin->hak_akses_id), ['nama' => 'X', 'status' => 'Aktif'])->assertForbidden();
        $this->assertSame('Lebih Kuat', $kuat->fresh()->nama);

        // Sebatas izinnya sendiri tetap boleh
        $this->post(route('hak-akses.store'), ['nama' => 'Petugas JDIH', 'status' => 'Aktif', 'perm' => ['jdih' => ['lihat']]])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('hak_akses', ['nama' => 'Petugas JDIH']);
        $this->get(route('hak-akses.index'))->assertOk()->assertDontSee('Ubah hak akses Lebih Kuat')->assertSee('Ubah hak akses Petugas JDIH');
    }

    public function test_grup_hak_akses_berdasarkan_jabatan_bisa_dicustom(): void
    {
        $jab = Jabatan::create([
            'urutan' => 1, 'nama' => 'Kaur Keuangan', 'kode' => 'KAUR-KEU',
            'tupoksi' => 'Mengelola keuangan desa', 'status' => 'Aktif',
        ]);

        $this->post(route('hak-akses.store'), [
            'nama' => 'Kaur Keuangan Custom',
            'jabatan_id' => $jab->id,
            'deskripsi' => 'Akses khusus kaur keuangan',
            'status' => 'Aktif',
            'perm' => ['statistik' => ['ubah'], 'pengaduan' => ['lihat']],
        ])->assertRedirect(route('hak-akses.index'))->assertSessionHas('sukses');

        $h = HakAkses::where('nama', 'Kaur Keuangan Custom')->firstOrFail();
        $this->assertSame($jab->id, $h->jabatan_id);
        $this->assertSame(['pengaduan' => ['lihat'], 'statistik' => ['lihat', 'ubah']], $h->izin);

        $this->get(route('hak-akses.index'))->assertOk()
            ->assertSee('Kaur Keuangan Custom')->assertSee('KAUR-KEU');
    }
}

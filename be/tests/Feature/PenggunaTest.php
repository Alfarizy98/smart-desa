<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenggunaTest extends TestCase
{
    use RefreshDatabase;

    private HakAkses $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->operator = $this->buatPeran('Operator Desa', ['penduduk' => ['lihat', 'tambah']]);
    }

    private function input(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Siti Nurjanah', 'username' => 'siti.nurjanah', 'email' => 'siti@desa.id',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'hak_akses_id' => $this->operator->id, 'status' => 'Aktif', '_modal' => 'tambah',
        ], $ubah);
    }

    public function test_index_tampil_dan_filter(): void
    {
        $this->buatPengguna($this->operator, ['name' => 'Siti Operator', 'username' => 'siti']);
        $this->buatPengguna($this->operator, ['name' => 'Budi Nonaktif', 'username' => 'budi', 'status' => 'Nonaktif']);

        $this->get(route('pengguna.index'))->assertOk()
            ->assertSee('Siti Operator')->assertSee('@siti')->assertSee('Admin Uji')->assertSee('Anda');

        $this->get(route('pengguna.index', ['status' => 'Nonaktif']))->assertOk()
            ->assertSee('Budi Nonaktif')->assertDontSee('Siti Operator');
        $this->get(route('pengguna.index', ['hak_akses' => 'Operator Desa', 'q' => 'siti']))->assertOk()
            ->assertSee('Siti Operator')->assertDontSee('Budi Nonaktif')->assertDontSee('@uji.admin');
    }

    public function test_tambah_pengguna(): void
    {
        $this->post(route('pengguna.store'), $this->input(['username' => 'Siti.Nurjanah', 'email' => 'SITI@desa.id']))
            ->assertRedirect(route('pengguna.index'))->assertSessionHas('sukses');

        $u = User::where('username', 'siti.nurjanah')->firstOrFail();
        $this->assertSame('siti@desa.id', $u->email);
        $this->assertTrue(password_verify('rahasia123', $u->password));
        $this->assertTrue($u->boleh('penduduk', 'tambah'));
    }

    public function test_tambah_tidak_valid_membuka_popup_error(): void
    {
        $this->buatPengguna($this->operator, ['username' => 'siti.nurjanah']);

        $this->from(route('pengguna.index'))
            ->post(route('pengguna.store'), $this->input(['password_confirmation' => 'lain', 'username' => 'Siti Nurjanah!']))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHasErrors(['password', 'username']);

        $this->followingRedirects()->from(route('pengguna.index'))
            ->post(route('pengguna.store'), $this->input())
            ->assertSee('id="sdServerErrors"', false)->assertSee('"modal":"tambah"', false);
    }

    public function test_peran_nonaktif_tidak_bisa_diberikan(): void
    {
        $tamu = $this->buatPeran('Tamu', ['penduduk' => ['lihat']], 'Nonaktif');
        $this->post(route('pengguna.store'), $this->input(['hak_akses_id' => $tamu->id]))
            ->assertSessionHasErrors('hak_akses_id');
    }

    public function test_ubah_pengguna_tanpa_kata_sandi(): void
    {
        $u = $this->buatPengguna($this->operator, ['username' => 'siti']);
        $this->put(route('pengguna.update', $u), $this->input(['username' => 'siti', 'status' => 'Nonaktif']))
            ->assertSessionHasErrors('password');

        $data = $this->input(['nama' => 'Siti Baru', 'username' => 'siti', 'status' => 'Nonaktif']);
        unset($data['password'], $data['password_confirmation']);
        $this->put(route('pengguna.update', $u), $data)->assertRedirect(route('pengguna.index'));
        $this->assertSame('Siti Baru', $u->fresh()->name);
        $this->assertSame('Nonaktif', $u->fresh()->status);
    }

    public function test_tidak_bisa_mengubah_peran_dan_status_sendiri(): void
    {
        $data = ['nama' => 'Admin Uji', 'username' => 'uji.admin', 'email' => $this->admin->email,
                 'hak_akses_id' => $this->operator->id, 'status' => 'Nonaktif'];
        $this->put(route('pengguna.update', $this->admin), $data)
            ->assertSessionHasErrors(['hak_akses_id', 'status']);
        $this->assertTrue($this->admin->fresh()->isSuperAdmin());
    }

    public function test_super_admin_aktif_terakhir_dilindungi(): void
    {
        $data = ['nama' => 'Admin Uji', 'username' => 'uji.admin', 'email' => $this->admin->email,
                 'hak_akses_id' => $this->operator->id, 'status' => 'Aktif'];

        // Satu-satunya Super Admin tidak bisa menurunkan / menghapus dirinya.
        $this->put(route('pengguna.update', $this->admin), $data)->assertSessionHasErrors('hak_akses_id');
        $this->delete(route('pengguna.destroy', $this->admin))->assertSessionHasErrors('pengguna');
        $this->assertModelExists($this->admin);

        // Pengelola pengguna (bukan Super Admin) tidak boleh menyentuh Super Admin sama sekali.
        $kelola = $this->buatPeran('Pengelola', ['pengguna' => ['lihat', 'tambah', 'ubah', 'hapus'], 'penduduk' => ['lihat', 'tambah']]);
        $this->actingAs($this->buatPengguna($kelola, ['username' => 'pengelola']));
        $this->put(route('pengguna.update', $this->admin), $data)->assertForbidden();
        $this->delete(route('pengguna.destroy', $this->admin))->assertForbidden();
        $this->assertTrue($this->admin->fresh()->isSuperAdmin());

        // Super Admin lain boleh menurunkannya.
        $this->actingAs($this->buatPengguna($this->admin->hakAkses, ['username' => 'admin.dua']));
        $this->put(route('pengguna.update', $this->admin), $data)->assertSessionHasNoErrors();
        $this->assertFalse($this->admin->fresh()->isSuperAdmin());
    }

    public function test_reset_kata_sandi(): void
    {
        $u = $this->buatPengguna($this->operator, ['username' => 'siti', 'remember_token' => 'abc']);
        $this->put(route('pengguna.reset-password', $u), ['password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $this->put(route('pengguna.reset-password', $u), ['password' => 'barubaru1', 'password_confirmation' => 'barubaru1'])
            ->assertRedirect(route('pengguna.index'))->assertSessionHas('sukses');
        $this->assertTrue(password_verify('barubaru1', $u->fresh()->password));
        $this->assertNull($u->fresh()->remember_token);
    }

    public function test_hapus_pengguna_dan_tidak_bisa_hapus_diri_sendiri(): void
    {
        $u = $this->buatPengguna($this->operator, ['username' => 'siti']);
        $this->delete(route('pengguna.destroy', $u))->assertRedirect(route('pengguna.index'));
        $this->assertModelMissing($u);

        $this->delete(route('pengguna.destroy', $this->admin))->assertSessionHasErrors('pengguna');
        $this->assertModelExists($this->admin);
    }

    public function test_super_admin_dapat_atur_hak_akses_custom_pengguna_dan_reset_ke_grup(): void
    {
        $u = $this->buatPengguna($this->operator, ['username' => 'siti']);
        // Bawaan Operator Desa: hanya penduduk (lihat, tambah), bukan statistik
        $this->assertTrue($u->boleh('penduduk', 'tambah'));
        $this->assertFalse($u->boleh('statistik', 'lihat'));

        // Super Admin beri izin custom: statistik (ubah → otomatis lihat), tanpa penduduk
        $this->put(route('pengguna.hak-akses', $u), [
            'hak_akses_id' => $this->operator->id,
            'mode_izin' => 'custom',
            'perm' => ['statistik' => ['ubah']],
        ])->assertRedirect(route('pengguna.index'))->assertSessionHas('sukses');

        $u->refresh();
        $this->assertTrue($u->punyaIzinKhusus());
        $this->assertTrue($u->boleh('statistik', 'lihat'));
        $this->assertTrue($u->boleh('statistik', 'ubah'));
        $this->assertFalse($u->boleh('penduduk', 'lihat'));

        // Cek middleware benar-benar mematuhi izin custom
        $this->actingAs($u);
        $this->get(route('statistik.index'))->assertOk();
        $this->get(route('penduduk.index'))->assertForbidden();

        // Kembali sebagai Super Admin: kembalikan ke mode ikut grup
        $this->actingAs($this->admin);
        $this->put(route('pengguna.hak-akses', $u), [
            'hak_akses_id' => $this->operator->id,
            'mode_izin' => 'grup',
        ])->assertRedirect(route('pengguna.index'))->assertSessionHas('sukses');

        $u->refresh();
        $this->assertFalse($u->punyaIzinKhusus());
        $this->assertNull($u->izin_khusus);
        $this->assertTrue($u->boleh('penduduk', 'tambah'));
        $this->assertFalse($u->boleh('statistik', 'lihat'));
    }

    public function test_pengelola_tidak_bisa_naik_menjadi_atau_mengambil_alih_super_admin(): void
    {
        $kelola = $this->buatPeran('Pengelola', ['pengguna' => ['lihat', 'tambah', 'ubah', 'hapus'], 'jdih' => ['lihat']]);
        $jdih = $this->buatPeran('Petugas JDIH', ['jdih' => ['lihat']]);
        $this->buatPengguna($this->admin->hakAkses, ['username' => 'super.dua', 'name' => 'Super Dua']);
        $kuat = $this->buatPengguna($this->operator, ['username' => 'kuat', 'name' => 'Staf Kuat']);
        // Izin khusus yang lebih luas dari grupnya ikut dihitung
        $khusus = $this->buatPengguna($jdih, ['username' => 'khusus', 'izin_khusus' => ['penduduk' => ['lihat']]]);
        $this->actingAs($this->buatPengguna($kelola, ['username' => 'pengelola']));
        $sandi = ['password' => 'sandibaru99', 'password_confirmation' => 'sandibaru99'];

        foreach ([$this->admin->hak_akses_id, $this->operator->id] as $peran) {
            $this->post(route('pengguna.store'), $this->input(['hak_akses_id' => $peran]))->assertSessionHasErrors('hak_akses_id');
        }
        $this->assertDatabaseMissing('users', ['username' => 'siti.nurjanah']);

        foreach ([$this->admin, $kuat, $khusus] as $target) {
            $lama = $target->password;
            $this->put(route('pengguna.reset-password', $target), $sandi)->assertForbidden();
            $this->put(route('pengguna.update', $target), ['nama' => 'X', 'username' => 'x.y', 'email' => 'x@desa.id', 'hak_akses_id' => $jdih->id, 'status' => 'Aktif'])->assertForbidden();
            $this->delete(route('pengguna.destroy', $target))->assertForbidden();
            $this->assertSame($lama, $target->fresh()->password);
        }

        // Akun yang izinnya tidak melebihi miliknya tetap bisa dikelola, tapi tidak bisa dinaikkan
        $this->post(route('pengguna.store'), $this->input(['hak_akses_id' => $jdih->id]))->assertSessionHasNoErrors();
        $siti = User::where('username', 'siti.nurjanah')->firstOrFail();
        $ubah = ['nama' => 'Siti', 'username' => 'siti.nurjanah', 'email' => 'siti@desa.id', 'status' => 'Aktif'];
        $this->put(route('pengguna.update', $siti), $ubah + ['hak_akses_id' => $this->admin->hak_akses_id])->assertSessionHasErrors('hak_akses_id');
        $this->put(route('pengguna.update', $siti), $ubah + ['hak_akses_id' => $jdih->id])->assertSessionHasNoErrors();
        $this->put(route('pengguna.reset-password', $siti), $sandi)->assertSessionHasNoErrors();
        $this->get(route('pengguna.index'))->assertOk()
            ->assertDontSee('Reset kata sandi Staf Kuat')->assertSee('Reset kata sandi Siti');
    }

    public function test_non_super_admin_tidak_boleh_atur_hak_akses_khusus_pengguna(): void
    {
        $kelola = $this->buatPeran('Pengelola', ['pengguna' => ['lihat', 'ubah']]);
        $pengelola = $this->buatPengguna($kelola, ['username' => 'pengelola']);
        $target = $this->buatPengguna($this->operator, ['username' => 'siti']);

        $this->actingAs($pengelola)
            ->put(route('pengguna.hak-akses', $target), [
                'hak_akses_id' => $this->operator->id,
                'mode_izin' => 'custom',
                'perm' => ['statistik' => ['lihat']],
            ])->assertForbidden();
    }
}

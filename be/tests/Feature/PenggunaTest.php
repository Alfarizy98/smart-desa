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
        // Admin kedua (operator berizin penuh pengguna) mencoba menurunkan satu-satunya Super Admin.
        $kelola = $this->buatPeran('Pengelola', ['pengguna' => ['lihat', 'tambah', 'ubah', 'hapus']]);
        $pengelola = $this->buatPengguna($kelola, ['username' => 'pengelola']);
        $this->actingAs($pengelola);

        $data = ['nama' => 'Admin Uji', 'username' => 'uji.admin', 'email' => $this->admin->email,
                 'hak_akses_id' => $this->operator->id, 'status' => 'Aktif'];
        $this->put(route('pengguna.update', $this->admin), $data)->assertSessionHasErrors('hak_akses_id');
        $this->delete(route('pengguna.destroy', $this->admin))->assertSessionHasErrors('pengguna');
        $this->assertModelExists($this->admin);

        // Bila ada Super Admin lain, boleh.
        $this->buatPengguna($this->admin->hakAkses, ['username' => 'admin.dua']);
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
}

<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    private function pengguna(array $atribut = [], string $statusPeran = 'Aktif'): User
    {
        $peran = $this->buatPeran('Operator '.uniqid(), ['penduduk' => ['lihat']], $statusPeran);

        return $this->buatPengguna($peran, ['username' => 'siti', 'email' => 'siti@desa.id', 'password' => 'rahasia123'] + $atribut);
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get(route('penduduk.index'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk')->assertSee('name="username"', false);
    }

    public function test_masuk_dengan_username_lalu_kembali_ke_halaman_tujuan(): void
    {
        $u = $this->pengguna();
        $this->get(route('penduduk.index')); // simpan url intended

        $this->post(route('login.proses'), ['username' => 'SITI', 'password' => 'rahasia123'])
            ->assertRedirect(route('penduduk.index'));

        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($u->fresh()->login_terakhir);
    }

    public function test_masuk_dengan_email(): void
    {
        $u = $this->pengguna();
        $this->post(route('login.proses'), ['username' => 'siti@desa.id', 'password' => 'rahasia123'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($u);
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $this->pengguna();
        $this->from(route('login'))->post(route('login.proses'), ['username' => 'siti', 'password' => 'salah'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => 'Nama pengguna atau kata sandi salah.']);
        $this->assertGuest();
    }

    public function test_dibatasi_setelah_5_percobaan_gagal(): void
    {
        $this->pengguna();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.proses'), ['username' => 'siti', 'password' => 'salah']);
        }
        // kata sandi benar pun ditolak selama terkunci
        $this->post(route('login.proses'), ['username' => 'siti', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('username'));
        RateLimiter::clear('siti|127.0.0.1');
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $this->pengguna(['status' => 'Nonaktif']);
        $this->post(route('login.proses'), ['username' => 'siti', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['username' => 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin desa.']);
        $this->assertGuest();
    }

    public function test_peran_nonaktif_tidak_bisa_masuk(): void
    {
        $this->pengguna([], 'Nonaktif');
        $this->post(route('login.proses'), ['username' => 'siti', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akun_dinonaktifkan_saat_login_langsung_dikeluarkan(): void
    {
        $u = $this->pengguna();
        $this->actingAs($u);
        $u->update(['status' => 'Nonaktif']);

        $this->get(route('penduduk.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_keluar(): void
    {
        $this->actingAs($this->pengguna());
        $this->post(route('logout'))->assertRedirect(route('login'))->assertSessionHas('sukses', 'Anda telah keluar.');
        $this->assertGuest();
    }

    public function test_pengguna_login_tidak_bisa_buka_halaman_masuk(): void
    {
        $this->actingAs($this->pengguna());
        $this->get(route('login'))->assertRedirect(route('beranda'));
    }

    public function test_profil_dan_ganti_kata_sandi(): void
    {
        $u = $this->pengguna();
        $this->actingAs($u);

        $this->get(route('akun.edit'))->assertOk()->assertSee('Profil')->assertSee('siti@desa.id');
        $this->put(route('akun.update'), ['nama' => 'Siti N', 'email' => 'siti.n@desa.id'])
            ->assertRedirect(route('akun.edit'));
        $this->assertSame('Siti N', $u->fresh()->name);

        $this->put(route('akun.password'), ['password_lama' => 'keliru', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors(['password_lama' => 'Kata sandi lama tidak sesuai.']);

        $this->put(route('akun.password'), ['password_lama' => 'rahasia123', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertRedirect(route('akun.edit'))->assertSessionHas('sukses');
        $this->assertTrue(password_verify('baru12345', $u->fresh()->password));
    }

    public function test_seeder_menyediakan_super_admin_dummy(): void
    {
        $this->seed(\Database\Seeders\HakAksesSeeder::class);
        $this->seed(\Database\Seeders\PenggunaSeeder::class);

        $admin = User::where('username', 'andi.baso')->firstOrFail();
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue(HakAkses::where('nama', 'Super Admin')->value('inti'));

        $this->post(route('login.proses'), ['username' => 'andi.baso', 'password' => \Database\Seeders\PenggunaSeeder::KATA_SANDI_DUMMY])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($admin);
    }
}

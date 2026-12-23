<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\WargaAkun;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Pengaturan profil Layanan Mandiri: ganti PIN (kata sandi) login. */
class PengaturanWargaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    private WargaAkun $akun;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IdentitasDesaSeeder::class);
        Penduduk::create(['nama' => 'Siti Aminah', 'nik' => '3203015708900002', 'no_kk' => '3203010101100001', 'tanggal_lahir' => '1990-08-17']);
        $a = (new WargaAkun)->forceFill(['nik' => '3203015708900002', 'nama_pendaftar' => 'Siti Aminah', 'tanggal_lahir' => '1990-08-17',
            'no_hp' => '08123456789', 'diminta_at' => now(), 'sandi' => 'x']);
        $a->selesaikanPendaftaran();
        $a->forceFill(['sandi' => Hash::make('lama1234')])->save();
        $this->akun = $a->fresh();
        $this->withoutMiddleware(ThrottleRequests::class);
        RateLimiter::clear('mandiri-ganti-pin:'.$this->akun->id);
    }

    private function masuk(): void
    {
        Auth::guard('warga')->login($this->akun->fresh());
        session(['mandiri.masuk' => ['aktif' => now()->getTimestamp(), 'sidik' => $this->akun->fresh()->sidikSandi()]]);
    }

    private function ganti(array $ubah = [])
    {
        return $this->put(route('web.mandiri.pengaturan.pin'), $ubah + ['pin_lama' => 'lama1234', 'password' => 'baru5678', 'password_confirmation' => 'baru5678']);
    }

    public function test_halaman_pengaturan_dan_menu_sidebar(): void
    {
        $this->get(route('web.mandiri.pengaturan'))->assertRedirect(route('web.mandiri.masuk'));
        $this->masuk();
        $this->get(route('web.mandiri.pengaturan'))->assertOk()->assertSee('Ganti PIN login')->assertSee('PIN lama')->assertSee('Ulangi PIN baru')
            ->assertSee('0812****789')->assertDontSee('08123456789')
            ->assertSeeInOrder(['is-kini', 'Pengaturan'], false);
        $this->get(route('web.mandiri.beranda'))->assertSee(route('web.mandiri.pengaturan'));
    }

    public function test_ganti_pin_berhasil_sesi_tetap_masuk_dan_pin_baru_dipakai(): void
    {
        $this->masuk();
        $this->ganti()->assertRedirect(route('web.mandiri.pengaturan'))->assertSessionHas('sukses');
        $this->assertTrue(Hash::check('baru5678', $this->akun->fresh()->sandi));
        // Sesi ini tetap masuk (sidik diperbarui)
        $this->get(route('web.mandiri.beranda'))->assertOk();

        Auth::guard('warga')->logout();
        $this->post(route('web.mandiri.masuk.proses'), ['nik' => $this->akun->nik, 'password' => 'lama1234'])->assertSessionHasErrors('nik');
        $this->post(route('web.mandiri.masuk.proses'), ['nik' => $this->akun->nik, 'password' => 'baru5678'])->assertSessionHasNoErrors();
    }

    public function test_perangkat_lain_keluar_setelah_pin_diganti(): void
    {
        $this->masuk();
        $sidikLama = session('mandiri.masuk.sidik');
        $this->akun->fresh()->gantiSandi('lain9999');      // seolah diganti dari perangkat lain
        session(['mandiri.masuk.sidik' => $sidikLama]);
        Auth::guard('warga')->setUser($this->akun->fresh()); // permintaan baru memuat akun dari database
        $this->get(route('web.mandiri.pengaturan'))->assertRedirect(route('web.mandiri.masuk'));
    }

    public function test_validasi_pin(): void
    {
        $this->masuk();
        $this->ganti(['pin_lama' => 'salah999'])->assertSessionHasErrors('pin_lama');
        $this->ganti(['password' => 'pendek1', 'password_confirmation' => 'pendek1'])->assertSessionHasErrors('password');
        $this->ganti(['password' => '12345678', 'password_confirmation' => '12345678'])->assertSessionHasErrors('password');
        $this->ganti(['password_confirmation' => 'beda5678'])->assertSessionHasErrors('password');
        $this->ganti(['password' => 'lama1234', 'password_confirmation' => 'lama1234'])->assertSessionHasErrors('password');
        $this->ganti(['password' => 'a08123456789', 'password_confirmation' => 'a08123456789'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('lama1234', $this->akun->fresh()->sandi));
    }

    public function test_pin_lama_salah_berulang_dikunci_sementara(): void
    {
        $this->masuk();
        for ($i = 0; $i < 5; $i++) {
            $this->ganti(['pin_lama' => 'salah'.$i.'99']);
        }
        $this->ganti()->assertSessionHasErrors(['pin_lama' => 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.']);
        $this->assertTrue(Hash::check('lama1234', $this->akun->fresh()->sandi));
    }
}

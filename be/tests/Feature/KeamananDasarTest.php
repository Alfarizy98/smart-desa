<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\HakAksesSeeder;
use Database\Seeders\PenggunaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Header keamanan, batas login per IP, dan sandi akun seeder di produksi. */
class KeamananDasarTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_membawa_header_keamanan(): void
    {
        $this->get(route('web.beranda'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_mencoba_banyak_nama_pengguna_dari_satu_ip_ditahan(): void
    {
        Auth::logout();
        for ($i = 1; $i <= 20; $i++) {
            $this->post(route('login.proses'), ['username' => "tebak{$i}", 'password' => 'salah'])->assertSessionHasErrors('username');
            $this->assertStringNotContainsString('Terlalu banyak', session('errors')->first('username'));
        }

        $this->post(route('login.proses'), ['username' => 'tebak21', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('username'));
    }

    public function test_seeder_di_produksi_tidak_memakai_sandi_dummy(): void
    {
        $this->seed(HakAksesSeeder::class);
        $this->app->detectEnvironment(fn () => 'production');

        (new PenggunaSeeder)->run();

        $sandi = User::where('username', 'andi.baso')->value('password');
        $this->assertFalse(Hash::check(PenggunaSeeder::KATA_SANDI_DUMMY, $sandi));
    }
}

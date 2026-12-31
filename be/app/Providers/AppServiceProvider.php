<?php

namespace App\Providers;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Ganti dengan pengirim WhatsApp/email asli bila sudah tersedia
        $this->app->bind(\App\Contracts\PengirimPesan::class, \App\Support\PesanLewatPetugas::class);
    }

    public function boot(): void
    {
        // <script @nonce>: tanda agar skrip inline/CDN diizinkan CSP (lihat HeaderKeamanan)
        Blade::directive('nonce', fn () => 'nonce="<?php echo e(\\Illuminate\\Support\\Facades\\Vite::cspNonce()); ?>"');

        // Ability "modul.aksi" (mis. @can('penduduk.tambah')) → matriks hak akses pengguna.
        Gate::before(function ($user, string $ability) {
            if (! $user instanceof User) {
                return false; // akun warga tidak pernah punya izin admin
            }
            [$modul, $aksi] = array_pad(explode('.', $ability, 2), 2, 'lihat');

            return isset(HakAkses::daftarModul()[$modul]) ? $user->boleh($modul, $aksi) : null;
        });

        // Form publik tanpa login: rem spam & tebak-tebakan. Batas per jam dibuat longgar
        // karena satu alamat IP bisa dipakai banyak warga (Wi-Fi balai desa, operator seluler).
        RateLimiter::for('layanan-publik', function (Request $request) {
            $penuh = fn () => back()->withInput($request->except(['_token', 'lampiran', 'password', 'password_confirmation', 'pin', 'pin_lama', 'pin_confirmation', 'passphrase', 'passphrase_tte', 'passphrase_tte_confirmation', 'passphrase_lama', 'otp']))
                ->with('gagal', 'Terlalu banyak percobaan. Tunggu beberapa menit, lalu coba lagi.');

            return [
                Limit::perMinute(8)->by('layanan-menit:'.$request->ip())->response($penuh),
                Limit::perHour(60)->by('layanan-jam:'.$request->ip())->response($penuh),
            ];
        });
    }
}

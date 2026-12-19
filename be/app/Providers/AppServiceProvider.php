<?php

namespace App\Providers;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Ability "modul.aksi" (mis. @can('penduduk.tambah')) → matriks hak akses pengguna.
        Gate::before(function (User $user, string $ability) {
            [$modul, $aksi] = array_pad(explode('.', $ability, 2), 2, 'lihat');

            return isset(HakAkses::daftarModul()[$modul]) ? $user->boleh($modul, $aksi) : null;
        });
    }
}

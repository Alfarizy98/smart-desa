<?php

namespace App\Http\Middleware;

use App\Support\PetaIzin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wajib setelah `auth`. (1) Akun/peran yang dinonaktifkan saat sedang login
 * langsung dikeluarkan. (2) Route dicek ke matriks hak akses (PetaIzin).
 */
class CekIzin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->bisaMasuk()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => 'Akun atau hak akses Anda telah dinonaktifkan. Hubungi Super Admin.',
            ]);
        }

        $route = $request->route();
        if (in_array($route->getName(), PetaIzin::UMUM, true)) {
            return $next($request);
        }

        foreach (PetaIzin::SALAH_SATU[$route->getName()] ?? [] as $izin) {
            if ($user->boleh(...explode('.', $izin))) {
                return $next($request);
            }
        }

        $peta = PetaIzin::untuk($route);
        if (! $peta) {
            abort(403, 'Halaman ini belum terdaftar di matriks hak akses.');
        }
        [$modul, $aksi] = $peta;
        if (! $user->boleh($modul, $aksi)) {
            abort(403, PetaIzin::pesanDitolak($modul, $aksi));
        }

        return $next($request);
    }
}

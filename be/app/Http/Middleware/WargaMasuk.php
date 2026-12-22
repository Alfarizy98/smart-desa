<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman Layanan Mandiri yang wajib masuk. Tidak memakai `auth:warga` karena itu mengganti
 * guard bawaan, sehingga kode lain yang memanggil auth()->user() mengira warga adalah admin.
 * Setiap permintaan memeriksa ulang: akun aktif, penduduk hidup, PIN belum diganti, tidak menganggur.
 */
class WargaMasuk
{
    public const MENIT_DIAM = 15;

    public function handle(Request $request, Closure $next): Response
    {
        $akun = Auth::guard('warga')->user();
        if (! $akun) {
            return redirect()->route('web.mandiri');
        }

        $s = $request->session()->get('mandiri.masuk', []);
        $diam = ($s['aktif'] ?? 0) < now()->subMinutes(self::MENIT_DIAM)->getTimestamp();
        if ($diam || ! $akun->bisaMasuk() || ! hash_equals($akun->sidikPin(), $s['sidik'] ?? '')) {
            self::keluarkan($request);

            return redirect()->route('web.mandiri')->with('gagal', $diam
                ? 'Anda keluar otomatis karena tidak ada aktivitas. Silakan masuk lagi.'
                : 'Sesi Anda sudah berakhir. Silakan masuk lagi, atau hubungi kantor desa.');
        }
        $request->session()->put('mandiri.masuk.aktif', now()->getTimestamp());

        $respons = $next($request);
        $respons->headers->set('Cache-Control', 'no-store, private'); // tombol "kembali" tidak menampilkan data lagi

        return $respons;
    }

    /** Keluar dari guard warga saja; sesi admin di peramban yang sama tidak ikut terhapus. */
    public static function keluarkan(Request $request): void
    {
        Auth::guard('warga')->logout();
        $request->session()->forget('mandiri');
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();
    }
}

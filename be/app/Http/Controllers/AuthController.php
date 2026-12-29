<?php

namespace App\Http\Controllers;

use App\Models\PengaturanSistem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Masuk/keluar. Masuk dengan username (atau email) + kata sandi.
 * Dibatasi 5 percobaan gagal per menit per username+IP, dan 20 per IP. Akun/peran Nonaktif
 * baru diberi tahu SETELAH kata sandinya terbukti benar (tidak membocorkan akun).
 */
class AuthController extends Controller
{
    private const MAKS_PERCOBAAN = 5;

    public function form(): View
    {
        return view('auth.login');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Nama pengguna dan kata sandi wajib diisi.',
            'password.required' => 'Nama pengguna dan kata sandi wajib diisi.',
        ]);
        // Username & email disimpan huruf kecil (PenggunaRequest) → masukan dinormalkan juga.
        $data['username'] = Str::lower(trim($data['username']));

        $sistem = PengaturanSistem::ambil();
        $maksPercobaan = max(3, (int) ($sistem->maks_percobaan_login ?: self::MAKS_PERCOBAAN));
        $detikKunci = max(60, (int) ($sistem->durasi_kunci_menit ?: 1) * 60);

        $kunci = $data['username'].'|'.$request->ip();
        // Batas kedua per IP: menahan percobaan yang berganti-ganti nama pengguna. Dibuat lebih longgar
        // karena komputer di kantor desa bisa berbagi satu alamat IP.
        $kunciIp = 'masuk-ip|'.$request->ip();
        $maksPerIp = max(20, $maksPercobaan * 4);
        $penuh = RateLimiter::tooManyAttempts($kunci, $maksPercobaan) ? $kunci
            : (RateLimiter::tooManyAttempts($kunciIp, $maksPerIp) ? $kunciIp : null);
        if ($penuh) {
            $detik = RateLimiter::availableIn($penuh);
            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
            ]);
        }

        $kolom = str_contains($data['username'], '@') ? 'email' : 'username';
        if (! Auth::validate([$kolom => $data['username'], 'password' => $data['password']])) {
            RateLimiter::hit($kunci, $detikKunci);
            RateLimiter::hit($kunciIp, $detikKunci);
            throw ValidationException::withMessages(['username' => 'Nama pengguna atau kata sandi salah.']);
        }

        /** @var User $user */
        $user = User::where($kolom, $data['username'])->firstOrFail();
        if (! $user->bisaMasuk()) {
            throw ValidationException::withMessages([
                'username' => 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin desa.',
            ]);
        }

        RateLimiter::clear($kunci);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['login_terakhir' => now()])->save();

        return redirect()->intended(route('beranda'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda telah keluar.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Middleware\WargaMasuk;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Models\WargaAkun;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Layanan Mandiri warga: masuk (NIK + PIN), daftar 3 langkah (NIK → data diri → ajukan
 * kode OTP), dan aktivasi. Kode OTP muncul di dasbor admin; petugas memeriksa identitas
 * lalu meneruskannya ke warga, jadi petugaslah yang menentukan akun boleh aktif.
 *
 * Pesan gagal sengaja seragam agar halaman ini tidak bisa dipakai menebak NIK terdaftar.
 */
class WebMandiriController extends Controller
{
    private const HP = '/^(\+62|0)8\d{7,12}$/';

    /* ---------------------------------------------------------------- masuk */

    public function masuk(): View|RedirectResponse
    {
        return Auth::guard('warga')->check() ? redirect()->route('web.mandiri.beranda') : view('web.mandiri.masuk');
    }

    public function prosesMasuk(Request $request): RedirectResponse
    {
        $d = $request->validate(['nik' => ['required', 'digits:16'], 'pin' => ['required', 'digits:6']], [], ['nik' => 'NIK', 'pin' => 'PIN']);

        // Dihitung per NIK walau NIK tidak terdaftar → pesan terkunci tidak membocorkan apa pun
        $kunci = 'mandiri-masuk:'.$d['nik'];
        if (RateLimiter::hit($kunci, 15 * 60) > 5) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));
            throw ValidationException::withMessages(['nik' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit."]);
        }

        $akun = WargaAkun::cariNik($d['nik']);
        // Hash tetap dihitung bila akun tidak ada, supaya lama respons tidak membedakan
        $benar = Hash::check($d['pin'], $akun?->pin ?? self::hashPembanding());
        if (! $akun?->pin || ! $benar) {
            if ($akun && ! $akun->pinTerkunci()) {
                $akun->increment('pin_gagal');
            }
            throw ValidationException::withMessages(['nik' => 'NIK atau PIN salah.']);
        }
        if ($akun->pinTerkunci()) {
            throw ValidationException::withMessages(['nik' => 'Akun terkunci karena terlalu banyak salah PIN. Minta kode baru ke petugas desa untuk membuat PIN lagi.']);
        }
        if (! $akun->bisaMasuk()) {
            throw ValidationException::withMessages(['nik' => 'Akun ini tidak dapat digunakan. Hubungi kantor desa.']);
        }

        RateLimiter::clear($kunci);
        $this->loginkan($request, $akun);

        return redirect()->route('web.mandiri.beranda');
    }

    public function keluar(Request $request): RedirectResponse
    {
        WargaMasuk::keluarkan($request);

        return redirect()->route('web.mandiri')->with('sukses', 'Anda sudah keluar.');
    }

    /* ------------------------------------------------- daftar: 1 NIK */

    public function daftar(): View
    {
        return view('web.mandiri.daftar-nik', ['nik' => session('mandiri.daftar.nik')]);
    }

    public function simpanNik(Request $request): RedirectResponse
    {
        $d = $request->validate(['nik' => ['required', 'digits:16']], [], ['nik' => 'NIK']);
        // NIK belum diperiksa di sini; hasilnya baru diketahui bersama data diri
        session(['mandiri.daftar' => ['nik' => $d['nik']]]);

        return redirect()->route('web.mandiri.data');
    }

    /* ------------------------------------------------- daftar: 2 data diri */

    public function dataDiri(): View|RedirectResponse
    {
        $d = session('mandiri.daftar');

        return empty($d['nik']) ? redirect()->route('web.mandiri.daftar') : view('web.mandiri.daftar-data', ['d' => $d]);
    }

    public function simpanDataDiri(Request $request): RedirectResponse
    {
        $nik = session('mandiri.daftar.nik');
        if (! $nik) {
            return redirect()->route('web.mandiri.daftar');
        }
        $request->merge(['no_hp' => preg_replace('/[\s\-]/', '', (string) $request->input('no_hp'))]);
        $d = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tanggal_lahir' => ['required', 'date_format:d/m/Y', 'before:today'],
            'no_kk' => ['required', 'digits:16'],
            'no_hp' => ['required', 'regex:'.self::HP],
        ], ['no_hp.regex' => 'No. HP harus nomor seluler Indonesia (08… / +628…).', 'tanggal_lahir.date_format' => 'Tulis tanggal lahir seperti 17/08/1990 (tanggal/bulan/tahun).'],
            ['nama' => 'nama lengkap', 'tanggal_lahir' => 'tanggal lahir', 'no_kk' => 'No. KK', 'no_hp' => 'no. HP']);

        $penduduk = Penduduk::semua()->where('nik', $nik)->where('no_kk', $d['no_kk'])
            ->whereDate('tanggal_lahir', Carbon::createFromFormat('d/m/Y', $d['tanggal_lahir'])->toDateString())->where('status_dasar', 'hidup')->first();
        if (! $penduduk) {
            return back()->withInput()->with('gagal', 'NIK, No. KK, dan tanggal lahir tidak cocok dengan data desa. Periksa kembali, atau hubungi kantor desa bila data Anda belum terdaftar.');
        }
        if ($penduduk->umur < Penduduk::UMUR_PEMILIH && $penduduk->status_kawin === 'Belum Kawin') {
            return back()->withInput()->with('gagal', 'Akun hanya untuk warga berusia 17 tahun ke atas. Untuk anak, ajukan lewat orang tua di kantor desa.');
        }
        if ($r = $this->tolakBilaPunyaAkun(WargaAkun::where('penduduk_id', $penduduk->id)->first())) {
            return $r;
        }

        session(['mandiri.daftar' => ['nik' => $nik, 'penduduk_id' => $penduduk->id] + $d]);

        return redirect()->route('web.mandiri.kode');
    }

    /* ------------------------------------------------- daftar: 3 ajukan OTP */

    public function kode(): View|RedirectResponse
    {
        $d = session('mandiri.daftar');

        return empty($d['penduduk_id']) ? redirect()->route('web.mandiri.daftar') : view('web.mandiri.daftar-kode', ['d' => $d]);
    }

    public function ajukanKode(): RedirectResponse
    {
        $d = session('mandiri.daftar');
        if (empty($d['penduduk_id'])) {
            return redirect()->route('web.mandiri.daftar');
        }
        if (RateLimiter::hit('mandiri-otp:'.$d['penduduk_id'], 24 * 3600) > 5) {
            return back()->with('gagal', 'Permintaan kode sudah terlalu sering hari ini. Hubungi kantor desa.');
        }

        $akun = WargaAkun::where('penduduk_id', $d['penduduk_id'])->first();
        if ($r = $this->tolakBilaPunyaAkun($akun)) {
            return $r;
        }
        $this->simpanAman(function () use ($d, $akun) {
            $akun ??= new WargaAkun(['penduduk_id' => $d['penduduk_id']]);
            $gantiHp = $akun->no_hp !== $d['no_hp'];
            $akun->forceFill(['nama_pendaftar' => $d['nama'], 'no_hp' => $d['no_hp'], 'status' => WargaAkun::MENUNGGU, 'diminta_at' => now()]);
            // Kode yang masih berlaku dipakai terus, kecuali no. HP-nya berganti
            $gantiHp || ! $akun->otpBerlaku() ? $akun->buatOtp() : $akun->save();
        }, 'pendaftaran');

        session()->forget('mandiri.daftar');
        session(['mandiri.nik' => $d['nik']]);

        return redirect()->route('web.mandiri.aktivasi')->with('terkirim', true);
    }

    private function tolakBilaPunyaAkun(?WargaAkun $akun): ?RedirectResponse
    {
        $pesan = match ($akun?->status) {
            WargaAkun::AKTIF => 'NIK ini sudah punya akun. Silakan masuk dengan PIN Anda.',
            WargaAkun::DIBLOKIR => 'Akun untuk NIK ini diblokir. Hubungi kantor desa.',
            default => null,
        };

        return $pesan ? redirect()->route('web.mandiri')->with('gagal', $pesan) : null;
    }

    /* ------------------------------------------------------------- aktivasi */

    /** Dibuka juga oleh warga yang lupa PIN, setelah petugas membuatkan kode baru. */
    public function aktivasi(): View
    {
        return view('web.mandiri.aktivasi', ['nik' => session('mandiri.nik')]);
    }

    public function prosesAktivasi(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'nik' => ['required', 'digits:16'],
            'otp' => ['required', 'digits:6'],
            'pin' => ['required', 'digits:6', 'confirmed', function (string $a, mixed $v, Closure $gagal) use ($request) {
                if (self::pinLemah((string) $v, (string) $request->input('nik'))) {
                    $gagal('PIN terlalu mudah ditebak. Hindari angka berulang, berurutan, tanggal lahir, atau potongan NIK.');
                }
            }],
        ], ['pin.confirmed' => 'Ulangi PIN dengan angka yang sama.'], ['nik' => 'NIK', 'otp' => 'kode OTP', 'pin' => 'PIN']);

        $akun = WargaAkun::cariNik($d['nik']);
        $boleh = $akun && in_array($akun->status, [WargaAkun::MENUNGGU, WargaAkun::AKTIF], true) && $akun->penduduk->status_dasar === 'hidup';
        if (! $boleh || ! $akun->cocokkanOtp($d['otp'])) {
            throw ValidationException::withMessages(['otp' => 'Kode OTP salah atau sudah tidak berlaku. Setelah 5 kali salah, kode hangus dan Anda perlu meminta kode baru ke petugas desa.']);
        }

        $this->simpanAman(fn () => $akun->aktifkan($d['pin']), 'akun');
        RateLimiter::clear('mandiri-masuk:'.$d['nik']);
        $this->loginkan($request, $akun);

        return redirect()->route('web.mandiri.beranda')->with('sukses', 'Akun Anda aktif. Mulai sekarang, masuk dengan NIK dan PIN ini.');
    }

    /** PIN berulang/berurutan, potongan NIK, atau tanggal lahir (diambil dari NIK; perempuan: tanggal + 40). */
    public static function pinLemah(string $pin, string $nik): bool
    {
        $tgl = (int) substr($nik, 6, 2);
        $hari = sprintf('%02d', $tgl > 40 ? $tgl - 40 : $tgl);
        [$bln, $thn] = [substr($nik, 8, 2), substr($nik, 10, 2)];

        return preg_match('/^(\d)\1{5}$|^(\d{2})\2{2}$|^(\d{3})\3$/', $pin)
            || str_contains('01234567890', $pin) || str_contains('09876543210', $pin)
            || str_contains($nik, $pin)
            || in_array($pin, [$hari.$bln.$thn, $thn.$bln.$hari, $bln.$hari.$thn], true);
    }

    /* -------------------------------------------------------- beranda warga */

    public function beranda(): View
    {
        $akun = Auth::guard('warga')->user();

        return view('web.mandiri.beranda', [
            'akun' => $akun,
            'penduduk' => $akun->penduduk,
            'permohonan' => PermohonanSurat::where('penduduk_id', $akun->penduduk_id)->latest('tanggal_kirim')->limit(10)->get(),
        ]);
    }

    private function loginkan(Request $request, WargaAkun $akun): void
    {
        $akun->forceFill(['pin_gagal' => 0, 'login_terakhir' => now()])->save();
        Auth::guard('warga')->login($akun); // session id ikut diganti (cegah session fixation)
        $request->session()->forget('mandiri');
        $request->session()->put('mandiri.masuk', ['aktif' => now()->getTimestamp(), 'sidik' => $akun->sidikPin()]);
    }

    private static function hashPembanding(): string
    {
        return cache()->rememberForever('mandiri:hash-pembanding', fn () => Hash::make(bin2hex(random_bytes(16))));
    }
}

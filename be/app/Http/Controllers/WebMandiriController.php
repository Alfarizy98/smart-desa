<?php

namespace App\Http\Controllers;

use App\Http\Middleware\WargaMasuk;
use App\Models\IdentitasDesa;
use App\Models\Keluarga;
use App\Models\PengajuanData;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Models\WargaAkun;
use App\Support\BerkasPrivat;
use App\Support\NomorUnik;
use App\Support\PesanWarga;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Layanan Mandiri warga: landing, daftar (NIK → data diri → OTP), masuk, lupa kata sandi, dashboard.
 * Pengajuan surat ada di WebMandiriSuratController.
 *
 * Kata sandi sudah dibuat saat mendaftar, jadi OTP pendaftaran hanya diterima dari sesi yang
 * mendaftar atau yang tahu kata sandinya (lewat Masuk). Tanpa itu, orang lain bisa menimpa
 * pendaftaran dengan kata sandinya lalu menunggu pemilik HP memasukkan OTP.
 */
class WebMandiriController extends Controller
{
    private const HP = '/^(\+62|62|0)8\d{7,12}$/';

    private const OTP_SEHARI = 5;

    /** Batas isian yang tidak cocok per NIK per hari, supaya data desa tidak bisa ditebak-tebak. */
    private const COCOK_SEHARI = 5;

    /** Isian tidak cocok ke berapa sampai warga boleh meminta petugas mencocokkan. */
    private const COCOK_AJUKAN = 3;

    /** Tautan "Layanan Mandiri" (menu situs) langsung ke halaman masuk; yang sudah masuk ke beranda akunnya. */
    public function landing(): RedirectResponse
    {
        return redirect()->route(Auth::guard('warga')->check() ? 'web.mandiri.beranda' : 'web.mandiri.masuk');
    }

    /* ---------------------------------------------------------------- masuk */

    public function masuk(): View|RedirectResponse
    {
        return Auth::guard('warga')->check() ? redirect()->route('web.mandiri.beranda') : view('web.mandiri.masuk');
    }

    public function prosesMasuk(Request $request): RedirectResponse
    {
        $request->merge(['nik' => preg_replace('/\s+/', '', (string) $request->input('nik'))]);
        $d = $request->validate(['nik' => ['required', 'digits:16'], 'password' => ['required', 'string', 'max:72']],
            ['nik.digits' => 'NIK harus 16 digit angka sesuai KTP.', 'password.required' => 'Masukkan PIN Anda.'], ['nik' => 'NIK', 'password' => 'PIN']);
        $akun = WargaAkun::where('nik', $d['nik'])->first();

        // Dihitung per akun (NIK & no. HP satu hitungan), juga untuk yang tidak terdaftar → pesan terkunci seragam
        $kunci = 'mandiri-masuk:'.($akun->nik ?? preg_replace('/\D/', '', $d['nik']));
        if (RateLimiter::hit($kunci, 15 * 60) > 5) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));
            throw ValidationException::withMessages(['nik' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit."]);
        }
        // Hash tetap dihitung bila akun tidak ada, supaya lama respons tidak membedakan
        if (! Hash::check($d['password'], $akun?->sandi ?? self::hashPembanding()) || ! $akun?->sandi) {
            throw ValidationException::withMessages(['nik' => 'NIK atau PIN salah.']);
        }
        RateLimiter::clear($kunci);

        if (! $akun->terdaftar() && $akun->status !== WargaAkun::DIBLOKIR) {
            $this->ingatPendaftaran($akun);

            return redirect()->route('web.mandiri.kode');
        }
        if (! $akun->bisaMasuk()) {
            throw ValidationException::withMessages(['nik' => 'Akun ini tidak dapat digunakan. Hubungi kantor desa.']);
        }
        $this->loginkan($request, $akun);
        // Akun lama bersandi format lama: tetap bisa masuk, lalu diminta ganti ke PIN 6 digit
        if (! preg_match('/^\d{6}$/', $d['password'])) {
            session(['mandiri.perlu_pin' => true]);
        }

        return redirect()->route('web.mandiri.beranda');
    }

    public function keluar(Request $request): RedirectResponse
    {
        WargaMasuk::keluarkan($request);

        return redirect()->route('web.mandiri.masuk')->with('sukses', 'Anda sudah keluar.');
    }

    /* ------------------------------------------------- daftar: 1 NIK */

    public function daftar(): View
    {
        return view('web.mandiri.daftar-nik', ['nik' => session('mandiri.daftar.nik')]);
    }

    public function simpanNik(Request $request): RedirectResponse
    {
        $nik = $request->validate(['nik' => ['required', 'digits:16']], [], ['nik' => 'NIK'])['nik'];
        if (! self::tanggalDariNik($nik)) {
            throw ValidationException::withMessages(['nik' => 'Format NIK salah: angka ke-7 sampai ke-12 bukan tanggal lahir yang benar. Periksa kembali KTP Anda.']);
        }
        $this->pastikanNikBebas($nik);
        session(['mandiri.daftar' => ['nik' => $nik]]);

        return redirect()->route('web.mandiri.data');
    }

    /** "ddmmyy" dari digit 7–12 NIK (perempuan: tanggal + 40), atau null bila bukan tanggal. */
    public static function tanggalDariNik(string $nik): ?string
    {
        [$h, $b, $t] = array_map('intval', [substr($nik, 6, 2), substr($nik, 8, 2), substr($nik, 10, 2)]);
        $h = $h > 40 ? $h - 40 : $h;

        // Abad tidak tertulis di NIK; 2000 dipakai agar 29 Februari tahun kabisat apa pun lolos di sini
        return checkdate($b, $h, 2000) ? sprintf('%02d%02d%02d', $h, $b, $t) : null;
    }

    private function pastikanNikBebas(string $nik): void
    {
        $akun = WargaAkun::where('nik', $nik)->first();
        if ($akun && ! $akun->bolehDitimpa()) {
            throw ValidationException::withMessages(['nik' => $akun->status === WargaAkun::DIBLOKIR
                ? 'NIK ini tidak dapat didaftarkan. Hubungi kantor desa.'
                : 'NIK sudah terdaftar. Silakan masuk, atau gunakan Lupa PIN.']);
        }
    }

    /* ------------------------------------------------- daftar: 2 data diri */

    public function dataDiri(): View|RedirectResponse
    {
        $nik = session('mandiri.daftar.nik');

        return $nik ? view('web.mandiri.daftar-data', ['nik' => $nik]) : redirect()->route('web.mandiri.daftar');
    }

    public function simpanDataDiri(Request $request): RedirectResponse
    {
        $nik = session('mandiri.daftar.nik');
        if (! $nik) {
            return redirect()->route('web.mandiri.daftar');
        }
        $request->merge([
            'no_hp' => preg_replace('/[\s\-]/', '', (string) $request->input('no_hp')),
            'email' => mb_strtolower(trim((string) $request->input('email'))) ?: null,
        ]);
        $d = $request->validate([
            'no_kk' => ['required', 'digits:16'],
            'nama' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date_format:d/m/Y', 'before:today'],
            'no_hp' => ['required', 'regex:'.self::HP],
            'kanal' => ['required', Rule::in(['hp', 'email'])],
            'email' => ['required', 'email', 'max:150'],
            'password' => WargaAkun::aturanPin(),
            'setuju' => ['accepted'],
        ], [
            'no_hp.regex' => 'No. HP harus nomor seluler Indonesia (08… / +628…).',
            'tanggal_lahir.date_format' => 'Tulis tanggal lahir seperti 17/08/1990 (tanggal/bulan/tahun).',
            'password.confirmed' => 'Ulangi PIN dengan isian yang sama.',
            'password.digits' => 'PIN harus 6 digit angka.',
            'setuju.accepted' => 'Centang persetujuan ini untuk melanjutkan.',
        ], ['no_kk' => 'No. KK', 'nama' => 'nama lengkap', 'tempat_lahir' => 'tempat lahir', 'tanggal_lahir' => 'tanggal lahir', 'no_hp' => 'no. HP', 'password' => 'PIN']);

        $lahir = Carbon::createFromFormat('!d/m/Y', $d['tanggal_lahir']);
        $hp = WargaAkun::hpBaku($d['no_hp']);
        $salah = array_filter([
            'tanggal_lahir' => $lahir->format('dmy') !== self::tanggalDariNik($nik) ? 'Tanggal lahir tidak sesuai dengan NIK. Periksa keduanya di KTP.' : null,
            'no_hp' => $this->kontakDipakai('no_hp', $hp, $nik) ? 'No. HP ini sudah dipakai akun lain.' : null,
            'email' => $this->kontakDipakai('email', $d['email'], $nik) ? 'Email ini sudah dipakai akun lain.' : null,
            'password' => WargaAkun::pinLemah($d['password'], $nik, $hp),
        ]);
        if ($salah) {
            throw ValidationException::withMessages($salah);
        }
        if ($lahir->age < Penduduk::UMUR_PEMILIH && ! Penduduk::semua()->where('nik', $nik)->whereDate('tanggal_lahir', $lahir->toDateString())
            ->where('status_dasar', 'hidup')->whereNotNull('status_kawin')->where('status_kawin', '!=', 'Belum Kawin')->exists()) {
            throw ValidationException::withMessages(['tanggal_lahir' => 'Akun hanya untuk warga berusia 17 tahun ke atas. Surat untuk anak diajukan lewat akun orang tua.']);
        }
        $this->pastikanNikBebas($nik);
        $isian = [
            'no_kk' => $d['no_kk'], 'nama_pendaftar' => trim($d['nama']), 'tempat_lahir' => trim($d['tempat_lahir']), 'tanggal_lahir' => $lahir->toDateString(),
            'no_hp' => $hp, 'email' => $d['email'], 'kanal' => $d['kanal'], 'sandi' => Hash::make($d['password']),
        ];

        if (! $this->cocokDenganDataDesa($nik, $isian)) {
            if (RateLimiter::hit('mandiri-cocok:'.$nik, 24 * 3600) > self::COCOK_SEHARI) {
                throw ValidationException::withMessages(['otp' => 'Data tidak cocok sudah terlalu sering untuk NIK ini. Coba lagi besok, atau datang ke kantor desa membawa KTP dan KK.']);
            }
            session()->forget(['mandiri.ajuan', 'mandiri.belum_ada']);
            $kembali = redirect()->route('web.mandiri.data')->withInput($request->except('password', 'password_confirmation'));
            if (! $this->adaDiDataDesa($nik, $isian)) {
                session(['mandiri.belum_ada' => ['nik' => $nik, 'no_kk' => $isian['no_kk'], 'nama' => $isian['nama_pendaftar']]]);

                return $kembali->with('belum_ada', true);
            }
            session(['mandiri.gagal' => $gagal = session('mandiri.gagal', 0) + 1]);
            if ($gagal >= self::COCOK_AJUKAN) {
                session(['mandiri.ajuan' => ['nik' => $nik] + $isian]);
            }

            return $kembali->with('tidak_cocok', true);
        }

        $this->batasiOtp($nik);
        $akun = $this->simpanAman(function () use ($nik, $isian) {
            $a = $this->isiPendaftaran($nik, $isian);
            $a->buatOtp(WargaAkun::OTP_DAFTAR);

            return $a;
        }, 'pendaftaran');

        session()->forget(['mandiri.daftar', 'mandiri.ajuan', 'mandiri.belum_ada', 'mandiri.gagal']);
        $this->ingatPendaftaran($akun);

        return redirect()->route('web.mandiri.kode');
    }

    /** Data tidak cocok: simpan tanpa OTP sebagai pengajuan verifikasi ke petugas. */
    public function ajukanDaftar(Request $request): RedirectResponse
    {
        $isian = session('mandiri.ajuan');
        if (! $isian || $isian['nik'] !== session('mandiri.daftar.nik')) {
            return redirect()->route('web.mandiri.daftar');
        }
        $nik = $isian['nik'];
        unset($isian['nik']);
        $this->pastikanNikBebas($nik);
        if ($this->kontakDipakai('no_hp', $isian['no_hp'], $nik) || $this->kontakDipakai('email', $isian['email'], $nik)) {
            return redirect()->route('web.mandiri.data')->withErrors(['no_hp' => 'No. HP atau email ini sudah dipakai akun lain.']);
        }
        $akun = $this->simpanAman(function () use ($nik, $isian) {
            $a = $this->isiPendaftaran($nik, $isian);
            $a->forceFill(['verifikasi_diajukan_at' => now(), 'diminta_at' => now(), 'otp' => null, 'otp_kedaluwarsa' => null, 'otp_tujuan' => null])->save();

            return $a;
        }, 'pengajuan verifikasi');

        session()->forget(['mandiri.daftar', 'mandiri.ajuan', 'mandiri.belum_ada', 'mandiri.gagal']);
        $this->loginkan($request, $akun);

        return redirect()->route('web.mandiri.beranda')->with('sukses', 'Pengajuan verifikasi sudah dikirim ke petugas.');
    }

    /** Data belum ada: simpan foto KK & no. HP untuk diinput petugas. Tidak membuat akun. */
    public function kirimDataBaru(Request $request): RedirectResponse
    {
        $isian = session('mandiri.belum_ada');
        if (! $isian || $isian['nik'] !== session('mandiri.daftar.nik')) {
            return redirect()->route('web.mandiri.daftar');
        }
        $request->merge(['hp_kabar' => preg_replace('/[\s\-]/', '', (string) $request->input('hp_kabar'))]);
        $v = Validator::make($request->all(), [
            'foto_kk' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.PengajuanData::MAKS_KB],
            'hp_kabar' => ['required', 'regex:'.self::HP],
        ], [
            'foto_kk.required' => 'Pilih foto KK.', 'foto_kk.mimes' => 'Foto KK harus JPG atau PNG.',
            'foto_kk.max' => 'Foto KK maksimal 5 MB.', 'foto_kk.uploaded' => 'Foto KK gagal diunggah. Pastikan ukurannya maksimal 5 MB.',
            'hp_kabar.regex' => 'No. HP harus nomor seluler Indonesia (08… / +628…).',
        ], ['hp_kabar' => 'no. HP']);
        if (PengajuanData::where('nik', $isian['nik'])->whereNull('selesai_at')->exists()) {
            $v->after(fn ($v) => $v->errors()->add('foto_kk', 'Foto KK untuk NIK ini sudah dikirim. Tunggu kabar dari petugas.'));
        }
        if ($v->fails()) {
            return redirect()->route('web.mandiri.data')->withErrors($v)
                ->withInput(['no_kk' => $isian['no_kk'], 'nama' => $isian['nama'], 'hp_kabar' => $request->input('hp_kabar')])->with('belum_ada', true);
        }

        $this->simpanAman(function () use ($request, $isian) {
            $foto = $request->file('foto_kk')->store(PengajuanData::FOLDER, PengajuanData::DISK);
            try {
                PengajuanData::create($isian + ['no_hp' => WargaAkun::hpBaku($request->input('hp_kabar')), 'foto_kk' => $foto]);
            } catch (\Throwable $e) {
                Storage::disk(PengajuanData::DISK)->delete($foto);
                throw $e;
            }
        }, 'pengajuan data');
        session()->forget(['mandiri.daftar', 'mandiri.belum_ada', 'mandiri.gagal']);

        return redirect()->route('web.mandiri.masuk')->with('sukses', 'Foto KK sudah dikirim. Petugas akan mengabari lewat no. HP setelah data Anda diinput.');
    }

    /** NIK atau No. KK tercatat, atau ada penduduk dengan nama & tanggal lahir itu (keduanya salah ketik). */
    private function adaDiDataDesa(string $nik, array $isian): bool
    {
        return Penduduk::semua()->where(fn ($q) => $q->where('nik', $nik)->orWhere('no_kk', $isian['no_kk']))->exists()
            || Penduduk::semua()->whereDate('tanggal_lahir', $isian['tanggal_lahir'])->pluck('nama')
                ->contains(fn ($nama) => WargaAkun::samaTeks($nama, $isian['nama_pendaftar']));
    }

    private function cocokDenganDataDesa(string $nik, array $isian): bool
    {
        $p = (new WargaAkun)->forceFill(['nik' => $nik] + $isian)->cariPenduduk();

        return $p && ! WargaAkun::where('penduduk_id', $p->id)->where('nik', '!=', $nik)->exists();
    }

    private function isiPendaftaran(string $nik, array $isian): WargaAkun
    {
        return WargaAkun::firstOrNew(['nik' => $nik])->forceFill($isian + [
            'penduduk_id' => null, 'setuju_pada' => now(), 'status' => WargaAkun::MENUNGGU,
            'terverifikasi_at' => null, 'alasan_tolak' => null, 'verifikasi_diajukan_at' => null,
        ]);
    }

    /** Dipakai akun lain yang sudah membuktikannya lewat OTP? (pendaftaran yang ditolak tidak mengunci kontak) */
    private function kontakDipakai(string $kolom, string $nilai, string $nik): bool
    {
        return WargaAkun::where($kolom, $nilai)->where('nik', '!=', $nik)->whereNotNull('terverifikasi_at')
            ->where('status', '!=', WargaAkun::DITOLAK)->exists();
    }

    private function batasiOtp(string $nik): void
    {
        if (RateLimiter::hit('mandiri-otp:'.$nik, 24 * 3600) > self::OTP_SEHARI) {
            throw ValidationException::withMessages(['otp' => 'Permintaan kode untuk NIK ini sudah mencapai batas hari ini. Coba lagi besok, atau hubungi kantor desa.']);
        }
    }

    /* ------------------------------------------------- daftar: 3 OTP */

    public function kode(): View|RedirectResponse
    {
        $akun = $this->pendaftaran();

        return $akun ? view('web.mandiri.daftar-kode', ['akun' => $akun])
            : redirect()->route('web.mandiri.masuk')->with('gagal', 'Untuk memasukkan kode OTP, masuk dulu dengan NIK dan PIN yang Anda buat saat mendaftar.');
    }

    public function prosesKode(Request $request): RedirectResponse
    {
        $akun = $this->pendaftaran();
        if (! $akun) {
            return redirect()->route('web.mandiri.kode');
        }
        $d = $request->validate(['otp' => ['required', 'digits:6']], [], ['otp' => 'kode OTP']);
        if (! $akun->cocokkanOtp($d['otp'], WargaAkun::OTP_DAFTAR)) {
            throw ValidationException::withMessages(['otp' => $this->pesanOtpSalah($akun->refresh())]);
        }
        // Nomor yang sama bisa saja baru dibuktikan akun lain setelah formulir ini dikirim
        if ($this->kontakDipakai('no_hp', $akun->no_hp, $akun->nik)) {
            throw ValidationException::withMessages(['otp' => 'No. HP Anda baru saja dipakai akun lain. Daftar ulang dengan nomor lain.']);
        }
        $this->simpanAman(fn () => $akun->selesaikanPendaftaran(), 'akun');
        $this->loginkan($request, $akun);

        return redirect()->route('web.mandiri.beranda')->with($akun->isAktif() ? ['sukses' => 'Akun Anda sudah aktif.'] : []);
    }

    public function kirimUlang(): RedirectResponse
    {
        $akun = $this->pendaftaran();
        if (! $akun) {
            return redirect()->route('web.mandiri.kode');
        }
        if ($sisa = $akun->sisaJeda()) {
            throw ValidationException::withMessages(['otp' => "Tunggu {$sisa} detik sebelum meminta kode baru."]);
        }
        $this->batasiOtp($akun->nik);
        $this->simpanAman(fn () => $akun->buatOtp(WargaAkun::OTP_DAFTAR), 'kode OTP');

        return back()->with('sukses', 'Kode baru sudah diminta. Kode sebelumnya tidak berlaku lagi.');
    }

    private function pesanOtpSalah(WargaAkun $a): string
    {
        return match (true) {
            $a->otp_gagal >= WargaAkun::MAKS_OTP_GAGAL => 'Kode hangus karena terlalu banyak salah. Minta kode baru.',
            ! $a->otpBerlaku() => 'Kode OTP sudah kedaluwarsa. Minta kode baru.',
            default => 'Kode OTP salah. Sisa percobaan: '.(WargaAkun::MAKS_OTP_GAGAL - $a->otp_gagal).'.',
        };
    }

    private function ingatPendaftaran(WargaAkun $akun): void
    {
        session(['mandiri.verifikasi' => ['id' => $akun->id, 'sidik' => $akun->sidikSandi()]]);
    }

    /** Akun yang sedang didaftarkan sesi ini; gugur bila pendaftarannya ditimpa (kata sandi berubah). */
    private function pendaftaran(): ?WargaAkun
    {
        $s = session('mandiri.verifikasi');
        $a = $s ? WargaAkun::find($s['id']) : null;

        return $a && ! $a->terdaftar() && $a->status === WargaAkun::MENUNGGU && hash_equals($a->sidikSandi(), $s['sidik']) ? $a : null;
    }

    /* ---------------------------------------------------- lupa kata sandi */

    public function lupa(): View
    {
        return view('web.mandiri.lupa');
    }

    /** Jawabannya selalu sama, terdaftar atau tidak. */
    public function prosesLupa(Request $request): RedirectResponse
    {
        $d = $request->validate(['nik' => ['required', 'string', 'max:25']], [], ['nik' => 'NIK atau no. HP']);
        $akun = WargaAkun::cari($d['nik']);
        if ($akun?->terverifikasi() && $akun->status !== WargaAkun::DIBLOKIR && ! ($akun->otp && $akun->sisaJeda())
            && RateLimiter::hit('mandiri-otp:'.$akun->nik, 24 * 3600) <= self::OTP_SEHARI) {
            $this->simpanAman(fn () => $akun->buatOtp(WargaAkun::OTP_SANDI), 'kode OTP');
        }
        session(['mandiri.lupa' => $d['nik']]);

        return redirect()->route('web.mandiri.sandi')->with('sukses', 'Jika akun terdaftar, kode OTP dikirim ke no. HP atau email akun tersebut.');
    }

    public function sandi(): View
    {
        return view('web.mandiri.sandi', ['nik' => session('mandiri.lupa')]);
    }

    public function prosesSandi(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'nik' => ['required', 'string', 'max:25'],
            'otp' => ['required', 'digits:6'],
            'password' => WargaAkun::aturanPin(),
        ], ['password.confirmed' => 'Ulangi PIN dengan isian yang sama.', 'password.digits' => 'PIN harus 6 digit angka.'], ['nik' => 'NIK atau no. HP', 'otp' => 'kode OTP', 'password' => 'PIN']);

        $akun = WargaAkun::cari($d['nik']);
        // PIN lemah ditolak sebelum OTP dicocokkan (tidak menghabiskan kode). Hanya memakai NIK yang diketik
        // dan pola umum, jadi jawabannya sama untuk akun ada/tidak dan tidak membocorkan no. HP akun.
        if ($lemah = WargaAkun::pinLemah($d['password'], preg_replace('/\D/', '', $d['nik']))) {
            throw ValidationException::withMessages(['password' => $lemah]);
        }
        $boleh = $akun?->terverifikasi() && $akun->status !== WargaAkun::DIBLOKIR;
        if (! $boleh || ! $akun->cocokkanOtp($d['otp'], WargaAkun::OTP_SANDI)) {
            throw ValidationException::withMessages(['otp' => 'Kode OTP salah atau tidak berlaku lagi. Setelah 5 kali salah, minta kode baru.']);
        }
        $this->simpanAman(fn () => $akun->gantiSandi($d['password']), 'PIN');
        RateLimiter::clear('mandiri-masuk:'.$akun->nik);
        session()->forget('mandiri');

        return redirect()->route('web.mandiri.masuk')->with('sukses', 'PIN sudah diganti. Silakan masuk dengan PIN baru.');
    }

    /* ----------------------------------------------------------- dashboard */

    /** Warga yang datanya tidak cocok meminta petugas memeriksa akunnya (sekali saja). */
    public function ajukanVerifikasi(): RedirectResponse
    {
        $akun = Auth::guard('warga')->user();
        if ($akun->status !== WargaAkun::MENUNGGU || $akun->verifikasi_diajukan_at) {
            return redirect()->route('web.mandiri.beranda');
        }
        $this->simpanAman(fn () => $akun->forceFill(['verifikasi_diajukan_at' => now()])->save(), 'pengajuan verifikasi');

        return redirect()->route('web.mandiri.beranda')->with('sukses', 'Pengajuan verifikasi sudah dikirim ke petugas.');
    }

    public function beranda(): View
    {
        $akun = Auth::guard('warga')->user();
        if (! $akun->isAktif()) {
            return view('web.mandiri.status-akun', ['akun' => $akun, 'desa' => IdentitasDesa::ambil()]);
        }
        $permohonan = $this->permohonan($akun);

        return view('web.mandiri.beranda', [
            'akun' => $akun,
            'terakhir' => $permohonan->sortByDesc('updated_at')->first(),
            'draf' => $akun->draf()->with(['jenisSurat:id,nama', 'pemohon:id,nama'])->latest('updated_at')->get(),
            'pesan' => PesanWarga::untuk($akun, 3),
        ]);
    }

    /** Surat yang siap diunduh, yang sedang diproses, dan riwayat. */
    /** Menu Surat: tab Permohonan (semua pengajuan & statusnya) dan Arsip (surat yang sudah terbit). */
    public function surat(Request $request): View
    {
        $akun = Auth::guard('warga')->user();
        $tab = $request->query('tab') === 'arsip' ? 'arsip' : 'permohonan';
        $data = $tab === 'arsip'
            ? Surat::arsipWarga($akun)->latest('tanggal')->latest('id')->paginate(10)->withQueryString()
            : PermohonanSurat::milikWarga($akun)->with(['surat' => fn ($q) => Surat::kolomRingan($q), 'jenisSurat:id,estimasi', 'lampiran:dokumen_warga.id,nama,jenis'])
                ->latest('tanggal_kirim')->latest('id')->paginate(10)->withQueryString();
        // Dokumen tersimpan yang bisa dilampirkan (hanya dimuat bila ada permohonan yang masih menerima lampiran)
        $dokumen = $tab === 'permohonan' && $data->contains(fn ($r) => $r->warga_akun_id === $akun->id && $r->bisaDilampiri())
            ? \App\Models\DokumenWarga::terlihatOleh($akun)->latest()->get(['id', 'nama', 'jenis']) : collect();

        return view('web.mandiri.surat-saya', compact('akun', 'tab', 'data', 'dokumen'));
    }

    public function biodata(): View
    {
        $akun = Auth::guard('warga')->user();

        $p = $akun->penduduk->load('wilayahRt.parent');

        return view('web.mandiri.biodata', [
            'p' => $p,
            'desa' => IdentitasDesa::ambil(),
            'keluarga' => $akun->calonPemohon()->skip(1),
            'kk' => self::kartuKeluarga($p),
        ]);
    }

    /** Pasfoto milik pemilik akun sendiri. */
    public function foto(): StreamedResponse
    {
        return BerkasPrivat::gambar(Auth::guard('warga')->user()->penduduk?->foto);
    }

    /** Unduh Kartu Keluarga pemilik akun sebagai PDF (A4 mendatar). */
    public function kkPdf(): Response
    {
        $p = Auth::guard('warga')->user()->penduduk;
        $kk = self::kartuKeluarga($p);
        abort_unless($kk, 404);

        $res = Pdf::loadView('web.mandiri.kk-pdf', ['kk' => $kk, 'p' => $p, 'desa' => IdentitasDesa::ambil()])
            ->setPaper('a4', 'landscape')->download('kartu-keluarga-'.$kk['no_kk'].'.pdf');
        $res->headers->set('Cache-Control', 'private, no-store');

        return $res;
    }

    /** Urutan baris di Kartu Keluarga menurut status hubungan dalam keluarga. */
    private const URUT_SHDK = ['Kepala Keluarga', 'Suami', 'Istri', 'Anak', 'Menantu', 'Cucu', 'Orang Tua', 'Mertua', 'Famili Lain', 'Pembantu', 'Lainnya'];

    /**
     * Data Kartu Keluarga pemilik akun: anggota yang masih hidup dengan No. KK yang sama (sama dengan
     * daftar calon pemohon surat). Null bila No. KK belum tercatat.
     */
    public static function kartuKeluarga(Penduduk $saya): ?array
    {
        if (! $saya->no_kk) {
            return null;
        }
        $anggota = Penduduk::semua()->with('wilayahRt.parent.parent')->where('status_dasar', 'hidup')->where('no_kk', $saya->no_kk)->get()
            ->sortBy(fn (Penduduk $a) => [($i = array_search($a->shdk, self::URUT_SHDK, true)) === false ? 99 : $i, $a->tanggal_lahir?->timestamp ?? PHP_INT_MAX])
            ->values();
        $keluarga = Keluarga::with('wilayahRt.parent.parent')->where('no_kk', $saya->no_kk)->first();
        $kepala = $anggota->firstWhere('shdk', 'Kepala Keluarga') ?? $anggota->first();
        $asal = $keluarga?->wilayah_id ? $keluarga : $kepala;

        return [
            'no_kk' => $saya->no_kk,
            'kepala' => $kepala?->nama,
            'alamat' => $keluarga?->alamat ?: $kepala?->alamat,
            'rt' => $asal?->rt,
            'rw' => $asal?->rw,
            'dusun' => $asal?->dusun,
            'terbit' => $keluarga?->tanggal_terbit,
            'anggota' => $anggota,
        ];
    }

    private function permohonan(WargaAkun $akun)
    {
        return PermohonanSurat::milikWarga($akun)->with(['surat' => fn ($q) => Surat::kolomRingan($q), 'jenisSurat:id,estimasi'])
            ->latest('tanggal_kirim')->latest('id')->limit(30)->get();
    }

    /* ---------------------------------------------------- pengaturan profil: ganti PIN login */

    public function pengaturan(): View
    {
        return view('web.mandiri.pengaturan', ['akun' => Auth::guard('warga')->user()]);
    }

    /**
     * Ganti PIN login dengan PIN lama. Aturan PIN baru sama dengan saat mendaftar (6 digit, tidak mudah ditebak).
     * Sidik sandi di session diperbarui, jadi perangkat lain yang masih masuk otomatis keluar.
     */
    public function gantiPin(Request $request): RedirectResponse
    {
        $akun = Auth::guard('warga')->user();
        $d = $request->validate([
            'pin_lama' => ['required', 'string', 'max:72'],
            'password' => WargaAkun::aturanPin(),
        ], [
            'pin_lama.required' => 'Masukkan PIN yang Anda pakai sekarang.',
            'password.digits' => 'PIN baru harus 6 digit angka.',
            'password.required' => 'Masukkan PIN baru.',
            'password.confirmed' => 'Ulangi PIN baru dengan isian yang sama.',
        ], ['pin_lama' => 'PIN lama', 'password' => 'PIN baru']);

        $kunci = 'mandiri-ganti-pin:'.$akun->id;
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));
            throw ValidationException::withMessages(['pin_lama' => "Terlalu banyak percobaan. Coba lagi {$menit} menit lagi."]);
        }
        if (! Hash::check($d['pin_lama'], $akun->sandi)) {
            RateLimiter::hit($kunci, 15 * 60);
            throw ValidationException::withMessages(['pin_lama' => 'PIN lama salah.']);
        }
        $salah = match (true) {
            Hash::check($d['password'], $akun->sandi) => 'PIN baru harus berbeda dari PIN lama.',
            default => WargaAkun::pinLemah($d['password'], $akun->nik, $akun->no_hp),
        };
        if ($salah) {
            throw ValidationException::withMessages(['password' => $salah]);
        }

        $this->simpanAman(fn () => $akun->gantiSandi($d['password']), 'PIN');
        RateLimiter::clear($kunci);
        $request->session()->forget('mandiri.perlu_pin');
        $request->session()->regenerate();
        $request->session()->put('mandiri.masuk.sidik', $akun->fresh()->sidikSandi());

        return redirect()->route('web.mandiri.pengaturan')->with('sukses', 'PIN login sudah diganti. Perangkat lain yang masih masuk otomatis keluar.');
    }

    /* ---------------------------------------------------- koreksi data warga */

    /** Bagian kartu yang bisa dilaporkan salah => isi yang tercatat sekarang. */
    private function bagianKartu(Penduduk $p): array
    {
        return [
            'Nama' => $p->nama, 'NIK' => $p->nik, 'Tempat/Tgl Lahir' => $p->tempat_lahir.', '.$p->tanggal_lahir?->format('d-m-Y'),
            'Jenis Kelamin' => $p->jenis_kelamin_label, 'Gol. Darah' => $p->golongan_darah, 'Alamat' => $p->alamat, 'RT/RW' => $p->rt.'/'.$p->rw,
            'Agama' => $p->agama, 'Status Perkawinan' => $p->status_kawin, 'Pekerjaan' => $p->pekerjaan, 'Kewarganegaraan' => $p->kewarganegaraan,
        ];
    }

    public function koreksi(): View
    {
        return view('web.mandiri.koreksi', ['bagian' => $this->bagianKartu(Auth::guard('warga')->user()->penduduk)]);
    }

    /** Laporan masuk ke modul Pengaduan; data penduduk hanya diubah petugas. */
    public function kirimKoreksi(Request $request): RedirectResponse
    {
        $akun = Auth::guard('warga')->user();
        $p = $akun->penduduk;
        $bagian = $this->bagianKartu($p);
        $d = $request->validate([
            'bagian' => ['required', Rule::in(array_keys($bagian))],
            'seharusnya' => ['required', 'string', 'max:255'],
        ], [], ['bagian' => 'data yang salah', 'seharusnya' => 'isi yang benar']);
        if (RateLimiter::hit('mandiri-koreksi:'.$akun->id, 24 * 3600) > 5) {
            throw ValidationException::withMessages(['bagian' => 'Laporan koreksi hari ini sudah mencapai batas. Coba lagi besok.']);
        }
        $t = $this->simpanAman(fn () => NomorUnik::simpan(fn () => Pengaduan::create([
            'kode_tiket' => Pengaduan::kodeBaru(), 'kategori' => 'Pelayanan Publik', 'judul' => 'Koreksi data penduduk: '.$d['bagian'],
            'isi' => "Diajukan lewat akun Layanan Mandiri.\nTercatat: ".($bagian[$d['bagian']] ?: '-')."\nSeharusnya: ".$d['seharusnya'],
            'nama_pelapor' => $p->nama, 'nik_pelapor' => $p->nik, 'kontak' => $akun->no_hp, 'penduduk_id' => $p->id,
            'anonim' => false, 'tanggal_lapor' => now()->toDateString(), 'status' => 'Baru',
        ])), 'koreksi');

        return redirect()->route('web.mandiri.biodata')
            ->with('sukses', "Laporan koreksi terkirim dengan nomor {$t->kode_tiket}. Petugas akan memeriksanya; siapkan KTP dan KK bila diminta.");
    }

    private function loginkan(Request $request, WargaAkun $akun): void
    {
        $akun->forceFill(['login_terakhir' => now()])->save();
        Auth::guard('warga')->login($akun); // session id ikut diganti (cegah session fixation)
        $request->session()->forget('mandiri');
        $request->session()->put('mandiri.masuk', ['aktif' => now()->getTimestamp(), 'sidik' => $akun->sidikSandi()]);
    }

    private static function hashPembanding(): string
    {
        return cache()->rememberForever('mandiri:hash-pembanding', fn () => Hash::make(bin2hex(random_bytes(16))));
    }
}

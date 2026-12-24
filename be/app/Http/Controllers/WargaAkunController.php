<?php

namespace App\Http\Controllers;

use App\Contracts\PengirimPesan;
use App\Models\PengajuanData;
use App\Models\Penduduk;
use App\Models\Scopes\WargaScope;
use App\Models\WargaAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Admin: akun Layanan Mandiri — setujui/tolak yang menunggu verifikasi, teruskan kode OTP, blokir. */
class WargaAkunController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('warga-akun.index', [
            'akun' => WargaAkun::with('penduduk')
                ->when(isset(WargaAkun::STATUS[$request->query('status')]), fn ($x) => $x->where('status', $request->query('status')))
                ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('nik', 'like', "%{$q}%")->orWhere('nama_pendaftar', 'like', "%{$q}%")
                    ->orWhereHas('penduduk', fn ($p) => $p->withoutGlobalScope(WargaScope::class)->where('nama', 'like', "%{$q}%"))))
                ->orderByRaw('case when status = ? then 0 else 1 end', [WargaAkun::MENUNGGU])
                ->orderByRaw('case when verifikasi_diajukan_at is null then 1 else 0 end')
                ->latest('diminta_at')->latest('id')->paginate(25)->withQueryString(),
            'stats' => WargaAkun::stats(),
            'lewatPetugas' => app(PengirimPesan::class)->lewatPetugas(),
            'activeKey' => 'warga-akun',
            'pengajuanData' => PengajuanData::orderByRaw('case when selesai_at is null then 0 else 1 end')->latest()->limit(30)->get(),
        ]);
    }

    public function fotoKk(PengajuanData $pengajuanData): StreamedResponse
    {
        abort_unless($pengajuanData->foto_kk && Storage::disk(PengajuanData::DISK)->exists($pengajuanData->foto_kk), 404);

        return Storage::disk(PengajuanData::DISK)->response($pengajuanData->foto_kk, null,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    /** Data sudah diinput di Data Penduduk: tandai selesai dan hapus foto KK. */
    public function selesaiInput(PengajuanData $pengajuanData): RedirectResponse
    {
        if (! Penduduk::semua()->where('nik', $pengajuanData->nik)->exists()) {
            return back()->with('gagal', "NIK {$pengajuanData->nik} belum ada di Data Penduduk. Input dulu datanya.");
        }
        $foto = $pengajuanData->foto_kk;
        $this->simpanAman(fn () => $pengajuanData->forceFill(['selesai_at' => now(), 'foto_kk' => null])->save(), 'pengajuan data');
        if ($foto) {
            Storage::disk(PengajuanData::DISK)->delete($foto);
        }

        return back()->with('sukses', "Pengajuan {$pengajuanData->nama} selesai. Kabari warga lewat tombol WhatsApp.");
    }

    public function hapusPengajuan(PengajuanData $pengajuanData): RedirectResponse
    {
        $this->simpanAman(fn () => $pengajuanData->delete(), 'pengajuan data');

        return back()->with('sukses', 'Pengajuan dihapus.');
    }

    /** Kode baru: OTP pendaftaran hangus/kedaluwarsa, atau warga lupa kata sandi. Kata sandi lama berlaku sampai diganti. */
    public function kodeBaru(WargaAkun $wargaAkun): RedirectResponse
    {
        if ($wargaAkun->status === WargaAkun::DIBLOKIR) {
            return back()->with('gagal', 'Akun yang diblokir tidak bisa dibuatkan kode.');
        }
        if ($wargaAkun->terdaftar() && ! $wargaAkun->terverifikasi()) {
            return back()->with('gagal', 'Akun ini menunggu verifikasi petugas dan belum memerlukan kode.');
        }
        $this->simpanAman(fn () => $wargaAkun->buatOtp($wargaAkun->terverifikasi() ? WargaAkun::OTP_SANDI : WargaAkun::OTP_DAFTAR), 'akun warga');

        return back()->with('sukses', "Kode baru untuk {$wargaAkun->nama} sudah dibuat.");
    }

    public function status(Request $request, WargaAkun $wargaAkun): RedirectResponse
    {
        $a = $wargaAkun;
        // Pendaftar yang belum memasukkan OTP maupun mengajukan verifikasi belum bisa diputuskan
        $boleh = match (true) {
            ! $a->terdaftar() => [],
            $a->status === WargaAkun::MENUNGGU => [WargaAkun::AKTIF, WargaAkun::DITOLAK],
            $a->status === WargaAkun::AKTIF => [WargaAkun::DIBLOKIR],
            $a->status === WargaAkun::DIBLOKIR => [WargaAkun::AKTIF],
            default => [],
        };
        $d = $request->validate([
            'status' => ['required', Rule::in($boleh)],
            'alasan' => ['nullable', 'required_if:status,'.WargaAkun::DITOLAK, 'string', 'max:255'],
        ], [
            'status.in' => "Akun berstatus {$a->status} tidak bisa diubah ke status tersebut.",
            'alasan.required_if' => 'Tuliskan alasan penolakan agar warga tahu cara memperbaikinya.',
        ]);

        $isi = ['status' => $d['status'], 'alasan_tolak' => $d['status'] === WargaAkun::DITOLAK ? $d['alasan'] : null,
            'otp' => null, 'otp_kedaluwarsa' => null, 'otp_tujuan' => null];
        if ($d['status'] === WargaAkun::AKTIF && ! $a->penduduk_id) {
            $p = $a->cariPenduduk(tepat: false);
            if (! $p || WargaAkun::where('penduduk_id', $p->id)->exists()) {
                return back()->with('gagal', "Belum ada penduduk berstatus hidup dengan NIK {$a->nik}. Perbaiki atau tambahkan datanya di Data Penduduk, lalu setujui lagi.");
            }
            $isi['penduduk_id'] = $p->id;
        }
        if ($d['status'] === WargaAkun::AKTIF) {
            $isi['terverifikasi_at'] = $a->terverifikasi_at ?? now(); // identitas diperiksa petugas
        }
        $menunggu = $a->status === WargaAkun::MENUNGGU;
        $this->simpanAman(fn () => $a->forceFill($isi)->save(), 'akun warga');
        if ($menunggu) {
            try {
                app(PengirimPesan::class)->kirimNotifikasi($a->no_hp, $d['status'] === WargaAkun::AKTIF
                    ? 'Akun Layanan Mandiri Anda sudah aktif.' : "Pendaftaran Layanan Mandiri ditolak: {$d['alasan']}");
            } catch (Throwable $e) {
                report($e);
            }
        }

        return back()->with('sukses', "Akun {$a->refresh()->nama} kini berstatus {$a->status}.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Scopes\WargaScope;
use App\Models\WargaAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin: akun Layanan Mandiri warga — teruskan kode OTP, buat kode baru (reset PIN), tolak, blokir. */
class WargaAkunController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('warga-akun.index', [
            'akun' => WargaAkun::with('penduduk')
                ->when(isset(WargaAkun::STATUS[$request->query('status')]), fn ($x) => $x->where('status', $request->query('status')))
                ->when($q !== '', fn ($x) => $x->whereHas('penduduk', fn ($p) => $p->withoutGlobalScope(WargaScope::class)
                    ->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%"))))
                ->orderByRaw('case when status = ? then 0 else 1 end', [WargaAkun::MENUNGGU])
                ->latest('diminta_at')->latest('id')->paginate(25)->withQueryString(),
            'stats' => WargaAkun::stats(),
            'activeKey' => 'warga-akun',
        ]);
    }

    /** Kode baru: OTP hangus/kedaluwarsa, atau warga aktif yang lupa PIN. PIN lama tetap berlaku sampai diganti. */
    public function kodeBaru(WargaAkun $wargaAkun): RedirectResponse
    {
        if (! in_array($wargaAkun->status, [WargaAkun::MENUNGGU, WargaAkun::AKTIF], true)) {
            return back()->with('gagal', "Akun berstatus {$wargaAkun->status} tidak bisa dibuatkan kode.");
        }
        $this->simpanAman(fn () => $wargaAkun->buatOtp(), 'akun warga');

        return back()->with('sukses', "Kode baru untuk {$wargaAkun->penduduk->nama} sudah dibuat.");
    }

    public function status(Request $request, WargaAkun $wargaAkun): RedirectResponse
    {
        // Mengaktifkan akun baru hanya lewat OTP; di sini "Aktif" = membuka blokir akun yang sudah ber-PIN
        $boleh = match ($wargaAkun->status) {
            WargaAkun::MENUNGGU => [WargaAkun::DITOLAK],
            WargaAkun::AKTIF => [WargaAkun::DIBLOKIR],
            WargaAkun::DIBLOKIR => [WargaAkun::AKTIF],
            default => [],
        };
        $status = $request->validate(['status' => ['required', Rule::in($boleh)]],
            ['status.in' => "Akun berstatus {$wargaAkun->status} tidak bisa diubah ke status tersebut."])['status'];

        $this->simpanAman(fn () => $wargaAkun->forceFill(['status' => $status, 'otp' => null, 'otp_kedaluwarsa' => null])->save(), 'akun warga');

        return back()->with('sukses', "Akun {$wargaAkun->penduduk->nama} kini berstatus {$status}.");
    }
}

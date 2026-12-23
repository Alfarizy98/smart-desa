<?php

namespace App\Http\Controllers;

use App\Models\Pesan;
use App\Models\WargaAkun;
use App\Support\PesanWarga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pesan Layanan Mandiri dari sisi warga: kotak Masuk (dari petugas), Terkirim, tulis pesan baru,
 * dan percakapan dengan balasannya. Hanya pesan milik akun yang masuk yang bisa dibuka.
 */
class WebMandiriPesanController extends Controller
{
    public function index(Request $request): View
    {
        $akun = $this->akun();
        $tab = $request->query('tab') === 'terkirim' ? 'terkirim' : 'masuk';

        return view('web.mandiri.pesan', [
            'tab' => $tab,
            'data' => Pesan::where('warga_akun_id', $akun->id)
                ->where('dari', $tab === 'masuk' ? Pesan::PETUGAS : Pesan::WARGA)
                ->latest()->latest('id')->paginate(15)->withQueryString(),
            // Kabar otomatis status surat & pengaduan (tanpa balasan petugas, yang sudah ada di daftar Masuk)
            'kabar' => $tab === 'masuk' ? PesanWarga::untuk($akun, 10, false) : collect(),
        ]);
    }

    public function tulis(): View
    {
        return view('web.mandiri.pesan-tulis');
    }

    public function kirim(Request $request): RedirectResponse
    {
        $d = $this->validasi($request, true);
        $akun = $this->akun();
        if (Pesan::where('warga_akun_id', $akun->id)->where('dari', Pesan::WARGA)->whereNull('utas_id')
            ->where('created_at', '>', now()->subDay())->count() >= Pesan::MAKS_WARGA_SEHARI) {
            throw ValidationException::withMessages(['isi' => 'Pesan hari ini sudah mencapai batas. Coba lagi besok, atau datang ke kantor desa.']);
        }
        $p = $this->simpanAman(fn () => Pesan::create([
            'warga_akun_id' => $akun->id, 'dari' => Pesan::WARGA, 'subjek' => $d['subjek'], 'isi' => $d['isi'],
        ]), 'pesan');

        return redirect()->route('web.mandiri.pesan.lihat', $p->id)->with('sukses', 'Pesan terkirim. Balasan petugas akan muncul di kotak Masuk.');
    }

    /** Percakapan lengkap; balasan petugas di dalamnya ditandai sudah dibaca. */
    public function lihat(int $pesan): View
    {
        $akun = $this->akun();
        $akar = Pesan::where('warga_akun_id', $akun->id)->findOrFail($pesan)->akar_id;
        Pesan::where('warga_akun_id', $akun->id)->where('dari', Pesan::PETUGAS)->whereNull('dibaca_at')
            ->where(fn ($q) => $q->whereKey($akar)->orWhere('utas_id', $akar))->update(['dibaca_at' => now()]);

        $percakapan = Pesan::where('warga_akun_id', $akun->id)->percakapan($akar)->get();

        return view('web.mandiri.pesan-lihat', ['akar' => $percakapan->first(), 'percakapan' => $percakapan, 'sorot' => $pesan]);
    }

    public function balas(Request $request, int $pesan): RedirectResponse
    {
        $akun = $this->akun();
        $akar = Pesan::where('warga_akun_id', $akun->id)->findOrFail($pesan);
        $akar = $akar->utas_id ? Pesan::findOrFail($akar->utas_id) : $akar;
        $d = $this->validasi($request, false);
        $p = $this->simpanAman(fn () => Pesan::create([
            'warga_akun_id' => $akun->id, 'utas_id' => $akar->id, 'dari' => Pesan::WARGA, 'subjek' => $akar->subjek, 'isi' => $d['isi'],
        ]), 'pesan');

        return redirect()->to(route('web.mandiri.pesan.lihat', $akar->id).'#pesan-'.$p->id)->with('sukses', 'Balasan terkirim.');
    }

    private function validasi(Request $request, bool $baru): array
    {
        $request->merge([
            'subjek' => Str::squish((string) $request->input('subjek')),
            'isi' => trim(str_replace("\r\n", "\n", (string) $request->input('isi'))),
        ]);

        return $request->validate(array_filter([
            'subjek' => $baru ? ['required', 'string', 'max:100'] : null,
            'isi' => ['required', 'string', 'max:2000'],
        ]), [
            'subjek.required' => 'Tulis subjek pesan.',
            'isi.required' => 'Tulis isi pesan.',
        ], ['subjek' => 'subjek', 'isi' => 'isi pesan']);
    }

    private function akun(): WargaAkun
    {
        return Auth::guard('warga')->user();
    }
}

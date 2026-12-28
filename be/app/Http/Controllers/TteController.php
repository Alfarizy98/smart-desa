<?php

namespace App\Http\Controllers;

use App\Models\PemerintahDesa;
use App\Models\Surat;
use App\Models\TteDokumen;
use App\Models\TtePejabat;
use App\Services\TteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Tanda Tangan Elektronik surat: PIN TTE per pejabat & NIK BSrE (tab TTE di Pengaturan Umum Surat),
 * menandatangani surat dan mencabut TTE (halaman detail Arsip Layanan).
 */
class TteController extends Controller
{
    /** Atur / ganti PIN TTE pejabat. Mengganti PIN wajib menyebut PIN lama. */
    public function pin(Request $request, PemerintahDesa $pemerintahDesa): RedirectResponse
    {
        $this->pastikanPenandatangan($pemerintahDesa);
        $atur = TtePejabat::untuk($pemerintahDesa);
        $baru = ! $atur->punyaPin();
        $request->validate([
            'pin_lama' => [Rule::requiredIf($atur->punyaPin()), 'nullable', 'string'],
            'pin' => ['required', 'digits:6', 'confirmed', 'not_in:000000,111111,123456,654321,121212'],
        ], [
            'pin.digits' => 'PIN TTE harus 6 digit angka.',
            'pin.confirmed' => 'Konfirmasi PIN tidak sama.',
            'pin.not_in' => 'PIN terlalu mudah ditebak. Gunakan kombinasi lain.',
            'pin_lama.required' => 'Masukkan PIN lama untuk mengganti PIN.',
        ], ['pin' => 'PIN baru', 'pin_lama' => 'PIN lama']);

        if ($atur->punyaPin()) {
            if ($atur->terkunci()) {
                return back()->with('gagal', 'PIN TTE pejabat ini sedang terkunci. Coba lagi '.$atur->terkunci_sampai->diffForHumans().'.');
            }
            if (! $atur->cocokPin((string) $request->input('pin_lama'))) {
                return back()->withErrors(['pin_lama' => 'PIN lama salah.'])->withInput($request->only('bagian', '_pin_untuk'));
            }
        }
        $this->simpanAman(fn () => $atur->aturPin($request->input('pin')), 'PIN TTE');

        return redirect()->route('pengaturan-surat.edit', ['tab' => 'tte'])
            ->with('sukses', "PIN TTE {$pemerintahDesa->nama_lengkap} berhasil ".($baru ? 'dibuat' : 'diganti').'.');
    }

    /** Daftarkan / nonaktifkan TTE BSrE pejabat (NIK sesuai sertifikat elektronik BSrE). */
    public function bsre(Request $request, PemerintahDesa $pemerintahDesa): RedirectResponse
    {
        $this->pastikanPenandatangan($pemerintahDesa);
        $data = $request->validate([
            'bsre_aktif' => ['boolean'],
            'bsre_nik' => ['required_if_accepted:bsre_aktif', 'nullable', 'digits:16'],
        ], ['bsre_nik.digits' => 'NIK harus 16 digit.', 'bsre_nik.required_if_accepted' => 'NIK terdaftar BSrE wajib diisi.'], ['bsre_nik' => 'NIK BSrE']);

        $atur = TtePejabat::untuk($pemerintahDesa);
        $this->simpanAman(fn () => $atur->forceFill([
            'bsre_aktif' => (bool) ($data['bsre_aktif'] ?? false),
            'bsre_nik' => $data['bsre_nik'] ?? $atur->bsre_nik,
        ])->save(), 'TTE BSrE');

        return redirect()->route('pengaturan-surat.edit', ['tab' => 'tte'])
            ->with('sukses', "TTE BSrE {$pemerintahDesa->nama_lengkap} ".($atur->bsre_aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function tandatangani(Request $request, Surat $surat, TteService $tte): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(TteDokumen::JENIS))],
            'pin' => ['required', 'digits:6'],
            'passphrase' => ['exclude_unless:jenis,'.TteDokumen::BSRE, 'required', 'string', 'max:255'],
        ], ['pin.digits' => 'PIN TTE harus 6 digit angka.', 'passphrase.required' => 'Passphrase sertifikat BSrE wajib diisi.'],
            ['pin' => 'PIN TTE', 'jenis' => 'jenis TTE']);

        $dok = $this->simpanAman(fn () => $tte->tandatangani($surat, $data['jenis'], $data['pin'], $data['passphrase'] ?? null, $request->user()?->id), 'tanda tangan elektronik');

        return redirect()->route('surat.show', $surat)
            ->with('sukses', "Surat {$surat->no_surat} ditandatangani secara elektronik ({$dok->kode}). PDF bertanda tangan + QR verifikasi siap diunduh.");
    }

    public function cabut(Request $request, TteDokumen $tteDokumen, TteService $tte): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:250']], [], ['alasan' => 'alasan pencabutan']);
        abort_unless($tteDokumen->isSah(), 422, 'TTE ini sudah dicabut.');
        $this->simpanAman(fn () => $tte->cabut($tteDokumen, $data['alasan']), 'pencabutan TTE');

        return back()->with('sukses', "TTE {$tteDokumen->kode} dicabut. Halaman verifikasi kini menampilkan status DICABUT.");
    }

    /** PIN & BSrE hanya untuk penanda tangan surat: Kepala Desa dan Sekretaris Desa. */
    private function pastikanPenandatangan(PemerintahDesa $p): void
    {
        abort_unless(TteService::penandatangan()->contains('id', $p->id), 404);
    }
}

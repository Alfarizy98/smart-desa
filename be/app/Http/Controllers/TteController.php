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
 * Tanda Tangan Elektronik surat: passphrase TTE per pejabat & NIK BSrE (tab TTE di Pengaturan Umum Surat),
 * menandatangani surat dan mencabut TTE (halaman detail Arsip Layanan).
 */
class TteController extends Controller
{
    /** Atur / ganti passphrase TTE pejabat. Mengganti wajib menyebut yang lama. */
    public function pin(Request $request, PemerintahDesa $pemerintahDesa): RedirectResponse
    {
        $this->pastikanPenandatangan($pemerintahDesa);
        $atur = TtePejabat::untuk($pemerintahDesa);
        $baru = ! $atur->punyaPin();
        $request->validate([
            'passphrase_lama' => [Rule::requiredIf($atur->punyaPin()), 'nullable', 'string', 'max:64'],
            'passphrase_tte' => ['required', 'string', 'regex:'.TtePejabat::POLA, 'confirmed', 'different:passphrase_lama'],
        ], [
            'passphrase_tte.regex' => 'Passphrase harus '.TtePejabat::SYARAT,
            'passphrase_tte.confirmed' => 'Konfirmasi passphrase tidak sama.',
            'passphrase_tte.different' => 'Passphrase baru harus berbeda dari yang lama.',
            'passphrase_lama.required' => 'Masukkan passphrase lama untuk menggantinya.',
        ], ['passphrase_tte' => 'passphrase baru', 'passphrase_lama' => 'passphrase lama']);

        if ($atur->punyaPin()) {
            if ($atur->terkunci()) {
                return back()->with('gagal', 'Passphrase TTE pejabat ini sedang terkunci. Coba lagi '.$atur->terkunci_sampai->diffForHumans().'.');
            }
            if (! $atur->cocokPin((string) $request->input('passphrase_lama'))) {
                return back()->withErrors(['passphrase_lama' => 'Passphrase lama salah.'])->withInput($request->only('bagian', '_pin_untuk'));
            }
        }
        $this->simpanAman(fn () => $atur->aturPin($request->input('passphrase_tte')), 'passphrase TTE');

        return redirect()->route('pengaturan-surat.edit', ['tab' => 'tte'])
            ->with('sukses', "Passphrase TTE {$pemerintahDesa->nama_lengkap} berhasil ".($baru ? 'dibuat' : 'diganti').'.');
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
            'passphrase_tte' => ['required', 'string', 'max:64'],
            'passphrase' => ['exclude_unless:jenis,'.TteDokumen::BSRE, 'required', 'string', 'max:255'],
        ], ['passphrase_tte.required' => 'Masukkan passphrase TTE.', 'passphrase.required' => 'Passphrase sertifikat BSrE wajib diisi.'],
            ['passphrase_tte' => 'passphrase TTE', 'jenis' => 'jenis TTE']);

        $dok = $this->simpanAman(fn () => $tte->tandatangani($surat, $data['jenis'], $data['passphrase_tte'], $data['passphrase'] ?? null, $request->user()?->id), 'tanda tangan elektronik');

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

    /** Passphrase & BSrE hanya untuk penanda tangan surat: Kepala Desa dan Sekretaris Desa. */
    private function pastikanPenandatangan(PemerintahDesa $p): void
    {
        abort_unless(TteService::penandatangan()->contains('id', $p->id), 404);
    }
}

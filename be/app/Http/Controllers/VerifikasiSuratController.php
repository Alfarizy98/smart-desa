<?php

namespace App\Http\Controllers;

use App\Models\TteDokumen;
use App\Services\TteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman publik verifikasi TTE surat (tujuan QR di surat). Menampilkan status, data surat
 * secukupnya (nama pemohon disamarkan, tanpa NIK), dan mencocokkan berkas PDF yang dimiliki.
 */
class VerifikasiSuratController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($kode = trim((string) $request->query('kode'))) {
            return redirect()->route('web.verifikasi.show', TteDokumen::normalKode($kode));
        }

        return view('web.verifikasi', ['tte' => null, 'kode' => null]);
    }

    public function show(string $kode): View
    {
        $kode = TteDokumen::normalKode($kode);

        return view('web.verifikasi', [
            'kode' => $kode,
            'tte' => TteDokumen::where('kode', $kode)->first(),
        ]);
    }

    public function cocokkan(Request $request, string $kode, TteService $layanan): RedirectResponse
    {
        $tte = TteDokumen::where('kode', TteDokumen::normalKode($kode))->firstOrFail();
        $request->validate(
            ['berkas' => ['required', 'file', 'mimes:pdf', 'max:10240']],
            ['berkas.required' => 'Pilih berkas PDF surat yang ingin dicocokkan.', 'berkas.mimes' => 'Berkas harus berformat PDF.',
                'berkas.max' => 'Ukuran berkas maksimal 10 MB.'],
        );

        return redirect()->route('web.verifikasi.show', $tte->kode)
            ->with('hasil_cocok', $layanan->cocokkan($tte, $request->file('berkas')))
            ->with('nama_berkas', $request->file('berkas')->getClientOriginalName());
    }
}

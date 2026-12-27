<?php

namespace App\Http\Controllers;

use App\Http\Requests\KesehatanPengukuranRequest;
use App\Models\KesehatanPengukuran;
use App\Services\KesehatanService;
use App\Support\Antropometri;
use Illuminate\Http\RedirectResponse;

class KesehatanPengukuranController extends Controller
{
    public function __construct(private KesehatanService $layanan) {}

    public function store(KesehatanPengukuranRequest $request): RedirectResponse
    {
        $p = $this->simpanAman(fn () => $this->layanan->simpanPengukuran($request->validated(), null, $request->user()?->id), 'pengukuran');

        return $this->kembali($p, 'dicatat');
    }

    public function update(KesehatanPengukuranRequest $request, KesehatanPengukuran $pengukuran): RedirectResponse
    {
        $p = $this->simpanAman(fn () => $this->layanan->simpanPengukuran($request->validated(), $pengukuran), 'pengukuran');

        return $this->kembali($p, 'diperbarui');
    }

    public function destroy(KesehatanPengukuran $pengukuran): RedirectResponse
    {
        $anak = $pengukuran->penduduk_id;
        $tgl = $pengukuran->tanggal_ukur->translatedFormat('d F Y');
        $pengukuran->delete();

        return redirect()->route('kesehatan.balita.show', $anak)->with('sukses', "Data pengukuran {$tgl} dihapus.");
    }

    private function kembali(KesehatanPengukuran $p, string $aksi): RedirectResponse
    {
        $ringkas = collect(['TB/U' => $p->status_tbu, 'BB/U' => $p->status_bbu, 'BB/TB' => $p->status_bbtb])
            ->filter()->map(fn ($v, $k) => "{$k}: {$v}")->implode(' · ');
        $anak = $p->penduduk()->first();
        $cek = Antropometri::hitung($anak->jenis_kelamin ?? 'L', $anak->tanggal_lahir, $p->tanggal_ukur, $p->berat_badan, $p->tinggi_badan, $p->cara_ukur)['tidak_wajar'];

        $res = redirect()->route('kesehatan.balita.show', $p->penduduk_id)
            ->with('sukses', "Pengukuran {$p->tanggal_ukur->translatedFormat('d F Y')} {$aksi}. {$ringkas}");

        return $cek ? $res->with('peringatan', 'Nilai '.implode(', ', $cek).' di luar batas wajar WHO — periksa kembali berat/tinggi dan cara ukur.') : $res;
    }
}

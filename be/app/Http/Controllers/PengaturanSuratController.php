<?php

namespace App\Http\Controllers;

use App\Models\KodeIsian;
use App\Models\PengaturanSurat;
use App\Models\TteDokumen;
use App\Models\TtePejabat;
use App\Services\BsreClient;
use App\Services\TteService;
use App\Support\KodeIsianRegistry;
use App\Support\Tte\KunciTte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengaturan Umum Surat (satu baris): template header (kop) & footer + tingginya, dan
 * Tanda Tangan Elektronik (aktif/nonaktif TTE Web Desa; PIN & BSrE per pejabat lewat TteController).
 * Tab Kode Isian menampilkan kode isian (CRUD di KodeIsianController).
 * Tiap tab = satu form yang hanya menyimpan bagiannya (?bagian=header|footer|tte).
 */
class PengaturanSuratController extends Controller
{
    public function edit(Request $request, KunciTte $kunci): View
    {
        return view('pengaturan-surat.edit', [
            'pengaturan' => PengaturanSurat::ambil(),
            'standar' => [
                'header' => PengaturanSurat::templateStandar('header'),
                'footer' => PengaturanSurat::templateStandar('footer'),
            ],
            // kop/footer tidak boleh disisipkan ke dirinya sendiri
            'kodeIsian' => array_values(array_filter(KodeIsianRegistry::untukEditor(),
                fn ($k) => ! in_array($k['kode'], ['kop_surat', 'footer_surat'], true))),
            'activeKey' => 'jenis-surat',
            // tab Kode Isian
            'kustom' => KodeIsian::query()->filter($request->query())->orderBy('kode')->get(),
            'sistem' => KodeIsianRegistry::SISTEM,
            'dipakai' => KodeIsianRegistry::pemakaian(),
            'statsKode' => [
                'sistem' => count(KodeIsianRegistry::kodeSistem()),
                'kustom' => KodeIsian::count(),
                'manual' => KodeIsian::where('tipe', KodeIsian::MANUAL)->count(),
            ],
            'tipeKode' => KodeIsian::TIPE,
            // tab Tanda Tangan Elektronik
            'pejabat' => $pejabat = TteService::penandatangan(),
            'aturTte' => TtePejabat::whereIn('pemerintah_desa_id', $pejabat->pluck('id'))->get()->keyBy('pemerintah_desa_id'),
            'jumlahTte' => TteDokumen::sah()->count(),
            'bsreSiap' => BsreClient::terkonfigurasi(),
            'sidikKunci' => fn () => $kunci->sidik(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $bagian = $request->validate(['bagian' => ['required', Rule::in(['header', 'footer', 'tte'])]])['bagian'];
        if ($bagian === 'tte') {
            $aktif = $request->validate(['tte_aktif' => ['boolean']])['tte_aktif'] ?? false;
            $this->simpanAman(function () use ($aktif) {
                $p = PengaturanSurat::query()->first() ?? PengaturanSurat::standar();
                $p->forceFill(['tte_aktif' => (bool) $aktif])->save();
            }, 'pengaturan TTE');

            return redirect()->route('pengaturan-surat.edit', ['tab' => 'tte'])
                ->with('sukses', 'TTE Web Desa '.($aktif ? 'diaktifkan.' : 'dinonaktifkan. Surat yang sudah ber-TTE tetap bisa diverifikasi.'));
        }
        $label = $bagian === 'header' ? 'Header' : 'Footer';

        $data = $request->validate([
            "tinggi_{$bagian}_cm" => ['required', 'numeric', 'min:0.5', 'max:10'],
            "template_{$bagian}" => ['nullable', 'string', 'max:200000'],
        ], [], [
            "tinggi_{$bagian}_cm" => "tinggi {$bagian}",
            "template_{$bagian}" => "template {$bagian}",
        ]);

        if (isset($data["template_{$bagian}"])) {
            $data["template_{$bagian}"] = \App\Support\HtmlBersih::suratAman($data["template_{$bagian}"]);
        }

        $this->simpanAman(function () use ($data) {
            $p = PengaturanSurat::query()->first() ?? PengaturanSurat::standar();
            $p->fill($data)->save();
        }, 'pengaturan surat');

        return redirect()->route('pengaturan-surat.edit', ['tab' => $bagian])
            ->with('sukses', "{$label} surat berhasil disimpan. Berlaku untuk surat yang dicetak setelah ini.");
    }
}

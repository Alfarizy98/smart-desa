<?php

namespace App\Http\Controllers;

use App\Models\PengaturanSurat;
use App\Support\KodeIsianRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengaturan Umum Surat (satu baris): template header (kop) & footer + tingginya.
 * Dua tab = dua form; masing-masing hanya menyimpan bagiannya (?bagian=header|footer).
 */
class PengaturanSuratController extends Controller
{
    public function edit(): View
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
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $bagian = $request->validate(['bagian' => ['required', Rule::in(['header', 'footer'])]])['bagian'];
        $label = $bagian === 'header' ? 'Header' : 'Footer';

        $data = $request->validate([
            "tinggi_{$bagian}_cm" => ['required', 'numeric', 'min:0.5', 'max:10'],
            "template_{$bagian}" => ['nullable', 'string', 'max:200000'],
        ], [], [
            "tinggi_{$bagian}_cm" => "tinggi {$bagian}",
            "template_{$bagian}" => "template {$bagian}",
        ]);

        $this->simpanAman(function () use ($data) {
            $p = PengaturanSurat::query()->first() ?? PengaturanSurat::standar();
            $p->fill($data)->save();
        }, 'pengaturan surat');

        return redirect()->route('pengaturan-surat.edit', ['tab' => $bagian])
            ->with('sukses', "{$label} surat berhasil disimpan. Berlaku untuk surat yang dicetak setelah ini.");
    }
}

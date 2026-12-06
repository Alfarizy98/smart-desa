<?php

namespace App\Http\Controllers;

use App\Models\Surat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Arsip surat terbit. Langkah 4: lihat & cetak/unduh PDF satu surat.
 * (Daftar arsip + filter + stats = langkah 5.)
 */
class SuratController extends Controller
{
    public function show(Surat $surat): View
    {
        return view('surat.show', [
            'surat' => $surat->load('penduduk'),
            'activeKey' => 'cetak-surat',
        ]);
    }

    public function pdf(Surat $surat): Response
    {
        // dompdf membaca gambar dari disk: URL storage → path lokal
        $isi = str_replace(asset('storage').'/', storage_path('app/public').'/', (string) $surat->isi_html);

        return Pdf::loadView('surat.pdf', ['surat' => $surat, 'isi' => $isi])
            ->setPaper('a4')
            ->download(Str::slug($surat->no_surat ?: 'surat-'.$surat->id).'.pdf');
    }
}

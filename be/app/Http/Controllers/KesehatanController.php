<?php

namespace App\Http\Controllers;

use App\Support\StatistikKesehatan;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Dasbor Kesehatan: prevalensi stunting/wasting/underweight balita dan sasaran ibu hamil. */
class KesehatanController extends Controller
{
    public function index(): View
    {
        $s = StatistikKesehatan::hitung();

        return view('kesehatan.index', [
            'stats' => $s['stats'],
            'perDusun' => $s['perDusun'],
            'trenBulan' => $s['trenBulan'],
            'perhatian' => $s['perhatian'],
            'hamilTerdekat' => $s['hamil']->take(8),
            'bulanIni' => Carbon::now()->translatedFormat('F Y'),
            'activeKey' => 'kesehatan',
        ]);
    }
}

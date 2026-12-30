<?php

namespace App\Http\Controllers;

use App\Models\PeringatanWarga;
use App\Services\BmkgService;
use Illuminate\View\View;

/** Layanan Mandiri → Cuaca & Peringatan: siaran petugas + prakiraan & gempa terbaru dari BMKG. */
class WebMandiriCuacaController extends Controller
{
    public function index(BmkgService $bmkg): View
    {
        return view('web.mandiri.cuaca', [
            'lokasi' => $bmkg->lokasi(),
            'peringatan' => PeringatanWarga::berlakuUrut(),
            'prakiraan' => $bmkg->prakiraan(),
            'gempa' => $bmkg->gempa()[0] ?? null,
        ]);
    }
}

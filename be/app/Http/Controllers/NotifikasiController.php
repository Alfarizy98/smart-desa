<?php

namespace App\Http\Controllers;

use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /** Semua notifikasi (pekerjaan tertunda) yang boleh dilihat pengguna. */
    public function index(Request $request): View
    {
        $semua = Notifikasi::untuk($request->user());
        $jenis = $request->query('jenis');
        $rows = $jenis ? $semua->where('jenis', $jenis)->values() : $semua;

        return view('notifikasi.index', [
            'rows' => $rows,
            'jumlahPerJenis' => $semua->countBy('jenis'),
            'jumlahBaru' => $semua->where('baru', true)->count(),
            'jenis' => $jenis,
            'activeKey' => 'notifikasi',
        ]);
    }

    public function dibaca(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['notifikasi_dibaca_at' => now()])->save();

        return back()->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Support\Tema\PemasangTema;
use App\Support\Tema\TemaAktif;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menyajikan CSS & aset tema. Hanya untuk tema yang SEDANG dipakai permintaan ini
 * (aktif + berlisensi, atau pratinjau admin) → berkas tema premium tidak bisa diunduh bebas.
 */
class TemaAsetController extends Controller
{
    public function css(Request $request, string $slug): Response
    {
        $aktif = TemaAktif::sekarang($request);
        $berkas = $aktif->tema->slug === $slug ? $aktif->tema->berkasCss() : null;
        abort_unless($berkas, 404);

        return response((string) file_get_contents($berkas), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => $aktif->pratinjau ? 'no-store' : 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function aset(Request $request, string $slug, string $jalur): BinaryFileResponse
    {
        $aktif = TemaAktif::sekarang($request);
        abort_unless($aktif->tema->slug === $slug, 404);
        abort_if(str_contains($jalur, '..') || ! in_array(strtolower(pathinfo($jalur, PATHINFO_EXTENSION)), PemasangTema::EKSTENSI, true), 404);

        $akar = realpath($aktif->tema->folder.'/aset');
        $berkas = $akar ? realpath($akar.'/'.$jalur) : false;
        abort_unless($berkas && str_starts_with($berkas, $akar.DIRECTORY_SEPARATOR) && is_file($berkas), 404);

        // CSP sandbox: SVG dari paket tema tidak bisa menjalankan skrip bila dibuka langsung
        return response()->file($berkas, [
            'Cache-Control' => 'public, max-age=604800', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; font-src data:; sandbox",
        ]);
    }
}

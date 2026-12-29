<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk semua halaman web. Halaman hanya boleh dibingkai oleh
 * situs sendiri (mencegah clickjacking panel admin). Header yang sudah diset
 * controller tidak ditimpa.
 */
class HeaderKeamanan
{
    private const HEADER = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $respons = $next($request);
        foreach (self::HEADER as $nama => $nilai) {
            if (! $respons->headers->has($nama)) {
                $respons->headers->set($nama, $nilai);
            }
        }

        return $respons;
    }
}

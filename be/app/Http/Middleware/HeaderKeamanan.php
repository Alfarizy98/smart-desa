<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua halaman web. Halaman hanya boleh dibingkai oleh situs
 * sendiri (mencegah clickjacking panel admin). Header yang sudah diset controller
 * tidak ditimpa.
 *
 * Content-Security-Policy: skrip hanya jalan bila berasal dari situs sendiri atau
 * bertanda nonce (directive Blade @nonce). Karena itu atribut onclick/onchange tidak
 * berfungsi — pakai addEventListener atau data-* di layout.js.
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
        $nonce = Vite::useCspNonce(); // dibuat sebelum halaman dirender

        $respons = $next($request);
        $header = self::HEADER;
        if ($request->isSecure()) {
            $header['Strict-Transport-Security'] = 'max-age=31536000';
        }
        if ($this->perluCsp($respons)) {
            $header['Content-Security-Policy'] = self::csp($nonce);
        }
        foreach ($header as $nama => $nilai) {
            if (! $respons->headers->has($nama)) {
                $respons->headers->set($nama, $nilai);
            }
        }

        return $respons;
    }

    /** Hanya halaman HTML; halaman jejak error bawaan Laravel (mode debug) dikecualikan. */
    private function perluCsp(Response $respons): bool
    {
        return str_starts_with(strtolower((string) $respons->headers->get('Content-Type')), 'text/html')
            && ! (config('app.debug') && $respons->getStatusCode() >= 500);
    }

    private static function csp(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net/npm/ https://fonts.googleapis.com",
            "font-src 'self' data: https://cdn.jsdelivr.net/npm/ https://fonts.gstatic.com",
            "img-src 'self' data: blob: https: http:", // artikel boleh memuat gambar dari situs lain
            "connect-src 'self' https://tiles.openfreemap.org https://server.arcgisonline.com", // peta
            "worker-src 'self' blob:",
            "frame-src 'self' https://www.openstreetmap.org",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}

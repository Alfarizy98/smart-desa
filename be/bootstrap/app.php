<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Daftar proxy: TRUSTED_PROXIES di .env (config/trustedproxy.php). Nama host dari proxy tidak dipercaya.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->web(append: [\App\Http\Middleware\HeaderKeamanan::class]);
        // spasi di awal/akhir passphrase adalah bagian dari passphrase
        $middleware->trimStrings(except: ['passphrase', 'passphrase_tte', 'passphrase_tte_confirmation', 'passphrase_lama']);
        $middleware->alias(['izin' => \App\Http\Middleware\CekIzin::class, 'warga' => \App\Http\Middleware\WargaMasuk::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('beranda'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // PIN & passphrase TTE tidak boleh ikut tersimpan di session saat validasi gagal
        $exceptions->dontFlash(['pin', 'pin_lama', 'pin_confirmation', 'passphrase', 'passphrase_tte', 'passphrase_tte_confirmation', 'passphrase_lama']);
        $exceptions->shouldRenderJsonWhen(
            // api/* selalu JSON; endpoint Media Library hanya bila diminta (fetch modal pemilih)
            fn (Request $request) => $request->is('api/*')
                || ($request->is('admin/media', 'admin/media/*', 'admin/perpustakaan/media') && $request->expectsJson()),
        );
    })->create();

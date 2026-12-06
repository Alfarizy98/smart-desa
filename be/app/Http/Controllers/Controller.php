<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

abstract class Controller
{
    /**
     * Jalankan aksi simpan (store/update). Kesalahan sistem (DB down, bug, dsb.)
     * TIDAK berujung halaman 500: dilaporkan ke log, lalu kembali ke form dengan
     * isian utuh + flash 'gagal' → layout menampilkannya sebagai popup error.
     * Error validasi/HTTP (termasuk ValidationException dari service) diteruskan apa adanya.
     * Rollback ditangani DB::transaction di service / pemanggil.
     */
    protected function simpanAman(callable $aksi, string $entitas): mixed
    {
        try {
            return $aksi();
        } catch (ValidationException|HttpResponseException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            throw new HttpResponseException(back()->withInput()->with(
                'gagal',
                "Data {$entitas} gagal disimpan karena kesalahan sistem. Silakan coba lagi; "
                .'bila masih gagal, hubungi admin.'
            ));
        }
    }
}

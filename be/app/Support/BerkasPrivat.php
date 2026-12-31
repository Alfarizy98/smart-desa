<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foto warga (pasfoto penduduk, lampiran pengaduan) di disk privat. Tidak punya
 * alamat publik: hanya terkirim lewat route yang sudah memeriksa siapa pembukanya.
 */
class BerkasPrivat
{
    public const DISK = 'local';

    public static function ada(?string $path): bool
    {
        return filled($path) && Storage::disk(self::DISK)->exists($path);
    }

    public static function hapus(?string $path): void
    {
        if (filled($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** Tampilkan gambar di browser; 404 bila berkasnya tidak ada atau bukan gambar. */
    public static function gambar(?string $path): StreamedResponse
    {
        abort_unless(self::ada($path), 404);
        $mime = (string) Storage::disk(self::DISK)->mimeType($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/bmp', 'image/x-ms-bmp', 'image/avif'], true), 404);

        return Storage::disk(self::DISK)->response($path, basename($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}

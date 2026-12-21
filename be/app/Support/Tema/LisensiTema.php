<?php

namespace App\Support\Tema;

use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Lisensi tema premium — ditandatangani penjual (ECDSA P-256 / SHA-256), diverifikasi offline.
 *
 * Format kode: SDT1.<payload base64url>.<tanda tangan base64url>
 * Payload JSON: {"t": slug tema, "d": domain ("desa-x.id", "*.desa-x.id", atau "*"),
 *                "p": nama pembeli, "s": berlaku sampai "Y-m-d" | null, "i": tanggal terbit}
 *
 * Kunci PRIVAT hanya ada di mesin penjual (SD_TEMA_KUNCI_PRIVAT, untuk `php artisan tema:lisensi`).
 * Aplikasi desa hanya memegang kunci PUBLIK → tidak bisa membuat lisensi sendiri.
 */
final class LisensiTema
{
    public const AWALAN = 'SDT1';

    /** @return array{ok:bool, pesan:string, data:array<string,mixed>|null} */
    public static function periksa(?string $kode, string $slug, string $domain): array
    {
        $gagal = fn (string $p) => ['ok' => false, 'pesan' => $p, 'data' => null];
        $kode = preg_replace('/\s+/', '', (string) $kode);
        if ($kode === '') {
            return $gagal('Kode lisensi belum dimasukkan.');
        }
        $bagian = explode('.', $kode);
        if (count($bagian) !== 3 || $bagian[0] !== self::AWALAN) {
            return $gagal('Format kode lisensi tidak dikenali.');
        }
        [, $payload, $ttd] = $bagian;
        $publik = self::kunciPublik();
        if (! $publik) {
            return $gagal('Kunci publik lisensi belum dikonfigurasi.');
        }
        $sah = openssl_verify(self::AWALAN.'.'.$payload, self::b64d($ttd), $publik, OPENSSL_ALGO_SHA256);
        if ($sah !== 1) {
            return $gagal('Kode lisensi tidak sah atau telah diubah.');
        }
        $data = json_decode(self::b64d($payload), true);
        if (! is_array($data)) {
            return $gagal('Isi lisensi rusak.');
        }
        if (($data['t'] ?? null) !== $slug) {
            return $gagal('Lisensi ini untuk tema lain ('.($data['t'] ?? '?').').');
        }
        if (! self::domainCocok((string) ($data['d'] ?? ''), $domain)) {
            return $gagal("Lisensi berlaku untuk domain {$data['d']}, bukan {$domain}.");
        }
        if (! empty($data['s']) && CarbonImmutable::parse($data['s'])->endOfDay()->isPast()) {
            return $gagal('Lisensi kedaluwarsa sejak '.CarbonImmutable::parse($data['s'])->translatedFormat('d F Y').'.');
        }

        return ['ok' => true, 'pesan' => 'Lisensi sah.', 'data' => $data];
    }

    /** Buat kode lisensi (hanya di mesin penjual: butuh kunci privat). */
    public static function buat(string $slug, string $domain, string $pembeli, ?string $sampai = null, ?string $kunciPrivat = null): string
    {
        $privat = $kunciPrivat ?? self::dariEnv((string) config('tema.kunci_privat'));
        $pk = $privat ? openssl_pkey_get_private($privat) : false;
        if (! $pk) {
            throw new RuntimeException('Kunci privat lisensi tidak tersedia (SD_TEMA_KUNCI_PRIVAT).');
        }
        $payload = self::b64e((string) json_encode([
            't' => $slug, 'd' => strtolower(trim($domain)), 'p' => $pembeli, 's' => $sampai, 'i' => now()->toDateString(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        openssl_sign(self::AWALAN.'.'.$payload, $ttd, $pk, OPENSSL_ALGO_SHA256);

        return self::AWALAN.'.'.$payload.'.'.self::b64e($ttd);
    }

    /** @return array{privat:string, publik:string} PEM */
    public static function buatPasanganKunci(): array
    {
        $opsi = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
        $k = openssl_pkey_new($opsi);
        if (! $k) { // Windows: OpenSSL butuh openssl.cnf
            $cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
            $k = is_file($cnf) ? openssl_pkey_new($opsi + ['config' => $cnf]) : false;
            if ($k) {
                openssl_pkey_export($k, $privat, null, ['config' => $cnf]);
            }
        } else {
            openssl_pkey_export($k, $privat);
        }
        if (! $k || empty($privat)) {
            throw new RuntimeException('Gagal membuat pasangan kunci: '.openssl_error_string());
        }

        return ['privat' => $privat, 'publik' => openssl_pkey_get_details($k)['key']];
    }

    public static function domainCocok(string $pola, string $domain): bool
    {
        $pola = strtolower(trim($pola));
        $domain = strtolower(preg_replace('/:\d+$/', '', trim($domain)) ?? '');
        if ($pola === '*') {
            return true;
        }
        if (str_starts_with($pola, '*.')) {
            $induk = substr($pola, 2);

            return $domain === $induk || str_ends_with($domain, '.'.$induk);
        }

        return $pola !== '' && ($domain === $pola || $domain === 'www.'.$pola);
    }

    private static function kunciPublik(): ?string
    {
        return self::dariEnv((string) config('tema.kunci_publik')) ?: null;
    }

    /** Kunci di .env disimpan base64 (satu baris) → PEM. PEM mentah juga diterima. */
    public static function dariEnv(string $v): string
    {
        $v = trim($v);
        if ($v === '' || str_contains($v, '-----BEGIN')) {
            return $v;
        }

        return (string) base64_decode($v, true);
    }

    private static function b64e(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private static function b64d(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'), true);
    }
}

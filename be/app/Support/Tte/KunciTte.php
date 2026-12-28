<?php

namespace App\Support\Tte;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Pasangan kunci ECDSA P-256 milik desa untuk TTE Web. Kunci privat disimpan di disk privat
 * (storage/app/private/tte, tidak bisa diakses lewat web) dan dibuat otomatis saat pertama dipakai.
 * Tanda tangan dibuat atas payload catatan TTE sehingga catatan tidak bisa dipalsukan/diubah
 * tanpa ketahuan, bahkan oleh yang bisa mengubah database.
 */
class KunciTte
{
    private const PRIVAT = 'tte/kunci-privat.pem';

    private const PUBLIK = 'tte/kunci-publik.pem';

    private function disk()
    {
        return Storage::disk('local');
    }

    /** Opsi OpenSSL: sertakan openssl.cnf minimal (server Windows sering tidak punya). */
    private function opsi(): array
    {
        return ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1', 'config' => resource_path('tte/openssl.cnf')];
    }

    public function pastikanAda(): void
    {
        if ($this->disk()->exists(self::PRIVAT) && $this->disk()->exists(self::PUBLIK)) {
            return;
        }
        $kunci = openssl_pkey_new($this->opsi());
        if (! $kunci || ! openssl_pkey_export($kunci, $privat, null, $this->opsi())) {
            throw new RuntimeException('Gagal membuat kunci TTE: '.(openssl_error_string() ?: 'OpenSSL tidak tersedia'));
        }
        $this->disk()->put(self::PRIVAT, $privat);
        $this->disk()->put(self::PUBLIK, openssl_pkey_get_details($kunci)['key']);
    }

    public function publik(): string
    {
        $this->pastikanAda();

        return (string) $this->disk()->get(self::PUBLIK);
    }

    /** Sidik kunci publik (SHA-256) — ditampilkan di halaman verifikasi untuk transparansi. */
    public function sidik(): string
    {
        return hash('sha256', $this->publik());
    }

    /** @return string tanda tangan base64 */
    public function tandatangani(string $data): string
    {
        $this->pastikanAda();
        $privat = openssl_pkey_get_private((string) $this->disk()->get(self::PRIVAT));
        if (! $privat || ! openssl_sign($data, $sig, $privat, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal membuat tanda tangan digital TTE.');
        }

        return base64_encode($sig);
    }

    public function periksa(string $data, string $tandaTangan): bool
    {
        $sig = base64_decode($tandaTangan, true);

        return $sig !== false && openssl_verify($data, $sig, $this->publik(), OPENSSL_ALGO_SHA256) === 1;
    }
}

<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien layanan esign-client BSrE (BSSN) milik Pemda: menandatangani PDF dengan sertifikat
 * elektronik pejabat (NIK + passphrase). Passphrase TIDAK pernah disimpan — hanya diteruskan.
 * Kredensial layanan di .env: BSRE_URL, BSRE_USERNAME, BSRE_PASSWORD.
 */
class BsreClient
{
    public static function terkonfigurasi(): bool
    {
        return filled(config('services.bsre.url')) && filled(config('services.bsre.username'));
    }

    /**
     * @return array{pdf: string, id: ?string} PDF bertanda tangan BSrE
     *
     * @throws RuntimeException pesan siap tampil ke admin
     */
    public function tandatanganiPdf(string $pdf, string $nik, string $passphrase, string $nama): array
    {
        if (! self::terkonfigurasi()) {
            throw new RuntimeException('Layanan BSrE belum dikonfigurasi di server (BSRE_URL/BSRE_USERNAME).');
        }

        try {
            $res = Http::withBasicAuth((string) config('services.bsre.username'), (string) config('services.bsre.password'))
                ->timeout((int) config('services.bsre.timeout', 60))
                ->attach('file', $pdf, $nama)
                ->post(rtrim((string) config('services.bsre.url'), '/').'/api/sign/pdf', [
                    'nik' => $nik,
                    'passphrase' => $passphrase,
                    'tampilan' => 'invisible',     // tampilan visual = QR dari aplikasi desa
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Tidak dapat terhubung ke layanan BSrE. Periksa koneksi server atau coba lagi.');
        }

        if ($res->successful() && str_contains((string) $res->header('Content-Type'), 'pdf')) {
            return ['pdf' => $res->body(), 'id' => $res->header('id_dokumen') ?: null];
        }

        $pesan = $res->json('error') ?? $res->json('message');
        throw new RuntimeException('BSrE menolak penandatanganan'.($pesan ? ": {$pesan}" : " (HTTP {$res->status()})").'.');
    }
}

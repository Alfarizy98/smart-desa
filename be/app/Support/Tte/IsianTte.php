<?php

namespace App\Support\Tte;

use App\Models\TteDokumen;

/**
 * Kode isian TTE ([qr_tte], [kode_tte], [keterangan_tte]). Saat surat dicetak kodenya dibiarkan
 * di isi surat (TTE belum ada), lalu diisi ketika surat ditandatangani elektronik. Surat yang
 * belum/tidak ber-TTE menampilkannya kosong.
 */
class IsianTte
{
    public const KODE = [
        'qr_tte' => 'QR verifikasi TTE (gambar; muncul setelah surat ditandatangani elektronik)',
        'kode_tte' => 'Kode verifikasi TTE, mis. TTE-7KQ2-M9XA',
        'keterangan_tte' => 'Keterangan "Ditandatangani secara elektronik oleh …"',
    ];

    private const POLA = '/\[(qr_tte|kode_tte|keterangan_tte)\]/i';

    public static function ada(?string $html, string $kode = 'qr_tte'): bool
    {
        return (bool) preg_match('/\['.preg_quote($kode, '/').'\]/i', (string) $html);
    }

    /** Isi kode TTE; $tte null = surat belum ber-TTE → dikosongkan. */
    public static function isi(?string $html, ?TteDokumen $tte = null, ?string $qr = null): string
    {
        return preg_replace_callback(self::POLA, function (array $m) use ($tte, $qr) {
            if (! $tte) {
                return '';
            }

            return match (strtolower($m[1])) {
                'qr_tte' => '<img src="'.e($qr ?? QrTte::dataUri($tte->url_verifikasi, 4)).'" alt="QR verifikasi TTE '.e($tte->kode).'" style="width:2.3cm;height:2.3cm;">',
                'kode_tte' => e($tte->kode),
                default => 'Ditandatangani secara elektronik oleh '.e($tte->penandatangan)
                    .($tte->jenis === TteDokumen::BSRE ? ' menggunakan sertifikat elektronik BSrE-BSSN' : ''),
            };
        }, (string) $html);
    }
}

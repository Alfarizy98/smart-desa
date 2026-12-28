<?php

namespace App\Support\Tte;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** QR code PNG (data URI) — dompdf merender PNG, bukan SVG. */
class QrTte
{
    public static function dataUri(string $isi, int $skala = 5): string
    {
        $opsi = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::M,
            'scale' => $skala,
            'quietzoneSize' => 1,
            'outputBase64' => true,
        ]);

        return (new QRCode($opsi))->render($isi);
    }
}

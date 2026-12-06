<?php

namespace App\Support;

use App\Models\IdentitasDesa;

/**
 * Format nomor surat (pola OpenSID): KLASIFIKASI/NNN/DS/TAHUN,
 * mis. "S-09/015/DS/2026". "DS" = Desa, "KEL" = Kelurahan.
 * NNN urut per tahun lintas jenis surat (SuratService).
 */
class NomorSurat
{
    public static function format(string $klasifikasi, int $nomor, int $tahun, ?IdentitasDesa $desa = null): string
    {
        $desa ??= IdentitasDesa::ambil();
        $kode = $desa->sebutan_desa === 'Kelurahan' ? 'KEL' : 'DS';

        return sprintf('%s/%03d/%s/%d', $klasifikasi, $nomor, $kode, $tahun);
    }
}

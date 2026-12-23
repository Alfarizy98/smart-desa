<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use Illuminate\Database\Seeder;

/**
 * Jenis surat dari assets/data/surat-jenis.json + 4 template contoh lengkap
 * dengan kode isian (data/template-surat/*.html; kop/biodata/ttd dipakai bersama).
 */
class JenisSuratSeeder extends Seeder
{
    /** nama jenis (JSON) => [file template, boleh_non_warga] */
    private const TEMPLATE = [
        'Surat Keterangan Domisili' => ['domisili', true],
        'Surat Keterangan Tidak Mampu (SKTM)' => ['sktm', false],
        'Surat Keterangan Usaha' => ['usaha', true],
        'Pengantar Permohonan KTP' => ['pengantar-ktp', false],
        'Keterangan Pengantar SKCK' => ['pengantar-skck', false],
    ];

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/surat-jenis.json')), true);

        foreach ($data as $row) {
            [$file, $bolehNonWarga] = self::TEMPLATE[$row['nama']] ?? [null, false];

            JenisSurat::updateOrCreate(['nama' => $row['nama']], [
                'kode_klasifikasi' => $row['kode_klasifikasi'],
                'lampiran' => $row['lampiran'] ?: null,
                'masa_berlaku' => $row['masa_berlaku'] === '-' ? null : $row['masa_berlaku'],
                'sumber' => $row['sumber'],
                'aktif' => $row['status'] === 'Aktif',
                'favorit' => (bool) $row['favorit'],
                'boleh_non_warga' => $bolehNonWarga,
                'template_html' => $file ? self::template($file) : null,
            ]);
        }
    }

    /** Juga dipakai migrasi yang mengisi template jenis surat bawaan. */
    public static function template(string $file): string
    {
        $baca = fn (string $f) => trim(file_get_contents(database_path("seeders/data/template-surat/{$f}.html")));

        // Kop & footer TIDAK disalin: dirujuk lewat kode isian → ikut Pengaturan Umum
        return strtr($baca($file), [
            '{{KOP}}' => '[kop_surat]',
            '{{BIODATA}}' => $baca('_biodata'),
            '{{TTD}}' => $baca('_ttd'),
        ])."\n[footer_surat]";
    }
}

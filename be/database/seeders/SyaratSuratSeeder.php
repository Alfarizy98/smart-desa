<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use App\Models\SyaratSurat;
use Illuminate\Database\Seeder;

/**
 * Daftar persyaratan dari surat-persyaratan.json (8 baris) + relasi ke jenis surat.
 * Nama jenis dipetakan ke surat-jenis.json; yang tak ada (mis. "Surat Kuasa") dilewati.
 */
class SyaratSuratSeeder extends Seeder
{
    private const PETA_JENIS = [
        'Keterangan Usaha' => 'Surat Keterangan Usaha',
    ];

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/surat-persyaratan.json')), true);
        $jenisPerNama = JenisSurat::pluck('id', 'nama');

        foreach ($data as $row) {
            $syarat = SyaratSurat::updateOrCreate(['kode' => $row['kode']], [
                'nama' => $row['nama'],
                'keterangan' => $row['keterangan'] ?: null,
                'wajib' => (bool) $row['wajib'],
                'aktif' => $row['status'] === 'Aktif',
            ]);

            $syarat->jenisSurat()->sync(collect($row['jenis_surat'])
                ->map(fn ($n) => $jenisPerNama[self::PETA_JENIS[$n] ?? $n] ?? null)
                ->filter()->unique()->values()->all());
        }
    }
}

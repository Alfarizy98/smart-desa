<?php

namespace Database\Seeders;

use App\Models\Kelahiran;
use App\Models\Penduduk;
use Illuminate\Database\Seeder;

class KelahiranSeeder extends Seeder
{
    /**
     * Dari kelahiran.json. Orang tua (ayah_id/ibu_id) di-link via nik.
     * anak_id dibiarkan NULL: bayi seed TIDAK dibuat sebagai penduduk (jaga
     * jumlah penduduk stabil 48); efek "insert bayi" diuji lewat form/Service.
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/kelahiran.json')), true);
        $idPerNik = Penduduk::whereNotNull('nik')->pluck('id', 'nik');

        foreach ($data as $row) {
            Kelahiran::updateOrCreate(
                ['no_akta' => $row['no_akta'], 'nik_anak' => $row['nik_anak']],
                [
                    'nama_anak' => $row['nama_anak'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'tempat_lahir' => $row['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $row['tanggal_lahir'],
                    'jam_lahir' => ($row['jam_lahir'] ?? null) ?: null,
                    'anak_ke' => $row['anak_ke'] ?? null,
                    'berat_kg' => $row['berat_kg'] ?? null,
                    'panjang_cm' => $row['panjang_cm'] ?? null,
                    'penolong' => $row['penolong'] ?? null,
                    'nik_ayah' => $row['nik_ayah'] ?? null,
                    'nama_ayah' => $row['nama_ayah'] ?? null,
                    'ayah_id' => $idPerNik[$row['nik_ayah'] ?? ''] ?? null,
                    'nik_ibu' => $row['nik_ibu'] ?? null,
                    'nama_ibu' => $row['nama_ibu'] ?? null,
                    'ibu_id' => $idPerNik[$row['nik_ibu'] ?? ''] ?? null,
                    'dusun' => $row['dusun'] ?? null,
                    'status' => $row['status'] ?? 'Tercatat',
                ]
            );
        }
    }
}

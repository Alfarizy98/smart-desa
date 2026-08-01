<?php

namespace Database\Seeders;

use App\Models\Kematian;
use App\Models\Penduduk;
use Illuminate\Database\Seeder;

class KematianSeeder extends Seeder
{
    /**
     * Dari kematian.json. penduduk_id di-link via nik (6 ter-record → penduduk.json
     * sudah menyetel status_dasar='mati'; 6 historis → NULL). Seeder TIDAK menerapkan
     * efek status_dasar (hindari dobel).
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/kematian.json')), true);
        $idPerNik = Penduduk::whereNotNull('nik')->pluck('id', 'nik');

        foreach ($data as $row) {
            Kematian::updateOrCreate(
                ['nik' => $row['nik'], 'tanggal_mati' => $row['tanggal_mati']],
                [
                    'penduduk_id' => $idPerNik[$row['nik']] ?? null,
                    'no_surat' => $row['no_surat'] ?? null,
                    'nama' => $row['nama'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'tempat_lahir' => $row['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $row['tanggal_lahir'] ?? null,
                    'sebab' => $row['sebab'] ?? null,
                    'tempat_mati' => $row['tempat_mati'] ?? null,
                    'penyebab_detail' => $row['penyebab_detail'] ?? null,
                    'dusun' => $row['dusun'] ?? null,
                    'pelapor' => $row['pelapor'] ?? null,
                    'status' => $row['status'] ?? 'Tercatat',
                ]
            );
        }
    }
}

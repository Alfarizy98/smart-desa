<?php

namespace Database\Seeders;

use App\Models\Keluarga;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class KeluargaSeeder extends Seeder
{
    /**
     * Sumber kebenaran keanggotaan = array `anggota[]` di kartu-keluarga.json
     * (BUKAN kolom no_kk di penduduk.json yang tidak sinkron). Untuk tiap KK:
     * buat baris keluarga, lalu set keluarga_id + no_kk + shdk penduduk anggotanya.
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/kartu-keluarga.json')), true);
        $idPerNik = Penduduk::whereNotNull('nik')->pluck('id', 'nik');

        foreach ($data as $row) {
            $keluarga = Keluarga::updateOrCreate(
                ['no_kk' => $row['no_kk']],
                [
                    'wilayah_id' => Wilayah::resolveAtauBuatRt($row['dusun'], $row['rw'], $row['rt'])?->id,
                    'alamat' => $row['alamat'],
                    'kelas_sosial' => $row['kelas_sosial'],
                    'tanggal_terbit' => $row['tanggal_terbit'],
                    'status' => $row['status'],
                ]
            );

            foreach ($row['anggota'] as $anggota) {
                $pendudukId = $idPerNik[$anggota['nik']] ?? null;
                if (! $pendudukId) {
                    continue; // NIK anggota bukan warga terdaftar — lewati (data pincang)
                }

                Penduduk::whereKey($pendudukId)->update([
                    'keluarga_id' => $keluarga->id,
                    'no_kk' => $row['no_kk'],       // no_kk KK jadi otoritatif
                    'shdk' => $anggota['shdk'],
                ]);
            }
        }
    }
}

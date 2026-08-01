<?php

namespace Database\Seeders;

use App\Models\Mutasi;
use App\Models\Penduduk;
use Illuminate\Database\Seeder;

class MutasiSeeder extends Seeder
{
    /**
     * Dari mutasi.json. penduduk_id di-link via nik bila warga terdaftar
     * (Pindah Keluar → ketemu; Pindah Masuk → NULL, penduduk baru belum ter-record).
     * Seeder TIDAK menerapkan efek status_dasar (penduduk.json sudah menyetel
     * status_dasar 'pindah' untuk yang keluar) — hindari dobel.
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/mutasi.json')), true);
        $idPerNik = Penduduk::whereNotNull('nik')->pluck('id', 'nik');

        foreach ($data as $row) {
            Mutasi::updateOrCreate(
                ['nik' => $row['nik'], 'jenis_mutasi' => $row['jenis_mutasi'], 'tanggal' => $row['tanggal']],
                [
                    'penduduk_id' => $idPerNik[$row['nik']] ?? null,
                    'nama' => $row['nama'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'dusun' => $row['dusun'] ?? null,
                    'asal' => $row['asal'] ?? null,
                    'tujuan' => $row['tujuan'] ?? null,
                    'alasan' => $row['alasan'] ?? null,
                    'no_surat' => $row['no_surat'] ?? null,
                    'keterangan' => $row['keterangan'] ?? null,
                    'status' => $row['status'] ?? 'Tercatat',
                ]
            );
        }
    }
}

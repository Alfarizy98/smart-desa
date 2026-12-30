<?php

namespace Database\Seeders;

use App\Models\HakAkses;
use Illuminate\Database\Seeder;

/** Peran + matriks izin dari assets/data/hak-akses.json (jumlah_pengguna = turunan, diabaikan). */
class HakAksesSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/hak-akses.json')), true);

        foreach ($data as $row) {
            HakAkses::updateOrCreate(['nama' => $row['nama']], [
                'deskripsi' => $row['deskripsi'] ?? null,
                'status' => $row['status'],
                'inti' => (bool) ($row['inti'] ?? false),
                'izin' => ($row['inti'] ?? false) ? HakAkses::izinPenuh() : HakAkses::normalisasiIzin(HakAkses::denganIzinKeuanganBantuan(HakAkses::denganIzinBukuKesehatan(HakAkses::denganIzinLembaga(HakAkses::denganIzinPembangunanPeta(HakAkses::denganIzinPerpustakaan(HakAkses::denganIzinBmkg(HakAkses::denganIzinPesan($row['izin'] ?? [])))))))),
            ]);
        }
    }
}

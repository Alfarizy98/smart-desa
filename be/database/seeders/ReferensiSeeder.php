<?php

namespace Database\Seeders;

use App\Models\Referensi;
use Illuminate\Database\Seeder;

class ReferensiSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/referensi.json')), true);

        foreach ($data as $kategori => $nilai) {
            foreach ($nilai as $i => $item) {
                // kategori status_dasar berbentuk {value,label} — simpan value sbg nama
                $nama = is_array($item) ? $item['value'] : $item;

                Referensi::updateOrCreate(
                    ['kategori' => $kategori, 'nama' => $nama],
                    ['urutan' => $i + 1]
                );
            }
        }
    }
}

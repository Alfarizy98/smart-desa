<?php

namespace Database\Seeders;

use App\Models\IndeksDesa;
use Illuminate\Database\Seeder;

class IndeksDesaSeeder extends Seeder
{
    /** Data contoh Indeks Desa dari statistik-indeks-desa.json (bukan hasil resmi). */
    public function run(): void
    {
        $json = json_decode(file_get_contents(database_path('seeders/data/statistik-indeks-desa.json')), true);

        foreach ($json['data'] as $r) {
            IndeksDesa::updateOrCreate(['tahun' => $r['tahun']], collect($r)->except('tahun')->all());
        }
    }
}

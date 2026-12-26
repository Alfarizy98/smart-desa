<?php

namespace Database\Seeders;

use App\Models\Sotk;
use Illuminate\Database\Seeder;

class SotkSeeder extends Seeder
{
    /**
     * Baris awal untuk kotak yang diisi manual (BPD, staf, cleaning service). Kotak lain tidak perlu
     * di-seed: Sotk::semua() membacanya dari Perangkat Desa. Yang sudah ada tidak ditimpa.
     */
    public function run(): void
    {
        Sotk::semua()->reject->isOtomatis()->reject->exists->each->save();
    }
}

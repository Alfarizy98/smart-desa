<?php

namespace Database\Seeders;

use App\Models\IdentitasDesa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Satu baris identitas desa dari assets/data/identitas-desa.json (FE). */
class IdentitasDesaSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/identitas-desa.json')), true);

        // JSON hanya menyebut nama file logo; pakai bila file-nya memang ada di disk
        // public, selain itu kosong (logo diunggah dari halaman Identitas Desa).
        $data['logo'] = ! empty($data['logo']) && Storage::disk('public')->exists($data['logo'])
            ? $data['logo'] : null;

        // "-" di JSON = kosong
        $data = array_map(fn ($v) => $v === '-' || $v === '' ? null : $v, $data);

        $baris = IdentitasDesa::query()->first() ?? new IdentitasDesa;
        $baris->fill($data)->save();
    }
}

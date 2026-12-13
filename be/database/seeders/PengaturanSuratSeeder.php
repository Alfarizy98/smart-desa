<?php

namespace Database\Seeders;

use App\Models\PengaturanSurat;
use Illuminate\Database\Seeder;

/**
 * Pengaturan umum surat. Tinggi header/footer dari surat-pengaturan-umum.json;
 * template = standar BE (resources/surat/*.html) karena template di JSON FE
 * memakai kode gaya OpenSID ([SEbutan_kabupaten] dst.) yang tidak ada di registry.
 */
class PengaturanSuratSeeder extends Seeder
{
    public function run(): void
    {
        $json = json_decode(file_get_contents(database_path('seeders/data/surat-pengaturan-umum.json')), true);

        (PengaturanSurat::query()->first() ?? new PengaturanSurat)->fill([
            'tinggi_header_cm' => $json['tinggi_header_cm'] ?? 4,
            'template_header' => PengaturanSurat::templateStandar('header'),
            'tinggi_footer_cm' => $json['tinggi_footer_cm'] ?? 2,
            'template_footer' => PengaturanSurat::templateStandar('footer'),
        ])->save();
    }
}

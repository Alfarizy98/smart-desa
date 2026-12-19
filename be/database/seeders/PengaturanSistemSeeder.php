<?php

namespace Database\Seeders;

use App\Models\PengaturanSistem;
use Illuminate\Database\Seeder;

class PengaturanSistemSeeder extends Seeder
{
    public function run(): void
    {
        if (PengaturanSistem::query()->exists()) {
            return;
        }

        PengaturanSistem::create([
            'nama_aplikasi' => 'Smart Desa',
            'tagline' => 'Portal Web Desa Digital',
            'deskripsi_singkat' => 'Sistem Informasi Desa modern untuk pelayanan administrasi kependudukan yang cepat, akurat, dan transparan.',
            'teks_footer' => 'Smart Desa — Sistem Informasi Desa',
            'zona_waktu' => 'Asia/Makassar',
            'format_tanggal' => 'd M Y',
            'per_halaman_default' => 25,
            'maks_percobaan_login' => 5,
            'durasi_kunci_menit' => 1,
            'panjang_sandi_min' => 8,
            'mode_pemeliharaan' => false,
            'kontak_bantuan' => 'Operator Desa · (022) 555-0192',
        ]);
    }
}

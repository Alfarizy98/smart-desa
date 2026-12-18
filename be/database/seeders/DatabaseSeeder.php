<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Urutan WAJIB (dependensi FK): referensi → wilayah → penduduk → (keluarga →
     * kelahiran/kematian/mutasi → surat → jabatan → pemerintah desa) menyusul
     * saat modulnya dibangun.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sukamaju.desa.id'],
            ['name' => 'Andi Baso', 'password' => bcrypt('admin123')]
        );

        $this->call([
            ReferensiSeeder::class,
            IdentitasDesaSeeder::class,
            WilayahSeeder::class,
            PendudukSeeder::class,
            KeluargaSeeder::class,
            MutasiSeeder::class,
            KelahiranSeeder::class,
            KematianSeeder::class,
            PengaturanSuratSeeder::class,
            JenisSuratSeeder::class,
            SyaratSuratSeeder::class,
            KodeIsianSeeder::class,
            SuratSeeder::class,
            PermohonanSuratSeeder::class,
            JabatanSeeder::class,
            PemerintahDesaSeeder::class,
            IndeksDesaSeeder::class,
            PengaduanSeeder::class,
        ]);
    }
}

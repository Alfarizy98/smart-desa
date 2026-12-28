<?php

namespace Database\Seeders;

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
        $this->call([
            PengaturanSistemSeeder::class,
            HakAksesSeeder::class,
            PenggunaSeeder::class,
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
            KategoriSuratSeeder::class,
            SyaratSuratSeeder::class,
            KodeIsianSeeder::class,
            SuratSeeder::class,
            PermohonanSuratSeeder::class,
            JabatanSeeder::class,
            PemerintahDesaSeeder::class,
            SotkSeeder::class,
            IndeksDesaSeeder::class,
            PengaduanSeeder::class,
            JdihSeeder::class,
            PembangunanSeeder::class, // setelah identitas desa & wilayah
            PetaSeeder::class,
            LembagaSeeder::class, // setelah penduduk
            BukuAdministrasiSeeder::class,
            KesehatanSeeder::class, // setelah penduduk & lembaga (posyandu)
            KeuanganSeeder::class,
            BantuanSeeder::class, // setelah penduduk & keluarga
            AplikasiWebSeeder::class, // setelah pengguna (penulis artikel)
        ]);
    }
}

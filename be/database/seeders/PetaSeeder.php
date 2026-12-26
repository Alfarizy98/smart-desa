<?php

namespace Database\Seeders;

use App\Models\IdentitasDesa;
use App\Models\PetaKategori;
use App\Models\PetaObjek;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

/** Contoh objek peta (fiktif) di sekitar kantor desa. Kategori bawaan dibuat oleh migration. */
class PetaSeeder extends Seeder
{
    public function run(): void
    {
        if (PetaObjek::query()->exists()) {
            return;
        }

        $desa = IdentitasDesa::ambil();
        $lat = $desa->latitude ? (float) $desa->latitude : -7.123456;
        $lng = $desa->longitude ? (float) $desa->longitude : 107.234567;
        $kat = PetaKategori::pluck('id', 'nama');
        $dusun = Wilayah::where('level', 'dusun')->where('locked', false)->orderBy('urutan')->orderBy('id')->pluck('id')->values();
        $t = fn (float $a, float $b) => [round($lng + $b, 7), round($lat + $a, 7)];

        $titik = [
            ['SD Negeri 1 Sukamaju', 'Pendidikan', [0.0012, -0.0019], 'Jl. Pendidikan No. 3', 0],
            ['Masjid Jami Al-Ikhlas', 'Tempat Ibadah', [-0.0008, 0.0014], 'Jl. Raya Desa', 1],
            ['Poskesdes Sukamaju', 'Kesehatan', [0.0004, 0.0021], 'Samping Balai Desa', 0],
            ['Pasar Desa', 'Ekonomi & Pasar', [-0.0022, -0.0009], 'Simpang Tiga Dusun Mawar', 2],
            ['Lapangan Sepak Bola', 'Olahraga', [-0.0029, -0.0026], 'Dusun Cempaka', 3],
            ['Curug Cikaso', 'Wisata', [0.0046, 0.0041], 'Ujung timur desa, ± 1 km dari jalan poros', 1],
        ];
        foreach ($titik as [$nama, $k, [$a, $b], $alamat, $d]) {
            $g = ['type' => 'Point', 'coordinates' => $t($a, $b)];
            $this->buat($kat[$k], $nama, $g, $alamat, $dusun[$d] ?? null);
        }

        $sawah = [$t(0.0030, -0.0045), $t(0.0042, -0.0020), $t(0.0026, -0.0004), $t(0.0014, -0.0030)];
        $this->buat($kat['Lahan Pertanian'], 'Hamparan Sawah Blok Lebak', ['type' => 'Polygon', 'coordinates' => [[...$sawah, $sawah[0]]]], 'Utara Dusun Melati', $dusun[0] ?? null);
        $mukim = [$t(-0.0010, -0.0012), $t(-0.0006, 0.0018), $t(-0.0026, 0.0022), $t(-0.0030, -0.0008)];
        $this->buat($kat['Permukiman'], 'Permukiman Dusun Mawar', ['type' => 'Polygon', 'coordinates' => [[...$mukim, $mukim[0]]]], null, $dusun[2] ?? null);

        $this->buat($kat['Jalan'], 'Jalan Poros Desa', ['type' => 'LineString', 'coordinates' => [$t(0.0040, -0.0040), $t(0.0015, -0.0010), $t(0.0000, 0.0000), $t(-0.0020, 0.0020), $t(-0.0045, 0.0035)]], 'Penghubung Dusun Melati – Dusun Cempaka', null);
        $this->buat($kat['Sungai & Irigasi'], 'Saluran Irigasi Cibaruyan', ['type' => 'LineString', 'coordinates' => [$t(0.0050, -0.0050), $t(0.0036, -0.0028), $t(0.0030, 0.0000), $t(0.0034, 0.0030)]], null, $dusun[0] ?? null);
    }

    private function buat(int $kategori, string $nama, array $g, ?string $alamat, ?int $wilayah): void
    {
        [$lat, $lng] = PetaObjek::titikTengah($g);
        PetaObjek::create([
            'peta_kategori_id' => $kategori, 'nama' => $nama, 'geometri' => $g,
            'latitude' => $lat, 'longitude' => $lng, 'alamat' => $alamat, 'wilayah_id' => $wilayah, 'status' => 'Aktif',
        ]);
    }
}

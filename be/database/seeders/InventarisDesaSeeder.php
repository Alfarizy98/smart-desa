<?php

namespace Database\Seeders;

use App\Models\InventarisDesa;
use Illuminate\Database\Seeder;

/** Contoh isi Buku Inventaris Desa: barang, bangunan, dan tanah kas desa. */
class InventarisDesaSeeder extends Seeder
{
    public function run(): void
    {
        $th = (int) now()->year;

        if (! InventarisDesa::exists()) {
            foreach ([
                ['Gedung Kantor Desa', 'Gedung dan Bangunan', 'Permanen 2 lantai', 1, 'Gedung', $th - 9, 'Bantuan Kabupaten/Kota', 850000000, 'Baik', 'Jl. Poros Desa'],
                ['Balai Pertemuan Desa', 'Gedung dan Bangunan', '12 × 20 m', 1, 'Gedung', $th - 6, 'Dibeli Sendiri', 420000000, 'Rusak Ringan', 'Samping Kantor Desa'],
                ['Laptop Operator', 'Peralatan dan Mesin', 'Core i5, 8 GB', 3, 'Unit', $th - 2, 'Dibeli Sendiri', 27000000, 'Baik', 'Ruang Pelayanan'],
                ['Printer Multifungsi', 'Peralatan dan Mesin', 'Ink tank A4', 2, 'Unit', $th - 3, 'Dibeli Sendiri', 7400000, 'Baik', 'Ruang Pelayanan'],
                ['Sepeda Motor Dinas', 'Peralatan dan Mesin', '125 cc', 1, 'Unit', $th - 5, 'Bantuan Pemerintah', 21500000, 'Baik', 'Garasi Kantor Desa'],
                ['Tenda Pleton', 'Aset Tetap Lainnya', '6 × 12 m', 2, 'Set', $th - 4, 'Sumbangan/Hibah', 18000000, 'Baik', 'Gudang Desa'],
                ['Jalan Rabat Beton Dusun Melati', 'Jalan, Irigasi dan Jaringan', '450 m × 3 m', 1, 'Paket', $th - 1, 'Dibeli Sendiri', 185000000, 'Baik', 'Dusun Melati'],
            ] as $n => [$nama, $gol, $merk, $jml, $sat, $tahun, $asal, $harga, $kondisi, $lokasi]) {
                InventarisDesa::create([
                    'kode_barang' => sprintf('INV-%d-%03d', $tahun, $n + 1), 'nama_barang' => $nama, 'golongan' => $gol, 'merk_tipe' => $merk,
                    'jumlah' => $jml, 'satuan' => $sat, 'tahun_perolehan' => $tahun, 'asal' => $asal, 'harga' => $harga,
                    'kondisi' => $kondisi, 'lokasi' => $lokasi,
                ]);
            }
            InventarisDesa::create([
                'kode_barang' => sprintf('INV-%d-099', $th - 8), 'nama_barang' => 'Komputer Rakitan Lama', 'golongan' => 'Peralatan dan Mesin',
                'jumlah' => 1, 'satuan' => 'Unit', 'tahun_perolehan' => $th - 8, 'asal' => 'Dibeli Sendiri', 'harga' => 6500000,
                'kondisi' => 'Rusak Berat', 'tanggal_hapus' => now()->startOfYear()->addMonths(2), 'alasan_hapus' => 'Rusak',
            ]);
        }

        if (! InventarisDesa::where('golongan', InventarisDesa::TANAH)->exists()) {
            foreach ([
                ['Tanah Kas Desa — Sawah Bengkok', 'Hak Pakai', '12.04.03.2001.00045', 12500, 'S-III', 'Asli Milik Desa', 0, 'Sawah', true, true, 'Blok Sawah Lebak, Dusun Mawar'],
                ['Tanah Kantor Desa', 'Hak Pakai', '12.04.03.2001.00046', 1850, null, 'Dibeli Sendiri', 370000000, 'Perkantoran', true, true, 'Kompleks Kantor Desa'],
                ['Tanah Kas Desa — Tegalan', 'Belum Bersertifikat', null, 4200, 'D-II', 'Sumbangan/Hibah', 84000000, 'Tegalan/Ladang', false, false, 'Dusun Kenanga'],
            ] as [$nama, $hak, $sert, $luas, $kelas, $asal, $harga, $guna, $patok, $papan, $lokasi]) {
                $tgl = now()->subYears(12)->startOfYear();
                InventarisDesa::create([
                    'kode_barang' => InventarisDesa::kodeBerikutnya($tgl->year), 'nama_barang' => $nama, 'golongan' => InventarisDesa::TANAH,
                    'jumlah' => 1, 'satuan' => 'Bidang', 'tahun_perolehan' => $tgl->year, 'asal' => $asal, 'harga' => $harga, 'kondisi' => 'Baik',
                    'lokasi' => $lokasi, 'luas' => $luas, 'status_hak' => $hak, 'nomor_sertifikat' => $sert, 'kelas' => $kelas,
                    'penggunaan' => $guna, 'tanggal_perolehan' => $tgl, 'patok_batas' => $patok, 'papan_nama' => $papan,
                ]);
            }
        }
    }
}

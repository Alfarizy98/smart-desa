<?php

namespace Database\Seeders;

use App\Models\AgendaSurat;
use App\Models\InventarisDesa;
use App\Models\TanahDesa;
use Illuminate\Database\Seeder;

/** Contoh isi buku administrasi yang tidak punya sumber modul lain: inventaris, tanah, agenda surat. */
class BukuAdministrasiSeeder extends Seeder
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

        if (! TanahDesa::exists()) {
            foreach ([
                [TanahDesa::KAS_DESA, 'Pemerintah Desa', 'Hak Pakai', '12.04.03.2001.00045', 12500, 'S-III', 'Asli Milik Desa', 'Sawah', true, true, 'Blok Sawah Lebak, Dusun Mawar'],
                [TanahDesa::KAS_DESA, 'Pemerintah Desa', 'Hak Pakai', '12.04.03.2001.00046', 1850, null, 'Pembelian', 'Perkantoran', true, true, 'Kompleks Kantor Desa'],
                [TanahDesa::KAS_DESA, 'Pemerintah Desa', 'Belum Bersertifikat', null, 4200, 'D-II', 'Hibah', 'Tegalan/Ladang', false, false, 'Dusun Kenanga'],
                [TanahDesa::DI_DESA, 'Masjid Jami Nurul Huda (Wakaf)', 'Hak Milik', '12.04.03.2001.01120', 950, null, null, 'Fasilitas Umum', false, false, 'Dusun Melati'],
                [TanahDesa::DI_DESA, 'Koperasi Tani Makmur', 'Hak Guna Bangunan', '12.04.03.2001.00502', 600, null, null, 'Perdagangan/Jasa', false, false, 'Jl. Poros Desa'],
            ] as [$kat, $pemilik, $hak, $sert, $luas, $kelas, $asal, $guna, $patok, $papan, $lokasi]) {
                TanahDesa::create([
                    'kategori' => $kat, 'pemilik' => $pemilik, 'status_hak' => $hak, 'nomor_sertifikat' => $sert, 'luas' => $luas,
                    'kelas' => $kelas, 'asal_perolehan' => $asal, 'tanggal_perolehan' => $asal ? now()->subYears(12)->startOfYear() : null,
                    'penggunaan' => $guna, 'patok_batas' => $patok, 'papan_nama' => $papan, 'lokasi' => $lokasi,
                ]);
            }
        }

        if (! AgendaSurat::exists()) {
            $data = [
                ['Masuk', 40, '005/412/Kec', 'Camat', 'Undangan Rapat Koordinasi Musrenbang Kecamatan', 'Sekdes — hadir bersama Kasi Kesra'],
                ['Masuk', 25, '440/118/PKM', 'Kepala Puskesmas', 'Jadwal Bulan Penimbangan Balita (Februari & Agustus)', 'Kasi Kesra — koordinasi posyandu'],
                ['Masuk', 9, '140/77/DPMD', 'Kepala Dinas PMD Kabupaten', 'Permintaan Laporan Realisasi Dana Desa Tahap I', 'Kaur Keuangan — segera'],
                ['Keluar', 33, '005/021/DS', 'Ketua RT/RW se-Desa', 'Undangan Musyawarah Dusun', null],
                ['Keluar', 18, '440/030/DS', 'Kepala Puskesmas', 'Laporan Hasil Penimbangan Balita', null],
                ['Keluar', 4, '140/041/DS', 'Camat', 'Laporan Bulanan Administrasi Kependudukan', null],
            ];
            foreach ($data as [$jenis, $hariLalu, $no, $pihak, $perihal, $disposisi]) {
                $tgl = now()->subDays($hariLalu);
                AgendaSurat::create([
                    'jenis' => $jenis, 'tahun' => $tgl->year, 'nomor_agenda' => AgendaSurat::nomorBerikutnya($jenis, $tgl->year),
                    'tanggal' => $tgl, 'nomor_surat' => $no, 'tanggal_surat' => $tgl->copy()->subDays($jenis === 'Masuk' ? 2 : 0),
                    'pihak' => $pihak, 'perihal' => $perihal, 'disposisi' => $disposisi,
                    'keterangan' => $jenis === 'Keluar' ? 'Diantar langsung, diterima staf TU' : null,
                ]);
            }
        }
    }
}

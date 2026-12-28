<?php

namespace Database\Seeders;

use App\Models\KeuanganApbdes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Contoh APBDes tahun berjalan (Ditetapkan, terbit) dengan rincian Permendagri 20/2018
 * dan transaksi realisasi bertahap (hanya tanggal yang sudah lewat).
 */
class KeuanganSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = (int) now()->year;
        if (KeuanganApbdes::where('tahun', $tahun)->exists()) {
            return;
        }

        $apbdes = KeuanganApbdes::create([
            'tahun' => $tahun, 'status' => 'Ditetapkan', 'nomor_perdes' => '2 Tahun '.$tahun,
            'tanggal_penetapan' => Carbon::create($tahun, 1, 15), 'terbit' => true,
        ]);

        // [kelompok, rekening, kode, uraian, sumber, anggaran, [[bulan, persen realisasi], ...]]
        $rincian = [
            ['pendapatan', '4.1.1', null, 'Hasil Usaha BUMDes', null, 45_000_000, [[6, 50], [12, 45]]],
            ['pendapatan', '4.1.2', null, 'Sewa Tanah Kas Desa', null, 30_000_000, [[3, 100]]],
            ['pendapatan', '4.2.1', null, 'Dana Desa', null, 1_050_000_000, [[3, 40], [6, 40], [9, 20]]],
            ['pendapatan', '4.2.2', null, 'Bagi Hasil Pajak & Retribusi Kabupaten', null, 65_000_000, [[5, 50], [11, 45]]],
            ['pendapatan', '4.2.3', null, 'Alokasi Dana Desa', null, 480_000_000, [[3, 25], [6, 25], [9, 25], [12, 25]]],
            ['pendapatan', '4.2.4', null, 'Bantuan Keuangan Provinsi', null, 100_000_000, [[8, 100]]],
            ['belanja', '1', '1.1.01', 'Penghasilan Tetap & Tunjangan Kepala Desa dan Perangkat', 'ADD', 360_000_000, [[3, 25], [6, 25], [9, 25], [12, 25]]],
            ['belanja', '1', '1.1.02', 'Operasional Pemerintahan Desa', 'ADD', 85_000_000, [[4, 30], [8, 30], [11, 30]]],
            ['belanja', '1', '1.2.01', 'Penyediaan Sarana & Prasarana Kantor Desa', 'PAD', 40_000_000, [[7, 80]]],
            ['belanja', '2', '2.1.01', 'Penyelenggaraan Posyandu (PMT & Insentif Kader)', 'DDS', 60_000_000, [[4, 25], [7, 25], [10, 25]]],
            ['belanja', '2', '2.1.02', 'Kegiatan Pencegahan & Penurunan Stunting', 'DDS', 45_000_000, [[5, 40], [9, 40]]],
            ['belanja', '2', '2.2.01', 'Pembangunan Jalan Usaha Tani Dusun I', 'DDS', 250_000_000, [[5, 40], [8, 50]]],
            ['belanja', '2', '2.2.02', 'Rehabilitasi Saluran Irigasi Tersier', 'DDS', 180_000_000, [[7, 60], [10, 30]]],
            ['belanja', '2', '2.3.01', 'Pembangunan Sumur Bor Air Bersih', 'BKP', 100_000_000, [[9, 70]]],
            ['belanja', '3', '3.1.01', 'Pembinaan Karang Taruna', 'ADD', 25_000_000, [[8, 60]]],
            ['belanja', '3', '3.2.01', 'Peringatan Hari Besar Keagamaan', 'PAD', 20_000_000, [[4, 50], [12, 40]]],
            ['belanja', '4', '4.1.01', 'Pelatihan Kewirausahaan UMKM', 'DDS', 35_000_000, [[6, 90]]],
            ['belanja', '4', '4.2.01', 'Pelatihan Pertanian Organik', 'DDS', 30_000_000, [[10, 85]]],
            ['belanja', '5', '5.1.01', 'BLT Dana Desa (90 KPM)', 'DDS', 324_000_000, [[3, 25], [6, 25], [9, 25], [12, 25]]],
            ['belanja', '5', '5.2.01', 'Penanggulangan Bencana & Keadaan Darurat', 'DDS', 25_000_000, [[11, 30]]],
            ['pembiayaan_terima', '6.1.1', null, 'SiLPA Tahun '.($tahun - 1), null, 120_000_000, [[1, 100]]],
            ['pembiayaan_keluar', '6.2.2', null, 'Penyertaan Modal BUMDes', null, 50_000_000, [[8, 100]]],
        ];

        $nomor = 0;
        foreach ($rincian as [$kelompok, $rekening, $kode, $uraian, $sumber, $anggaran, $realisasi]) {
            $r = $apbdes->anggaran()->create(compact('kelompok', 'rekening', 'kode', 'uraian', 'anggaran') + ['sumber_dana' => $sumber]);
            foreach ($realisasi as $i => [$bulan, $persen]) {
                $tgl = Carbon::create($tahun, $bulan, min(10 + $i * 3, 28));
                if ($tgl->isFuture()) {
                    continue;
                }
                $r->realisasi()->create([
                    'tanggal' => $tgl,
                    'uraian' => ($kelompok === 'pendapatan' || $kelompok === 'pembiayaan_terima' ? 'Penerimaan ' : 'Pembayaran ').$uraian.(count($realisasi) > 1 ? ' tahap '.($i + 1) : ''),
                    'nomor_bukti' => sprintf('BKU/%d/%03d', $tahun, ++$nomor),
                    'jumlah' => intdiv($anggaran * $persen, 100),
                ]);
            }
        }
    }
}

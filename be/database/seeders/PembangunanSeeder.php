<?php

namespace Database\Seeders;

use App\Models\IdentitasDesa;
use App\Models\Pembangunan;
use App\Models\Wilayah;
use App\Services\PembangunanService;
use Illuminate\Database\Seeder;

/** Contoh kegiatan pembangunan (data fiktif) + dokumentasi progres, di sekitar koordinat kantor desa. */
class PembangunanSeeder extends Seeder
{
    public function run(): void
    {
        if (Pembangunan::query()->exists()) {
            return;
        }

        $desa = IdentitasDesa::ambil();
        $lat = $desa->latitude ? (float) $desa->latitude : -7.123456;
        $lng = $desa->longitude ? (float) $desa->longitude : 107.234567;
        $dusun = Wilayah::where('level', 'dusun')->where('locked', false)->orderBy('urutan')->orderBy('id')->pluck('id')->values();
        $tahun = (int) now()->year;
        $layanan = app(PembangunanService::class);

        $contoh = [
            ['Pengaspalan Jalan Lingkungan RT 02', 'Dana Desa (DDS)', 185000000, '450 m × 3 m', 0, 'Jl. Kenanga RT 02/RW 01', [0.0021, -0.0015], [[5, 0, 'Pengukuran dan pembersihan badan jalan.'], [4, 45, 'Pemadatan dan lapis pondasi agregat selesai.'], [3, 100, 'Pengaspalan selesai, jalan sudah dapat dilalui.']]],
            ['Pembangunan Drainase Dusun', 'Dana Desa (DDS)', 96500000, '220 m', 1, 'Sepanjang Jl. Mawar', [-0.0018, 0.0024], [[2, 30, 'Galian saluran tahap pertama.'], [1, 65, 'Pemasangan pasangan batu kali sisi kiri.']]],
            ['Rehabilitasi Posyandu Melati', 'Alokasi Dana Desa (ADD)', 48000000, '1 unit', 0, 'Komplek Posyandu Melati', [0.0009, 0.0011], [[0, 20, 'Pembongkaran atap lama.']]],
            ['Pembangunan Sumur Bor Air Bersih', 'Bantuan Keuangan Kabupaten/Kota', 75000000, '1 titik, kedalaman 80 m', 2, 'Lapangan Dusun Cempaka', [-0.0027, -0.0021], []],
            ['Penerangan Jalan Umum Tenaga Surya', 'Dana Desa (DDS)', 62000000, '12 titik lampu', 3, 'Jalan poros desa', [0.0031, 0.0008], [[15, 50, 'Pemasangan 6 tiang lampu.'], [14, 100, 'Seluruh lampu terpasang dan menyala.']], $tahun - 1],
            ['Talud Penahan Tanah Sungai', 'Bantuan Keuangan Provinsi', 132000000, '120 m × 2 m', 1, 'Tepi sungai RT 04', [-0.0035, 0.0032], [[16, 100, 'Pekerjaan talud selesai.']], $tahun - 1],
        ];

        foreach ($contoh as $i => $c) {
            [$judul, $sumber, $anggaran, $volume, $idxDusun, $lokasi, [$dLat, $dLng], $dok] = $c;
            $th = $c[8] ?? $tahun; // tahun anggaran (dokumentasi tetap relatif hari ini)
            $p = $layanan->buat([
                'judul' => $judul,
                'bidang' => 'Pelaksanaan Pembangunan Desa',
                'tahun_anggaran' => $th,
                'sumber_dana' => $sumber,
                'anggaran' => $anggaran,
                'sifat_proyek' => $i === 1 ? 'Lanjutan' : 'Baru',
                'volume' => $volume,
                'pelaksana' => 'Tim Pelaksana Kegiatan (TPK) Desa',
                'tanggal_mulai' => $dok ? now()->subMonths($dok[0][0])->startOfMonth()->toDateString() : null,
                'tanggal_selesai' => $dok ? now()->subMonths($dok[0][0])->addMonths(4)->endOfMonth()->toDateString() : null,
                'wilayah_id' => $dusun[$idxDusun] ?? null,
                'lokasi' => $lokasi,
                'latitude' => round($lat + $dLat, 7),
                'longitude' => round($lng + $dLng, 7),
                'manfaat' => 'Meningkatkan sarana prasarana dan kenyamanan warga.',
                'status_publikasi' => 'Terbit',
            ], null, null, null);

            // tanggal dokumentasi relatif terhadap hari ini (n bulan lalu), selalu di masa lalu
            foreach ($dok as [$bulanLalu, $persen, $ket]) {
                $tgl = now()->subMonths($bulanLalu)->startOfMonth()->addDays(min(9, now()->day - 1))->toDateString();
                $layanan->tambahDokumentasi($p, ['tanggal' => $tgl, 'persentase' => $persen, 'keterangan' => $ket], null, null, null);
            }
        }
    }
}

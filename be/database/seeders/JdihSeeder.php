<?php

namespace Database\Seeders;

use App\Models\IdentitasDesa;
use App\Models\JdihDokumen;
use Illuminate\Database\Seeder;

class JdihSeeder extends Seeder
{
    public function run(): void
    {
        if (JdihDokumen::query()->exists()) {
            return;
        }

        $desa = IdentitasDesa::ambil();
        $namaDesa = $desa->nama_desa ?: 'Sukamaju';
        $pemrakarsa = 'Pemerintah '.($desa->sebutan_desa ?: 'Desa').' '.$namaDesa;

        $contoh = [
            [
                'tipe_dokumen' => 'Peraturan Perundang-undangan',
                'jenis' => 'Peraturan Desa (Perdes)',
                'nomor' => '01 Tahun 2026',
                'tahun' => 2026,
                'judul' => 'Anggaran Pendapatan dan Belanja Desa (APBDes) Tahun Anggaran 2026',
                'teu_badan' => $pemrakarsa,
                'tempat_penetapan' => $namaDesa,
                'tanggal_penetapan' => '2026-01-15',
                'tanggal_pengundangan' => '2026-01-16',
                'sumber' => 'Lembaran Desa '.$namaDesa.' Tahun 2026 Nomor 1',
                'bidang_hukum' => 'Keuangan & Aset Desa',
                'subjek' => 'APBDes, Keuangan Desa, Anggaran',
                'bahasa' => 'Bahasa Indonesia',
                'abstrak' => 'Mengatur rincian pendapatan desa, belanja bidang penyelenggaraan pemerintahan, pembangunan, pembinaan kemasyarakatan, pemberdayaan masyarakat, serta pembiayaan desa tahun anggaran 2026.',
                'status_hukum' => 'Berlaku',
                'status_publikasi' => 'Terbit',
            ],
            [
                'tipe_dokumen' => 'Peraturan Perundang-undangan',
                'jenis' => 'Peraturan Kepala Desa (Perkades)',
                'nomor' => '03 Tahun 2026',
                'tahun' => 2026,
                'judul' => 'Penjabaran Anggaran Pendapatan dan Belanja Desa Tahun Anggaran 2026',
                'teu_badan' => $pemrakarsa,
                'tempat_penetapan' => $namaDesa,
                'tanggal_penetapan' => '2026-01-20',
                'tanggal_pengundangan' => '2026-01-21',
                'sumber' => 'Berita Desa '.$namaDesa.' Tahun 2026 Nomor 3',
                'bidang_hukum' => 'Keuangan & Aset Desa',
                'subjek' => 'Penjabaran APBDes, Pelaksanaan Anggaran',
                'bahasa' => 'Bahasa Indonesia',
                'abstrak' => 'Pedoman teknis pelaksanaan dan penjabaran kegiatan serta rincian objek belanja yang bersumber dari APBDes Tahun Anggaran 2026.',
                'status_hukum' => 'Berlaku',
                'status_publikasi' => 'Terbit',
            ],
            [
                'tipe_dokumen' => 'Peraturan Perundang-undangan',
                'jenis' => 'Keputusan Kepala Desa (SK Kades)',
                'nomor' => '141/12/SK/2026',
                'tahun' => 2026,
                'judul' => 'Pembentukan Tim Penyusun Rencana Kerja Pemerintah Desa (RKPDes) Tahun 2027',
                'teu_badan' => $pemrakarsa,
                'tempat_penetapan' => $namaDesa,
                'tanggal_penetapan' => '2026-06-10',
                'tanggal_pengundangan' => '2026-06-10',
                'sumber' => 'Keputusan Kepala Desa '.$namaDesa.' Tahun 2026',
                'bidang_hukum' => 'Pemerintahan Desa',
                'subjek' => 'RKPDes, Perencanaan Pembangunan, Tim Penyusun',
                'bahasa' => 'Bahasa Indonesia',
                'abstrak' => 'Menetapkan susunan keanggotaan, tugas, dan tanggung jawab Tim Penyusun RKPDes Tahun 2027 sebagai dasar penyusunan program prioritas desa.',
                'status_hukum' => 'Berlaku',
                'status_publikasi' => 'Terbit',
            ],
            [
                'tipe_dokumen' => 'Peraturan Perundang-undangan',
                'jenis' => 'Peraturan Desa (Perdes)',
                'nomor' => '04 Tahun 2025',
                'tahun' => 2025,
                'judul' => 'Pengelolaan Kebersihan dan Bank Sampah Berbasis Masyarakat',
                'teu_badan' => $pemrakarsa,
                'tempat_penetapan' => $namaDesa,
                'tanggal_penetapan' => '2025-08-18',
                'tanggal_pengundangan' => '2025-08-19',
                'sumber' => 'Lembaran Desa '.$namaDesa.' Tahun 2025 Nomor 4',
                'bidang_hukum' => 'Lingkungan Hidup',
                'subjek' => 'Sampah, Lingkungan, Kebersihan Desa',
                'bahasa' => 'Bahasa Indonesia',
                'abstrak' => 'Mengatur tata cara pemilahan sampah rumah tangga, pengelolaan bank sampah tingkat dusun, serta peran serta masyarakat dalam menjaga kebersihan lingkungan desa.',
                'status_hukum' => 'Berlaku',
                'status_publikasi' => 'Terbit',
            ],
        ];

        foreach ($contoh as $row) {
            $row['slug'] = JdihDokumen::buatSlugUnik($row['judul']);
            JdihDokumen::create($row);
        }
    }
}

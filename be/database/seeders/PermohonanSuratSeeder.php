<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use Illuminate\Database\Seeder;

/**
 * Permohonan surat dari surat-permohonan.json (10 baris).
 * - Nama jenis dipetakan ke surat-jenis.json; tak berpadanan → jenis_surat_id NULL.
 * - Pemohon di-link via NIK. NIK yang tidak ada di data penduduk = orang luar desa →
 *   dibuat sebagai penduduk NON-WARGA (pemohon selalu penduduk_id, satu jalur).
 * - Data historis: status lanjut (Menunggu TTD dst.) tanpa surat_id.
 */
class PermohonanSuratSeeder extends Seeder
{
    /** nama di surat-permohonan.json => nama di surat-jenis.json */
    private const PETA_JENIS = [
        'Keterangan Usaha' => 'Surat Keterangan Usaha',
    ];

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/surat-permohonan.json')), true);
        $jenisPerNama = JenisSurat::pluck('id', 'nama');

        foreach ($data as $row) {
            $namaJenis = self::PETA_JENIS[$row['jenis_surat']] ?? $row['jenis_surat'];
            $pemohon = Penduduk::semua()->firstOrCreate(
                ['nik' => $row['nik']],
                ['nama' => $row['nama_penduduk'], 'status_warga' => Penduduk::NON_WARGA, 'telepon' => $row['no_hp']],
            );

            PermohonanSurat::updateOrCreate(
                ['nik_pemohon' => $row['nik'], 'tanggal_kirim' => $row['tanggal_kirim']],
                [
                    'no_antrean' => $row['no_antrean'],
                    'jenis_surat_id' => $jenisPerNama[$namaJenis] ?? null,
                    'nama_surat' => $namaJenis,
                    'penduduk_id' => $pemohon->id,
                    'nama_pemohon' => $pemohon->nama,
                    'no_hp' => $row['no_hp'] ?: null,
                    'keperluan' => $row['keterangan'],
                    'status' => in_array($row['status'], PermohonanSurat::STATUS, true) ? $row['status'] : PermohonanSurat::DIPERIKSA,
                    'catatan' => $row['catatan'] ?? null,
                ]
            );
        }
    }
}

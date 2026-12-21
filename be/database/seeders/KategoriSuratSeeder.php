<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use Illuminate\Database\Seeder;

class KategoriSuratSeeder extends Seeder
{
    public function run(): void
    {
        $bawaan = [
            ['nama' => 'Surat Keterangan', 'deskripsi' => 'Keterangan domisili, usaha, tidak mampu, dan lainnya', 'urutan' => 1],
            ['nama' => 'Surat Pengantar', 'deskripsi' => 'Pengantar KTP, SKCK, nikah, dan keperluan instansi', 'urutan' => 2],
            ['nama' => 'Kependudukan & Peristiwa', 'deskripsi' => 'Kelahiran, kematian, pindah datang/keluar, dan KK', 'urutan' => 3],
            ['nama' => 'Lainnya', 'deskripsi' => 'Surat rekomendasi, izin, dan dokumen lainnya', 'urutan' => 4],
        ];

        $ids = [];
        foreach ($bawaan as $row) {
            $ids[$row['nama']] = KategoriSurat::firstOrCreate(
                ['nama' => $row['nama']],
                ['deskripsi' => $row['deskripsi'], 'urutan' => $row['urutan'], 'aktif' => true]
            )->id;
        }

        // Tautkan jenis surat yang belum memiliki kategori
        foreach (JenisSurat::whereNull('kategori_surat_id')->get(['id', 'nama']) as $j) {
            $n = strtolower($j->nama);
            $kat = match (true) {
                str_contains($n, 'pengantar') => 'Surat Pengantar',
                str_contains($n, 'lahir') || str_contains($n, 'mati') || str_contains($n, 'kematian') || str_contains($n, 'pindah') || str_contains($n, 'keluarga') => 'Kependudukan & Peristiwa',
                str_contains($n, 'keterangan') || str_contains($n, 'sktm') || str_contains($n, 'domisili') || str_contains($n, 'usaha') => 'Surat Keterangan',
                default => 'Lainnya',
            };
            $j->update(['kategori_surat_id' => $ids[$kat]]);
        }
    }
}

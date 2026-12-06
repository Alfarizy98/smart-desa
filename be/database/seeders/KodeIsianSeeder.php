<?php

namespace Database\Seeders;

use App\Models\KodeIsian;
use Illuminate\Database\Seeder;

/**
 * Contoh kode isian kustom. Tiga kode manual dipakai template contoh
 * Surat Keterangan Usaha (diisi operator saat cetak).
 */
class KodeIsianSeeder extends Seeder
{
    public const DATA = [
        ['kode' => 'nama_usaha', 'keterangan' => 'Nama usaha', 'tipe' => KodeIsian::MANUAL, 'sumber_field' => null],
        ['kode' => 'jenis_usaha', 'keterangan' => 'Jenis / bidang usaha', 'tipe' => KodeIsian::MANUAL, 'sumber_field' => null],
        ['kode' => 'alamat_usaha', 'keterangan' => 'Alamat tempat usaha', 'tipe' => KodeIsian::MANUAL, 'sumber_field' => null],
        ['kode' => 'pendidikan_pemohon', 'keterangan' => 'Pendidikan terakhir pemohon', 'tipe' => KodeIsian::PENDUDUK, 'sumber_field' => 'pendidikan_kk'],
        ['kode' => 'nip_kades', 'keterangan' => 'NIP kepala desa', 'tipe' => KodeIsian::DESA, 'sumber_field' => 'nip_kepala_desa'],
    ];

    public function run(): void
    {
        foreach (self::DATA as $row) {
            KodeIsian::updateOrCreate(['kode' => $row['kode']], $row);
        }
    }
}

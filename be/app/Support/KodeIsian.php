<?php

namespace App\Support;

/**
 * Registry kode isian SISTEM untuk template surat — [kode] di template diganti
 * nilai nyata saat surat dicetak (mail-merge, pola OpenSID).
 *
 * Langkah 2 (sekarang): daftar kode untuk menu "Kode Isian" di editor template.
 * Langkah 3: + resolver nilai (desa / surat / pemohon) + kode kustom dari tabel
 * kode_isian (tipe penduduk|desa|manual). Kode tak dikenal dibiarkan apa adanya.
 */
class KodeIsian
{
    /** kelompok => [kode => keterangan] */
    public const SISTEM = [
        'Desa' => [
            'logo' => 'Logo desa (gambar)',
            'nama_desa' => 'Nama desa',
            'sebutan_desa' => 'Sebutan: Desa / Kelurahan',
            'kode_desa' => 'Kode desa',
            'nama_kecamatan' => 'Nama kecamatan',
            'nama_kabupaten' => 'Nama kabupaten/kota',
            'nama_provinsi' => 'Nama provinsi',
            'alamat_desa' => 'Alamat kantor desa',
            'kode_pos' => 'Kode pos',
            'nama_kades' => 'Nama kepala desa',
            'jabatan_kades' => 'Jabatan penandatangan',
        ],
        'Surat' => [
            'nama_surat' => 'Nama jenis surat',
            'nomor_surat' => 'Nomor surat',
            'kode_surat' => 'Kode / klasifikasi surat',
            'tanggal_surat' => 'Tanggal surat (mis. 6 Desember 2026)',
            'keperluan' => 'Keperluan surat',
            'masa_berlaku' => 'Masa berlaku surat',
        ],
        'Pemohon' => [
            'nama_pemohon' => 'Nama pemohon',
            'nik_pemohon' => 'NIK pemohon',
            'no_kk_pemohon' => 'No. KK pemohon',
            'jenis_kelamin_pemohon' => 'Jenis kelamin',
            'ttl_pemohon' => 'Tempat, tanggal lahir',
            'agama_pemohon' => 'Agama',
            'status_kawin_pemohon' => 'Status perkawinan',
            'pekerjaan_pemohon' => 'Pekerjaan',
            'kewarganegaraan_pemohon' => 'Kewarganegaraan',
            'alamat_pemohon' => 'Alamat lengkap (RT/RW/dusun)',
        ],
    ];

    /** Daftar datar untuk menu editor: [{kode, keterangan, kelompok}]. */
    public static function untukEditor(): array
    {
        $hasil = [];
        foreach (self::SISTEM as $kelompok => $kode) {
            foreach ($kode as $k => $ket) {
                $hasil[] = ['kode' => $k, 'keterangan' => $ket, 'kelompok' => $kelompok];
            }
        }

        return $hasil;
    }
}

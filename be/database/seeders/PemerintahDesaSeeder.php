<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use Illuminate\Database\Seeder;

class PemerintahDesaSeeder extends Seeder
{
    /**
     * Perangkat desa dari pemerintah-desa.json. Butuh JabatanSeeder (jabatan → jabatan_id)
     * dan PendudukSeeder (nik → penduduk_id; null bila NIK tak ada di data penduduk).
     * Kolom duplikat JSON (no_sk, tanggal_pengangkatan, tanggal_pemberhentian, status)
     * dipakai sebagai cadangan bila pasangan *_sk_* / status_pegawai kosong.
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/pemerintah-desa.json')), true);
        $jabatan = Jabatan::pluck('id', 'nama');
        $penduduk = Penduduk::semua()->whereNotNull('nik')->pluck('id', 'nik');
        $isi = fn ($v) => ($v === '' || $v === '-' || $v === null) ? null : $v;

        foreach ($data as $r) {
            if (! isset($jabatan[$r['jabatan']])) {
                continue; // jabatan tidak dikenal di master → lewati
            }

            PemerintahDesa::updateOrCreate(
                ['nama' => $r['nama'], 'jabatan_id' => $jabatan[$r['jabatan']]],
                [
                    'urutan' => $r['urutan'],
                    'penduduk_id' => $penduduk[$r['nik']] ?? null,
                    'nik' => $isi($r['nik']),
                    'gelar_depan' => $isi($r['gelar_depan']),
                    'gelar_belakang' => $isi($r['gelar_belakang']),
                    'nama_dengan_gelar' => $isi($r['nama_dengan_gelar']),
                    'tag_id_card' => $isi($r['tag_id_card']),
                    'tempat_lahir' => $isi($r['tempat_lahir']),
                    'tanggal_lahir' => $isi($r['tanggal_lahir']),
                    'jenis_kelamin' => $r['jenis_kelamin'],
                    'pendidikan' => $isi($r['pendidikan']),
                    'agama' => $isi($r['agama']),
                    'foto' => $isi($r['foto']),
                    'nipd' => $isi($r['nipd']),
                    'nip' => $isi($r['nip']),
                    'pangkat_golongan' => $isi($r['pangkat_golongan']),
                    'no_sk_pengangkatan' => $isi($r['no_sk_pengangkatan']) ?? $isi($r['no_sk']),
                    'tanggal_sk_pengangkatan' => $isi($r['tanggal_sk_pengangkatan']) ?? $isi($r['tanggal_pengangkatan']),
                    'no_sk_pemberhentian' => $isi($r['no_sk_pemberhentian']),
                    'tanggal_sk_pemberhentian' => $isi($r['tanggal_sk_pemberhentian']) ?? $isi($r['tanggal_pemberhentian']),
                    'masa_jabatan' => $isi($r['masa_jabatan']),
                    'status_pegawai' => $isi($r['status_pegawai']) ?? $isi($r['status']) ?? 'Aktif',
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\HakAkses;
use App\Models\Jabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    /**
     * Master jabatan dari jabatan.json. `jabatan_atasan_id` di JSON merujuk `id` JSON —
     * dipetakan ke id DB pada lintasan kedua (setelah semua baris ada).
     * `jabatan_atasan` (nama) & `jml_pegawai` tidak disimpan (turunan).
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/jabatan.json')), true);
        $idDb = [];

        foreach ($data as $r) {
            $idDb[$r['id']] = Jabatan::updateOrCreate(['nama' => $r['nama']], [
                'urutan' => $r['urutan'],
                'kode' => $r['kode'] ?: null,
                'tupoksi' => $r['tupoksi'] ?: null,
                'bagan_tingkat' => $r['bagan_tingkat'] ?: null,
                'bagan_offset' => $r['bagan_offset'] ?: null,
                'bagan_layout' => $r['bagan_layout'] ?: 'Tidak Ada Layout',
                'bagan_warna' => strtoupper($r['bagan_warna'] ?: Jabatan::WARNA_DEFAULT),
                'status' => $r['status'] ?: 'Aktif',
            ])->id;
        }

        foreach ($data as $r) {
            Jabatan::whereKey($idDb[$r['id']])->update([
                'jabatan_atasan_id' => $idDb[$r['jabatan_atasan_id']] ?? null,
            ]);
        }

        // Tautkan grup hak akses yang namanya sesuai master jabatan (bila belum tertaut).
        $idByNama = Jabatan::pluck('id', 'nama');
        foreach ($idByNama as $nama => $jid) {
            HakAkses::where('nama', $nama)->where('inti', false)->whereNull('jabatan_id')
                ->update(['jabatan_id' => $jid]);
        }
    }
}

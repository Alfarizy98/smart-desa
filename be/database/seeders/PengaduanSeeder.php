<?php

namespace Database\Seeders;

use App\Models\Pengaduan;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PengaduanSeeder extends Seeder
{
    /**
     * Pengaduan dari pengaduan.json. `dusun` (nama) → wilayah_id; NIK pelapor yang
     * cocok dgn penduduk → penduduk_id; lampiran (nama berkas) → path "pengaduan/…".
     */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/pengaduan.json')), true);
        $dusun = Wilayah::where('level', 'dusun')->pluck('id', 'nama');

        DB::transaction(function () use ($data, $dusun) {
            foreach ($data as $r) {
                $p = Pengaduan::updateOrCreate(['kode_tiket' => $r['kode_tiket']], [
                    'anonim' => (bool) $r['anonim'],
                    'penduduk_id' => $r['nik_pelapor'] ? Penduduk::semua()->where('nik', $r['nik_pelapor'])->value('id') : null,
                    'nama_pelapor' => $r['nama_pelapor'],
                    'nik_pelapor' => $r['nik_pelapor'],
                    'kontak' => $r['kontak'],
                    'kategori' => $r['kategori'],
                    'wilayah_id' => $dusun[$r['dusun']] ?? null,
                    'judul' => $r['judul'],
                    'isi' => $r['isi'],
                    'lokasi' => $r['lokasi'],
                    'lampiran' => $r['lampiran'] ? 'pengaduan/'.$r['lampiran'] : null,
                    'tanggal_lapor' => $r['tanggal_lapor'],
                    'status' => $r['status'],
                ]);

                $p->tanggapan()->delete();
                foreach ($r['tanggapan'] as $t) {
                    $p->tanggapan()->create(['tanggal' => $t['tanggal'], 'oleh' => $t['oleh'], 'isi' => $t['isi']]);
                }
            }
        });
    }
}

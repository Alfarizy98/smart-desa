<?php

namespace Database\Seeders;

use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    /**
     * Bangun hierarki dusun → RW → RT dari wilayah-*.json.
     * Kolom agregat (kk/jumlah/laki/perempuan) TIDAK disimpan — dihitung dari relasi.
     * ketua_id di-link belakangan oleh PendudukSeeder (butuh data penduduk dulu).
     */
    public function run(): void
    {
        $baca = fn (string $f) => json_decode(file_get_contents(database_path("seeders/data/{$f}")), true);

        foreach ($baca('wilayah-dusun.json') as $i => $d) {
            Wilayah::updateOrCreate(
                ['level' => 'dusun', 'nama' => $d['dusun'], 'parent_id' => null],
                ['urutan' => $i, 'locked' => (bool) ($d['locked'] ?? false)]
            );
        }

        foreach ($baca('wilayah-rw.json') as $i => $r) {
            $dusun = Wilayah::where('level', 'dusun')->where('nama', $r['dusun'])->first();
            if ($dusun) {
                Wilayah::updateOrCreate(
                    ['level' => 'rw', 'nama' => $r['rw'], 'parent_id' => $dusun->id],
                    ['urutan' => $i]
                );
            }
        }

        foreach ($baca('wilayah-rt.json') as $i => $r) {
            $rw = Wilayah::where('level', 'rw')->where('nama', $r['rw'])
                ->whereHas('parent', fn ($q) => $q->where('nama', $r['dusun']))
                ->first();
            if ($rw) {
                Wilayah::updateOrCreate(
                    ['level' => 'rt', 'nama' => $r['rt'], 'parent_id' => $rw->id],
                    ['urutan' => $i]
                );
            }
        }
    }
}

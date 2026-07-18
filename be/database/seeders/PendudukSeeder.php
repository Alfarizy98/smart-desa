<?php

namespace Database\Seeders;

use App\Models\Penduduk;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class PendudukSeeder extends Seeder
{
    /** Kolom JSON FE yang TIDAK disimpan (turunan / diganti relasi). */
    private const ABAIKAN = ['id', 'umur', 'dusun', 'rw', 'rt', 'kepala_keluarga'];

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/penduduk.json')), true);

        foreach ($data as $row) {
            $atribut = collect($row)
                ->except(self::ABAIKAN)
                ->map(fn ($v) => $v === '' ? null : $v) // "" di JSON = kosong
                ->all();

            $atribut['wilayah_id'] = Wilayah::resolveAtauBuatRt($row['dusun'], $row['rw'], $row['rt'])?->id;

            Penduduk::updateOrCreate(['nik' => $row['nik']], $atribut);
        }

        $this->tautkanOrangTua();
        $this->tautkanKetuaWilayah();
    }

    /** ayah_id / ibu_id bila NIK orang tua adalah warga terdaftar. */
    private function tautkanOrangTua(): void
    {
        $idPerNik = Penduduk::whereNotNull('nik')->pluck('id', 'nik');

        Penduduk::whereNotNull('nik_ayah')->orWhereNotNull('nik_ibu')
            ->each(function (Penduduk $p) use ($idPerNik) {
                $p->forceFill([
                    'ayah_id' => $idPerNik[$p->nik_ayah] ?? null,
                    'ibu_id' => $idPerNik[$p->nik_ibu] ?? null,
                ])->saveQuietly();
            });
    }

    /** Isi wilayah.ketua_id dari nik_ketua / nik_kepala pada JSON wilayah. */
    private function tautkanKetuaWilayah(): void
    {
        $baca = fn (string $f) => json_decode(file_get_contents(database_path("seeders/data/{$f}")), true);
        $idPerNik = Penduduk::whereNotNull('nik')->pluck('id', 'nik');

        foreach ($baca('wilayah-dusun.json') as $d) {
            if (! empty($d['nik_kepala']) && isset($idPerNik[$d['nik_kepala']])) {
                Wilayah::where('level', 'dusun')->where('nama', $d['dusun'])
                    ->update(['ketua_id' => $idPerNik[$d['nik_kepala']]]);
            }
        }

        // Catatan: ambil id dulu baru update — MySQL menolak UPDATE dgn subquery
        // (whereHas) ke tabel yang sama.
        foreach ($baca('wilayah-rw.json') as $r) {
            if (! empty($r['nik_ketua']) && isset($idPerNik[$r['nik_ketua']])) {
                $id = Wilayah::where('level', 'rw')->where('nama', $r['rw'])
                    ->whereHas('parent', fn ($q) => $q->where('nama', $r['dusun']))
                    ->value('id');
                $id && Wilayah::whereKey($id)->update(['ketua_id' => $idPerNik[$r['nik_ketua']]]);
            }
        }

        foreach ($baca('wilayah-rt.json') as $r) {
            if (! empty($r['nik_ketua']) && isset($idPerNik[$r['nik_ketua']])) {
                $id = Wilayah::where('level', 'rt')->where('nama', $r['rt'])
                    ->whereHas('parent', fn ($q) => $q->where('nama', $r['rw'])
                        ->whereHas('parent', fn ($q) => $q->where('nama', $r['dusun'])))
                    ->value('id');
                $id && Wilayah::whereKey($id)->update(['ketua_id' => $idPerNik[$r['nik_ketua']]]);
            }
        }
    }
}

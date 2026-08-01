<?php

namespace App\Services;

use App\Models\Kelahiran;
use App\Models\LogPenduduk;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;

/**
 * Kelahiran = peristiwa. Efek OpenSID (semua dalam transaction):
 *   1. insert baris kelahiran
 *   2. INSERT penduduk baru (bayi): status_dasar=hidup, shdk=Anak,
 *      gabung KK ibu, warisi agama & wilayah ibu
 *   3. log_penduduk 'lahir'
 * Hapus kelahiran → hapus bayi yg dibuat peristiwa ini (log ikut cascade).
 */
class KelahiranService
{
    public function buat(array $data): Kelahiran
    {
        return DB::transaction(function () use ($data) {
            $kelahiran = Kelahiran::create($this->atribut($data));
            $bayi = $this->buatBayi($kelahiran);
            $kelahiran->update(['anak_id' => $bayi->id]);
            LogPenduduk::catat($bayi->id, 'lahir', "Kelahiran (akta {$kelahiran->no_akta})", 'kelahiran', $kelahiran->id);

            return $kelahiran;
        });
    }

    public function perbarui(Kelahiran $kelahiran, array $data): Kelahiran
    {
        return DB::transaction(function () use ($kelahiran, $data) {
            $kelahiran->update($this->atribut($data));
            // sinkronkan data pokok bayi bila ada
            $kelahiran->anak?->update([
                'nik' => $kelahiran->nik_anak,
                'nama' => $kelahiran->nama_anak,
                'jenis_kelamin' => $kelahiran->jenis_kelamin,
                'tempat_lahir' => $kelahiran->tempat_lahir,
                'tanggal_lahir' => $kelahiran->tanggal_lahir,
            ]);

            return $kelahiran;
        });
    }

    public function hapus(Kelahiran $kelahiran): void
    {
        DB::transaction(function () use ($kelahiran) {
            // hapus bayi yg dibuat peristiwa ini → log_penduduk ikut cascade
            $kelahiran->anak?->delete();
            $kelahiran->delete();
        });
    }

    /* --------------------------------------------------------------- privat */

    private function atribut(array $data): array
    {
        return [
            'no_akta' => $data['no_akta'] ?? null,
            'nik_anak' => $data['nik_anak'],
            'nama_anak' => $data['nama_anak'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'tempat_lahir' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir' => $data['tanggal_lahir'],
            'jam_lahir' => $data['jam_lahir'] ?? null,
            'anak_ke' => $data['anak_ke'] ?? null,
            'berat_kg' => $data['berat_kg'] ?? null,
            'panjang_cm' => $data['panjang_cm'] ?? null,
            'penolong' => $data['penolong'] ?? null,
            'nik_ayah' => $data['nik_ayah'] ?? null,
            'nama_ayah' => $data['nama_ayah'] ?? null,
            'ayah_id' => Penduduk::where('nik', $data['nik_ayah'] ?? null)->value('id'),
            'nik_ibu' => $data['nik_ibu'] ?? null,
            'nama_ibu' => $data['nama_ibu'] ?? null,
            'ibu_id' => Penduduk::where('nik', $data['nik_ibu'] ?? null)->value('id'),
            'dusun' => $data['dusun'] ?? null,
            'status' => $data['status'] ?? 'Tercatat',
        ];
    }

    /** Buat penduduk bayi, gabung KK & warisi atribut ibu bila ada. */
    private function buatBayi(Kelahiran $k): Penduduk
    {
        $ibu = $k->ibu;

        return Penduduk::create([
            'nik' => $k->nik_anak,
            'nama' => $k->nama_anak,
            'jenis_kelamin' => $k->jenis_kelamin,
            'tempat_lahir' => $k->tempat_lahir,
            'tanggal_lahir' => $k->tanggal_lahir,
            'waktu_lahir' => $k->jam_lahir,
            'anak_ke' => $k->anak_ke,
            'berat_lahir' => $k->berat_kg,
            'panjang_lahir' => $k->panjang_cm,
            'penolong_kelahiran' => $k->penolong,
            'agama' => $ibu?->agama ?? 'Islam',
            'shdk' => 'Anak',
            'status_dasar' => 'hidup',
            'status_penduduk' => 'Tetap',
            'kewarganegaraan' => 'WNI',
            'keluarga_id' => $ibu?->keluarga_id,
            'no_kk' => $ibu?->no_kk,
            'wilayah_id' => $ibu?->wilayah_id ?? Wilayah::resolveAtauBuatRt($k->dusun, '001', '001')?->id,
            'nik_ayah' => $k->nik_ayah,
            'nama_ayah' => $k->nama_ayah,
            'ayah_id' => $k->ayah_id,
            'nik_ibu' => $k->nik_ibu,
            'nama_ibu' => $k->nama_ibu,
            'ibu_id' => $k->ibu_id,
        ]);
    }
}

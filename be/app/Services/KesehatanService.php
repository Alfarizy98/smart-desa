<?php

namespace App\Services;

use App\Models\KesehatanKehamilan;
use App\Models\KesehatanPengukuran;
use App\Models\Penduduk;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KesehatanService
{
    public function simpanPengukuran(array $data, ?KesehatanPengukuran $p = null, ?int $userId = null): KesehatanPengukuran
    {
        return DB::transaction(function () use ($data, $p, $userId) {
            $p ??= new KesehatanPengukuran(['user_id' => $userId]);
            $p->fill($data);
            $anak = Penduduk::semua()->findOrFail($p->penduduk_id);
            $p->hitungStatus($anak);
            $p->save();

            return $p;
        });
    }

    /** Simpan kehamilan: HPL = HPHT + 280 hari (Naegele), faktor risiko otomatis, sinkron kolom penduduk.hamil. */
    public function simpanKehamilan(array $data, ?KesehatanKehamilan $k = null, ?int $userId = null): KesehatanKehamilan
    {
        return DB::transaction(function () use ($data, $k, $userId) {
            $k ??= new KesehatanKehamilan(['user_id' => $userId]);
            $k->fill($data);
            $k->hpl = Carbon::parse($k->hpht)->addDays(280);
            if ($k->status === 'Hamil') {
                $k->tanggal_selesai = null;
            }
            $ibu = Penduduk::semua()->findOrFail($k->penduduk_id);
            $k->faktor_risiko = $this->faktorRisiko($ibu, $k, (array) ($data['faktor_risiko'] ?? []));
            $k->save();
            $this->sinkronHamil($ibu->id);

            return $k;
        });
    }

    public function hapusKehamilan(KesehatanKehamilan $k): void
    {
        DB::transaction(function () use ($k) {
            $id = $k->penduduk_id;
            $k->delete();
            $this->sinkronHamil($id);
        });
    }

    /**
     * Gabungkan faktor risiko pilihan petugas dengan yang terdeteksi dari data.
     * Faktor otomatis (bertanda *) selalu dihitung ulang agar tidak basi.
     */
    public function faktorRisiko(Penduduk $ibu, KesehatanKehamilan $k, array $pilihan): array
    {
        $otomatis = array_values(array_filter(KesehatanKehamilan::FAKTOR_RISIKO, fn ($f) => str_ends_with($f, '*')));
        $hasil = array_values(array_diff(array_intersect($pilihan, KesehatanKehamilan::FAKTOR_RISIKO), $otomatis));

        $usia = $ibu->tanggal_lahir ? $ibu->tanggal_lahir->diffInYears(Carbon::parse($k->hpht)) : null;
        $deteksi = [
            'Usia ibu < 20 tahun*' => $usia !== null && $usia < 20,
            'Usia ibu > 35 tahun*' => $usia !== null && $usia > 35,
            'Kurang Energi Kronis (LiLA < 23,5 cm)*' => $k->lila !== null && $k->lila < KesehatanKehamilan::BATAS_KEK,
            'Tinggi badan < 145 cm*' => $k->tinggi_badan !== null && $k->tinggi_badan < 145,
            'Hamil anak ke-4 atau lebih*' => (int) $k->kehamilan_ke >= 4,
        ];
        foreach ($deteksi as $faktor => $ya) {
            if ($ya) {
                $hasil[] = $faktor;
            }
        }

        return array_values(array_intersect(KesehatanKehamilan::FAKTOR_RISIKO, $hasil));
    }

    public function sinkronHamil(int $pendudukId): void
    {
        $hamil = KesehatanKehamilan::where('penduduk_id', $pendudukId)->aktif()->exists();
        Penduduk::semua()->whereKey($pendudukId)->update(['hamil' => $hamil ? 'Ya' : 'Tidak']);
    }
}

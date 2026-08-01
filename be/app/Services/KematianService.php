<?php

namespace App\Services;

use App\Models\Kematian;
use App\Models\LogPenduduk;
use App\Models\Penduduk;
use Illuminate\Support\Facades\DB;

/**
 * Kematian = peristiwa. Efek OpenSID (dalam transaction):
 *   1. insert baris kematian
 *   2. penduduk.status_dasar = 'mati'
 *   3. log_penduduk 'mati'
 *   4. bila almarhum Kepala Keluarga → KK tanpa kepala (operator tetapkan pengganti);
 *      JANGAN menebak otomatis. Service mengembalikan flag utk peringatan UI.
 * Peristiwa TIDAK menghapus penduduk. Hapus kematian → status kembali 'hidup'.
 */
class KematianService
{
    /** @return array{kematian: Kematian, kepalaWafat: bool} */
    public function buat(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $kematian = Kematian::create($this->atribut($data));
            $kepalaWafat = $this->terapkanEfek($kematian);

            return ['kematian' => $kematian, 'kepalaWafat' => $kepalaWafat];
        });
    }

    public function perbarui(Kematian $kematian, array $data): Kematian
    {
        return DB::transaction(function () use ($kematian, $data) {
            $this->batalkanEfek($kematian);
            $kematian->update($this->atribut($data));
            $this->terapkanEfek($kematian->fresh());

            return $kematian;
        });
    }

    public function hapus(Kematian $kematian): void
    {
        DB::transaction(function () use ($kematian) {
            $this->batalkanEfek($kematian);
            $kematian->delete();
        });
    }

    /* --------------------------------------------------------------- privat */

    private function atribut(array $data): array
    {
        return [
            'penduduk_id' => Penduduk::where('nik', $data['nik'] ?? null)->value('id'),
            'no_surat' => $data['no_surat'] ?? null,
            'nik' => $data['nik'],
            'nama' => $data['nama'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'tempat_lahir' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir' => ($data['tanggal_lahir'] ?? null) ?: null,
            'tanggal_mati' => $data['tanggal_mati'],
            'sebab' => $data['sebab'] ?? null,
            'tempat_mati' => $data['tempat_mati'] ?? null,
            'penyebab_detail' => $data['penyebab_detail'] ?? null,
            'dusun' => $data['dusun'] ?? null,
            'pelapor' => $data['pelapor'] ?? null,
            'status' => $data['status'] ?? 'Tercatat',
        ];
    }

    /** @return bool true bila almarhum adalah kepala keluarga (perlu pengganti) */
    private function terapkanEfek(Kematian $kematian): bool
    {
        $penduduk = $kematian->penduduk;
        if (! $penduduk) {
            return false; // kematian historis tanpa penduduk ter-record
        }

        $penduduk->update(['status_dasar' => 'mati']);
        LogPenduduk::catat($penduduk->id, 'mati', "Kematian (sebab: {$kematian->sebab})", 'kematian', $kematian->id);

        return $penduduk->shdk === 'Kepala Keluarga' && $penduduk->keluarga_id !== null;
    }

    /** Kembalikan status_dasar ke 'hidup' + hapus log peristiwa ini. */
    private function batalkanEfek(Kematian $kematian): void
    {
        LogPenduduk::where('ref_type', 'kematian')->where('ref_id', $kematian->id)->delete();
        $kematian->penduduk?->update(['status_dasar' => 'hidup']);
    }
}

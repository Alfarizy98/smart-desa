<?php

namespace App\Services;

use App\Models\LogPenduduk;
use App\Models\Mutasi;
use App\Models\Penduduk;
use Illuminate\Support\Facades\DB;

/**
 * Mutasi = peristiwa kependudukan (Pindah Masuk / Pindah Keluar).
 * Efek samping (ubah penduduk.status_dasar + log_penduduk) dibungkus transaction.
 * Aturan OpenSID:
 *   Pindah Keluar → penduduk.status_dasar = 'pindah'  (log pindah_keluar)
 *   Pindah Masuk  → penduduk.status_dasar = 'hidup'   (log pindah_masuk)
 * Peristiwa TIDAK menghapus penduduk. Hapus/ubah mutasi membatalkan efeknya.
 */
class MutasiService
{
    public function buat(array $data): Mutasi
    {
        return DB::transaction(function () use ($data) {
            $mutasi = Mutasi::create($this->atribut($data));
            $this->terapkanEfek($mutasi);

            return $mutasi;
        });
    }

    public function perbarui(Mutasi $mutasi, array $data): Mutasi
    {
        return DB::transaction(function () use ($mutasi, $data) {
            $this->batalkanEfek($mutasi);          // batalkan efek lama (jenis/penduduk bisa berubah)
            $mutasi->update($this->atribut($data));
            $this->terapkanEfek($mutasi->fresh());

            return $mutasi;
        });
    }

    public function hapus(Mutasi $mutasi): void
    {
        DB::transaction(function () use ($mutasi) {
            $this->batalkanEfek($mutasi);
            $mutasi->delete();
        });
    }

    /* --------------------------------------------------------------- privat */

    private function atribut(array $data): array
    {
        return [
            'penduduk_id' => Penduduk::where('nik', $data['nik'] ?? null)->value('id'),
            'nik' => $data['nik'],
            'nama' => $data['nama'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'jenis_mutasi' => $data['jenis_mutasi'],
            'tanggal' => $data['tanggal'],
            'dusun' => $data['dusun'] ?? null,
            'asal' => $data['jenis_mutasi'] === 'Pindah Masuk' ? ($data['asal'] ?? null) : null,
            'tujuan' => $data['jenis_mutasi'] === 'Pindah Keluar' ? ($data['tujuan'] ?? null) : null,
            'alasan' => $data['alasan'] ?? null,
            'no_surat' => $data['no_surat'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'status' => $data['status'] ?? 'Tercatat',
        ];
    }

    /** Ubah status_dasar penduduk + catat log (bila penduduknya warga terdaftar). */
    private function terapkanEfek(Mutasi $mutasi): void
    {
        $penduduk = $mutasi->penduduk;
        if (! $penduduk) {
            return; // Pindah Masuk orang yg belum ter-record → cukup snapshot
        }

        if ($mutasi->jenis_mutasi === 'Pindah Keluar') {
            $penduduk->update(['status_dasar' => 'pindah']);
            LogPenduduk::catat($penduduk->id, 'pindah_keluar', "Pindah keluar ke {$mutasi->tujuan}", 'mutasi', $mutasi->id);
        } else { // Pindah Masuk
            $penduduk->update(['status_dasar' => 'hidup']);
            LogPenduduk::catat($penduduk->id, 'pindah_masuk', "Pindah masuk dari {$mutasi->asal}", 'mutasi', $mutasi->id);
        }
    }

    /** Kembalikan status_dasar (Pindah Keluar → hidup) + hapus log peristiwa ini. */
    private function batalkanEfek(Mutasi $mutasi): void
    {
        LogPenduduk::where('ref_type', 'mutasi')->where('ref_id', $mutasi->id)->delete();

        $penduduk = $mutasi->penduduk;
        if ($penduduk && $mutasi->jenis_mutasi === 'Pindah Keluar') {
            $penduduk->update(['status_dasar' => 'hidup']);
        }
    }
}

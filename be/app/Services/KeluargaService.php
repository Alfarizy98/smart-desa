<?php

namespace App\Services;

use App\Models\Keluarga;
use App\Models\LogPenduduk;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Operasi KK yang menyentuh >1 tabel (keluarga + penduduk.keluarga_id/shdk +
 * log_penduduk) — semua dibungkus transaction. Aturan inti OpenSID:
 * tepat SATU kepala keluarga per KK.
 */
class KeluargaService
{
    /** Buat KK baru + tautkan kepala & anggota. */
    public function buat(array $data): Keluarga
    {
        return DB::transaction(function () use ($data) {
            $keluarga = Keluarga::create($this->atributKk($data));
            $this->tautkanKepala($keluarga, $data['nik_kepala']);
            $this->tautkanAnggota($keluarga, $data['anggota'] ?? []);
            $this->pastikanAdaYangHidup($keluarga, $data['status']);

            return $keluarga;
        });
    }

    /** Perbarui data KK + (mungkin) ganti kepala & tambah anggota. */
    public function perbarui(Keluarga $keluarga, array $data): Keluarga
    {
        return DB::transaction(function () use ($keluarga, $data) {
            if ($keluarga->terkunci && $data['status'] !== 'Aktif') {
                throw ValidationException::withMessages(['status' => $this->pesanTerkunci($keluarga)]);
            }
            $keluarga->update($this->atributKk($data));
            $this->tautkanKepala($keluarga, $data['nik_kepala']);
            $this->tautkanAnggota($keluarga, $data['anggota'] ?? []);
            $this->pastikanAdaYangHidup($keluarga, $data['status']);

            return $keluarga;
        });
    }

    /** Hapus KK: lepaskan semua anggota dulu (jangan hapus penduduknya). */
    public function hapus(Keluarga $keluarga): void
    {
        DB::transaction(function () use ($keluarga) {
            $keluarga->anggota()->update(['keluarga_id' => null]);
            $keluarga->delete();
        });
    }

    /** Tambah satu anggota (penduduk terdaftar) ke KK. */
    public function tambahAnggota(Keluarga $keluarga, string $nik, string $shdk): Penduduk
    {
        return DB::transaction(function () use ($keluarga, $nik, $shdk) {
            $this->pastikanTerbuka($keluarga);
            $penduduk = Penduduk::where('nik', $nik)->firstOrFail();

            if ($shdk === 'Kepala Keluarga') {
                $this->lepasKepalaLama($keluarga);
            }

            $penduduk->update(['keluarga_id' => $keluarga->id, 'no_kk' => $keluarga->no_kk, 'shdk' => $shdk]);
            LogPenduduk::catat($penduduk->id, 'ubah_data', "Ditambahkan ke KK {$keluarga->no_kk} sebagai {$shdk}", 'keluarga', $keluarga->id);

            return $penduduk;
        });
    }

    /** Keluarkan anggota dari KK (keluarga_id → null). Kepala tidak boleh dikeluarkan. */
    public function keluarkanAnggota(Keluarga $keluarga, string $nik): void
    {
        DB::transaction(function () use ($keluarga, $nik) {
            $this->pastikanTerbuka($keluarga);
            $penduduk = $this->anggotaKk($keluarga, $nik);

            if ($penduduk->shdk === 'Kepala Keluarga') {
                throw ValidationException::withMessages([
                    'nik' => 'Kepala keluarga tidak dapat dikeluarkan. Tetapkan kepala baru terlebih dahulu.',
                ]);
            }

            $penduduk->update(['keluarga_id' => null, 'no_kk' => null]);
            LogPenduduk::catat($penduduk->id, 'ubah_data', "Dikeluarkan dari KK {$keluarga->no_kk}", 'keluarga', $keluarga->id);
        });
    }

    /** Jadikan anggota sebagai kepala baru; kepala lama turun jadi anggota biasa. */
    public function jadikanKepala(Keluarga $keluarga, string $nik): void
    {
        DB::transaction(function () use ($keluarga, $nik) {
            $this->pastikanTerbuka($keluarga);
            $calon = $this->anggotaKk($keluarga, $nik);
            $this->lepasKepalaLama($keluarga);
            $calon->update(['shdk' => 'Kepala Keluarga']);
            LogPenduduk::catat($calon->id, 'ubah_data', "Menjadi kepala KK {$keluarga->no_kk}", 'keluarga', $keluarga->id);
        });
    }

    /** Ubah SHDK anggota. Bila jadi kepala, kepala lama diturunkan. */
    public function ubahShdk(Keluarga $keluarga, string $nik, string $shdk): void
    {
        DB::transaction(function () use ($keluarga, $nik, $shdk) {
            $this->pastikanTerbuka($keluarga);
            $penduduk = $this->anggotaKk($keluarga, $nik);

            if ($shdk === 'Kepala Keluarga' && $penduduk->shdk !== 'Kepala Keluarga') {
                $this->lepasKepalaLama($keluarga);
            }

            $penduduk->update(['shdk' => $shdk]);
            LogPenduduk::catat($penduduk->id, 'ubah_data', "SHDK di KK {$keluarga->no_kk} diubah menjadi {$shdk}", 'keluarga', $keluarga->id);
        });
    }

    /**
     * Pecah: anggota keluar dari KK asal dan menjadi kepala KK BARU.
     * Nomor KK baru wajib disediakan (unik).
     */
    public function pecah(Keluarga $keluarga, string $nik, string $noKkBaru): Keluarga
    {
        return DB::transaction(function () use ($keluarga, $nik, $noKkBaru) {
            $this->pastikanTerbuka($keluarga);
            $penduduk = $this->anggotaKk($keluarga, $nik);

            if ($penduduk->shdk === 'Kepala Keluarga') {
                throw ValidationException::withMessages([
                    'nik' => 'Kepala keluarga saat ini tidak dapat dipecah. Pilih anggota lain.',
                ]);
            }

            $baru = Keluarga::create([
                'no_kk' => $noKkBaru,
                'wilayah_id' => $keluarga->wilayah_id,
                'alamat' => $keluarga->alamat,
                'kelas_sosial' => $keluarga->kelas_sosial,
                'tanggal_terbit' => now()->toDateString(),
                'status' => 'Aktif',
            ]);

            $penduduk->update(['keluarga_id' => $baru->id, 'no_kk' => $baru->no_kk, 'shdk' => 'Kepala Keluarga']);
            LogPenduduk::catat($penduduk->id, 'ubah_data', "Pecah dari KK {$keluarga->no_kk} menjadi KK {$noKkBaru}", 'keluarga', $baru->id);

            return $baru;
        });
    }

    /* --------------------------------------------------------------- privat */

    /** KK Arsip dikunci: operasi anggota ditolak sampai KK diaktifkan kembali. */
    private function pastikanTerbuka(Keluarga $keluarga): void
    {
        if ($keluarga->fresh()?->terkunci) {
            throw ValidationException::withMessages(['status' => $this->pesanTerkunci($keluarga)]);
        }
    }

    private function pesanTerkunci(Keluarga $keluarga): string
    {
        return "KK {$keluarga->no_kk} berstatus Arsip dan dikunci. Ubah statusnya menjadi Aktif terlebih dahulu "
            .'(hanya bisa bila masih ada anggota yang hidup).';
    }

    /** KK Aktif wajib punya minimal satu anggota yang masih hidup. */
    private function pastikanAdaYangHidup(Keluarga $keluarga, string $status): void
    {
        if ($status === 'Aktif' && $keluarga->jumlahHidup() === 0) {
            throw ValidationException::withMessages([
                'status' => 'KK tidak bisa berstatus Aktif karena tidak ada anggota yang masih hidup.',
            ]);
        }
    }

    private function atributKk(array $data): array
    {
        return [
            'no_kk' => $data['no_kk'],
            'wilayah_id' => Wilayah::resolveAtauBuatRt($data['dusun'] ?? null, $data['rw'] ?? null, $data['rt'] ?? null)?->id,
            'alamat' => $data['alamat'] ?? null,
            'kelas_sosial' => $data['kelas_sosial'],
            'tanggal_terbit' => $data['tanggal_terbit'] ?? null,
            'status' => $data['status'],
        ];
    }

    private function tautkanKepala(Keluarga $keluarga, string $nikKepala): void
    {
        $this->lepasKepalaLama($keluarga);
        $penduduk = Penduduk::where('nik', $nikKepala)->firstOrFail();
        $penduduk->update(['keluarga_id' => $keluarga->id, 'no_kk' => $keluarga->no_kk, 'shdk' => 'Kepala Keluarga']);
    }

    private function tautkanAnggota(Keluarga $keluarga, array $anggota): void
    {
        foreach ($anggota as $row) {
            $nik = $row['nik'] ?? null;
            if (! $nik || $nik === $keluarga->kepala?->nik) {
                continue;
            }
            $penduduk = Penduduk::where('nik', $nik)->first();
            $penduduk?->update([
                'keluarga_id' => $keluarga->id,
                'no_kk' => $keluarga->no_kk,
                'shdk' => $row['shdk'] ?? 'Famili Lain',
            ]);
        }
    }

    /** Turunkan kepala lama menjadi "Famili Lain" (bila ada). */
    private function lepasKepalaLama(Keluarga $keluarga): void
    {
        $keluarga->anggota()->where('shdk', 'Kepala Keluarga')->update(['shdk' => 'Famili Lain']);
    }

    /** Pastikan penduduk memang anggota KK ini. */
    private function anggotaKk(Keluarga $keluarga, string $nik): Penduduk
    {
        $penduduk = Penduduk::where('nik', $nik)->where('keluarga_id', $keluarga->id)->first();

        if (! $penduduk) {
            throw ValidationException::withMessages(['nik' => 'Penduduk bukan anggota KK ini.']);
        }

        return $penduduk;
    }
}

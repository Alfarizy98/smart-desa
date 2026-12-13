<?php

namespace App\Services;

use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Support\NomorSurat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penerbitan surat (langkah 3 alur cetak): ambil nomor urut per tahun dengan
 * lockForUpdate (anti nomor dobel saat dua operator mencetak bersamaan), lalu
 * simpan arsip + snapshot pemohon. Semua dalam satu transaction.
 */
class SuratService
{
    /** Nomor urut berikutnya untuk tahun itu (tampilan form; belum dikunci). */
    public function nomorBerikutnya(int $tahun): int
    {
        $counter = (int) DB::table('surat_counter')->where('tahun', $tahun)->value('nomor_terakhir');
        $maks = (int) Surat::where('tahun', $tahun)->max('nomor_urut');

        return max($counter, $maks) + 1;
    }

    public function nomorTerpakai(int $tahun, int $nomor): bool
    {
        return Surat::where('tahun', $tahun)->where('nomor_urut', $nomor)->exists();
    }

    /**
     * @param  array  $draf  hasil form cetak: nomor_urut, tanggal_surat, penduduk_id,
     *                       keperluan, penandatangan[nama,jabatan], manual[]
     */
    public function terbitkan(JenisSurat $jenis, array $draf, string $isiHtml): Surat
    {
        return DB::transaction(function () use ($jenis, $draf, $isiHtml) {
            $tanggal = Carbon::parse($draf['tanggal_surat']);
            $tahun = (int) $tanggal->year;
            $nomor = (int) $draf['nomor_urut'];

            // Kunci baris counter tahun ini (dibuat dulu bila belum ada)
            DB::table('surat_counter')->insertOrIgnore(['tahun' => $tahun, 'nomor_terakhir' => 0]);
            $terakhir = (int) DB::table('surat_counter')->where('tahun', $tahun)->lockForUpdate()->value('nomor_terakhir');

            if ($this->nomorTerpakai($tahun, $nomor)) {
                throw ValidationException::withMessages([
                    'nomor_urut' => "Nomor urut {$nomor} tahun {$tahun} sudah dipakai surat lain. Nomor berikutnya: "
                        .$this->nomorBerikutnya($tahun).'.',
                ]);
            }

            DB::table('surat_counter')->where('tahun', $tahun)->update(['nomor_terakhir' => max($terakhir, $nomor)]);

            $pemohon = Penduduk::semua()->findOrFail($draf['penduduk_id']);

            $surat = Surat::create([
                'jenis_surat_id' => $jenis->id,
                'nama_surat' => $jenis->nama,
                'no_surat' => NomorSurat::format($jenis->kode_klasifikasi, $nomor, $tahun),
                'tahun' => $tahun,
                'nomor_urut' => $nomor,
                'penduduk_id' => $pemohon->id,
                'nik_pemohon' => $pemohon->nik,
                'nama_pemohon' => $pemohon->nama,
                'tanggal' => $tanggal->toDateString(),
                'keperluan' => $draf['keperluan'] ?? null,
                'penandatangan' => $draf['penandatangan']['nama'] ?? null,
                'jabatan_penandatangan' => $draf['penandatangan']['jabatan'] ?? null,
                'status' => 'Selesai',
                'isian_manual' => ($draf['manual'] ?? []) ?: null,
                'isi_html' => $isiHtml,
                'user_id' => auth()->id(),
            ]);

            // Menjawab permohonan → Menunggu Tandatangan (dikunci: cegah dua surat utk satu permohonan)
            if ($id = $draf['permohonan_id'] ?? null) {
                $permohonan = PermohonanSurat::whereKey($id)->lockForUpdate()->first();
                if (! $permohonan || $permohonan->status !== PermohonanSurat::DIPERIKSA || $permohonan->surat_id) {
                    throw ValidationException::withMessages([
                        'permohonan_id' => 'Permohonan ini sudah diproses atau statusnya berubah; surat tidak diterbitkan.',
                    ]);
                }
                $permohonan->update(['status' => PermohonanSurat::MENUNGGU_TTD, 'surat_id' => $surat->id, 'catatan' => null]);
            }

            return $surat;
        });
    }
}

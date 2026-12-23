<?php

namespace App\Services;

use App\Contracts\PengirimPesan;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Support\NomorSurat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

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

    public function validasiPdf(Request $request): void
    {
        $request->validate(
            ['file_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240']],
            [
                'file_pdf.required' => 'Pilih berkas PDF terlebih dahulu.',
                'file_pdf.mimes' => 'Berkas harus berformat PDF.',
                'file_pdf.max' => 'Ukuran berkas maksimal 10 MB.',
                'file_pdf.uploaded' => 'Berkas gagal diunggah. Ukurannya mungkin melebihi batas server ('.ini_get('upload_max_filesize').').',
            ],
        );
    }

    /**
     * Simpan PDF bertanda tangan (menggantikan berkas lama). Permohonan yang dijawab surat ini
     * ikut maju ke Siap Diambil, sehingga warga langsung bisa mengunduhnya dari dashboard.
     */
    public function simpanPdfTtd(Surat $surat, Request $request): ?PermohonanSurat
    {
        $lama = $surat->file_pdf;
        $baru = $request->file('file_pdf')->store('surat-pdf', 'public');
        try {
            $permohonan = DB::transaction(function () use ($surat, $baru) {
                $surat->update(['file_pdf' => $baru]);
                $p = PermohonanSurat::where('surat_id', $surat->id)->lockForUpdate()->first();
                if ($p?->status === PermohonanSurat::MENUNGGU_TTD) {
                    $p->update(['status' => PermohonanSurat::SIAP_DIAMBIL, 'catatan' => null]);
                }

                return $p?->setRelation('surat', $surat);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($baru);
            throw $e;
        }
        if ($lama) {
            Storage::disk('public')->delete($lama);
        } elseif ($permohonan?->bisaDiunduh() && $permohonan->no_hp) {
            try {
                app(PengirimPesan::class)->kirimNotifikasi($permohonan->no_hp,
                    "{$permohonan->nama_surat} a.n. {$permohonan->nama_pemohon} sudah terbit. Unduh dari dashboard Layanan Mandiri.");
            } catch (Throwable $e) {
                report($e); // notifikasi gagal tidak membatalkan unggahan
            }
        }

        return $permohonan;
    }
}

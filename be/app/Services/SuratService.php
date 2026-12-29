<?php

namespace App\Services;

use App\Contracts\PengirimPesan;
use App\Models\Media;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Models\TteDokumen;
use App\Support\NomorSurat;
use App\Support\Tte\IsianTte;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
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
                'isi_html' => \App\Support\HtmlBersih::suratAman($isiHtml),
                'user_id' => auth()->id(),
            ]);

            // Menjawab permohonan → langsung Siap Diambil: surat terbit = selesai & masuk arsip, warga bisa
            // mengunduhnya (tanpa menunggu tanda tangan). Dikunci: cegah dua surat utk satu permohonan.
            if ($id = $draf['permohonan_id'] ?? null) {
                $permohonan = PermohonanSurat::whereKey($id)->lockForUpdate()->first();
                if (! $permohonan || $permohonan->status !== PermohonanSurat::DIPERIKSA || $permohonan->surat_id) {
                    throw ValidationException::withMessages([
                        'permohonan_id' => 'Permohonan ini sudah diproses atau statusnya berubah; surat tidak diterbitkan.',
                    ]);
                }
                $permohonan->update(['status' => PermohonanSurat::SIAP_DIAMBIL, 'surat_id' => $surat->id, 'catatan' => null]);
            }

            return $surat;
        });
    }

    /** Beri tahu warga bahwa suratnya terbit dan bisa diunduh (gagal kirim tidak membatalkan apa pun). */
    public function beritahuTerbit(?PermohonanSurat $p): void
    {
        if (! $p?->no_hp || ! $p->bisaDiunduh()) {
            return;
        }
        try {
            app(PengirimPesan::class)->kirimNotifikasi($p->no_hp,
                "{$p->nama_surat} a.n. {$p->nama_pemohon} sudah terbit. Unduh dari dashboard Layanan Mandiri.");
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Berkas PDF surat: PDF unggahan (mis. bertanda tangan) bila ada, selain itu dibuat dari isi surat.
     * $inline → tampil di browser, selain itu diunduh.
     */
    public function pdfTersedia(Surat $surat): bool
    {
        return ($surat->file_pdf && Storage::disk(Surat::DISK)->exists($surat->file_pdf)) || filled($surat->isi_html);
    }

    public function kirimPdf(Surat $surat, string $nama, bool $inline): Response
    {
        $kepala = ['Cache-Control' => 'private, no-store'];
        if ($surat->file_pdf && Storage::disk(Surat::DISK)->exists($surat->file_pdf)) {
            $path = Storage::disk(Surat::DISK)->path($surat->file_pdf);

            return $inline
                ? response()->file($path, $kepala + ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$nama}\""])
                : response()->download($path, $nama, $kepala + ['Content-Type' => 'application/pdf']);
        }
        abort_unless($surat->isi_html, 404, 'Isi surat ini tidak tersimpan; unggah PDF-nya melalui Arsip Layanan.');

        // dompdf membaca gambar dari disk: URL storage → path lokal
        // kode isian TTE ([qr_tte] dkk.) kosong selama surat belum ditandatangani elektronik
        $isi = IsianTte::isi(str_replace(asset('storage').'/', storage_path('app/public').'/', (string) $surat->isi_html));
        $pdf = Pdf::loadView('surat.pdf', ['surat' => $surat, 'isi' => $isi])->setPaper('a4');
        $res = $inline ? $pdf->stream($nama) : $pdf->download($nama);
        $res->headers->set('Cache-Control', 'private, no-store');

        return $res;
    }

    public function validasiPdf(Request $request): void
    {
        $request->validate(
            ['file_pdf' => ['required', 'file', 'mimes:pdf', 'max:'.Media::MAKS_PDF_KB]],
            [
                'file_pdf.required' => 'Pilih berkas PDF terlebih dahulu.',
                'file_pdf.mimes' => 'Berkas harus berformat PDF.',
                'file_pdf.max' => 'Ukuran berkas maksimal 2 MB.',
                'file_pdf.uploaded' => 'Berkas gagal diunggah. Ukurannya mungkin melebihi batas server ('.ini_get('upload_max_filesize').').',
            ],
        );
    }

    /**
     * Simpan PDF unggahan, mis. yang sudah ditandatangani (opsional; menggantikan PDF yang dibuat dari isi
     * surat). Sisa permohonan lama berstatus Menunggu Tandatangan ikut maju ke Siap Diambil.
     */
    public function simpanPdfTtd(Surat $surat, Request $request): ?PermohonanSurat
    {
        if (TteDokumen::where('surat_id', $surat->id)->sah()->exists()) {
            throw ValidationException::withMessages(['file_pdf' => 'Surat ini sudah ditandatangani elektronik. Cabut TTE-nya dulu sebelum mengganti PDF.']);
        }
        $lama = $surat->file_pdf;
        $baru = $request->file('file_pdf')->store('surat-pdf', Surat::DISK);
        try {
            $maju = false;
            $permohonan = DB::transaction(function () use ($surat, $baru, &$maju) {
                $surat->update(['file_pdf' => $baru]);
                $p = PermohonanSurat::where('surat_id', $surat->id)->lockForUpdate()->first();
                if ($p?->status === PermohonanSurat::MENUNGGU_TTD) {
                    $p->update(['status' => PermohonanSurat::SIAP_DIAMBIL, 'catatan' => null]);
                    $maju = true;
                }

                return $p?->setRelation('surat', $surat);
            });
        } catch (Throwable $e) {
            Storage::disk(Surat::DISK)->delete($baru);
            throw $e;
        }
        if ($lama) {
            Storage::disk(Surat::DISK)->delete($lama);
        }
        if ($maju) {
            $this->beritahuTerbit($permohonan);
        }

        return $permohonan;
    }
}

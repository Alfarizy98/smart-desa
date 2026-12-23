<?php

namespace App\Support;

use App\Models\Pengaduan;
use App\Models\PermohonanSurat;
use App\Models\Pesan;
use App\Models\WargaAkun;
use Illuminate\Support\Collection;

/**
 * Pesan untuk warga di dashboard Layanan Mandiri, diturunkan dari data yang sudah ada (tanpa tabel pesan):
 * perubahan status pengajuan surat oleh petugas, dan tanggapan petugas atas pengaduan/koreksi warga.
 */
class PesanWarga
{
    /** @return Collection<int, array{ikon:string, judul:string, isi:string, waktu:\Illuminate\Support\Carbon, url:?string}> */
    public static function untuk(WargaAkun $akun, int $batas = 30, bool $denganPesan = true): Collection
    {
        $pesan = collect();

        // Balasan petugas di modul Pesan (di halaman Pesan sendiri sudah tampil di kotak Masuk)
        if ($denganPesan) {
            Pesan::where('warga_akun_id', $akun->id)->where('dari', Pesan::PETUGAS)
                ->latest()->latest('id')->limit($batas)->get()
                ->each(fn (Pesan $m) => $pesan->push([
                    'ikon' => 'bi-envelope', 'judul' => 'Balasan petugas: '.$m->subjek, 'isi' => $m->isi,
                    'waktu' => $m->created_at, 'url' => route('web.mandiri.pesan.lihat', $m->id),
                ]));
        }
        $dokumen = route('web.mandiri.surat.saya');

        PermohonanSurat::milikWarga($akun)->with('surat:id,file_pdf,penduduk_id')
            ->whereIn('status', [PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::MENUNGGU_TTD, PermohonanSurat::SIAP_DIAMBIL, PermohonanSurat::DIBATALKAN])
            ->latest('updated_at')->limit($batas)->get()
            ->each(function (PermohonanSurat $p) use ($pesan, $akun, $dokumen) {
                $surat = $p->nama_surat.($p->penduduk_id !== $akun->penduduk_id ? ' a.n. '.$p->nama_pemohon : '');
                [$ikon, $judul, $isi] = match ($p->status) {
                    PermohonanSurat::SIAP_DIAMBIL => $p->bisaDiunduh()
                        ? ['bi-file-earmark-check', "{$surat} sudah terbit", 'Unduh suratnya di menu Surat.']
                        : ['bi-building', "{$surat} siap diambil", 'Ambil di kantor desa dengan membawa KTP.'],
                    PermohonanSurat::MENUNGGU_TTD => ['bi-vector-pen', "{$surat} menunggu tanda tangan", 'Surat sudah dibuat petugas.'],
                    PermohonanSurat::BELUM_LENGKAP => ['bi-exclamation-circle', "{$surat} perlu diperbaiki", $p->catatan ?: 'Hubungi kantor desa.'],
                    default => $p->catatan === 'Dibatalkan oleh pemohon.' ? [null, null, null]
                        : ['bi-x-circle', "{$surat} dibatalkan petugas", $p->catatan ?: 'Hubungi kantor desa.'],
                };
                if ($ikon) {
                    $pesan->push(['ikon' => $ikon, 'judul' => $judul, 'isi' => $isi, 'waktu' => $p->updated_at, 'url' => $dokumen]);
                }
            });

        Pengaduan::where('penduduk_id', $akun->penduduk_id)->where('anonim', false)
            ->with('tanggapan')->latest()->limit($batas)->get()
            ->each(fn (Pengaduan $a) => $a->tanggapan->each(fn ($t) => $pesan->push([
                'ikon' => 'bi-chat-left-text', 'judul' => "Tanggapan pengaduan {$a->kode_tiket}", 'isi' => $t->isi,
                'waktu' => $t->created_at, 'url' => null,
            ])));

        return $pesan->sortByDesc(fn ($m) => $m['waktu']?->getTimestamp() ?? 0)->take($batas)->values();
    }
}

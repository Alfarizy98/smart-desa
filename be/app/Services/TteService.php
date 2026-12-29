<?php

namespace App\Services;

use App\Models\PemerintahDesa;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Models\TteDokumen;
use App\Models\TtePejabat;
use App\Models\PengaturanSurat;
use App\Support\Tte\IsianTte;
use App\Support\Tte\KunciTte;
use App\Support\Tte\QrTte;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Penandatanganan elektronik surat:
 *  - TTE Web Desa: PDF surat + QR verifikasi, hash SHA-256 berkas, catatan ditandatangani kunci ECDSA desa.
 *  - TTE BSrE: PDF yang sama dikirim ke esign-client BSrE (sertifikat pejabat, NIK + passphrase).
 * Keduanya wajib passphrase TTE milik pejabat penanda tangan.
 */
class TteService
{
    public function __construct(private KunciTte $kunci, private BsreClient $bsre, private SuratService $surat) {}

    /**
     * Pejabat penanda tangan TTE = pemegang jabatan Kepala Desa & Sekretaris Desa
     * (sama dengan pilihan penanda tangan saat cetak surat).
     *
     * @return \Illuminate\Support\Collection<int, PemerintahDesa>
     */
    public static function penandatangan(): \Illuminate\Support\Collection
    {
        return collect([PemerintahDesa::KODE_KADES, PemerintahDesa::KODE_SEKDES])
            ->map(fn (string $kode) => PemerintahDesa::pemegang($kode))->filter()->unique('id')->values();
    }

    /** Penanda tangan (Kades/Sekdes) yang namanya tercetak di surat. */
    public function pejabatUntuk(Surat $surat): ?PemerintahDesa
    {
        $nama = trim((string) $surat->penandatangan);
        if ($nama === '') {
            return null;
        }

        return self::penandatangan()
            ->first(fn (PemerintahDesa $p) => Str::lower($p->nama_lengkap) === Str::lower($nama));
    }

    /** TTE Web Desa diaktifkan di Pengaturan Umum Surat. */
    public static function webAktif(): bool
    {
        return (bool) PengaturanSurat::ambil()->tte_aktif;
    }

    /** Jenis TTE yang bisa dipakai pejabat ini sekarang. @return list<string> */
    public function jenisTersedia(?PemerintahDesa $pejabat): array
    {
        $atur = $pejabat ? TtePejabat::untuk($pejabat) : null;

        return array_values(array_filter([
            self::webAktif() ? TteDokumen::WEB : null,
            $atur?->bisaBsre() && BsreClient::terkonfigurasi() ? TteDokumen::BSRE : null,
        ]));
    }

    public function aktif(Surat $surat): ?TteDokumen
    {
        return TteDokumen::where('surat_id', $surat->id)->sah()->latest('id')->first();
    }

    /** Alasan surat belum bisa di-TTE, null bila bisa. */
    public function kendala(Surat $surat, ?PemerintahDesa $pejabat): ?string
    {
        return match (true) {
            $this->aktif($surat) !== null => 'Surat ini sudah ditandatangani elektronik. Cabut TTE-nya dulu bila perlu ditandatangani ulang.',
            ! $surat->isi_html => 'Isi surat tidak tersimpan (hanya PDF unggahan), sehingga QR TTE tidak dapat dibubuhkan.',
            ! $pejabat => "Penanda tangan \"{$surat->penandatangan}\" bukan Kepala Desa/Sekretaris Desa yang sedang menjabat, sehingga surat ini tidak dapat di-TTE.",
            $this->jenisTersedia($pejabat) === [] => "TTE Web Desa nonaktif dan {$pejabat->nama_lengkap} belum terdaftar TTE BSrE. Atur di Pengaturan Umum Surat → Pengaturan TTE.",
            ! TtePejabat::untuk($pejabat)->punyaPin() => "{$pejabat->nama_lengkap} belum memiliki passphrase TTE. Atur di Pengaturan Umum Surat → Pengaturan TTE.",
            TtePejabat::untuk($pejabat)->wajib_ganti => "{$pejabat->nama_lengkap} masih memakai PIN lama. Ganti dengan passphrase di Pengaturan Umum Surat → Pengaturan TTE.",
            default => null,
        };
    }

    /**
     * @throws ValidationException pesan untuk field passphrase_tte/passphrase/jenis
     */
    public function tandatangani(Surat $surat, string $jenis, string $passphraseTte, ?string $passphrase, ?int $userId): TteDokumen
    {
        $pejabat = $this->pejabatUntuk($surat);
        if ($kendala = $this->kendala($surat, $pejabat)) {
            throw ValidationException::withMessages(['passphrase_tte' => $kendala]);
        }
        $atur = TtePejabat::untuk($pejabat);
        if (! in_array($jenis, $this->jenisTersedia($pejabat), true)) {
            throw ValidationException::withMessages(['jenis' => $jenis === TteDokumen::WEB
                ? 'TTE Web Desa sedang dinonaktifkan di Pengaturan Umum Surat.'
                : "{$pejabat->nama_lengkap} belum terdaftar sebagai pengguna TTE BSrE, atau layanan BSrE belum dikonfigurasi."]);
        }
        if ($atur->terkunci()) {
            throw ValidationException::withMessages(['passphrase_tte' => 'Passphrase TTE terkunci karena salah berulang kali. Coba lagi '.$atur->terkunci_sampai->diffForHumans().'.']);
        }
        if (! $atur->cocokPin($passphraseTte)) {
            $pesan = $atur->terkunci()
                ? 'Passphrase salah. Passphrase TTE dikunci '.TtePejabat::MENIT_KUNCI.' menit.'
                : 'Passphrase salah. Sisa percobaan: '.$atur->sisaPercobaan().'.';
            throw ValidationException::withMessages(['passphrase_tte' => $pesan]);
        }

        $tte = new TteDokumen([
            'kode' => TteDokumen::kodeBaru(), 'jenis' => $jenis, 'surat_id' => $surat->id, 'pemerintah_desa_id' => $pejabat->id,
            'no_surat' => $surat->no_surat, 'nama_surat' => $surat->nama_surat, 'nama_pemohon' => $surat->nama_pemohon,
            'tanggal_surat' => $surat->tanggal, 'penandatangan' => $pejabat->nama_lengkap,
            'jabatan' => $surat->jabatan_penandatangan ?: $pejabat->jabatan?->nama, 'nip' => $pejabat->nip,
            'ditandatangani_pada' => now()->startOfSecond(), 'status' => TteDokumen::SAH, 'user_id' => $userId,
        ]);

        $pdf = $this->renderPdf($surat, $tte);
        if ($jenis === TteDokumen::BSRE) {
            try {
                $hasil = $this->bsre->tandatanganiPdf($pdf, (string) $atur->bsre_nik, (string) $passphrase, ($surat->no_surat ?: 'surat').'.pdf');
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['passphrase' => $e->getMessage()]);
            }
            $pdf = $hasil['pdf'];
            $tte->bsre_id = $hasil['id'];
        }

        $tte->hash_dokumen = hash('sha256', $pdf);
        if ($jenis === TteDokumen::WEB) {
            $tte->tanda_tangan = $this->kunci->tandatangani($tte->payload());
            $tte->sidik_kunci = $this->kunci->sidik();
        }

        $berkas = 'surat-pdf/'.Str::random(40).'.pdf';
        Storage::disk(Surat::DISK)->put($berkas, $pdf);
        $tte->file_pdf = $berkas;
        $lama = $surat->file_pdf;

        try {
            $maju = false;
            $permohonan = DB::transaction(function () use ($tte, $surat, $berkas, &$maju) {
                // Dua permintaan bersamaan sama-sama lolos kendala() → periksa ulang di bawah kunci
                Surat::whereKey($surat->id)->lockForUpdate()->first();
                if ($this->aktif($surat)) {
                    throw ValidationException::withMessages(['passphrase_tte' => 'Surat ini baru saja ditandatangani dari permintaan lain.']);
                }
                $tte->save();
                $surat->update(['file_pdf' => $berkas]);
                $p = PermohonanSurat::where('surat_id', $surat->id)->lockForUpdate()->first();
                if ($p?->status === PermohonanSurat::MENUNGGU_TTD) {
                    $p->update(['status' => PermohonanSurat::SIAP_DIAMBIL, 'catatan' => null]);
                    $maju = true;
                }

                return $p?->setRelation('surat', $surat);
            });
        } catch (Throwable $e) {
            Storage::disk(Surat::DISK)->delete($berkas);
            throw $e;
        }
        if ($lama && $lama !== $berkas && ! TteDokumen::where('file_pdf', $lama)->exists()) {
            Storage::disk(Surat::DISK)->delete($lama);
        }
        if ($maju) {
            $this->surat->beritahuTerbit($permohonan);
        }

        return $tte;
    }

    /**
     * PDF surat dari isi tersimpan. Kode isian [qr_tte]/[kode_tte]/[keterangan_tte] di template diisi;
     * bila template tidak memuat [qr_tte], blok QR verifikasi ditambahkan di akhir surat.
     */
    public function renderPdf(Surat $surat, TteDokumen $tte): string
    {
        $qr = QrTte::dataUri($tte->url_verifikasi, 4);
        $isi = str_replace(asset('storage').'/', storage_path('app/public').'/', (string) $surat->isi_html);
        $blok = ! IsianTte::ada($isi, 'qr_tte');

        return Pdf::loadView('surat.pdf', [
            'surat' => $surat, 'isi' => IsianTte::isi($isi, $tte, $qr), 'tte' => $blok ? $tte : null, 'qr' => $qr,
        ])->setPaper('a4')->output();
    }

    /** Cabut TTE: catatan tetap ada (verifikasi menampilkan DICABUT), PDF bertanda tangan dilepas dari surat. */
    public function cabut(TteDokumen $tte, string $alasan): void
    {
        if (! $tte->isSah()) {
            return;
        }
        DB::transaction(function () use ($tte, $alasan) {
            $tte->update(['status' => TteDokumen::DICABUT, 'dicabut_pada' => now(), 'alasan_cabut' => Str::limit($alasan, 250, '')]);
            if ($tte->file_pdf && $tte->surat && $tte->surat->file_pdf === $tte->file_pdf) {
                $tte->surat->update(['file_pdf' => null]);
            }
        });
    }

    /** Apakah berkas unggahan identik byte-per-byte dengan PDF yang ditandatangani. */
    public function cocokkan(TteDokumen $tte, UploadedFile $berkas): bool
    {
        return hash_equals($tte->hash_dokumen, (string) hash_file('sha256', $berkas->getRealPath()));
    }
}

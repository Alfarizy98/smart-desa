<?php

namespace App\Support;

use App\Models\IdentitasDesa;
use App\Models\JenisSurat;
use App\Models\KodeIsian;
use App\Models\Penduduk;
use App\Models\PengaturanSurat;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Mesin mail-merge template surat (pola OpenSID): ganti tiap [kode] di HTML
 * template dengan nilai nyata. SATU jalur untuk warga & non-warga (pemohon
 * selalu Penduduk; non-warga cukup datanya seadanya → kosong jadi "-").
 *
 *   $html = (new SuratMerge)->gabung($jenis->template_html, [
 *       'jenis'        => $jenis,              // nama_surat, kode_surat, masa_berlaku
 *       'penduduk'     => $pemohon,            // kode *_pemohon + kustom tipe penduduk
 *       'nomor_surat'  => '470/012/DS/2026',
 *       'tanggal'      => now(),               // default: hari ini
 *       'keperluan'    => 'Melamar pekerjaan',
 *       'penandatangan'=> ['nama' => ..., 'jabatan' => ...],  // default: kepala desa (Pemerintah Desa → Identitas Desa)
 *       'manual'       => ['nama_usaha' => 'Warung Sejahtera'],
 *   ]);
 *
 * Aturan nilai:
 * - Teks di-escape (e()) — data penduduk tidak boleh menyuntik HTML ke surat.
 *   Satu-satunya HTML mentah: [logo] → <img>.
 * - Nilai kosong → "-" (baris "Pekerjaan : -" lebih jelas dari kosong).
 * - Kode tak dikenal → dibiarkan apa adanya ([kode] tetap tampil).
 * - Konteks yang TIDAK diberikan (tanpa 'penduduk' / 'jenis' / 'nomor_surat' /
 *   'keperluan', atau kode manual tanpa nilai di 'manual') → kodenya dibiarkan
 *   apa adanya. Pratinjau template jadi tetap menunjukkan bagian yang nanti diisi.
 *   Diberikan tapi kosong → "-".
 */
class SuratMerge
{
    public const KOSONG = '-';

    private IdentitasDesa $desa;

    /** @var array<string, KodeIsian>|null */
    private ?array $kustom = null;

    public function __construct(?IdentitasDesa $desa = null)
    {
        $this->desa = $desa ?? IdentitasDesa::ambil();
    }

    public function gabung(?string $html, array $konteks = []): string
    {
        $html = $this->sisipkanKopFooter((string) $html);
        $nilai = null; // dibangun sekali, hanya bila ada kode di template

        return preg_replace_callback(KodeIsianRegistry::POLA, function (array $m) use (&$nilai, $konteks) {
            $nilai ??= $this->nilaiSistem($konteks);
            $kode = strtolower($m[1]);

            if (array_key_exists($kode, $nilai)) {
                return $nilai[$kode];
            }
            $kustom = $this->kustom()[$kode] ?? null;

            return $kustom ? ($this->nilaiKustom($kustom, $konteks) ?? $m[0]) : $m[0];
        }, (string) $html);
    }

    /**
     * [kop_surat] / [footer_surat] → template header/footer dari Pengaturan Umum
     * (dibungkus div setinggi minimal pengaturan). Kode isian di dalamnya ikut
     * di-resolve oleh langkah merge berikutnya. Sekali saja (tidak rekursif).
     */
    private function sisipkanKopFooter(string $html): string
    {
        if (! preg_match('/\[(kop_surat|footer_surat)\]/i', $html)) {
            return $html;
        }
        $p = PengaturanSurat::ambil();
        $blok = [
            'kop_surat' => '<div class="kop-surat" style="min-height:'.$p->tinggi_header_cm.'cm;">'
                .preg_replace('/\[(kop_surat|footer_surat)\]/i', '', (string) $p->template_header).'</div>',
            'footer_surat' => '<div class="footer-surat" style="min-height:'.$p->tinggi_footer_cm.'cm; margin-top:24px;">'
                .preg_replace('/\[(kop_surat|footer_surat)\]/i', '', (string) $p->template_footer).'</div>',
        ];

        return preg_replace_callback('/\[(kop_surat|footer_surat)\]/i', fn ($m) => $blok[strtolower($m[1])], $html);
    }

    /** Peta kode sistem → HTML siap tempel (sudah di-escape). */
    public function nilaiSistem(array $konteks = []): array
    {
        $d = $this->desa;
        $jenis = $konteks['jenis'] ?? null;
        $tanggal = $this->tanggal($konteks['tanggal'] ?? null);
        $ttd = $konteks['penandatangan'] ?? [];

        $teks = [
            // Desa
            'nama_desa' => $d->nama_desa,
            'sebutan_desa' => $d->sebutan_desa,
            'kode_desa' => $d->kode_desa,
            'nama_kecamatan' => $d->nama_kecamatan,
            'nama_kabupaten' => $d->nama_kabupaten,
            'nama_provinsi' => $d->nama_provinsi,
            'alamat_desa' => $d->alamat_kantor,
            'kode_pos' => $d->kode_pos,
            'nama_kades' => $ttd['nama'] ?? \App\Models\PemerintahDesa::pemegang(\App\Models\PemerintahDesa::KODE_KADES)?->nama_lengkap ?? $d->nama_kepala_desa,
            'jabatan_kades' => $ttd['jabatan'] ?? 'Kepala '.$d->sebutan_desa,
            'tanggal_surat' => $tanggal->translatedFormat('j F Y'),
        ];
        if ($jenis instanceof JenisSurat) {
            $teks += [
                'nama_surat' => $jenis->nama,
                'kode_surat' => $jenis->kode_klasifikasi,
                'masa_berlaku' => $jenis->masa_berlaku,
            ];
        }
        foreach (['nomor_surat', 'keperluan'] as $k) {
            if (array_key_exists($k, $konteks)) {
                $teks[$k] = $konteks[$k];
            }
        }
        if (($konteks['penduduk'] ?? null) instanceof Penduduk) {
            $teks += $this->nilaiPemohon($konteks['penduduk']);
        }

        $hasil = array_map(fn ($v) => $this->teks($v), $teks);
        $hasil['logo'] = $d->logo_url
            ? '<img src="'.e($d->logo_url).'" alt="Logo '.e($d->nama_desa).'" style="height:80px;">'
            : '';

        return $hasil;
    }

    private function nilaiPemohon(Penduduk $p): array
    {
        $ttl = collect([$p->tempat_lahir, $p->tanggal_lahir?->translatedFormat('j F Y')])->filter()->implode(', ');

        return [
            'nama_pemohon' => $p->nama,
            'nik_pemohon' => $p->nik,
            'no_kk_pemohon' => $p->no_kk,
            'jenis_kelamin_pemohon' => $p->jenis_kelamin ? $p->jenis_kelamin_label : null,
            'ttl_pemohon' => $ttl,
            'agama_pemohon' => $p->agama,
            'status_kawin_pemohon' => $p->status_kawin,
            'pekerjaan_pemohon' => $p->pekerjaan,
            'kewarganegaraan_pemohon' => $p->kewarganegaraan,
            'alamat_pemohon' => $this->alamat($p),
        ];
    }

    /** Warga: "Jl. X RT 001/RW 002, Dusun Melati". Non-warga: alamat apa adanya. */
    private function alamat(Penduduk $p): ?string
    {
        if ($p->isNonWarga()) {
            return $p->alamat;
        }

        return collect([
            trim($p->alamat.($p->rt ? " RT {$p->rt}/RW {$p->rw}" : '')),
            $p->dusun ? (str_starts_with(strtolower($p->dusun), 'dusun') ? $p->dusun : "Dusun {$p->dusun}") : null,
        ])->filter()->implode(', ');
    }

    /** null = konteksnya tidak diberikan → biarkan [kode] apa adanya. */
    private function nilaiKustom(KodeIsian $k, array $konteks): ?string
    {
        return match ($k->tipe) {
            KodeIsian::PENDUDUK => ($konteks['penduduk'] ?? null) instanceof Penduduk
                ? $this->teks($konteks['penduduk']->{$k->sumber_field})
                : null,
            KodeIsian::DESA => $this->teks($this->desa->{$k->sumber_field}),
            KodeIsian::MANUAL => array_key_exists($k->kode, $konteks['manual'] ?? [])
                ? $this->teks($k->nilaiCetak($konteks['manual'][$k->kode]))
                : null,
            default => null,
        };
    }

    /** @return array<string, KodeIsian> */
    private function kustom(): array
    {
        return $this->kustom ??= KodeIsian::all()->keyBy('kode')->all();
    }

    private function teks(mixed $v): string
    {
        if ($v instanceof CarbonInterface) {
            $v = $v->translatedFormat('j F Y');
        }
        $v = is_scalar($v) ? trim((string) $v) : '';

        return $v === '' ? self::KOSONG : e($v);
    }

    private function tanggal(mixed $t): CarbonInterface
    {
        return match (true) {
            $t instanceof CarbonInterface => $t,
            is_string($t) && $t !== '' => Carbon::parse($t),
            default => now(),
        };
    }
}

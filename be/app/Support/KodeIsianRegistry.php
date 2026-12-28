<?php

namespace App\Support;

use App\Models\KodeIsian;
use App\Support\Tte\IsianTte;
use Illuminate\Support\Collection;

/**
 * Registry kode isian template surat = kode SISTEM (konstanta di bawah, nilainya
 * di-resolve App\Support\SuratMerge) + kode KUSTOM (tabel kode_isian).
 * Kode tak dikenal dibiarkan apa adanya saat merge.
 */
class KodeIsianRegistry
{
    /** Pola [kode] di template. Kode disimpan & dicocokkan huruf kecil. */
    public const POLA = '/\[([a-z0-9_.]+)\]/i';

    /** kelompok => [kode => keterangan] */
    public const SISTEM = [
        'Desa' => [
            'logo' => 'Logo desa (gambar)',
            'nama_desa' => 'Nama desa',
            'sebutan_desa' => 'Sebutan: Desa / Kelurahan',
            'kode_desa' => 'Kode desa',
            'nama_kecamatan' => 'Nama kecamatan',
            'nama_kabupaten' => 'Nama kabupaten/kota',
            'nama_provinsi' => 'Nama provinsi',
            'alamat_desa' => 'Alamat kantor desa',
            'kode_pos' => 'Kode pos',
            'nama_kades' => 'Nama kepala desa',
            'jabatan_kades' => 'Jabatan penandatangan',
        ],
        'Surat' => [
            'kop_surat' => 'Kop surat (header dari Pengaturan Umum)',
            'footer_surat' => 'Footer surat (dari Pengaturan Umum)',
            'nama_surat' => 'Nama jenis surat',
            'nomor_surat' => 'Nomor surat',
            'kode_surat' => 'Kode / klasifikasi surat',
            'tanggal_surat' => 'Tanggal surat (mis. 6 Desember 2026)',
            'keperluan' => 'Keperluan surat',
            'masa_berlaku' => 'Masa berlaku surat',
        ],
        'Pemohon' => [
            'nama_pemohon' => 'Nama pemohon',
            'nik_pemohon' => 'NIK pemohon',
            'no_kk_pemohon' => 'No. KK pemohon',
            'jenis_kelamin_pemohon' => 'Jenis kelamin',
            'ttl_pemohon' => 'Tempat, tanggal lahir',
            'agama_pemohon' => 'Agama',
            'status_kawin_pemohon' => 'Status perkawinan',
            'pekerjaan_pemohon' => 'Pekerjaan',
            'kewarganegaraan_pemohon' => 'Kewarganegaraan',
            'alamat_pemohon' => 'Alamat lengkap (RT/RW/dusun)',
        ],
        // diisi saat surat ditandatangani elektronik (App\Support\Tte\IsianTte), kosong bila belum ber-TTE
        'Tanda Tangan Elektronik' => IsianTte::KODE,
    ];

    /** Semua kode sistem (datar). */
    public static function kodeSistem(): array
    {
        return array_merge(...array_map('array_keys', array_values(self::SISTEM)));
    }

    /**
     * Daftar datar untuk menu editor TinyMCE + panel samping:
     * [{kode, keterangan, kelompok, tipe}] — sistem lalu kustom (kelompok "Kustom").
     */
    public static function untukEditor(): array
    {
        $hasil = [];
        foreach (self::SISTEM as $kelompok => $kode) {
            foreach ($kode as $k => $ket) {
                $hasil[] = ['kode' => $k, 'keterangan' => $ket, 'kelompok' => $kelompok, 'tipe' => 'sistem'];
            }
        }
        foreach (KodeIsian::orderBy('kode')->get() as $k) {
            $hasil[] = [
                'kode' => $k->kode,
                'keterangan' => $k->keterangan.($k->tipe === KodeIsian::MANUAL ? ' (diisi saat cetak)' : ''),
                'kelompok' => 'Kustom',
                'tipe' => $k->tipe,
            ];
        }

        return $hasil;
    }

    /** kode => [nama jenis surat yang templatenya memakai kode itu]. */
    public static function pemakaian(): array
    {
        $peta = [];
        \App\Models\JenisSurat::whereNotNull('template_html')->get(['nama', 'template_html'])
            ->each(function ($j) use (&$peta) {
                foreach (self::kodeDalam($j->template_html) as $kode) {
                    $peta[$kode][] = $j->nama;
                }
            });

        return $peta;
    }

    /** Kode unik (huruf kecil) yang dipakai sebuah template, urut kemunculan. */
    public static function kodeDalam(?string $html): array
    {
        preg_match_all(self::POLA, (string) $html, $m);

        return array_values(array_unique(array_map('strtolower', $m[1])));
    }

    /**
     * Kode kustom bertipe manual yang dipakai template → jadi input dinamis di form
     * cetak (langkah 4). Deteksi otomatis dari isi template, tanpa tabel pivot.
     *
     * @return Collection<int, KodeIsian>
     */
    public static function manualDalam(?string $html): Collection
    {
        $kode = self::kodeDalam($html);

        if (! $kode) {
            return new Collection;
        }
        $urutan = array_flip($kode); // urut kemunculan di template = urutan input di form

        return KodeIsian::where('tipe', KodeIsian::MANUAL)->whereIn('kode', $kode)->get()
            ->sortBy(fn (KodeIsian $k) => $urutan[$k->kode])->values();
    }
}

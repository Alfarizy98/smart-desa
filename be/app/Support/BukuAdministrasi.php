<?php

namespace App\Support;

use App\Models\AgendaSurat;
use App\Models\InventarisDesa;
use App\Models\JdihDokumen;
use App\Models\KeuanganAnggaran;
use App\Models\KeuanganApbdes;
use App\Models\KeuanganRealisasi;
use App\Models\Kelahiran;
use App\Models\Kematian;
use App\Models\Keluarga;
use App\Models\LembagaAnggota;
use App\Models\Mutasi;
use App\Models\Pembangunan;
use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use App\Models\Surat;
use App\Models\TanahDesa;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Buku Administrasi Desa (Permendagri No. 47 Tahun 2016).
 *
 * Tiap buku = daftar kolom + baris yang DIBANGUN dari data modul lain
 * (baca-saja). Buku yang belum punya sumber (inventaris, tanah, agenda)
 * diisi lewat menu pengelolanya ('kelola'). Filter periode: 'tahun' atau 'bulan'.
 */
final class BukuAdministrasi
{
    public const KATEGORI = [
        'umum' => ['Administrasi Umum', 'bi-journal-text', 'tint-green'],
        'penduduk' => ['Administrasi Penduduk', 'bi-people', 'tint-blue'],
        'pembangunan' => ['Administrasi Pembangunan', 'bi-cone-striped', 'tint-amber'],
        'keuangan' => ['Administrasi Keuangan', 'bi-cash-coin', 'tint-purple'],
    ];

    /**
     * kode => [judul, kategori, periode (null|tahun|bulan), sumber data (teks), route kelola|null, modul izin kelola|null]
     */
    public const DAFTAR = [
        'peraturan' => ['Buku Peraturan di Desa', 'umum', 'tahun', 'JDIH: Perdes, Perkades & Peraturan Bersama', 'jdih.index', 'jdih'],
        'keputusan' => ['Buku Keputusan Kepala Desa', 'umum', 'tahun', 'JDIH: Keputusan Kepala Desa', 'jdih.index', 'jdih'],
        'inventaris' => ['Buku Inventaris dan Kekayaan Desa', 'umum', 'tahun', 'Inventaris Desa', 'inventaris.index', 'buku_administrasi'],
        'aparat' => ['Buku Aparat Pemerintah Desa', 'umum', null, 'Pemerintah Desa', 'pemerintah-desa.index', 'pemdes'],
        'tanah-kas' => ['Buku Tanah Kas Desa', 'umum', null, 'Tanah Desa (Tanah Kas Desa)', 'tanah-desa.index', 'buku_administrasi'],
        'tanah' => ['Buku Tanah di Desa', 'umum', null, 'Tanah Desa (Tanah di Desa)', 'tanah-desa.index', 'buku_administrasi'],
        'agenda-masuk' => ['Buku Agenda — Surat Masuk', 'umum', 'bulan', 'Agenda Surat (masuk)', 'agenda-surat.index', 'buku_administrasi'],
        'agenda-keluar' => ['Buku Agenda — Surat Keluar', 'umum', 'bulan', 'Agenda Surat (keluar) + Arsip Layanan Surat', 'agenda-surat.index', 'buku_administrasi'],
        'ekspedisi' => ['Buku Ekspedisi', 'umum', 'bulan', 'Agenda Surat (keluar)', 'agenda-surat.index', 'buku_administrasi'],
        'lembaran' => ['Buku Lembaran Desa dan Berita Desa', 'umum', 'tahun', 'JDIH yang sudah diundangkan', 'jdih.index', 'jdih'],
        'induk-penduduk' => ['Buku Induk Penduduk', 'penduduk', null, 'Data Penduduk', 'penduduk.index', 'penduduk'],
        'mutasi' => ['Buku Mutasi Penduduk Desa', 'penduduk', 'bulan', 'Kelahiran, Kematian & Mutasi Penduduk', 'mutasi.index', 'mutasi'],
        'rekap-penduduk' => ['Buku Rekapitulasi Jumlah Penduduk', 'penduduk', 'bulan', 'Data Penduduk & Peristiwa', null, null],
        'penduduk-sementara' => ['Buku Penduduk Sementara', 'penduduk', null, 'Penduduk berstatus Tidak Tetap', 'penduduk.index', 'penduduk'],
        'ktp-kk' => ['Buku Kartu Tanda Penduduk dan Kartu Keluarga', 'penduduk', null, 'Data Penduduk & Keluarga', 'kartu-keluarga.index', 'kk'],
        'rencana-pembangunan' => ['Buku Rencana Kerja Pembangunan', 'pembangunan', 'tahun', 'Pembangunan Desa', 'pembangunan.index', 'pembangunan'],
        'kegiatan-pembangunan' => ['Buku Kegiatan Pembangunan', 'pembangunan', 'tahun', 'Pembangunan Desa', 'pembangunan.index', 'pembangunan'],
        'hasil-pembangunan' => ['Buku Inventaris Hasil-hasil Pembangunan', 'pembangunan', 'tahun', 'Pembangunan Desa (selesai 100%)', 'pembangunan.index', 'pembangunan'],
        'apbdes' => ['Buku Anggaran Pendapatan dan Belanja Desa', 'keuangan', 'tahun', 'Keuangan Desa (APBDes & realisasi)', 'keuangan.index', 'keuangan'],
        'kas-umum' => ['Buku Kas Umum', 'keuangan', 'bulan', 'Keuangan Desa (transaksi realisasi)', 'keuangan.index', 'keuangan'],
        'kader' => ['Buku Kader Pemberdayaan Masyarakat', 'pembangunan', null, 'Pengurus LPM, PKK, Karang Taruna & Posyandu', 'lembaga.index', 'lembaga'],
    ];

    /** Lembaga yang pengurus/anggotanya tercatat sebagai Kader Pemberdayaan Masyarakat. */
    public const KATEGORI_KADER = ['LPM', 'PKK', 'Karang Taruna', 'Posyandu'];

    public static function ada(string $kode): bool
    {
        return isset(self::DAFTAR[$kode]);
    }

    /** @return array{kode:string, judul:string, kategori:string, periode:?string, sumber:string, kelola:?string, modul:?string} */
    public static function info(string $kode): array
    {
        [$judul, $kategori, $periode, $sumber, $kelola, $modul] = self::DAFTAR[$kode];

        return compact('kode', 'judul', 'kategori', 'periode', 'sumber', 'kelola', 'modul');
    }

    /** Label periode untuk judul cetak. */
    public static function labelPeriode(?string $periode, int $tahun, int $bulan): string
    {
        return match ($periode) {
            'tahun' => "Tahun {$tahun}",
            'bulan' => $bulan ? Carbon::create($tahun, $bulan)->translatedFormat('F Y') : "Tahun {$tahun}",
            default => 'Keadaan per '.now()->translatedFormat('d F Y'),
        };
    }

    /**
     * Bangun isi buku.
     *
     * @return array{kolom: list<string>, baris: list<list<string|int>>, angka: list<int>}
     *               angka = indeks kolom yang rata kanan (bilangan)
     */
    public static function data(string $kode, int $tahun, int $bulan = 0): array
    {
        [$awal, $akhir] = $bulan
            ? [Carbon::create($tahun, $bulan)->startOfMonth(), Carbon::create($tahun, $bulan)->endOfMonth()]
            : [Carbon::create($tahun)->startOfYear(), Carbon::create($tahun)->endOfYear()];

        $hasil = match ($kode) {
            'peraturan' => self::peraturan($tahun, ['Peraturan Desa (Perdes)', 'Peraturan Kepala Desa (Perkades)', 'Peraturan Bersama Kepala Desa']),
            'keputusan' => self::keputusan($tahun),
            'inventaris' => self::inventaris($tahun),
            'aparat' => self::aparat(),
            'tanah-kas' => self::tanahKas(),
            'tanah' => self::tanah(),
            'agenda-masuk' => self::agendaMasuk($awal, $akhir),
            'agenda-keluar' => self::agendaKeluar($awal, $akhir),
            'ekspedisi' => self::ekspedisi($awal, $akhir),
            'lembaran' => self::lembaran($tahun),
            'induk-penduduk' => self::indukPenduduk(),
            'mutasi' => self::mutasi($awal, $akhir),
            'rekap-penduduk' => self::rekapPenduduk($awal, $akhir),
            'penduduk-sementara' => self::pendudukSementara(),
            'ktp-kk' => self::ktpKk(),
            'rencana-pembangunan' => self::rencanaPembangunan($tahun),
            'kegiatan-pembangunan' => self::kegiatanPembangunan($tahun),
            'hasil-pembangunan' => self::hasilPembangunan($tahun),
            'kader' => self::kader(),
            'apbdes' => self::apbdes($tahun),
            'kas-umum' => self::kasUmum($tahun, $bulan),
        };

        $hasil['angka'] ??= [];
        // kolom No. selalu bilangan
        array_unshift($hasil['angka'], 0);

        return $hasil;
    }

    /* ------------------------------------------------------------------ helper */

    private static function tgl(?CarbonInterface $t, string $format = 'd-m-Y'): string
    {
        return $t ? $t->format($format) : '-';
    }

    private static function rp(int|float|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }

    /** Beri nomor urut pada kolom pertama. */
    private static function bernomor(Collection $baris): array
    {
        return $baris->values()->map(fn (array $b, int $i) => [$i + 1, ...$b])->all();
    }

    private static function jk(?string $jk): string
    {
        return ['L' => 'L', 'P' => 'P'][$jk] ?? '-';
    }

    /* ------------------------------------------------------- administrasi umum */

    private static function peraturan(int $tahun, array $jenis): array
    {
        $baris = JdihDokumen::whereIn('jenis', $jenis)->where('tahun', $tahun)
            ->orderBy('tanggal_penetapan')->orderBy('nomor')->get()
            ->map(fn (JdihDokumen $d) => [
                str_replace([' (Perdes)', ' (Perkades)'], '', $d->jenis).' No. '.$d->nomor.' Tahun '.$d->tahun,
                self::tgl($d->tanggal_penetapan),
                $d->judul,
                $d->abstrak ? str($d->abstrak)->stripTags()->limit(180)->toString() : '-',
                self::tgl($d->tanggal_pengundangan),
                $d->status_hukum ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Jenis & Nomor Peraturan', 'Tanggal Ditetapkan', 'Tentang', 'Uraian Singkat', 'Tanggal Diundangkan', 'Keterangan'],
            'baris' => self::bernomor($baris),
        ];
    }

    private static function keputusan(int $tahun): array
    {
        $baris = JdihDokumen::where('jenis', 'Keputusan Kepala Desa (SK Kades)')->where('tahun', $tahun)
            ->orderBy('tanggal_penetapan')->orderBy('nomor')->get()
            ->map(fn (JdihDokumen $d) => [
                $d->nomor,
                self::tgl($d->tanggal_penetapan),
                $d->judul,
                $d->abstrak ? str($d->abstrak)->stripTags()->limit(180)->toString() : '-',
                $d->status_hukum ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Nomor Keputusan', 'Tanggal Keputusan', 'Tentang', 'Uraian Singkat', 'Keterangan'],
            'baris' => self::bernomor($baris),
        ];
    }

    private static function inventaris(int $tahun): array
    {
        $akhirTahun = Carbon::create($tahun)->endOfYear();
        $baris = InventarisDesa::where('tahun_perolehan', '<=', $tahun)
            ->where(fn ($q) => $q->whereNull('tanggal_hapus')->orWhereYear('tanggal_hapus', '>=', $tahun))
            ->orderBy('golongan')->orderBy('kode_barang')->get()
            ->map(function (InventarisDesa $i) use ($tahun, $akhirTahun) {
                $dihapusTahunIni = $i->tanggal_hapus && $i->tanggal_hapus->year === $tahun;
                $baik = $i->kondisi === 'Baik' ? 'Baik' : 'Rusak';

                return [
                    $i->kode_barang,
                    $i->nama_barang.($i->merk_tipe ? " ({$i->merk_tipe})" : ''),
                    $i->golongan,
                    $i->jumlah.' '.$i->satuan,
                    $i->tahun_perolehan,
                    $i->asal,
                    self::rp($i->harga),
                    $i->tahun_perolehan < $tahun ? $baik : '-',
                    $dihapusTahunIni ? $i->alasan_hapus : '-',
                    $dihapusTahunIni ? self::tgl($i->tanggal_hapus) : '-',
                    $i->tanggal_hapus && $i->tanggal_hapus->lte($akhirTahun) ? 'Dihapus' : $baik,
                    $i->lokasi ?: ($i->keterangan ?: '-'),
                ];
            });

        return [
            'kolom' => ['No', 'Kode Barang', 'Jenis Barang/Bangunan', 'Golongan', 'Jumlah', 'Tahun Perolehan', 'Asal Barang', 'Nilai Perolehan',
                'Keadaan Awal Tahun', 'Penghapusan', 'Tanggal Penghapusan', 'Keadaan Akhir Tahun', 'Lokasi/Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [5, 7],
        ];
    }

    private static function aparat(): array
    {
        $baris = PemerintahDesa::with('jabatan:id,nama')->orderBy('urutan')->get()
            ->map(fn (PemerintahDesa $p) => [
                $p->nama_dengan_gelar ?: $p->nama,
                $p->nipd ?: '-',
                $p->nip ?: '-',
                self::jk($p->jenis_kelamin),
                ($p->tempat_lahir ?: '-').', '.self::tgl($p->tanggal_lahir),
                $p->agama ?: '-',
                $p->pangkat_golongan ?: '-',
                $p->jabatan?->nama ?: '-',
                $p->pendidikan ?: '-',
                trim(($p->no_sk_pengangkatan ?: '-').' / '.self::tgl($p->tanggal_sk_pengangkatan)),
                $p->no_sk_pemberhentian ? $p->no_sk_pemberhentian.' / '.self::tgl($p->tanggal_sk_pemberhentian) : '-',
                $p->status_pegawai ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Nama', 'NIAP', 'NIP', 'L/P', 'Tempat, Tgl Lahir', 'Agama', 'Pangkat/Golongan', 'Jabatan', 'Pendidikan Terakhir',
                'No. & Tgl Keputusan Pengangkatan', 'No. & Tgl Keputusan Pemberhentian', 'Keterangan'],
            'baris' => self::bernomor($baris),
        ];
    }

    private static function tanahKas(): array
    {
        $baris = TanahDesa::where('kategori', TanahDesa::KAS_DESA)->orderBy('id')->get()
            ->map(fn (TanahDesa $t) => [
                $t->asal_perolehan ?: '-',
                $t->nomor_sertifikat ?: '-',
                $t->luas_teks,
                $t->kelas ?: '-',
                self::tgl($t->tanggal_perolehan),
                $t->penggunaan,
                $t->patok_batas ? 'Ada' : 'Tidak Ada',
                $t->papan_nama ? 'Ada' : 'Tidak Ada',
                $t->lokasi ?: '-',
                $t->mutasi ?: '-',
                $t->keterangan ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Asal Tanah Kas Desa', 'Nomor Sertifikat', 'Luas', 'Kelas', 'Tanggal Perolehan', 'Jenis/Penggunaan',
                'Patok Tanda Batas', 'Papan Nama', 'Lokasi', 'Mutasi', 'Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [3],
        ];
    }

    private static function tanah(): array
    {
        $baris = TanahDesa::where('kategori', TanahDesa::DI_DESA)->orderBy('pemilik')->get()
            ->map(fn (TanahDesa $t) => [
                $t->pemilik,
                $t->luas_teks,
                $t->status_hak,
                $t->nomor_sertifikat ?: '-',
                $t->penggunaan,
                $t->lokasi ?: '-',
                $t->mutasi ?: ($t->keterangan ?: '-'),
            ]);

        return [
            'kolom' => ['No', 'Nama Perorangan/Badan Hukum', 'Jumlah Luas', 'Status Hak Tanah', 'Nomor Sertifikat', 'Penggunaan Tanah', 'Lokasi', 'Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [2],
        ];
    }

    private static function agendaMasuk(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $baris = AgendaSurat::where('jenis', 'Masuk')->whereDate('tanggal', '>=', $awal->toDateString())->whereDate('tanggal', '<=', $akhir->toDateString())
            ->orderBy('tanggal')->orderBy('nomor_agenda')->get()
            ->map(fn (AgendaSurat $a) => [
                $a->nomor_agenda,
                self::tgl($a->tanggal),
                $a->nomor_surat ?: '-',
                self::tgl($a->tanggal_surat),
                $a->pihak,
                $a->perihal,
                $a->disposisi ?: ($a->keterangan ?: '-'),
            ]);

        return [
            'kolom' => ['No', 'No. Agenda', 'Tanggal Penerimaan', 'Nomor Surat', 'Tanggal Surat', 'Pengirim', 'Isi Singkat', 'Disposisi/Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [1],
        ];
    }

    private static function agendaKeluar(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $dinas = AgendaSurat::where('jenis', 'Keluar')->whereDate('tanggal', '>=', $awal->toDateString())->whereDate('tanggal', '<=', $akhir->toDateString())->get()
            ->map(fn (AgendaSurat $a) => ['t' => $a->tanggal, 'b' => [
                'Dinas #'.$a->nomor_agenda, self::tgl($a->tanggal), $a->nomor_surat ?: '-', $a->pihak, $a->perihal, $a->keterangan ?: '-',
            ]]);

        $layanan = Surat::where('status', 'Selesai')->whereDate('tanggal', '>=', $awal->toDateString())->whereDate('tanggal', '<=', $akhir->toDateString())->get()
            ->map(fn (Surat $s) => ['t' => $s->tanggal, 'b' => [
                'Layanan', self::tgl($s->tanggal), $s->no_surat ?: '-', $s->nama_pemohon ?: '-', $s->nama_surat.($s->keperluan ? ' — '.$s->keperluan : ''), 'Ditandatangani '.($s->jabatan_penandatangan ?: '-'),
            ]]);

        $baris = $dinas->concat($layanan)->sortBy(fn ($r) => $r['t']?->timestamp ?? 0)->pluck('b');

        return [
            'kolom' => ['No', 'Sumber', 'Tanggal Pengiriman', 'Nomor Surat', 'Ditujukan Kepada', 'Isi Singkat', 'Keterangan'],
            'baris' => self::bernomor($baris),
        ];
    }

    private static function ekspedisi(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $baris = AgendaSurat::where('jenis', 'Keluar')->whereDate('tanggal', '>=', $awal->toDateString())->whereDate('tanggal', '<=', $akhir->toDateString())
            ->orderBy('tanggal')->orderBy('nomor_agenda')->get()
            ->map(fn (AgendaSurat $a) => [
                self::tgl($a->tanggal),
                ($a->nomor_surat ?: '-').' / '.self::tgl($a->tanggal_surat),
                $a->perihal,
                $a->pihak,
                $a->keterangan ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Tanggal Pengiriman', 'Nomor & Tanggal Surat', 'Isi Singkat Surat', 'Ditujukan Kepada', 'Keterangan'],
            'baris' => self::bernomor($baris),
        ];
    }

    private static function lembaran(int $tahun): array
    {
        $baris = JdihDokumen::whereIn('jenis', ['Peraturan Desa (Perdes)', 'Peraturan Kepala Desa (Perkades)', 'Peraturan Bersama Kepala Desa', 'Keputusan Kepala Desa (SK Kades)'])
            ->whereNotNull('tanggal_pengundangan')->whereYear('tanggal_pengundangan', $tahun)
            ->orderBy('tanggal_pengundangan')->get()
            ->map(fn (JdihDokumen $d) => [
                str_replace([' (Perdes)', ' (Perkades)', ' (SK Kades)'], '', $d->jenis),
                $d->nomor.' / '.self::tgl($d->tanggal_penetapan),
                $d->judul,
                self::tgl($d->tanggal_pengundangan),
                str_contains($d->jenis, 'Peraturan Desa') || str_contains($d->jenis, 'Bersama') ? 'Lembaran Desa' : 'Berita Desa',
            ]);

        return [
            'kolom' => ['No', 'Jenis Peraturan', 'Nomor & Tanggal Ditetapkan', 'Tentang', 'Tanggal Diundangkan', 'Diundangkan dalam'],
            'baris' => self::bernomor($baris),
        ];
    }

    /* ---------------------------------------------------- administrasi penduduk */

    private static function pendudukHidup()
    {
        return Penduduk::where('status_dasar', 'hidup')->with('wilayahRt.parent.parent');
    }

    private static function alamat(Penduduk $p): string
    {
        return collect([$p->alamat, $p->rt ? 'RT '.$p->rt : null, $p->rw ? 'RW '.$p->rw : null, $p->dusun])->filter()->implode(', ') ?: '-';
    }

    private static function indukPenduduk(): array
    {
        $baris = self::pendudukHidup()->orderBy('no_kk')->orderBy('id')->get()
            ->map(fn (Penduduk $p) => [
                $p->nama, self::jk($p->jenis_kelamin), $p->status_kawin ?: '-',
                ($p->tempat_lahir ?: '-').', '.self::tgl($p->tanggal_lahir),
                $p->agama ?: '-', $p->pendidikan_kk ?: '-', $p->pekerjaan ?: '-',
                $p->kewarganegaraan ?: 'WNI', self::alamat($p), $p->shdk ?: '-',
                $p->nik ?: '-', $p->no_kk ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Nama Lengkap', 'L/P', 'Status Perkawinan', 'Tempat, Tgl Lahir', 'Agama', 'Pendidikan Terakhir', 'Pekerjaan',
                'Kewarganegaraan', 'Alamat Lengkap', 'Kedudukan dalam Keluarga', 'NIK', 'Nomor KK'],
            'baris' => self::bernomor($baris),
        ];
    }

    private static function mutasi(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        // whereDate: kolom date tersimpan 'Y-m-d 00:00:00', whereBetween string akan melewatkan hari terakhir
        $rentang = [$awal->toDateString(), $akhir->toDateString()];

        $lahir = Kelahiran::where('status', 'Tercatat')->whereDate('tanggal_lahir', '>=', $rentang[0])->whereDate('tanggal_lahir', '<=', $rentang[1])->get()
            ->map(fn (Kelahiran $k) => ['t' => $k->tanggal_lahir, 'b' => [
                $k->nama_anak, self::jk($k->jenis_kelamin), ($k->tempat_lahir ?: '-').', '.self::tgl($k->tanggal_lahir), $k->nik_anak ?: '-',
                'Lahir', self::tgl($k->tanggal_lahir), $k->dusun ?: '-', 'Anak dari '.($k->nama_ibu ?: '-'),
            ]]);
        $mati = Kematian::where('status', 'Tercatat')->whereDate('tanggal_mati', '>=', $rentang[0])->whereDate('tanggal_mati', '<=', $rentang[1])->get()
            ->map(fn (Kematian $k) => ['t' => $k->tanggal_mati, 'b' => [
                $k->nama, self::jk($k->jenis_kelamin), ($k->tempat_lahir ?: '-').', '.self::tgl($k->tanggal_lahir), $k->nik ?: '-',
                'Meninggal', self::tgl($k->tanggal_mati), $k->dusun ?: '-', 'Sebab: '.($k->sebab ?: '-'),
            ]]);
        $pindah = Mutasi::where('status', 'Tercatat')->whereDate('tanggal', '>=', $rentang[0])->whereDate('tanggal', '<=', $rentang[1])->get()
            ->map(fn (Mutasi $m) => ['t' => $m->tanggal, 'b' => [
                $m->nama, self::jk($m->jenis_kelamin), '-', $m->nik ?: '-',
                $m->jenis_mutasi === 'Pindah Masuk' ? 'Datang' : 'Pindah', self::tgl($m->tanggal), $m->dusun ?: '-',
                $m->jenis_mutasi === 'Pindah Masuk' ? 'Dari: '.($m->asal ?: '-') : 'Ke: '.($m->tujuan ?: '-'),
            ]]);

        $baris = $lahir->concat($mati)->concat($pindah)->sortBy(fn ($r) => $r['t']?->timestamp ?? 0)->pluck('b');

        return [
            'kolom' => ['No', 'Nama Lengkap', 'L/P', 'Tempat, Tgl Lahir', 'NIK', 'Peristiwa', 'Tanggal Peristiwa', 'Dusun', 'Keterangan'],
            'baris' => self::bernomor($baris),
        ];
    }

    /**
     * Rekap per dusun: awal bulan, peristiwa (lahir, mati, datang, pindah) dan akhir bulan, dipisah L/P.
     * Akhir periode = jumlah sekarang dikoreksi peristiwa SETELAH periode.
     */
    private static function rekapPenduduk(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $kunci = fn (?string $dusun) => $dusun ?: 'Tanpa Dusun';
        $nol = fn () => array_fill_keys(['awal_L', 'awal_P', 'lahir_L', 'lahir_P', 'mati_L', 'mati_P', 'datang_L', 'datang_P', 'pindah_L', 'pindah_P', 'akhir_L', 'akhir_P'], 0);
        $rekap = [];
        $tambah = function (string $dusun, string $kol, ?string $jk, int $n = 1) use (&$rekap, $nol) {
            $jk = $jk === 'P' ? 'P' : 'L';
            $rekap[$dusun] ??= $nol();
            $rekap[$dusun]["{$kol}_{$jk}"] += $n;
        };

        foreach (self::pendudukHidup()->get(['id', 'jenis_kelamin', 'wilayah_id', 'status_warga']) as $p) {
            $tambah($kunci($p->dusun), 'akhir', $p->jenis_kelamin);
        }

        $peristiwa = collect()
            ->concat(Kelahiran::where('status', 'Tercatat')->where('tanggal_lahir', '>=', $awal->toDateString())->get()
                ->map(fn ($k) => [$k->tanggal_lahir, 'lahir', $k->jenis_kelamin, $k->dusun]))
            ->concat(Kematian::where('status', 'Tercatat')->where('tanggal_mati', '>=', $awal->toDateString())->get()
                ->map(fn ($k) => [$k->tanggal_mati, 'mati', $k->jenis_kelamin, $k->dusun]))
            ->concat(Mutasi::where('status', 'Tercatat')->where('tanggal', '>=', $awal->toDateString())->get()
                ->map(fn ($m) => [$m->tanggal, $m->jenis_mutasi === 'Pindah Masuk' ? 'datang' : 'pindah', $m->jenis_kelamin, $m->dusun]));

        foreach ($peristiwa as [$tgl, $jenis, $jk, $dusun]) {
            $d = $kunci($dusun);
            if ($tgl->gt($akhir)) {
                // terjadi setelah periode: kembalikan ke keadaan akhir periode
                $tambah($d, 'akhir', $jk, in_array($jenis, ['lahir', 'datang'], true) ? -1 : 1);
            } else {
                $tambah($d, $jenis, $jk);
            }
        }

        ksort($rekap);
        $baris = [];
        $total = $nol();
        foreach ($rekap as $dusun => $r) {
            foreach (['L', 'P'] as $jk) {
                $r["awal_{$jk}"] = $r["akhir_{$jk}"] - $r["lahir_{$jk}"] - $r["datang_{$jk}"] + $r["mati_{$jk}"] + $r["pindah_{$jk}"];
            }
            foreach ($r as $k => $v) {
                $total[$k] += $v;
            }
            $baris[] = [$dusun, ...array_values(self::urutRekap($r)), $r['akhir_L'] + $r['akhir_P']];
        }
        $baris = self::bernomor(collect($baris));
        if ($baris) {
            $baris[] = ['', 'JUMLAH', ...array_values(self::urutRekap($total)), $total['akhir_L'] + $total['akhir_P']];
        }

        return [
            'kolom' => ['No', 'Dusun', 'Awal L', 'Awal P', 'Lahir L', 'Lahir P', 'Datang L', 'Datang P', 'Meninggal L', 'Meninggal P',
                'Pindah L', 'Pindah P', 'Akhir L', 'Akhir P', 'Jumlah Akhir'],
            'baris' => $baris,
            'angka' => range(2, 14),
        ];
    }

    private static function urutRekap(array $r): array
    {
        return array_map(fn ($k) => $r[$k], ['awal_L', 'awal_P', 'lahir_L', 'lahir_P', 'datang_L', 'datang_P', 'mati_L', 'mati_P', 'pindah_L', 'pindah_P', 'akhir_L', 'akhir_P']);
    }

    private static function pendudukSementara(): array
    {
        $baris = Penduduk::semua()->where('status_dasar', 'hidup')
            ->where(fn ($q) => $q->where('status_penduduk', 'Tidak Tetap')->orWhere('status_warga', Penduduk::NON_WARGA))
            ->with('wilayahRt.parent.parent')->orderBy('nama')->get()
            ->map(fn (Penduduk $p) => [
                $p->nama, self::jk($p->jenis_kelamin), $p->nik ?: ($p->no_paspor ?: '-'),
                ($p->tempat_lahir ?: '-').', '.self::tgl($p->tanggal_lahir), $p->pekerjaan ?: '-',
                $p->kewarganegaraan ?: 'WNI', $p->alamat_sebelumnya ?: '-', self::alamat($p),
                $p->isNonWarga() ? 'Non-warga' : 'Tidak Tetap',
            ]);

        return [
            'kolom' => ['No', 'Nama Lengkap', 'L/P', 'Nomor Identitas', 'Tempat, Tgl Lahir', 'Pekerjaan', 'Kewarganegaraan', 'Datang dari', 'Alamat di Desa', 'Keterangan'],
            'baris' => self::bernomor($baris),
        ];
    }

    private static function ktpKk(): array
    {
        $terbit = Keluarga::pluck('tanggal_terbit', 'no_kk');
        $baris = self::pendudukHidup()->whereNotNull('no_kk')->orderBy('no_kk')->orderBy('id')->get()
            ->map(fn (Penduduk $p) => [
                $p->no_kk, $p->nama, $p->nik ?: '-', self::jk($p->jenis_kelamin),
                ($p->tempat_lahir ?: '-').', '.self::tgl($p->tanggal_lahir),
                $p->golongan_darah ?: '-', $p->agama ?: '-', $p->pendidikan_kk ?: '-', $p->pekerjaan ?: '-',
                self::alamat($p), $p->status_kawin ?: '-', $p->shdk ?: '-', $p->ktp_el ?: '-',
                ($t = $terbit[$p->no_kk] ?? null) ? Carbon::parse($t)->format('d-m-Y') : '-',
            ]);

        return [
            'kolom' => ['No', 'Nomor KK', 'Nama Lengkap', 'NIK', 'L/P', 'Tempat, Tgl Lahir', 'Gol. Darah', 'Agama', 'Pendidikan', 'Pekerjaan',
                'Alamat', 'Status Perkawinan', 'SHDK', 'Status KTP-el', 'Tgl Terbit KK'],
            'baris' => self::bernomor($baris),
        ];
    }

    /* ------------------------------------------------- administrasi pembangunan */

    private static function rencanaPembangunan(int $tahun): array
    {
        $baris = Pembangunan::with('wilayah')->where('tahun_anggaran', $tahun)->orderBy('bidang')->orderBy('judul')->get()
            ->map(fn (Pembangunan $p) => [
                $p->judul, $p->bidang ?: '-', $p->lokasi_teks, $p->sumber_dana, self::rp($p->anggaran),
                $p->pelaksana ?: '-', $p->manfaat ?: '-', $p->keterangan ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Nama Proyek/Kegiatan', 'Bidang', 'Lokasi', 'Sumber Dana', 'Jumlah Anggaran', 'Pelaksana', 'Manfaat', 'Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [5],
        ];
    }

    private static function kegiatanPembangunan(int $tahun): array
    {
        $baris = Pembangunan::where('tahun_anggaran', $tahun)->orderBy('tanggal_mulai')->get()
            ->map(fn (Pembangunan $p) => [
                $p->judul, $p->volume ?: '-', $p->sumber_dana, self::rp($p->anggaran),
                trim(self::tgl($p->tanggal_mulai).' s.d. '.self::tgl($p->tanggal_selesai)),
                $p->sifat_proyek ?: '-', $p->pelaksana ?: '-', $p->progres.'%', $p->status,
            ]);

        return [
            'kolom' => ['No', 'Nama Kegiatan', 'Volume', 'Sumber Dana', 'Jumlah Biaya', 'Waktu', 'Sifat Proyek', 'Pelaksana', 'Progres', 'Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [4, 8],
        ];
    }

    private static function hasilPembangunan(int $tahun): array
    {
        $baris = Pembangunan::with('wilayah')->where('tahun_anggaran', $tahun)->where('progres', '>=', 100)->orderBy('tanggal_selesai')->get()
            ->map(fn (Pembangunan $p) => [
                $p->judul, $p->volume ?: '-', $p->tahun_anggaran, $p->lokasi_teks, self::rp($p->anggaran), $p->sumber_dana, $p->keterangan ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Jenis/Nama Hasil Pembangunan', 'Volume', 'Tahun', 'Lokasi', 'Biaya', 'Sumber Dana', 'Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [3, 5],
        ];
    }

    private static function kader(): array
    {
        $baris = LembagaAnggota::query()
            ->whereHas('lembaga', fn ($q) => $q->whereIn('kategori', self::KATEGORI_KADER)->where('status', 'Aktif'))
            ->with(['lembaga:id,nama,kategori', 'penduduk.wilayahRt.parent.parent'])->get()
            ->filter(fn (LembagaAnggota $a) => $a->penduduk?->status_dasar === 'hidup')
            ->sortBy(fn (LembagaAnggota $a) => [$a->lembaga->kategori, $a->penduduk->nama])
            ->map(fn (LembagaAnggota $a) => [
                $a->penduduk->nama, $a->penduduk->umur ?? '-', self::jk($a->penduduk->jenis_kelamin),
                $a->penduduk->pendidikan_kk ?: '-', $a->lembaga->nama.' ('.$a->jabatan.')',
                self::alamat($a->penduduk), $a->keterangan ?: '-',
            ]);

        return [
            'kolom' => ['No', 'Nama', 'Umur', 'L/P', 'Pendidikan', 'Bidang/Lembaga', 'Alamat', 'Keterangan'],
            'baris' => self::bernomor($baris),
            'angka' => [2],
        ];
    }

    /* ------------------------------------------------------ administrasi keuangan */

    /**
     * Buku APBDes: rincian anggaran & realisasi per kelompok (belanja per bidang),
     * dengan baris jumlah, surplus/defisit, pembiayaan netto, dan SiLPA.
     */
    private static function apbdes(int $tahun): array
    {
        $kolom = ['No', 'Kode Rekening', 'Uraian', 'Sumber Dana', 'Anggaran (Rp)', 'Realisasi (Rp)', 'Lebih/(Kurang) (Rp)', '%'];
        $apbdes = KeuanganApbdes::where('tahun', $tahun)->first();
        if (! $apbdes) {
            return ['kolom' => $kolom, 'baris' => [], 'angka' => [4, 5, 6, 7]];
        }

        $rincian = $apbdes->rincian();
        $ring = $apbdes->ringkasan($rincian);
        $angka = fn (int $n) => number_format($n, 0, ',', '.');
        $persen = fn (int $r, int $a) => str_replace('.', ',', (string) KeuanganApbdes::persen($r, $a));
        $ringkas = fn (string $label, int $a, int $r) => ['', '', $label, '', $angka($a), $angka($r), $angka($r - $a), $persen($r, $a)];
        $no = 0;
        $baris = [];
        $kode = ['pendapatan' => '4', 'belanja' => '5', 'pembiayaan_terima' => '6.1', 'pembiayaan_keluar' => '6.2'];

        foreach (KeuanganAnggaran::KELOMPOK as $k => [$label]) {
            $isi = $rincian->where('kelompok', $k);
            $baris[] = ['', $kode[$k], mb_strtoupper($label), '', '', '', '', ''];
            $grup = $k === 'belanja' ? $isi->groupBy('rekening')->sortKeys() : collect(['' => $isi]);
            foreach ($grup as $bidang => $daftar) {
                if ($bidang !== '') {
                    $baris[] = ['', '5.'.$bidang, KeuanganAnggaran::REKENING['belanja'][$bidang] ?? $bidang, '',
                        $angka((int) $daftar->sum('anggaran')), $angka((int) $daftar->sum(fn ($r) => $r->realisasi_total)),
                        $angka((int) $daftar->sum(fn ($r) => $r->realisasi_total) - (int) $daftar->sum('anggaran')),
                        $persen((int) $daftar->sum(fn ($r) => $r->realisasi_total), (int) $daftar->sum('anggaran'))];
                }
                foreach ($daftar as $r) {
                    $baris[] = [++$no, $r->kode ?: $r->rekening, $r->uraian.($k === 'belanja' ? '' : ' ('.$r->nama_rekening.')'), $r->sumber_dana ?? '-',
                        $angka($r->anggaran), $angka($r->realisasi_total), $angka($r->realisasi_total - $r->anggaran), $persen($r->realisasi_total, $r->anggaran)];
                }
            }
            $baris[] = $ringkas('JUMLAH '.mb_strtoupper($label), $ring[$k]['anggaran'], $ring[$k]['realisasi']);
            if ($k === 'belanja') {
                $baris[] = $ringkas('SURPLUS / (DEFISIT)', $ring['surplus']['anggaran'], $ring['surplus']['realisasi']);
            }
        }
        $baris[] = $ringkas('PEMBIAYAAN NETTO', $ring['netto']['anggaran'], $ring['netto']['realisasi']);
        $baris[] = $ringkas('SISA LEBIH PEMBIAYAAN ANGGARAN (SiLPA)', $ring['silpa']['anggaran'], $ring['silpa']['realisasi']);

        return ['kolom' => $kolom, 'baris' => $baris, 'angka' => [4, 5, 6, 7]];
    }

    /**
     * Buku Kas Umum: seluruh transaksi kas APBDes tahun itu berurut tanggal dengan saldo berjalan.
     * Filter bulan: diawali saldo dari transaksi bulan-bulan sebelumnya di tahun yang sama.
     */
    private static function kasUmum(int $tahun, int $bulan): array
    {
        $kolom = ['No', 'Tanggal', 'Kode Rekening', 'Uraian', 'No. Bukti', 'Penerimaan (Rp)', 'Pengeluaran (Rp)', 'Saldo (Rp)'];
        $apbdes = KeuanganApbdes::where('tahun', $tahun)->first();
        if (! $apbdes) {
            return ['kolom' => $kolom, 'baris' => [], 'angka' => [5, 6, 7]];
        }

        $semua = KeuanganRealisasi::milik($apbdes)->with('anggaran')->orderBy('tanggal')->orderBy('id')->get();
        $nilai = fn (KeuanganRealisasi $t) => $t->anggaran->isPengeluaran() ? -$t->jumlah : $t->jumlah;
        $angka = fn (int $n) => number_format($n, 0, ',', '.');

        $saldo = $bulan ? (int) $semua->filter(fn ($t) => (int) $t->tanggal->month < $bulan)->sum($nilai) : 0;
        $periode = $bulan ? $semua->filter(fn ($t) => (int) $t->tanggal->month === $bulan) : $semua;

        $baris = [];
        if ($bulan) {
            $baris[] = ['', Carbon::create($tahun, $bulan, 1)->format('d-m-Y'), '', 'Saldo awal bulan', '', '', '', $angka($saldo)];
        }
        $masuk = $keluar = 0;
        foreach ($periode->values() as $i => $t) {
            $keluarKah = $t->anggaran->isPengeluaran();
            $saldo += $nilai($t);
            $keluarKah ? $keluar += $t->jumlah : $masuk += $t->jumlah;
            $baris[] = [$i + 1, self::tgl($t->tanggal), $t->anggaran->kode ?: $t->anggaran->rekening, $t->uraian, $t->nomor_bukti ?: '-',
                $keluarKah ? '' : $angka($t->jumlah), $keluarKah ? $angka($t->jumlah) : '', $angka($saldo)];
        }
        if ($periode->isNotEmpty()) {
            $baris[] = ['', '', '', 'JUMLAH', '', $angka($masuk), $angka($keluar), $angka($saldo)];
        }

        return ['kolom' => $kolom, 'baris' => $baris, 'angka' => [5, 6, 7]];
    }
}

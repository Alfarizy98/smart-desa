<?php

namespace App\Http\Controllers;

use App\Models\IdentitasDesa;
use App\Models\Keluarga;
use App\Models\LogPenduduk;
use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Models\WargaAkun;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Dasbor (Beranda) — laporan turunan, tanpa tabel sendiri: semua angka
 * dihitung dari penduduk/keluarga/surat/wilayah yang sudah ada.
 */
class DashboardController extends Controller
{
    /** pendidikan_kk (referensi OpenSID) → label batang ringkas. */
    private const PENDIDIKAN = [
        'Tidak/Belum Sekolah' => 'Belum',
        'SD/Sederajat' => 'SD',
        'SMP/Sederajat' => 'SMP',
        'SMA/Sederajat' => 'SMA',
        'Diploma I/II' => 'Diploma',
        'Diploma III' => 'Diploma',
        'Diploma IV/Strata I' => 'S1',
        'Strata II' => 'S2',
        'Strata III' => 'S3',
    ];

    private const WARNA_PEKERJAAN = [
        'var(--sd-primary)', 'var(--sd-accent-blue)', 'var(--sd-accent-amber)',
        'var(--sd-accent-purple)', 'var(--sd-accent-cyan)',
    ];

    /** Permohonan yang masih butuh tindakan operator. */
    private const PERMOHONAN_TERBUKA = [
        PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::DIPERIKSA,
        PermohonanSurat::MENUNGGU_TTD, PermohonanSurat::SIAP_DIAMBIL,
    ];

    public function index(Request $request): View
    {
        $hidup = fn () => Penduduk::where('status_dasar', 'hidup');
        $awalBulan = now()->startOfMonth();

        $total = $hidup()->count();
        $laki = $hidup()->where('jenis_kelamin', 'L')->count();
        $perempuan = $hidup()->where('jenis_kelamin', 'P')->count();

        $stat = [
            'penduduk' => $total,
            'penduduk_baru' => $hidup()->where('created_at', '>=', $awalBulan)->count(),
            'keluarga' => Keluarga::where('status', 'Aktif')->count(),
            'keluarga_baru' => Keluarga::where('status', 'Aktif')->where('created_at', '>=', $awalBulan)->count(),
            'laki' => $laki,
            'perempuan' => $perempuan,
            'pct_laki' => $total ? round($laki / $total * 100, 1) : 0,
            'pct_perempuan' => $total ? round($perempuan / $total * 100, 1) : 0,
        ];

        // Data pribadi (nama, NIK) hanya untuk yang berizin di modulnya; angka ringkasan untuk semua
        $user = $request->user();
        $lihatPenduduk = $user->can('penduduk.lihat');
        $lihatArsip = $user->can('surat_arsip.lihat');
        $lihatPermohonan = $user->can('surat_permohonan.lihat');

        $permohonan = ! $lihatPermohonan ? null : PermohonanSurat::whereIn('status', self::PERMOHONAN_TERBUKA)
            ->orderBy('tanggal_kirim')->limit(5)->get();

        return view('dashboard.index', [
            'activeKey' => 'beranda',
            'desa' => IdentitasDesa::ambil(),
            'stat' => $stat,
            'pendidikan' => $this->pendidikan(),
            'pekerjaan' => $this->pekerjaan($total),
            'terbaru' => ! $lihatPenduduk ? null : Penduduk::with('wilayahRt.parent.parent')->latest('id')->limit(6)->get(),
            'aktivitas' => $lihatPenduduk || $lihatArsip ? $this->aktivitas($lihatPenduduk, $lihatArsip) : null,
            'permohonan' => $permohonan,
            // Kode OTP hanya untuk petugas yang boleh memprosesnya, bukan peran lihat-saja
            'mintaOtp' => $request->user()->can('warga_akun.ubah') && app(\App\Contracts\PengirimPesan::class)->lewatPetugas()
                ? WargaAkun::with('penduduk')->perluKode()->latest('diminta_at')->limit(5)->get() : null,
            'jumlahPermohonan' => PermohonanSurat::whereIn('status', self::PERMOHONAN_TERBUKA)->count(),
            'wilayah' => [
                'dusun' => Wilayah::where('level', 'dusun')->where('locked', false)->count(),
                'rt' => Wilayah::where('level', 'rt')->where('locked', false)->count(),
            ],
            'kades' => PemerintahDesa::pemegang(PemerintahDesa::KODE_KADES)?->nama_lengkap,
            'surat' => $this->surat($request),
        ]);
    }

    /**
     * Surat tercetak = isi Arsip Layanan (tiap cetak surat menulis satu baris `surat`),
     * jadi angka di sini selalu sama dengan daftar arsip yang dituju tautannya.
     * Filter memakai kolom `tanggal` + parameter yang sama dgn halaman arsip (tahun, bulan, jenis_surat).
     */
    private function surat(Request $request): array
    {
        $daftarTahun = Surat::daftarTahun();
        $tahun = (int) $request->query('tahun_surat');
        if (! in_array($tahun, $daftarTahun, true)) {
            $tahun = (int) now()->year;
        }

        $perBulan = array_fill(1, 12, 0);
        Surat::query()->filter(['tahun' => $tahun])->pluck('tanggal')
            ->each(function ($tgl) use (&$perBulan) {
                $perBulan[(int) $tgl->format('n')]++;
            });

        return [
            'tahun' => $tahun,
            'daftar_tahun' => $daftarTahun,
            'per_bulan' => $perBulan,
            'total_tahun' => array_sum($perBulan),
            'bulan_ini' => Surat::query()->filter(['tahun' => now()->year, 'bulan' => now()->month])->count(),
            'total' => Surat::count(),
            'per_jenis' => Surat::perJenis(['tahun' => $tahun])->take(5),
        ];
    }

    /** Jumlah per jenjang (penduduk hidup); urutan jenjang tetap, jenjang kosong tetap tampil. */
    private function pendidikan(): array
    {
        $hasil = array_fill_keys(array_unique(self::PENDIDIKAN), 0);
        Penduduk::where('status_dasar', 'hidup')->whereNotNull('pendidikan_kk')
            ->selectRaw('pendidikan_kk, count(*) as jumlah')->groupBy('pendidikan_kk')
            ->pluck('jumlah', 'pendidikan_kk')
            ->each(function ($n, $jenjang) use (&$hasil) {
                if (isset(self::PENDIDIKAN[$jenjang])) {
                    $hasil[self::PENDIDIKAN[$jenjang]] += $n;
                }
            });

        return $hasil;
    }

    /** 5 pekerjaan terbanyak, persen terhadap seluruh penduduk hidup. */
    private function pekerjaan(int $total): Collection
    {
        return Penduduk::where('status_dasar', 'hidup')->whereNotNull('pekerjaan')->where('pekerjaan', '!=', '')
            ->selectRaw('pekerjaan, count(*) as jumlah')->groupBy('pekerjaan')
            ->orderByDesc('jumlah')->orderBy('pekerjaan')->limit(5)->get()
            ->values()
            ->map(fn ($r, $i) => [
                'label' => $r->pekerjaan,
                'jumlah' => (int) $r->jumlah,
                'pct' => $total ? round($r->jumlah / $total * 100) : 0,
                'warna' => self::WARNA_PEKERJAAN[$i % count(self::WARNA_PEKERJAAN)],
            ]);
    }

    /** Linimasa gabungan: peristiwa penduduk, penduduk baru, dan surat — 6 terbaru. */
    private function aktivitas(bool $penduduk, bool $arsip): Collection
    {
        $ikon = [
            'lahir' => ['bi-balloon-heart', 'var(--sd-accent-rose)', 'Kelahiran dicatat'],
            'mati' => ['bi-flower1', 'var(--sd-text-soft)', 'Kematian dicatat'],
            'pindah_masuk' => ['bi-box-arrow-in-right', 'var(--sd-accent-cyan)', 'Pindah masuk'],
            'pindah_keluar' => ['bi-box-arrow-right', 'var(--sd-accent-amber)', 'Pindah keluar'],
            'ubah_data' => ['bi-house-heart', 'var(--sd-accent-blue)', 'Kartu Keluarga diperbarui'],
        ];

        $log = ($penduduk ? LogPenduduk::with('penduduk')->latest('id')->limit(6)->get() : collect())->map(fn ($l) => [
            'waktu' => $l->created_at,
            'ikon' => $ikon[$l->peristiwa][0] ?? 'bi-pencil-square',
            'warna' => $ikon[$l->peristiwa][1] ?? 'var(--sd-accent-purple)',
            'judul' => $ikon[$l->peristiwa][2] ?? 'Data diperbarui',
            'isi' => trim(($l->penduduk?->nama ? $l->penduduk->nama.' — ' : '').$l->keterangan, ' —'),
        ]);

        $baru = ($penduduk ? Penduduk::with('wilayahRt.parent.parent')->latest('id')->limit(6)->get() : collect())->map(fn ($p) => [
            'waktu' => $p->created_at,
            'ikon' => 'bi-person-plus',
            'warna' => 'var(--sd-primary)',
            'judul' => 'Penduduk terdaftar',
            'isi' => $p->nama.($p->dusun ? ' — '.$p->dusun : ''),
        ]);

        $surat = ($arsip ? Surat::latest('id')->limit(6)->get() : collect())->map(fn ($s) => [
            'waktu' => $s->created_at,
            'ikon' => 'bi-envelope-paper',
            'warna' => 'var(--sd-accent-amber)',
            'judul' => 'Surat dibuat',
            'isi' => $s->nama_surat.($s->no_surat ? ' #'.$s->no_surat : '').' — '.$s->nama_pemohon,
        ]);

        // toBase: hasil map() Eloquent yang kosong tetap koleksi Eloquent
        return $log->toBase()->concat($baru)->concat($surat)
            ->filter(fn ($a) => $a['waktu'])
            ->sortByDesc(fn ($a) => $a['waktu']->getTimestamp())
            ->take(6)->values();
    }

    /** "Hari ini · 09:24" / "Kemarin · 16:45" / "12 Jul · 14:30" (selaras FE). */
    public static function waktu(Carbon $t): string
    {
        $hari = match (true) {
            $t->isToday() => 'Hari ini',
            $t->isYesterday() => 'Kemarin',
            default => $t->translatedFormat('j M'.($t->isCurrentYear() ? '' : ' Y')),
        };

        return $hari.' · '.$t->format('H:i');
    }
}

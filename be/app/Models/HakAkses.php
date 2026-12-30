<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Peran pengguna + matriks izin (Lihat/Tambah/Ubah/Hapus) per modul.
 * Peran `inti` (Super Admin) selalu berizin penuh, tidak bisa dihapus/dinonaktifkan.
 */
class HakAkses extends Model
{
    protected $table = 'hak_akses';

    protected $guarded = ['id'];

    protected $casts = [
        'inti' => 'boolean',
        'izin' => 'array',
    ];

    public const AKSI = ['lihat' => 'Lihat', 'tambah' => 'Tambah', 'ubah' => 'Ubah', 'hapus' => 'Hapus'];

    /** Baris matriks (urut & grup = sidebar). Kunci = nama input perm[<kunci>][] di FE. */
    public const MODUL = [
        'Kependudukan' => [
            'penduduk' => 'Data Penduduk',
            'kk' => 'Data Keluarga',
            'mutasi' => 'Mutasi Penduduk',
            'peristiwa' => 'Kelahiran & Kematian',
        ],
        'Layanan Surat' => [
            'surat_pengaturan' => 'Pengaturan Surat',
            'surat_cetak' => 'Cetak Surat',
            'surat_permohonan' => 'Permohonan Surat',
            'surat_arsip' => 'Arsip & Persyaratan',
        ],
        'Info Desa' => [
            'wilayah' => 'Identitas & Wilayah',
            'pemdes' => 'Pemerintah Desa & Jabatan',
            'lembaga' => 'Lembaga Desa & Anggota',
            'pembangunan' => 'Pembangunan Desa',
            'peta' => 'Peta Desa (Lokasi, Area & Garis)',
        ],
        'Aplikasi Web' => [
            'artikel' => 'Artikel, Kategori & Media & Library',
            'perpustakaan' => 'Perpustakaan Digital',
            'web_menu' => 'Halaman, Menu & Pengaturan Web',
        ],
        'Layanan & Statistik' => [
            'pengaduan' => 'Pengaduan Warga',
            'warga_akun' => 'Akun Layanan Mandiri (kode OTP warga)',
            'pesan_warga' => 'Pesan Warga (balas pesan Layanan Mandiri)',
            'bmkg' => 'Cuaca & Peringatan Dini BMKG',
            'jdih' => 'JDIH (Produk Hukum)',
            'laporan' => 'Laporan & Rekap',
            'statistik' => 'Statistik (Indeks Desa)',
        ],
        'Administrasi & Kesehatan' => [
            'buku_administrasi' => 'Buku Inventaris Desa (aset & tanah kas desa)',
            'kesehatan' => 'Kesehatan (Balita/Stunting & Ibu Hamil)',
        ],
        'Keuangan & Bantuan Sosial' => [
            'keuangan' => 'Keuangan Desa (APBDes & Realisasi)',
            'bantuan' => 'Program Bantuan Sosial & Penerima',
        ],
        'Sistem' => [
            'pengaturan' => 'Pengaturan Sistem',
            'pengguna' => 'Pengguna & Hak Akses',
        ],
    ];

    /** Warna badge peran (selaras FE); peran buatan sendiri = ungu. */
    private const BADGE = [
        'Super Admin' => 'is-dead', 'Kepala Desa' => 'is-active', 'Sekretaris Desa' => 'is-moved',
        'Operator Desa' => 'is-pending', 'Kepala Dusun' => 'is-inactive', 'Tamu (Lihat Saja)' => 'is-inactive',
    ];

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** ['penduduk' => 'Data Penduduk', ...] (tanpa grup). */
    public static function daftarModul(): array
    {
        return array_merge(...array_values(self::MODUL));
    }

    public static function labelModul(string $modul): string
    {
        return self::daftarModul()[$modul] ?? $modul;
    }

    /** Matriks izin penuh (semua modul × semua aksi). */
    /**
     * Izin awal modul Pesan Warga bagi peran yang belum punya: ikut izin Pengaduan
     * (boleh melihat pengaduan → melihat pesan; boleh menanggapi pengaduan → membalas pesan).
     */
    public static function denganIzinPesan(array $izin): array
    {
        $aduan = (array) ($izin['pengaduan'] ?? []);
        $pesan = array_values(array_filter([
            in_array('lihat', $aduan, true) ? 'lihat' : null,
            array_intersect(['tambah', 'ubah'], $aduan) ? 'tambah' : null,
        ]));
        if ($pesan) {
            $izin['pesan_warga'] = $pesan;
        }

        return $izin;
    }

    /**
     * Izin awal modul Pembangunan & Peta Desa bagi peran yang belum punya: ikut izin
     * Identitas & Wilayah (sama-sama data kewilayahan desa).
     */
    public static function denganIzinPembangunanPeta(array $izin): array
    {
        foreach (['pembangunan', 'peta'] as $modul) {
            if (! isset($izin[$modul]) && ! empty($izin['wilayah'])) {
                $izin[$modul] = array_values((array) $izin['wilayah']);
            }
        }

        return $izin;
    }

    /** Izin awal modul Perpustakaan: ikut izin Artikel (sama-sama konten yang diterbitkan). */
    public static function denganIzinPerpustakaan(array $izin): array
    {
        if (! isset($izin['perpustakaan']) && ! empty($izin['artikel'])) {
            $izin['perpustakaan'] = array_values((array) $izin['artikel']);
        }

        return $izin;
    }

    /** Izin awal modul BMKG: yang boleh membalas pesan warga boleh menyiarkan; yang hanya melihat, melihat. */
    public static function denganIzinBmkg(array $izin): array
    {
        $pesan = (array) ($izin['pesan_warga'] ?? []);
        if (! isset($izin['bmkg']) && $pesan) {
            $izin['bmkg'] = in_array('tambah', $pesan, true) ? array_keys(self::AKSI) : ['lihat'];
        }

        return $izin;
    }

    /** Izin awal modul Lembaga bagi peran yang belum punya: ikut izin Pemerintah Desa & Jabatan. */
    public static function denganIzinLembaga(array $izin): array
    {
        if (! isset($izin['lembaga']) && ! empty($izin['pemdes'])) {
            $izin['lembaga'] = array_values((array) $izin['pemdes']);
        }

        return $izin;
    }

    /**
     * Peran lama: Buku Administrasi mewarisi izin Pemerintah Desa (sekretariat),
     * atau minimal "lihat" bila punya izin Laporan; Kesehatan mewarisi izin Data Penduduk.
     */
    public static function denganIzinBukuKesehatan(array $izin): array
    {
        if (! isset($izin['buku_administrasi'])) {
            if (! empty($izin['pemdes'])) {
                $izin['buku_administrasi'] = array_values((array) $izin['pemdes']);
            } elseif (! empty($izin['laporan'])) {
                $izin['buku_administrasi'] = ['lihat'];
            }
        }
        if (! isset($izin['kesehatan']) && ! empty($izin['penduduk'])) {
            $izin['kesehatan'] = array_values((array) $izin['penduduk']);
        }

        return $izin;
    }

    /**
     * Peran lama: Keuangan mewarisi izin Pemerintah Desa (sekretariat/kaur keuangan),
     * atau minimal "lihat" bila punya izin Laporan; Bantuan Sosial mewarisi izin Data Penduduk.
     */
    public static function denganIzinKeuanganBantuan(array $izin): array
    {
        if (! isset($izin['keuangan'])) {
            if (! empty($izin['pemdes'])) {
                $izin['keuangan'] = array_values((array) $izin['pemdes']);
            } elseif (! empty($izin['laporan'])) {
                $izin['keuangan'] = ['lihat'];
            }
        }
        if (! isset($izin['bantuan']) && ! empty($izin['penduduk'])) {
            $izin['bantuan'] = array_values((array) $izin['penduduk']);
        }

        return $izin;
    }

    public static function izinPenuh(): array
    {
        return array_map(fn () => array_keys(self::AKSI), self::daftarModul());
    }

    /**
     * Rapikan input matriks: buang modul/aksi tak dikenal, urutkan, dan
     * Tambah/Ubah/Hapus otomatis menyertakan Lihat (tak mungkin mengubah yang tak terlihat).
     */
    public static function normalisasiIzin(?array $izin): array
    {
        $hasil = [];
        foreach (array_keys(self::daftarModul()) as $modul) {
            $aksi = array_values(array_intersect(array_keys(self::AKSI), (array) ($izin[$modul] ?? [])));
            if ($aksi && ! in_array('lihat', $aksi, true)) {
                array_unshift($aksi, 'lihat');
            }
            if ($aksi) {
                $hasil[$modul] = $aksi;
            }
        }

        return $hasil;
    }

    public function boleh(string $modul, string $aksi = 'lihat'): bool
    {
        if ($this->status !== 'Aktif') {
            return false;
        }

        return $this->inti || in_array($aksi, $this->izin[$modul] ?? [], true);
    }

    public function getBadgeAttribute(): string
    {
        return self::BADGE[$this->nama] ?? 'is-purple';
    }

    /** Jumlah sel izin yang dicentang (ringkasan di tabel). */
    public function getJumlahIzinAttribute(): int
    {
        return $this->inti ? count(self::daftarModul()) * count(self::AKSI) : array_sum(array_map('count', $this->izin ?? []));
    }
}

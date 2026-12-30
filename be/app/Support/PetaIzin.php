<?php

namespace App\Support;

use App\Models\HakAkses;
use Illuminate\Routing\Route;

/**
 * Peta nama route → [modul, aksi] untuk matriks Hak Akses.
 *
 * Modul: dari awalan nama route (MODUL). Aksi: dari metode HTTP
 * (GET=lihat, POST=tambah, PUT/PATCH=ubah, DELETE=hapus), halaman form
 * `*.create` = tambah dan `*.edit` = ubah, kecuali ditimpa AKSI_KHUSUS.
 * Route tanpa peta DITOLAK (fail-closed) — PetaIzinTest memastikan semua route terpetakan.
 */
class PetaIzin
{
    /** Cukup login (tanpa cek matriks). */
    public const UMUM = ['beranda', 'logout', 'akun.edit', 'akun.update', 'akun.password',
        'notifikasi.index', 'notifikasi.dibaca', 'info.privasi', 'info.ketentuan', 'info.bantuan'];

    /**
     * Route yang dipakai beberapa modul: cukup salah satu izin ini.
     * Pencarian penduduk (NIK + nama) = kolom pilih di form-form berikut.
     */
    public const SALAH_SATU = [
        'penduduk.cari' => [
            'penduduk.lihat', 'surat_pengaturan.lihat', 'surat_cetak.tambah',
            'surat_permohonan.tambah', 'surat_permohonan.ubah',
            'kk.tambah', 'kk.ubah', 'mutasi.tambah', 'mutasi.ubah', 'peristiwa.tambah', 'peristiwa.ubah',
            'pemdes.tambah', 'pemdes.ubah', 'wilayah.tambah', 'wilayah.ubah', 'lembaga.ubah', 'kesehatan.tambah', 'kesehatan.ubah', 'bantuan.ubah',
        ],
    ];

    /** awalan nama route => kunci modul HakAkses::MODUL */
    public const MODUL = [
        'penduduk' => 'penduduk', 'calon-pemilih' => 'penduduk',
        'kartu-keluarga' => 'kk',
        'mutasi' => 'mutasi',
        'kelahiran' => 'peristiwa', 'kematian' => 'peristiwa',
        'jenis-surat' => 'surat_pengaturan', 'kategori-surat' => 'surat_pengaturan', 'kode-isian' => 'surat_pengaturan', 'pengaturan-surat' => 'surat_pengaturan',
        'cetak-surat' => 'surat_cetak',
        'permohonan-surat' => 'surat_permohonan',
        'surat' => 'surat_arsip', 'persyaratan-surat' => 'surat_arsip',
        'identitas-desa' => 'wilayah', 'wilayah' => 'wilayah',
        'pemerintah-desa' => 'pemdes', 'jabatan' => 'pemdes', 'sotk' => 'pemdes',
        'lembaga' => 'lembaga',
        'inventaris' => 'buku_administrasi',
        'kesehatan' => 'kesehatan',
        'keuangan' => 'keuangan',
        'bantuan' => 'bantuan',
        'pembangunan' => 'pembangunan',
        'peta' => 'peta', 'peta-kategori' => 'peta',
        'pengaduan' => 'pengaduan',
        'warga-akun' => 'warga_akun',
        'pesan-warga' => 'pesan_warga',
        'bmkg' => 'bmkg',
        'perpustakaan' => 'perpustakaan',
        'jdih' => 'jdih',
        'laporan' => 'laporan',
        'statistik' => 'statistik',
        'pengaturan' => 'pengaturan', 'tema' => 'pengaturan',
        'pengguna' => 'pengguna', 'hak-akses' => 'pengguna',
        'artikel' => 'artikel', 'kategori-artikel' => 'artikel',
        'media' => 'artikel', 'halaman-statis' => 'web_menu', 'menu-web' => 'web_menu', 'pengaturan-web' => 'web_menu', 'section-beranda' => 'web_menu',
    ];

    /** Pengecualian aturan umum aksi. */
    public const AKSI_KHUSUS = [
        // halaman form tunggal (tanpa index): buka = lihat, simpan (PUT) = ubah
        'identitas-desa.edit' => 'lihat',
        'sotk.edit' => 'lihat',
        'pengaturan.edit' => 'lihat',
        // tema: pratinjau hanya melihat; pasang .zip / aktifkan / lisensi / sesuaikan = ubah pengaturan
        'tema.pratinjau' => 'lihat', 'tema.pratinjau-selesai' => 'lihat', 'tema.unggah' => 'ubah', 'tema.destroy' => 'ubah',
        'pengaturan-surat.edit' => 'lihat',
        'pengaturan-web.edit' => 'lihat',
        // terbitkan massal = mengubah status artikel
        'artikel.terbit-terpilih' => 'ubah', 'media.ganti-gambar' => 'ubah',
        'jenis-surat.template' => 'lihat',
        'jenis-surat.pratinjau' => 'lihat',   // POST pratinjau, tidak menyimpan
        'artikel.pratinjau' => 'lihat',       // pratinjau editor artikel, tidak menyimpan
        'jenis-surat.favorit' => 'ubah',
        // cetak surat = membuat surat baru, semua langkahnya "tambah"
        'cetak-surat.form' => 'tambah',
        'cetak-surat.editor' => 'tambah',
        // mengelola isi KK / menangani pengaduan / melengkapi arsip = ubah
        'kartu-keluarga.anggota.store' => 'ubah',
        'kartu-keluarga.anggota.pecah' => 'ubah',
        'kartu-keluarga.anggota.destroy' => 'ubah',
        'pengaduan.tanggapan.store' => 'ubah',
        'surat.pdf.unggah' => 'ubah',
        // TTE surat (bagian Arsip Layanan): menandatangani = ubah, cabut = hapus
        'surat.tte' => 'ubah', 'surat.tte.cabut' => 'hapus',
        // mencatat/menghapus dokumentasi progres = memperbarui kegiatan pembangunan
        // mengelola anggota = memperbarui lembaga
        'lembaga.anggota.store' => 'ubah',
        'lembaga.anggota.update' => 'ubah',
        'lembaga.anggota.destroy' => 'ubah',
        'pembangunan.dokumentasi.store' => 'ubah',
        'pembangunan.dokumentasi.destroy' => 'ubah',
        // rincian anggaran & realisasi = mengubah isi APBDes; penerima = mengubah isi program
        'keuangan.anggaran.store' => 'ubah', 'keuangan.anggaran.update' => 'ubah', 'keuangan.anggaran.destroy' => 'ubah',
        'keuangan.realisasi.store' => 'ubah', 'keuangan.realisasi.update' => 'ubah', 'keuangan.realisasi.destroy' => 'ubah',
        'bantuan.penerima.store' => 'ubah', 'bantuan.penerima.update' => 'ubah', 'bantuan.penerima.destroy' => 'ubah',
        'bantuan.ekspor' => 'lihat',
        // membalas pesan warga = menulis pesan baru
        'pesan-warga.balas' => 'tambah',
        // ambil ulang data BMKG tidak mengubah apa pun yang disiarkan
        'bmkg.segarkan' => 'lihat',
        // foto KK = data pribadi satu keluarga: hanya petugas yang menanganinya
        'warga-akun.pengajuan.foto' => 'ubah',
    ];

    /** @return array{0:string,1:string}|null  [modul, aksi]; null = tidak terpetakan */
    public static function untuk(Route $route): ?array
    {
        $nama = (string) $route->getName();
        $modul = self::MODUL[strtok($nama, '.')] ?? null;
        if (! $modul) {
            return null;
        }

        return [$modul, self::AKSI_KHUSUS[$nama] ?? self::aksiDariRoute($nama, $route->methods())];
    }

    private static function aksiDariRoute(string $nama, array $metode): string
    {
        if (str_ends_with($nama, '.create')) {
            return 'tambah';
        }
        if (str_ends_with($nama, '.edit')) {
            return 'ubah';
        }

        return match (true) {
            in_array('DELETE', $metode, true) => 'hapus',
            in_array('PUT', $metode, true), in_array('PATCH', $metode, true) => 'ubah',
            in_array('POST', $metode, true) => 'tambah',
            default => 'lihat',
        };
    }

    public static function pesanDitolak(string $modul, string $aksi): string
    {
        return 'Hak akses Anda tidak mengizinkan '.strtolower(HakAkses::AKSI[$aksi] ?? $aksi)
            .' pada modul '.HakAkses::labelModul($modul).'. Hubungi Super Admin bila Anda memerlukan akses ini.';
    }
}

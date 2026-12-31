<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\PerpustakaanController;
use App\Http\Controllers\WebPerpustakaanController;
use App\Http\Controllers\BmkgController;
use App\Http\Controllers\WebMandiriCuacaController;
use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\ArtikelKategoriController;
use App\Http\Controllers\HalamanStatisController;
use App\Http\Controllers\PengaturanWebController;
use App\Http\Controllers\WebController;
use App\Http\Controllers\WebLayananController;
use App\Http\Controllers\WebMandiriController;
use App\Http\Controllers\WebMandiriDokumenController;
use App\Http\Controllers\WebMandiriPesanController;
use App\Http\Controllers\WebMandiriSuratController;
use App\Http\Controllers\WargaAkunController;
use App\Http\Controllers\PesanWargaController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\WebMenuController;
use App\Http\Controllers\WebSectionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalonPemilihController;
use App\Http\Controllers\CetakSuratController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IdentitasDesaController;
use App\Http\Controllers\IndeksDesaController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\JdihController;
use App\Http\Controllers\LembagaController;
use App\Http\Controllers\BantuanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\InventarisDesaController;
use App\Http\Controllers\KesehatanBalitaController;
use App\Http\Controllers\KesehatanController;
use App\Http\Controllers\KesehatanKehamilanController;
use App\Http\Controllers\KesehatanPengukuranController;
use App\Http\Controllers\JenisSuratController;
use App\Http\Controllers\KategoriSuratController;
use App\Http\Controllers\KodeIsianController;
use App\Http\Controllers\KelahiranController;
use App\Http\Controllers\KeluargaController;
use App\Http\Controllers\KematianController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemerintahDesaController;
use App\Http\Controllers\PembangunanController;
use App\Http\Controllers\PetaController;
use App\Http\Controllers\PetaKategoriController;
use App\Http\Controllers\MutasiController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PendudukController;
use App\Http\Controllers\PengaturanSistemController;
use App\Http\Controllers\PengaturanSuratController;
use App\Http\Controllers\PermohonanSuratController;
use App\Http\Controllers\SotkController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PengaduanController;
use App\Http\Controllers\SyaratSuratController;
use App\Http\Controllers\WilayahController;
use App\Http\Controllers\TemaController;
use App\Http\Controllers\TemaAsetController;
use App\Http\Controllers\TteController;
use App\Http\Controllers\VerifikasiSuratController;
use Illuminate\Support\Facades\Route;

/*
 * Situs web publik desa (tanpa login). Nama route berawalan "web." — di luar
 * matriks hak akses (PetaIzinTest melewatinya). Halaman admin ada di /admin.
 */
Route::name('web.')->controller(WebController::class)->group(function () {
    Route::get('/', 'beranda')->name('beranda');
    Route::get('berita', 'berita')->name('berita');
    Route::get('kategori/{slug}', 'berita')->where('slug', '[a-z0-9-]+')->name('kategori');
    Route::get('artikel/{slug}', 'artikel')->where('slug', '[a-z0-9-]+')->name('artikel');
    Route::get('halaman/{slug}', 'halaman')->where('slug', '[a-z0-9-]+')->name('halaman');
    Route::get('sotk', 'sotk')->name('sotk'); // bagan Struktur Organisasi Pemerintah Desa
    Route::get('umkm', 'umkm')->name('umkm'); // produk UMKM (isi: Section Beranda → Produk UMKM)
    Route::get('peta', 'peta')->name('peta'); // peta desa: kantor + objek peta + titik pembangunan
    Route::get('pembangunan', 'pembangunan')->name('pembangunan');
    Route::get('pembangunan/{slug}', 'pembangunanDetail')->where('slug', '[a-z0-9-]+')->name('pembangunan.detail');
    Route::get('keuangan', 'keuangan')->name('keuangan');   // transparansi APBDes (yang terbit)
    Route::get('lembaga', 'lembaga')->name('lembaga');
    Route::get('lembaga/{lembaga}', 'lembagaDetail')->whereNumber('lembaga')->name('lembaga.detail');
    Route::get('kesehatan', 'kesehatan')->name('kesehatan'); // data agregat stunting & posyandu
    Route::get('jdih', 'jdih')->name('jdih');
    Route::get('jdih/{slug}', 'jdihDetail')->where('slug', '[a-z0-9-]+')->name('jdih.detail');
    Route::get('jdih/{slug}/unduh', 'jdihUnduh')->where('slug', '[a-z0-9-]+')->name('jdih.unduh');
});
// Pengaduan warga tanpa login: kirim + cek status
Route::name('web.')->controller(WebLayananController::class)->group(function () {
    Route::get('pengaduan', 'pengaduan')->name('pengaduan');
    Route::get('pengaduan/status', 'statusPengaduan')->name('pengaduan.status');
    Route::get('pengaduan/status/foto', 'fotoPengaduan')->name('pengaduan.foto');
    Route::post('pengaduan/tutup', 'tutupStatus')->name('pengaduan.tutup');
    Route::middleware('throttle:layanan-publik')->group(function () {
        Route::post('pengaduan', 'kirimPengaduan')->name('pengaduan.kirim');
        Route::post('pengaduan/status', 'cekPengaduan')->name('pengaduan.cek');
    });
});
// Verifikasi keaslian surat ber-TTE (tujuan QR di surat)
// Perpustakaan Digital (publik)
Route::prefix('perpustakaan')->name('web.perpustakaan')->controller(WebPerpustakaanController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('{slug}', 'show')->where('slug', '[a-z0-9-]+')->name('.detail');
    Route::get('{slug}/baca', 'baca')->where('slug', '[a-z0-9-]+')->name('.baca');
    Route::get('{slug}/berkas', 'berkas')->where('slug', '[a-z0-9-]+')->name('.berkas');
});

Route::prefix('verifikasi-surat')->name('web.verifikasi')->controller(VerifikasiSuratController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('{kode}', 'show')->where('kode', '[A-Za-z0-9-]{1,30}')->name('.show');
    Route::post('{kode}/cocokkan', 'cocokkan')->where('kode', '[A-Za-z0-9-]{1,30}')->middleware('throttle:layanan-publik')->name('.cocokkan');
});
// Layanan Mandiri: akun warga (guard "warga", terpisah dari admin)
Route::prefix('layanan-mandiri')->name('web.mandiri')->controller(WebMandiriController::class)->group(function () {
    Route::get('/', 'landing');
    Route::get('masuk', 'masuk')->name('.masuk');
    Route::get('daftar', 'daftar')->name('.daftar');
    Route::get('daftar/data-diri', 'dataDiri')->name('.data');
    Route::get('daftar/kode', 'kode')->name('.kode');
    Route::get('lupa-sandi', 'lupa')->name('.lupa');
    Route::get('lupa-sandi/kode', 'sandi')->name('.sandi');
    Route::post('keluar', 'keluar')->name('.keluar');
    Route::middleware('throttle:layanan-publik')->group(function () {
        Route::post('masuk', 'prosesMasuk')->name('.masuk.proses');
        Route::post('daftar', 'simpanNik')->name('.daftar.nik');
        Route::post('daftar/data-diri', 'simpanDataDiri')->name('.daftar.data');
        Route::post('daftar/verifikasi', 'ajukanDaftar')->name('.daftar.verifikasi');
        Route::post('daftar/data-baru', 'kirimDataBaru')->name('.daftar.data-baru');
        Route::post('daftar/kode', 'prosesKode')->name('.kode.proses');
        Route::post('daftar/kode/ulang', 'kirimUlang')->name('.kode.ulang');
        Route::post('lupa-sandi', 'prosesLupa')->name('.lupa.proses');
        Route::post('lupa-sandi/kode', 'prosesSandi')->name('.sandi.proses');
    });
    Route::get('beranda', 'beranda')->middleware('warga')->name('.beranda');
    Route::post('verifikasi', 'ajukanVerifikasi')->middleware(['warga', 'throttle:layanan-publik'])->name('.verifikasi');
    Route::middleware('warga:aktif')->group(function () {
        Route::get('surat-saya', 'surat')->name('.surat.saya');
        Route::get('biodata', 'biodata')->name('.biodata');
        Route::get('biodata/foto', 'foto')->name('.foto');
        Route::get('biodata/kartu-keluarga.pdf', 'kkPdf')->name('.kk.pdf');
        Route::get('koreksi', 'koreksi')->name('.koreksi');
        Route::post('koreksi', 'kirimKoreksi')->middleware('throttle:layanan-publik')->name('.koreksi.kirim');
        Route::get('pengaturan', 'pengaturan')->name('.pengaturan');
        Route::put('pengaturan/pin', 'gantiPin')->middleware('throttle:layanan-publik')->name('.pengaturan.pin');
    });
    // Dokumen unggahan warga (privat) & lampirannya ke permohonan surat
    Route::controller(WebMandiriDokumenController::class)->middleware('warga:aktif')->name('.dokumen')->group(function () {
        Route::get('dokumen', 'index');
        Route::get('dokumen/tambah', 'tambah')->name('.tambah');
        Route::post('dokumen', 'simpan')->middleware('throttle:layanan-publik')->name('.simpan');
        Route::get('dokumen/{dokumen}/{cara}', 'berkas')->whereNumber('dokumen')->whereIn('cara', ['lihat', 'unduh'])->name('.berkas');
        Route::delete('dokumen/{dokumen}', 'hapus')->whereNumber('dokumen')->name('.hapus');
        Route::post('pengajuan/{permohonan}/lampiran', 'lampirkan')->whereNumber('permohonan')->middleware('throttle:layanan-publik')->name('.lampirkan');
    });
    // Cuaca & peringatan dini (untuk semua akun yang bisa masuk: menyangkut keselamatan)
    Route::get('cuaca', [WebMandiriCuacaController::class, 'index'])->middleware('warga')->name('.cuaca');
    // Pesan dua arah warga ↔ petugas kantor desa
    Route::controller(WebMandiriPesanController::class)->middleware('warga:aktif')->prefix('pesan')->name('.pesan')->group(function () {
        Route::get('/', 'index');
        Route::get('tulis', 'tulis')->name('.tulis');
        Route::post('/', 'kirim')->middleware('throttle:layanan-publik')->name('.kirim');
        Route::get('{pesan}', 'lihat')->whereNumber('pesan')->name('.lihat');
        Route::post('{pesan}/balas', 'balas')->whereNumber('pesan')->middleware('throttle:layanan-publik')->name('.balas');
    });
    // Katalog & detail surat boleh dilihat siapa saja; mengajukan harus akun Aktif
    Route::controller(WebMandiriSuratController::class)->group(function () {
        Route::get('surat', 'katalog')->name('.surat');
        Route::get('surat/{jenis}', 'detail')->whereNumber('jenis')->name('.surat.detail');
        Route::middleware('warga:aktif')->whereNumber(['jenis', 'permohonan'])->group(function () {
            Route::get('surat/ajukan', 'ajukan')->name('.surat.ajukan');
            Route::post('surat/ajukan', 'lanjutAjukan')->name('.surat.ajukan.lanjut');
            Route::get('surat/{jenis}/isi', 'isi')->name('.surat.isi');
            Route::put('surat/{jenis}/draf', 'simpanOtomatis')->middleware('throttle:60,1')->name('.surat.draf');
            Route::delete('surat/{jenis}/draf', 'hapusDraf')->name('.surat.draf.hapus');
            Route::post('surat/{jenis}/kirim', 'kirim')->middleware('throttle:layanan-publik')->name('.surat.kirim');
            Route::get('pengajuan/{permohonan}/terkirim', 'terkirim')->name('.surat.terkirim');
            Route::get('pengajuan/{permohonan}/unduh', 'unduh')->name('.surat.unduh');
            Route::put('pengajuan/{permohonan}/batal', 'batal')->name('.surat.batal');
            Route::get('arsip/{surat}/{cara}', 'arsip')->whereNumber('surat')->whereIn('cara', ['lihat', 'unduh'])->name('.surat.arsip');
        });
    });
});
// CSS & aset tema yang sedang dipakai (premium tidak tersaji tanpa lisensi/pratinjau)
Route::get('tema/{slug}/tema.css', [TemaAsetController::class, 'css'])->where('slug', '[a-z0-9-]+')->name('web.tema.css');
Route::get('tema/{slug}/aset/{jalur}', [TemaAsetController::class, 'aset'])->where(['slug' => '[a-z0-9-]+', 'jalur' => '[A-Za-z0-9._/-]+'])->name('web.tema.aset');

/* ------------------------------------------------------------------ Masuk */
Route::middleware('guest')->group(function () {
    Route::get('masuk', [AuthController::class, 'form'])->name('login');
    Route::post('masuk', [AuthController::class, 'masuk'])->name('login.proses');
});

/*
 * Semua halaman admin: wajib login (auth; auth.session = sesi lama gugur saat sandi
 * diganti) + dicek ke matriks hak akses (izin,
 * lihat App\Support\PetaIzin). Route baru WAJIB terpetakan di PetaIzin.
 * Semuanya di bawah /admin (nama route tanpa awalan, mis. route('penduduk.index') = /admin/penduduk).
 */
Route::prefix('admin')->middleware(['auth', 'auth.session', 'izin'])->group(function () {

Route::post('keluar', [AuthController::class, 'keluar'])->name('logout');

// Akun sendiri (Profil Saya)
Route::get('akun', [AkunController::class, 'edit'])->name('akun.edit');
Route::put('akun', [AkunController::class, 'update'])->name('akun.update');
Route::put('akun/kata-sandi', [AkunController::class, 'password'])->name('akun.password');

/* Notifikasi topbar & halaman informasi footer — cukup login (PetaIzin::UMUM) */
Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
Route::post('notifikasi/dibaca', [NotifikasiController::class, 'dibaca'])->name('notifikasi.dibaca');
Route::view('privasi', 'info.privasi', ['activeKey' => 'privasi'])->name('info.privasi');
Route::view('ketentuan', 'info.ketentuan', ['activeKey' => 'ketentuan'])->name('info.ketentuan');
Route::view('bantuan', 'info.bantuan', ['activeKey' => 'bantuan'])->name('info.bantuan');

Route::get('/', [DashboardController::class, 'index'])->name('beranda');

// Didaftarkan SEBELUM resource agar tidak tertangkap pola penduduk/{penduduk}
Route::delete('penduduk/terpilih', [PendudukController::class, 'destroyTerpilih'])
    ->name('penduduk.destroy-terpilih');
Route::get('penduduk/ekspor/excel', [PendudukController::class, 'eksporExcel'])
    ->name('penduduk.ekspor.excel');
Route::get('penduduk/ekspor/pdf', [PendudukController::class, 'eksporPdf'])
    ->name('penduduk.ekspor.pdf');
Route::get('penduduk/cari', [PendudukController::class, 'cari'])
    ->name('penduduk.cari'); // autocomplete Tom Select

Route::get('penduduk/{penduduk}/foto', [PendudukController::class, 'foto'])
    ->whereNumber('penduduk')->name('penduduk.foto'); // pasfoto (disk privat)
Route::resource('penduduk', PendudukController::class)
    ->parameters(['penduduk' => 'penduduk']);

/* ------------------------------------------------------------ Kartu Keluarga */
// Aksi anggota (didaftarkan sebelum resource agar tidak bentrok dgn {kartu_keluarga})
Route::prefix('kartu-keluarga/{kartuKeluarga}/anggota')->name('kartu-keluarga.anggota.')->group(function () {
    Route::post('/', [KeluargaController::class, 'tambahAnggota'])->name('store');
    Route::delete('{nik}', [KeluargaController::class, 'keluarkanAnggota'])->name('destroy');
    Route::put('{nik}/jadikan-kepala', [KeluargaController::class, 'jadikanKepala'])->name('jadikan-kepala');
    Route::put('{nik}/shdk', [KeluargaController::class, 'ubahShdk'])->name('shdk');
    Route::post('{nik}/pecah', [KeluargaController::class, 'pecah'])->name('pecah');
});

Route::resource('kartu-keluarga', KeluargaController::class)
    ->parameters(['kartu-keluarga' => 'kartuKeluarga']);

/* ---------------------------------------------------------- Mutasi Penduduk */
Route::resource('mutasi', MutasiController::class)->except(['show']);

/* --------------------------------------------------------------- Kelahiran */
Route::resource('kelahiran', KelahiranController::class)->except(['show']);

/* ---------------------------------------------------------------- Kematian */
Route::resource('kematian', KematianController::class)->except(['show']);

/* ------------------------------------------------- Info Desa: Identitas Desa */
// Satu baris (pengaturan) → cukup tampil form + simpan.
Route::get('identitas-desa', [IdentitasDesaController::class, 'edit'])->name('identitas-desa.edit');
Route::put('identitas-desa', [IdentitasDesaController::class, 'update'])->name('identitas-desa.update');

/* ------------------------------ Info Desa: Wilayah Administratif (Dusun/RW/RT) */
// index = daftar dusun; show({dusun}) = daftar RW; show({rw}) = daftar RT.
// Ekspor & urutan didaftarkan SEBELUM resource agar tidak bentrok dgn {wilayah}.
Route::get('wilayah/ekspor/{format}', [WilayahController::class, 'ekspor'])
    ->whereIn('format', ['excel', 'csv', 'pdf'])->name('wilayah.ekspor');
Route::put('wilayah/{wilayah}/urutan', [WilayahController::class, 'urutan'])->name('wilayah.urutan');
Route::resource('wilayah', WilayahController::class)
    ->only(['index', 'show', 'store', 'update', 'destroy'])
    ->parameters(['wilayah' => 'wilayah']);

/* ------------------------------------- Kependudukan: Calon Pemilih (laporan turunan) */
Route::get('calon-pemilih', [CalonPemilihController::class, 'index'])->name('calon-pemilih.index');
Route::get('calon-pemilih/ekspor/{format}', [CalonPemilihController::class, 'ekspor'])
    ->whereIn('format', ['excel', 'pdf'])->name('calon-pemilih.ekspor');

/* ------------------------------------------- Info Desa: Pemerintah Desa (perangkat) */
Route::get('pemerintah-desa/ekspor/{format}', [PemerintahDesaController::class, 'ekspor'])
    ->whereIn('format', ['excel', 'pdf'])->name('pemerintah-desa.ekspor');
Route::put('pemerintah-desa/{pemerintah_desa}/urutan', [PemerintahDesaController::class, 'urutan'])->name('pemerintah-desa.urutan');
Route::get('pemerintah-desa/{pemerintah_desa}/biodata', [PemerintahDesaController::class, 'biodata'])->name('pemerintah-desa.biodata');
Route::resource('pemerintah-desa', PemerintahDesaController::class)->except(['show']);

/* ------------------------------ Info Desa: SOTK (bagan struktur organisasi) */
// Satu halaman form (semua slot bagan) + simpan; tampil publik di route('web.sotk').
Route::get('sotk', [SotkController::class, 'edit'])->name('sotk.edit');
Route::put('sotk', [SotkController::class, 'update'])->name('sotk.update');

/* ------------------------------------- Info Desa: Lembaga desa + anggota */
Route::prefix('lembaga/{lembaga}/anggota')->name('lembaga.anggota.')->controller(LembagaController::class)->group(function () {
    Route::post('/', 'simpanAnggota')->name('store');
    Route::put('{anggota}', 'ubahAnggota')->whereNumber('anggota')->name('update');
    Route::delete('{anggota}', 'hapusAnggota')->whereNumber('anggota')->name('destroy');
});
Route::get('lembaga/{lembaga}/struktur', [LembagaController::class, 'struktur'])->name('lembaga.struktur');
Route::resource('lembaga', LembagaController::class)->parameters(['lembaga' => 'lembaga']);

/* ------------------------------------- Buku Administrasi Desa (Permendagri 47/2016) */
// Buku Inventaris Desa (semua golongan aset termasuk Tanah Kas Desa) + rekap & kartu PDF
Route::get('administrasi/inventaris/rekap', [InventarisDesaController::class, 'rekap'])->name('inventaris.rekap');
Route::get('administrasi/inventaris/rekap/pdf', [InventarisDesaController::class, 'rekapPdf'])->name('inventaris.rekap.pdf');
Route::get('administrasi/inventaris/{inventaris}/pdf', [InventarisDesaController::class, 'pdf'])->whereNumber('inventaris')->name('inventaris.pdf');
Route::resource('administrasi/inventaris', InventarisDesaController::class)
    ->parameters(['inventaris' => 'inventaris'])->names('inventaris');

/* ------------------------------------- Kesehatan: balita (stunting/gizi) & ibu hamil */
Route::get('kesehatan', [KesehatanController::class, 'index'])->name('kesehatan.index');
Route::get('kesehatan/balita', [KesehatanBalitaController::class, 'index'])->name('kesehatan.balita.index');
Route::get('kesehatan/balita/ekspor', [KesehatanBalitaController::class, 'ekspor'])->name('kesehatan.balita.ekspor');
Route::get('kesehatan/balita/{balita}', [KesehatanBalitaController::class, 'show'])->name('kesehatan.balita.show');
Route::post('kesehatan/pengukuran', [KesehatanPengukuranController::class, 'store'])->name('kesehatan.pengukuran.store');
Route::put('kesehatan/pengukuran/{pengukuran}', [KesehatanPengukuranController::class, 'update'])->name('kesehatan.pengukuran.update');
Route::delete('kesehatan/pengukuran/{pengukuran}', [KesehatanPengukuranController::class, 'destroy'])->name('kesehatan.pengukuran.destroy');
Route::resource('kesehatan/ibu-hamil', KesehatanKehamilanController::class)->except('show')
    ->parameters(['ibu-hamil' => 'kehamilan'])->names('kesehatan.ibu-hamil');

/* ------------------------------------- Keuangan Desa: APBDes, rincian anggaran & realisasi */
Route::prefix('keuangan/{apbdes}')->whereNumber('apbdes')->controller(KeuanganController::class)->group(function () {
    Route::post('anggaran', 'simpanAnggaran')->name('keuangan.anggaran.store');
    Route::put('anggaran/{anggaran}', 'ubahAnggaran')->whereNumber('anggaran')->name('keuangan.anggaran.update');
    Route::delete('anggaran/{anggaran}', 'hapusAnggaran')->whereNumber('anggaran')->name('keuangan.anggaran.destroy');
    Route::get('realisasi', 'realisasi')->name('keuangan.realisasi.index');
    Route::post('realisasi', 'simpanRealisasi')->name('keuangan.realisasi.store');
    Route::put('realisasi/{realisasi}', 'ubahRealisasi')->whereNumber('realisasi')->name('keuangan.realisasi.update');
    Route::delete('realisasi/{realisasi}', 'hapusRealisasi')->whereNumber('realisasi')->name('keuangan.realisasi.destroy');
});
Route::resource('keuangan', KeuanganController::class)->only(['index', 'store', 'show', 'update', 'destroy'])
    ->parameters(['keuangan' => 'apbdes']);

/* ------------------------------------- Bantuan Sosial: program & penerima */
Route::get('bantuan-sosial/{program}/ekspor', [BantuanController::class, 'ekspor'])->whereNumber('program')->name('bantuan.ekspor');
Route::prefix('bantuan-sosial/{program}/penerima')->whereNumber('program')->name('bantuan.penerima.')->controller(BantuanController::class)->group(function () {
    Route::post('/', 'simpanPenerima')->name('store');
    Route::put('{penerima}', 'ubahPenerima')->whereNumber('penerima')->name('update');
    Route::delete('{penerima}', 'hapusPenerima')->whereNumber('penerima')->name('destroy');
});
// URI bantuan-sosial: /admin/bantuan sudah dipakai halaman Bantuan (info.bantuan)
Route::resource('bantuan-sosial', BantuanController::class)->names('bantuan')->parameters(['bantuan-sosial' => 'program']);

/* ---------------------------------------------------- Info Desa: Jabatan (master) */
Route::get('jabatan/ekspor/{format}', [JabatanController::class, 'ekspor'])
    ->whereIn('format', ['excel', 'pdf'])->name('jabatan.ekspor');
Route::put('jabatan/{jabatan}/urutan', [JabatanController::class, 'urutan'])->name('jabatan.urutan');
Route::resource('jabatan', JabatanController::class)->except(['show'])
    ->parameters(['jabatan' => 'jabatan']);

/* ------------------------------------- Layanan Surat: Pengaturan (jenis surat) */
// Aksi massal didaftarkan sebelum pola {jenisSurat}
Route::prefix('jenis-surat')->name('jenis-surat.')->controller(JenisSuratController::class)->group(function () {
    Route::put('terpilih/nonaktif', 'nonaktifTerpilih')->name('nonaktif-terpilih');
    Route::delete('terpilih', 'destroyTerpilih')->name('destroy-terpilih');
    Route::get('{jenisSurat}/template', 'template')->name('template');
    Route::put('{jenisSurat}/template', 'simpanTemplate')->name('template.update');
    Route::put('{jenisSurat}/layanan', 'layanan')->name('layanan');
    Route::post('{jenisSurat}/duplikat', 'duplikat')->name('duplikat');
    Route::post('{jenisSurat}/favorit', 'favorit')->name('favorit');
    Route::post('{jenisSurat}/pratinjau', 'pratinjau')->name('pratinjau');
});
Route::resource('jenis-surat', JenisSuratController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['jenis-surat' => 'jenisSurat']);

/* ---------------------------------- Layanan Surat: kategori pengelompokan surat */
Route::resource('kategori-surat', KategoriSuratController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['kategori-surat' => 'kategoriSurat']);

/* ------------------------------- Layanan Surat: kode isian kustom template */
Route::get('kode-isian/daftar', [KodeIsianController::class, 'daftar'])->name('kode-isian.daftar');
Route::resource('kode-isian', KodeIsianController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['kode-isian' => 'kodeIsian']);

/* ------------------------------------- Layanan Surat: cetak 3 langkah + arsip */
Route::prefix('surat/cetak')->name('cetak-surat.')->controller(CetakSuratController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{jenisSurat}', 'form')->name('form');
    Route::post('{jenisSurat}', 'simpanDraf')->name('draf');
    Route::get('{jenisSurat}/editor', 'editor')->name('editor');
    Route::post('{jenisSurat}/terbit', 'terbit')->name('terbit');
});
// Arsip Layanan (surat terbit). {surat} numerik agar tidak bentrok dgn surat/cetak & surat/ekspor
Route::prefix('surat')->name('surat.')->controller(SuratController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('ekspor/excel', 'eksporExcel')->name('ekspor.excel');
    Route::get('ekspor/pdf', 'eksporPdf')->name('ekspor.pdf');
    Route::get('{surat}', 'show')->whereNumber('surat')->name('show');
    Route::get('{surat}/pdf', 'pdf')->whereNumber('surat')->name('pdf');
    Route::post('{surat}/pdf', 'unggahPdf')->whereNumber('surat')->name('pdf.unggah');
    Route::delete('{surat}', 'destroy')->whereNumber('surat')->name('destroy');
});
// Tanda tangan elektronik surat (wajib PIN TTE pejabat) + cabut
Route::post('surat/{surat}/tte', [TteController::class, 'tandatangani'])->whereNumber('surat')->middleware('throttle:10,1')->name('surat.tte');
Route::post('surat/tte/{tteDokumen}/cabut', [TteController::class, 'cabut'])->whereNumber('tteDokumen')->name('surat.tte.cabut');

/* ------------------------------------------- Layanan Surat: permohonan surat */
Route::put('permohonan-surat/{permohonanSurat}/status', [PermohonanSuratController::class, 'status'])
    ->name('permohonan-surat.status');
Route::get('permohonan-surat/{permohonanSurat}/lampiran/{dokumen}', [PermohonanSuratController::class, 'lampiran'])
    ->whereNumber('dokumen')->name('permohonan-surat.lampiran');
Route::put('permohonan-surat/{permohonanSurat}/pdf', [PermohonanSuratController::class, 'unggahSurat'])
    ->name('permohonan-surat.pdf');
Route::resource('permohonan-surat', PermohonanSuratController::class)
    ->except(['show'])
    ->parameters(['permohonan-surat' => 'permohonanSurat']);

/* -------------------- Layanan Surat: pengaturan umum (kop/footer) + persyaratan */
Route::get('pengaturan-surat', [PengaturanSuratController::class, 'edit'])->name('pengaturan-surat.edit');
Route::put('pengaturan-surat', [PengaturanSuratController::class, 'update'])->name('pengaturan-surat.update');
// Pengaturan TTE per pejabat: PIN khusus TTE & pendaftaran NIK BSrE
Route::put('pengaturan-surat/tte/{pemerintahDesa}/pin', [TteController::class, 'pin'])->whereNumber('pemerintahDesa')->middleware('throttle:10,1')->name('pengaturan-surat.tte.pin');
Route::put('pengaturan-surat/tte/{pemerintahDesa}/bsre', [TteController::class, 'bsre'])->whereNumber('pemerintahDesa')->name('pengaturan-surat.tte.bsre');
Route::resource('persyaratan-surat', SyaratSuratController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['persyaratan-surat' => 'syaratSurat']);

// Statistik → Indeks Desa (ID) per tahun
Route::resource('statistik', IndeksDesaController::class)->except('show');

/* ------------------------------------------- Laporan & Rekap berkala (turunan) */
Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
Route::get('laporan/ekspor/{format}', [LaporanController::class, 'ekspor'])
    ->whereIn('format', ['excel', 'pdf'])->name('laporan.ekspor');

/* ------------------------------------------- JDIH: Produk Hukum Desa */
Route::get('jdih/{jdih}/unduh', [JdihController::class, 'unduh'])->whereNumber('jdih')->name('jdih.unduh');
Route::resource('jdih', JdihController::class)->parameters(['jdih' => 'jdih']);

/* ------------------------------------- Perpustakaan Digital: koleksi buku PDF */
// jendela Media & Library milik modul ini (izin Perpustakaan, batas PDF buku)
Route::get('perpustakaan/media', [MediaController::class, 'pilih'])->name('perpustakaan.media');
Route::post('perpustakaan/media', [PerpustakaanController::class, 'unggahMedia'])->name('perpustakaan.media.unggah');
Route::get('perpustakaan/{perpustakaan}/berkas', [PerpustakaanController::class, 'berkasPdf'])->whereNumber('perpustakaan')->name('perpustakaan.berkas');
Route::resource('perpustakaan', PerpustakaanController::class)->except(['show'])->parameters(['perpustakaan' => 'perpustakaan']);

/* ------------------------------- Pembangunan: kegiatan + dokumentasi progres */
Route::post('pembangunan/{pembangunan}/dokumentasi', [PembangunanController::class, 'simpanDokumentasi'])
    ->name('pembangunan.dokumentasi.store');
Route::delete('pembangunan/{pembangunan}/dokumentasi/{dokumentasi}', [PembangunanController::class, 'hapusDokumentasi'])
    ->whereNumber('dokumentasi')->name('pembangunan.dokumentasi.destroy');
Route::resource('pembangunan', PembangunanController::class)->parameters(['pembangunan' => 'pembangunan']);

/* ----------------------------------- Peta Desa: objek titik/area/garis + kategori */
Route::resource('peta-kategori', PetaKategoriController::class)->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['peta-kategori' => 'kategori']);
Route::resource('peta', PetaController::class)->except(['show'])->parameters(['peta' => 'peta']);

/* ------------------------- Pengaduan warga: lihat, tanggapi, ubah status, ekspor */
Route::prefix('pengaduan')->name('pengaduan.')->controller(PengaduanController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('ekspor/{format}', 'ekspor')->whereIn('format', ['excel', 'pdf'])->name('ekspor');
    Route::get('{pengaduan}', 'show')->whereNumber('pengaduan')->name('show');
    Route::get('{pengaduan}/lampiran', 'lampiran')->whereNumber('pengaduan')->name('lampiran');
    Route::delete('{pengaduan}', 'destroy')->whereNumber('pengaduan')->name('destroy');
    Route::post('{pengaduan}/tanggapan', 'tanggapan')->whereNumber('pengaduan')->name('tanggapan.store');
    Route::put('{pengaduan}/status', 'status')->whereNumber('pengaduan')->name('status');
});

/* --------------------------- Layanan Mandiri: akun warga & kode OTP pendaftaran */
Route::get('warga-akun', [WargaAkunController::class, 'index'])->name('warga-akun.index');
Route::put('warga-akun/{wargaAkun}/kode', [WargaAkunController::class, 'kodeBaru'])->name('warga-akun.kode');
Route::put('warga-akun/{wargaAkun}/status', [WargaAkunController::class, 'status'])->name('warga-akun.status');
Route::get('warga-akun/pengajuan-data/{pengajuanData}/foto', [WargaAkunController::class, 'fotoKk'])->name('warga-akun.pengajuan.foto');
Route::put('warga-akun/pengajuan-data/{pengajuanData}', [WargaAkunController::class, 'selesaiInput'])->name('warga-akun.pengajuan.selesai');
Route::delete('warga-akun/pengajuan-data/{pengajuanData}', [WargaAkunController::class, 'hapusPengajuan'])->name('warga-akun.pengajuan.hapus');

/* -------------------------------- Layanan Mandiri: pesan warga ↔ petugas (petugas membalas) */
Route::prefix('cuaca-bmkg')->name('bmkg.')->controller(BmkgController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('segarkan', 'segarkan')->name('segarkan');
    Route::put('pengaturan', 'simpanPengaturan')->name('pengaturan.update');
    Route::post('siaran', 'simpanSiaran')->name('siaran.store');
    Route::put('siaran/{peringatan}', 'ubahSiaran')->whereNumber('peringatan')->name('siaran.update');
    Route::delete('siaran/{peringatan}', 'hapusSiaran')->whereNumber('peringatan')->name('siaran.destroy');
});

/* ------------------------------------- Cuaca & peringatan dini BMKG (di atas) · pesan warga */
Route::prefix('pesan-warga')->name('pesan-warga.')->controller(PesanWargaController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{pesan}', 'show')->whereNumber('pesan')->name('show');
    Route::post('{pesan}/balas', 'balas')->whereNumber('pesan')->name('balas');
});

/* ------------------------------------------------- Sistem: pengaturan, pengguna & hak akses */
Route::get('pengaturan', [PengaturanSistemController::class, 'edit'])->name('pengaturan.edit');
Route::put('pengaturan', [PengaturanSistemController::class, 'update'])->name('pengaturan.update');
// Pengaturan → Tema Web
Route::get('tema', [TemaController::class, 'index'])->name('tema.index');
Route::post('tema', [TemaController::class, 'unggah'])->name('tema.unggah');
Route::get('tema/pratinjau/selesai', [TemaController::class, 'akhiriPratinjau'])->name('tema.pratinjau-selesai');
Route::get('tema/{slug}/pratinjau', [TemaController::class, 'pratinjau'])->name('tema.pratinjau');
Route::put('tema/{slug}/aktifkan', [TemaController::class, 'aktifkan'])->name('tema.aktifkan');
Route::put('tema/{slug}/lisensi', [TemaController::class, 'lisensi'])->name('tema.lisensi');
Route::put('tema/{slug}/opsi', [TemaController::class, 'opsi'])->name('tema.opsi');
Route::put('tema/{slug}/reset', [TemaController::class, 'reset'])->name('tema.reset');
Route::delete('tema/{slug}', [TemaController::class, 'destroy'])->name('tema.destroy');
Route::put('pengguna/{pengguna}/kata-sandi', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password');
Route::put('pengguna/{pengguna}/hak-akses', [PenggunaController::class, 'aturHakAkses'])->name('pengguna.hak-akses');
Route::resource('pengguna', PenggunaController::class)->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['pengguna' => 'pengguna']);
Route::resource('hak-akses', HakAksesController::class)->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['hak-akses' => 'hakAkses']);

/* ------------------------------------------- Aplikasi Web (pengelola situs publik) */
Route::match(['post', 'put'], 'artikel/pratinjau', [ArtikelController::class, 'pratinjau'])->name('artikel.pratinjau');
Route::put('artikel/terpilih/terbit', [ArtikelController::class, 'terbitkanTerpilih'])->name('artikel.terbit-terpilih');
Route::delete('artikel/terpilih', [ArtikelController::class, 'destroyTerpilih'])->name('artikel.destroy-terpilih');
Route::resource('artikel', ArtikelController::class)->except(['show']);
Route::resource('kategori-artikel', ArtikelKategoriController::class)->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['kategori-artikel' => 'kategori']);
Route::resource('halaman-statis', HalamanStatisController::class)->except(['show'])
    ->parameters(['halaman-statis' => 'halaman']);
Route::get('media/pilih', [MediaController::class, 'pilih'])->name('media.pilih');
Route::post('media/{media}/gambar', [MediaController::class, 'gantiGambar'])->name('media.ganti-gambar');
Route::delete('media/terpilih', [MediaController::class, 'destroyTerpilih'])->name('media.destroy-terpilih');
Route::resource('media', MediaController::class)->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['media' => 'media']);
Route::put('menu-web/{menu}/urutan', [WebMenuController::class, 'urutan'])->name('menu-web.urutan');
Route::put('menu-web/{menu}/status', [WebMenuController::class, 'status'])->name('menu-web.status');
Route::get('menu-web/{menu}/submenu', [WebMenuController::class, 'submenu'])->name('menu-web.submenu');
Route::resource('menu-web', WebMenuController::class)->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['menu-web' => 'menu']);
Route::get('pengaturan-web', [PengaturanWebController::class, 'edit'])->name('pengaturan-web.edit');
Route::put('pengaturan-web', [PengaturanWebController::class, 'update'])->name('pengaturan-web.update');
Route::get('section-beranda', [WebSectionController::class, 'index'])->name('section-beranda.index');
Route::put('section-beranda', [WebSectionController::class, 'simpan'])->name('section-beranda.simpan');
Route::get('section-beranda/{kunci}/edit', [WebSectionController::class, 'edit'])->name('section-beranda.edit')->where('kunci', '[a-z]+');
Route::put('section-beranda/{kunci}', [WebSectionController::class, 'update'])->name('section-beranda.update')->where('kunci', '[a-z]+');

}); // akhir grup auth + izin

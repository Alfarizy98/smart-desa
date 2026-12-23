# Smart Desa — Sistem Informasi Desa

Aplikasi administrasi desa (mengacu pada alur & modul **OpenSID**) dengan UI premium-minimalis.
Repo ini berisi dua bagian yang berjalan beriringan:

| Bagian | Lokasi | Teknologi | Peran |
|---|---|---|---|
| **Frontend prototipe** | root (`*.html`, `assets/`) | HTML statis + Bootstrap 5.3 + vanilla JS | Sumber kebenaran desain & kontrak data — dirancang 1:1 untuk dikonversi ke Blade |
| **Backend** | [`be/`](be/) | Laravel 13 (PHP ≥ 8.4) + Blade SSR + MySQL | Aplikasi sesungguhnya; mengonversi halaman FE modul demi modul |

## Arsitektur singkat

- **Prototipe FE = kontrak.** Setiap atribut `name` pada input = nama kolom database
  (snake_case). Setiap `assets/data/<modul>.json` = bahan seeder. Setiap
  `<form method="get">` (filter/search/sort) = query string yang di-handle server.
  Baris tabel, pagination, dan statistik dirender **statis** agar konversi ke Blade
  (`@foreach`, `@selected`, `$rows->links()`) bersifat mekanis.
- **JS hanya untuk UX** (sidebar, bulk-bar, scrollspy, field kondisional, validasi
  klien) — tidak ada filtering/CRUD di JS.
- **Penduduk adalah entitas pusat** di backend: modul lain ber-relasi lewat FK
  `penduduk_id`; peristiwa (kelahiran/kematian/mutasi) tidak menghapus data,
  melainkan mengubah `status_dasar` dan tercatat sebagai log.
- **Laporan turunan** (calon pemilih, agregat wilayah, statistik) bukan tabel
  tersendiri — dihitung dari data penduduk.

## Menjalankan backend (Laravel)

Prasyarat: PHP ≥ 8.4 (`composer.lock` mengunci paket Symfony 8.x yang butuh 8.4)
dengan ekstensi `pdo_sqlite`/`pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `fileinfo`;
Composer; MySQL 8 / MariaDB (produksi) atau SQLite (lokal).

### Lokal cepat dengan SQLite (tanpa server DB)

`.env.example` sudah default `DB_CONNECTION=sqlite` → file `database/database.sqlite`.

```bash
cd be
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # PowerShell: New-Item database\database.sqlite
php artisan migrate --seed       # seeder membaca database/seeders/data/*.json
php artisan storage:link         # foto/logo unggahan tampil via /storage
php artisan serve                # http://localhost:8000
```

Situs publik desa ada di `http://localhost:8000/` (tanpa login); panel admin di `/admin/...`.
Masuk di `http://localhost:8000/masuk` dengan akun seeder, mis. **`andi.baso`** (Super Admin)
— semua akun dummy memakai kata sandi `admin123`. Ganti sebelum dipakai sungguhan.

Reset data dummy kapan saja: `php artisan migrate:fresh --seed`.
Setelah menarik perubahan baru, jalankan `php artisan migrate` untuk tabel/kolom tambahan.
Test (`php artisan test`) selalu memakai SQLite in-memory, terpisah dari DB lokal.

### MySQL

Langkahnya sama; ganti pengaturan database di `.env` lalu `php artisan migrate --seed`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_desa
DB_USERNAME=root
DB_PASSWORD=
```

Aset UI dimuat via CDN (Bootstrap & Bootstrap Icons) sehingga `npm install` /
Vite **tidak wajib** untuk pengembangan Blade saat ini.

## Melihat prototipe frontend

Tidak perlu build — buka langsung `index.html` di browser, atau serve statis:

```bash
npx serve .        # atau: php -S localhost:3000
```

## Status modul

| Modul | Prototipe FE | Backend Laravel |
|---|---|---|
| Beranda (dashboard) | ✅ `index.html` | ✅ (`/admin`): ringkasan dari data penduduk & layanan |
| Data Penduduk (warga + non-warga) | ✅ list + form + detail | ✅ CRUD (`/admin/penduduk`) + seeder, status warga/non-warga |
| Kartu Keluarga | ✅ list + form + detail | ✅ CRUD (`/admin/kartu-keluarga`) |
| Mutasi Penduduk (pindah masuk/keluar) | ✅ list + form | ✅ CRUD (`/admin/mutasi`) |
| Kelahiran | ✅ list + form | ✅ CRUD (`/admin/kelahiran`) |
| Kematian | ✅ list + form | ✅ CRUD (`/admin/kematian`) |
| Calon Pemilih (laporan turunan) | ✅ | ✅ (`/admin/calon-pemilih`): query dari penduduk per tanggal pemilihan, filter + urut + ekspor Excel/PDF (tanpa tabel) |
| Layanan Surat | ✅ 10 halaman | ✅ langkah 0–8 selesai (lihat di bawah) |
| Artikel + Kategori Artikel | ✅ list + form | ✅ (`/admin/artikel`, `/admin/kategori-artikel`): CRUD, gambar sampul, terbit/hapus massal, jadwal terbit; editor **builder blok** (`artikel-blok.js`): isi disusun per blok (seret & lepas dari palet, ↑ ↓, duplikat, hapus, Enter = paragraf baru, tebal/miring/tautan), mode Susun Blok / Pratinjau Live, panel kanan menempel 3 tab (Komponen · Publikasi & SEO · Analisis), artikel lama otomatis dipecah jadi blok (bagian tak dikenal → blok Kode HTML); analisis SEO & keterbacaan, pratinjau Google/media sosial, tag, judul & deskripsi SEO, keterangan foto, simpan otomatis + pulihkan draf, pratinjau tanpa menyimpan; **Komponen** design system sebagai blok (paragraf + dropcap, subjudul + bar aksen, daftar, gambar + kredit foto, teks & foto, pull quote, kotak info/sukses/peringatan/penting, poin penting, kutipan, sorotan angka, info acara, langkah, tabel, tombol, unduhan, tanya jawab, foto, galeri, dua kolom, pemisah) — gaya di `public/assets/css/konten.css`, dipakai editor & web; HTML dibersihkan (`HtmlBersih`) |
| Media Library | — | ✅ (`/admin/media`, menu tersendiri di sidebar): pustaka gambar (folder Artikel/Kegiatan/Umum), unggah tarik-lepas banyak file, judul + teks alternatif, hapus dilindungi bila masih dipakai; modal **Pilih dari Media Library** di sampul artikel, blok gambar/galeri di editor artikel, editor halaman statis (tombol "Media" TinyMCE), dan hero web. Izin mengikuti modul Artikel |
| Halaman Statis, Menu Navbar, Pengaturan Web | — (menu navbar ✅) | ✅ (`/admin/halaman-statis`, `/admin/menu-web`, `/admin/pengaturan-web`): menu 2 tingkat + urutan, slug tersinkron ke menu, hero/sekilas info/sambutan/media sosial |
| Section Beranda | — | ✅ (`/admin/section-beranda`): nyalakan/matikan + urutkan (seret / ↑↓) section beranda, judul/alis/deskripsi per section; section baru Galeri (folder Media Library + lightbox), Peta & Wilayah (koordinat Identitas Desa + rekap wilayah), APBDes (anggaran/realisasi), Produk UMKM (gambar Media Library + tombol WhatsApp); section tanpa isi otomatis disembunyikan |
| Situs web publik | — | ✅ `/`, `/berita`, `/kategori/{slug}`, `/artikel/{slug}`, `/halaman/{slug}`, `/sotk`, `/jdih`: beranda gaya portal desa, halaman berita/artikel gaya portal berita (slider, daftar bernomor, terpopuler, bagikan), bagan SOTK, katalog produk hukum |
| Pengaduan warga (publik) | — | ✅ `/pengaduan` (boleh anonim — identitas tidak disimpan; foto opsional) + `/pengaduan/status` (nomor tiket + kode lacak, dibuka lewat session 15 menit) |
| Layanan Mandiri (akun warga) | — | ✅ `/layanan-mandiri` langsung dialihkan ke halaman masuk (yang sudah masuk: ke beranda akun); katalog surat tanpa login tetap di `/layanan-mandiri/surat`. **Daftar**: NIK → data diri + PIN 6 digit + persetujuan UU PDP → OTP. NIK + tanggal lahir cocok dengan data desa → `Aktif`; tidak cocok → `Menunggu Verifikasi`, disetujui/ditolak petugas di `/admin/warga-akun`. **Masuk** (`/layanan-mandiri/masuk`, layar terbelah: foto = gambar hero Pengaturan Web, kartu masuk di kanan): NIK + PIN 6 digit angka; lupa PIN lewat OTP. PIN ditolak bila mudah ditebak (`WargaAkun::pinLemah`: berulang/berurutan, tanggal lahir di NIK, potongan NIK/no. HP). Akun lama yang masih bersandi format lama tetap bisa masuk lalu diminta mengganti ke PIN. **Panel warga** (sidebar, `web/mandiri/_panel`): Beranda (sapaan, permohonan terakhir + tahapnya, menu layanan, draf, pesan terbaru), Surat (`/layanan-mandiri/surat-saya`: tombol Ajukan ke katalog, tab Permohonan — semua pengajuan + status, ketuk untuk tahap/catatan/batal — dan Arsip — semua surat Selesai ber-PDF tanda tangan atas nama pemilik akun, termasuk yang dibuat di kantor, plus yang diajukan akun ini untuk anggota KK; tombol Lihat (jendela pratinjau di halaman yang sama) & Unduh PDF, `Surat::scopeArsipWarga`), Dokumen (`/layanan-mandiri/dokumen`: warga mengunggah KTP/KK/berkas lain — JPG, PNG, PDF maks. 10 MB, maks. 30 per akun, jenis dicek dari isi file — lewat Pilih file atau Kamera; disimpan privat di `storage/app/private/dokumen-warga` dan hanya dibuka lewat controller; opsi "Berlaku juga untuk anggota keluarga" menampilkannya di akun anggota satu KK; dokumen dilampirkan ke permohonan yang masih Diperiksa/Belum Lengkap bila petugas memintanya, petugas membukanya dari daftar Permohonan Surat dan mendapat notifikasi; tabel `dokumen_warga`, `permohonan_lampiran`), Biodata (kartu bergaya E-KTP di kiri, panel Kartu Keluarga & koreksi di kanan, tombol Lihat KK → jendela Kartu Keluarga dengan NIK anggota lain disamarkan, Cetak & Unduh PDF `/layanan-mandiri/biodata/kartu-keluarga.pdf`, Ajukan Koreksi ke Pengaduan), Pesan (`/layanan-mandiri/pesan`: tab Masuk — balasan petugas, lencana jumlah belum dibaca di sidebar — dan Terkirim; Tulis pesan (subjek + isi, maks. 20 pesan baru sehari); buka percakapan untuk membaca & membalas; di bawah kotak Masuk tetap ada kabar otomatis status permohonan & tanggapan pengaduan dari `App\Support\PesanWarga`). Pengaturan (`/layanan-mandiri/pengaturan`: ringkasan profil akun dan Ganti PIN login — PIN lama wajib, aturan PIN baru sama dengan saat mendaftar (6 digit, tidak mudah ditebak), 5x salah dikunci 15 menit; setelah diganti perangkat lain otomatis keluar, sesi yang mengganti tetap masuk). Profil akun di sidebar berada di bawah brand desa dan menautkan ke Pengaturan. **Pesan Warga (admin)** `/admin/pesan-warga`: daftar percakapan (Belum dibaca/Semua, cari nama/NIK/subjek), buka & balas; warga diberi tahu lewat `PengirimPesan`; percakapan selalu dimulai warga. Izin modul `pesan_warga` (lihat = baca, tambah = balas) — saat migrasi diturunkan dari izin Pengaduan tiap peran; peran lihat-saja tidak menandai pesan dibaca. Tabel `pesan` (utas = pesan pertama + balasan ber-`utas_id`). **Ajukan surat**: langkah 1 (`/layanan-mandiri/surat/ajukan`) pilih jenis surat, keterangan tambahan (opsional), no. HP aktif (diisi dari akun, bisa diganti; disimpan di draf lalu ke permohonan, terlihat petugas) → langkah 2 satu halaman (`web/mandiri/isi`) — pilih NIK/Nama (diri/anggota KK), data pemohon tampil hanya-baca (TTL/umur, alamat, pendidikan/WN/agama), lalu kolom per jenis surat (kode isian manual di template, bentuknya mengikuti Kode Isian), keperluan, perkiraan berlaku dari–sampai, pernyataan → Batal/Kirim; draf tersimpan otomatis, maks. 3 aktif & 5 sehari, batal hanya sebelum diproses. **Unduh surat**: surat yang diterbitkan petugas (Cetak Surat) langsung tersimpan di arsip dan permohonan terkait langsung *Siap Diambil* tanpa menunggu tanda tangan; warga mengunduhnya dari dashboard (`PermohonanSurat::bisaDiunduh`, PDF dibuat dari isi surat lewat `SuratService::kirimPdf`); setelah diunduh → Sudah Diambil. PDF unggahan (mis. bertanda tangan) opsional dan menggantikan PDF buatan sistem. Tanda tangan elektronik (TTE) direncanakan menyusul. Selain di menu Dokumen, warga tidak mengunggah berkas. OTP/notifikasi lewat kontrak `App\Contracts\PengirimPesan`; implementasi sekarang tiruan (`PesanLewatPetugas`: kode tampil di dasbor admin untuk diteruskan petugas), diganti di `AppServiceProvider`. Estimasi & biaya diisi di Pengaturan Surat. Tabel `warga_akun`, `permohonan_draf`; guard `warga` |
| Wilayah Administratif (Dusun → RW → RT) | ✅ 3 level | ✅ (`/admin/wilayah` → `/admin/wilayah/{id}`): CRUD + urutan + ekspor, agregat dari penduduk/KK |
| Identitas Desa | ✅ settings form | ✅ (`/admin/identitas-desa`) |
| Pemerintah Desa (+ bagan organisasi) | ✅ | ✅ (`/admin/pemerintah-desa`): CRUD + foto + urutan + ekspor + biodata PDF; isi otomatis dari penduduk; sumber penanda tangan surat |
| Jabatan (master) | ✅ | ✅ (`/admin/jabatan`): CRUD + urutan + ekspor + pratinjau bagan (Highcharts) |
| SOTK (Struktur Organisasi & Tata Kerja) | — | ✅ (`/admin/sotk`, Info Desa → SOTK): satu form untuk semua kotak bagan yang posisinya tetap (`Sotk::SLOT`: kades, BPD, sekdes, kasi/kaur, kadus) — jabatan, nama, NIPD, HP, foto, tanda "lowong"; isi bisa diambil dari perangkat aktif Pemerintah Desa (fotonya dipakai bila kotak tanpa foto sendiri); pratinjau bagan memakai partial yang sama dengan halaman publik `/sotk` |
| Pengaduan Warga | ✅ list + detail | ✅ (`/admin/pengaduan`): tanggapan, ubah status, ekspor |
| JDIH (Produk Hukum Desa) | — | ✅ (`/admin/jdih`, menu tersendiri di sidebar): CRUD dokumen dengan metadata standar Permenkumham No. 8/2019 (tipe, jenis, nomor/tahun, T.E.U. badan, tanggal penetapan/pengundangan, bidang hukum, subjek, abstrak, status hukum), unggah PDF + lihat/unduh, status publikasi Terbit/Draf; publik: `/jdih` (cari + filter jenis/tahun/status hukum), `/jdih/{slug}` (detail + dokumen terkait), `/jdih/{slug}/unduh` — hanya dokumen Terbit |
| Laporan | — | ✅ (`/admin/laporan`): rekap + ekspor Excel/PDF |
| Statistik (Indeks Desa) | ✅ list + form | ✅ (`/admin/statistik`) |
| Login & halaman error (403/404/500/503) | ✅ | ✅ (`/masuk`): batas percobaan login, sesi dicabut saat akun/peran dinonaktifkan |
| Pengguna & Hak Akses | ✅ | ✅ (`/admin/pengguna`, `/admin/hak-akses`): matriks izin per modul × aksi (lihat/tambah/ubah/hapus), izin khusus per pengguna |
| Profil Saya | — | ✅ (`/admin/akun`): ubah data akun & kata sandi |
| Pengaturan Sistem | — | ✅ (`/admin/pengaturan`): brand/logo, regional, keamanan login, kontak bantuan, mode pemeliharaan |
| Tema Web | — | ✅ (`/admin/tema`, Pengaturan → Tema Web): koleksi tema (bawaan `resources/themes`, unggahan `.zip` → `storage/app/tema`), pratinjau khusus admin, sesuaikan warna/font/sudut dengan pratinjau langsung, **tema premium berlisensi** (ECDSA, per domain, opsional masa berlaku). Repo hanya berisi tema gratis; sumber tema premium disimpan di luar repo dan dijual sebagai .zip. Penjual: `php artisan tema:kunci` (sekali), `php artisan tema:paket <folder-tema>` (buat & periksa .zip), `php artisan tema:lisensi <tema> <domain> --pembeli= --sampai=`; kunci privat hanya di mesin penjual |
| Notifikasi (lonceng topbar) | ✅ (dummy) | ✅ (`/admin/notifikasi`): diturunkan dari data — permohonan surat menunggu diperiksa/TTD & pengaduan baru, sesuai hak akses; "Tandai dibaca" per pengguna |
| Halaman informasi footer | — | ✅ `/admin/privasi`, `/admin/ketentuan`, `/admin/bantuan` (panduan modul sesuai hak akses + FAQ) |

Hak akses: setiap route di balik login melewati middleware `izin` dan **wajib** terpetakan
di `App\Support\PetaIzin` (route baru tanpa peta ditolak 403; `PetaIzinTest` memeriksanya).
Halaman yang cukup login saja masuk `PetaIzin::UMUM`.

Semua form simpan memakai popup konfirmasi & popup error (`SD.formGuard`).
Menu sidebar yang halamannya belum dibangun di Laravel bertanda **"Segera"**.

### Progres modul Layanan Surat

Rencana lengkap: [`be/docs/rencana-modul-surat.md`](be/docs/rencana-modul-surat.md).

| # | Langkah | Status | Hasil |
|---|---|---|---|
| 0 | Penduduk non-warga (`status_warga` + `WargaScope`) | ✅ | Non-warga di tabel `penduduk`, tombol "Jadikan Warga" |
| 1 | Identitas desa (tabel + halaman) | ✅ | `/admin/identitas-desa` |
| 2 | Jenis surat + editor template TinyMCE | ✅ | `/admin/jenis-surat` (Pengaturan Surat) |
| 3 | Kode isian kustom + mesin `SuratMerge` | ✅ | `/admin/kode-isian`, pratinjau template dgn pemohon contoh. Kode manual punya **bentuk isian** (teks singkat/panjang, angka, tanggal, pilihan + daftar pilihan, contoh isian) yang dipakai form warga & form cetak petugas; tanggal tercetak "5 Januari 2026" |
| 4 | Alur cetak 3 langkah → arsip + cetak/PDF | ✅ | `/admin/surat/cetak` → `/admin/surat/{id}` (+ `/pdf`) |
| 5 | Arsip Layanan (list + filter + stats) + seeder `surat.json` | ✅ | `/admin/surat` (preview/unggah PDF, ekspor, hapus) |
| 6 | Permohonan surat warga | ✅ | `/admin/permohonan-surat` → proses via Cetak Surat (`?permohonan=ID`) |
| 7 | Pengaturan umum (kop surat) + daftar persyaratan | ✅ | `/admin/pengaturan-surat` (kode `[kop_surat]`/`[footer_surat]`), `/admin/persyaratan-surat` |
| 8 | Test akhir + verifikasi hidup seluruh modul | ✅ | `ModulSuratE2ETest` — modul Surat **selesai** |

Catatan untuk langkah berikutnya:
- Penanda tangan surat = perangkat **aktif** di Pemerintah Desa pada jabatan berkode
  `KADES`/`SEKDES` (satu pemegang aktif per jabatan). Bila kosong, cadangan dari
  isian kades/sekdes di Identitas Desa.
- Kolom "User" di arsip (`surat.user_id`) terisi otomatis dengan pengguna yang menerbitkan surat.
- Permohonan dicatat operator (`permohonan_surat.sumber` = `Operator`) atau diajukan warga dari akun
  Layanan Mandiri (`Online`); keduanya masuk ke daftar yang sama.
- Arsip hasil impor tanpa template (mis. "Surat Keterangan Belum Menikah") tidak punya
  `isi_html` → PDF hanya tersedia setelah operator mengunggah PDF bertanda tangan.

`Referensi` (lookup agama, pendidikan, SHDK, dsb.) sudah tersedia di backend
(model + seeder dari `referensi.json`).

## Struktur repo

```
smart-desa/
├── *.html                  # halaman prototipe (list, form, detail per modul)
├── assets/
│   ├── css/style.css       # design system (token + komponen, section bernomor)
│   ├── js/                 # layout.js (shared) + JS UX per halaman
│   └── data/*.json         # data dummy per modul = bahan seeder BE
├── be/                     # aplikasi Laravel (composer project terpisah)
│   ├── app/                # Models, Http/Controllers, Requests
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/        # + seeders/data/*.json (salinan dari assets/data)
│   ├── resources/views/    # layouts/app.blade.php + view per modul
│   └── routes/web.php
└── .claude/skills/         # panduan scaffold modul FE (modul-opensid) & BE (be-opensid)
```

## Konvensi kontribusi

- Teks antarmuka & pesan validasi **Bahasa Indonesia**; warna utama hijau `#198754`.
- Field/kolom/query-string **snake_case**; NIK & No. KK 16 digit; tanggal ISO `YYYY-MM-DD`.
- Filter, sort, dan pagination selalu **server-side** (query string dari form GET).
- Modul FE baru di-scaffold mengikuti `.claude/skills/modul-opensid`;
  lapisan backend mengikuti `.claude/skills/be-opensid` (satu pola untuk semua modul:
  migration → model + `scopeFilter` → FormRequest → resource controller → Blade).
- Peristiwa multi-tabel wajib `DB::transaction()`; penomoran surat pakai `lockForUpdate()`.

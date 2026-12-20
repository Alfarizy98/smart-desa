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
| Beranda (dashboard) | ✅ `index.html` | ✅ (`/`): ringkasan dari data penduduk & layanan |
| Data Penduduk (warga + non-warga) | ✅ list + form + detail | ✅ CRUD (`/penduduk`) + seeder, status warga/non-warga |
| Kartu Keluarga | ✅ list + form + detail | ✅ CRUD (`/kartu-keluarga`) |
| Mutasi Penduduk (pindah masuk/keluar) | ✅ list + form | ✅ CRUD (`/mutasi`) |
| Kelahiran | ✅ list + form | ✅ CRUD (`/kelahiran`) |
| Kematian | ✅ list + form | ✅ CRUD (`/kematian`) |
| Calon Pemilih (laporan turunan) | ✅ | ✅ (`/calon-pemilih`): query dari penduduk per tanggal pemilihan, filter + urut + ekspor Excel/PDF (tanpa tabel) |
| Layanan Surat | ✅ 10 halaman | ✅ langkah 0–8 selesai (lihat di bawah) |
| Artikel + Kategori, Halaman Statis, Menu Navbar, Pengaturan Web | ✅ (artikel & kategori) | ⏳ menu sidebar bertanda "Segera" |
| Wilayah Administratif (Dusun → RW → RT) | ✅ 3 level | ✅ (`/wilayah` → `/wilayah/{id}`): CRUD + urutan + ekspor, agregat dari penduduk/KK |
| Identitas Desa | ✅ settings form | ✅ (`/identitas-desa`) |
| Pemerintah Desa (+ bagan organisasi) | ✅ | ✅ (`/pemerintah-desa`): CRUD + foto + urutan + ekspor + biodata PDF; isi otomatis dari penduduk; sumber penanda tangan surat |
| Jabatan (master) | ✅ | ✅ (`/jabatan`): CRUD + urutan + ekspor + pratinjau bagan (Highcharts) |
| Pengaduan Warga | ✅ list + detail | ✅ (`/pengaduan`): tanggapan, ubah status, ekspor |
| Laporan | — | ✅ (`/laporan`): rekap + ekspor Excel/PDF |
| Statistik (Indeks Desa) | ✅ list + form | ✅ (`/statistik`) |
| Login & halaman error (403/404/500/503) | ✅ | ✅ (`/masuk`): batas percobaan login, sesi dicabut saat akun/peran dinonaktifkan |
| Pengguna & Hak Akses | ✅ | ✅ (`/pengguna`, `/hak-akses`): matriks izin per modul × aksi (lihat/tambah/ubah/hapus), izin khusus per pengguna |
| Profil Saya | — | ✅ (`/akun`): ubah data akun & kata sandi |
| Pengaturan Sistem | — | ✅ (`/pengaturan`): brand/logo, regional, keamanan login, kontak bantuan, mode pemeliharaan |
| Notifikasi (lonceng topbar) | ✅ (dummy) | ✅ (`/notifikasi`): diturunkan dari data — permohonan surat menunggu diperiksa/TTD & pengaduan baru, sesuai hak akses; "Tandai dibaca" per pengguna |
| Halaman informasi footer | — | ✅ `/privasi`, `/ketentuan`, `/bantuan` (panduan modul sesuai hak akses + FAQ) |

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
| 1 | Identitas desa (tabel + halaman) | ✅ | `/identitas-desa` |
| 2 | Jenis surat + editor template TinyMCE | ✅ | `/jenis-surat` (Pengaturan Surat) |
| 3 | Kode isian kustom + mesin `SuratMerge` | ✅ | `/kode-isian`, pratinjau template dgn pemohon contoh |
| 4 | Alur cetak 3 langkah → arsip + cetak/PDF | ✅ | `/surat/cetak` → `/surat/{id}` (+ `/pdf`) |
| 5 | Arsip Layanan (list + filter + stats) + seeder `surat.json` | ✅ | `/surat` (preview/unggah PDF, ekspor, hapus) |
| 6 | Permohonan surat warga | ✅ | `/permohonan-surat` → proses via Cetak Surat (`?permohonan=ID`) |
| 7 | Pengaturan umum (kop surat) + daftar persyaratan | ✅ | `/pengaturan-surat` (kode `[kop_surat]`/`[footer_surat]`), `/persyaratan-surat` |
| 8 | Test akhir + verifikasi hidup seluruh modul | ✅ | `ModulSuratE2ETest` — modul Surat **selesai** |

Catatan untuk langkah berikutnya:
- Penanda tangan surat = perangkat **aktif** di Pemerintah Desa pada jabatan berkode
  `KADES`/`SEKDES` (satu pemegang aktif per jabatan). Bila kosong, cadangan dari
  isian kades/sekdes di Identitas Desa.
- Kolom "User" di arsip (`surat.user_id`) terisi otomatis dengan pengguna yang menerbitkan surat.
- Permohonan saat ini diinput operator; pengajuan mandiri oleh warga (login warga /
  form publik non-warga) belum dibangun.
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

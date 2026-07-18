# Smart Desa — Sistem Informasi Desa

Aplikasi administrasi desa (mengacu pada alur & modul **OpenSID**) dengan UI premium-minimalis.
Repo ini berisi dua bagian yang berjalan beriringan:

| Bagian | Lokasi | Teknologi | Peran |
|---|---|---|---|
| **Frontend prototipe** | root (`*.html`, `assets/`) | HTML statis + Bootstrap 5.3 + vanilla JS | Sumber kebenaran desain & kontrak data — dirancang 1:1 untuk dikonversi ke Blade |
| **Backend** | [`be/`](be/) | Laravel 13 (PHP ≥ 8.3) + Blade SSR + MySQL | Aplikasi sesungguhnya; mengonversi halaman FE modul demi modul |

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

Prasyarat: PHP ≥ 8.3, Composer, MySQL 8 / MariaDB.

```bash
cd be
composer install
cp .env.example .env          # lalu sesuaikan koneksi DB (lihat bawah)
php artisan key:generate
php artisan migrate --seed    # seeder membaca database/seeders/data/*.json
php artisan serve             # http://localhost:8000
```

Pengaturan database di `.env` (default `.env.example` adalah sqlite — proyek ini
memakai MySQL):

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
| Beranda (dashboard) | ✅ `index.html` | — |
| Data Penduduk | ✅ list + form + detail | ✅ CRUD (`/penduduk`) + seeder |
| Kartu Keluarga | ✅ list + form + detail | ⏳ |
| Mutasi Penduduk (pindah masuk/keluar) | ✅ list + form | ⏳ |
| Kelahiran | ✅ list + form | ⏳ |
| Kematian | ✅ list + form | ⏳ |
| Calon Pemilih (laporan turunan) | ✅ | ⏳ |
| Surat Menyurat | ✅ list + form | ⏳ |
| Artikel + Kategori | ✅ | ⏳ |
| Wilayah Administratif (Dusun → RW → RT) | ✅ 3 level | ⏳ (model `Wilayah` + seeder ada) |
| Identitas Desa | ✅ settings form | ⏳ |
| Pemerintah Desa (+ bagan organisasi) | ✅ | ⏳ |
| Jabatan (master) | ✅ | ⏳ |
| Login & halaman error (403/404/500/503) | ✅ | ⏳ (auth menyusul) |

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

---
name: be-opensid
description: Bangun backend Laravel untuk modul Smart Desa (pola OpenSID). Gunakan saat user minta "buat BE/backend modul <X>", "buat migration/model/seeder/controller untuk <X>", "konversi <X> ke Laravel", atau menyusun API/route/validasi untuk modul yang sudah ada halaman FE-nya. Menjaga konsistensi arsitektur (Laravel + Blade SSR + MySQL), memahami flow domain OpenSID (penduduk sebagai entitas pusat, peristiwa mengubah status_dasar + tercatat di log), dan memakai assets/data/*.json sebagai sumber seeder.
---

# Backend Modul Smart Desa (pola OpenSID)

Skill ini menghasilkan lapisan backend yang **konsisten** untuk setiap modul Smart Desa.
Frontend statis (HTML + JSON dummy) sudah dirancang 1:1 untuk konversi: setiap `name`
input = nama kolom DB, setiap `assets/data/<modul>.json` = bahan seeder, setiap
`<form method="get/post">` = route Laravel.

## Keputusan proyek (default — ubah hanya jika user minta)

| Aspek | Default |
|---|---|
| Framework | Laravel 13.x, PHP 8.4 |
| Rendering | **Blade SSR** (bukan SPA) — konversi langsung dari HTML statis |
| Database | MySQL 8 / MariaDB, charset `utf8mb4` |
| Auth | Session + middleware, role sederhana: `admin`, `operator` |
| Skala | **Satu desa per instalasi** (bukan multi-tenant) |
| Repo BE | `be/` di dalam repo ini (`smart-desa/be` — sudah dibuat) |
| Bahasa | Teks UI & pesan validasi Bahasa Indonesia |

## Prinsip inti (WAJIB dipatuhi)

1. **Penduduk adalah entitas pusat.** Hampir semua modul ber-relasi ke `penduduk`
   lewat FK `penduduk_id` (bukan `nik` sebagai FK — `nik` cukup unique index).
   Field `nama`/`nik` yang menempel di JSON modul lain adalah **denormalisasi tampilan**;
   di DB ganti dengan relasi `belongsTo`.
2. **Peristiwa tidak menghapus data.** Kematian/pindah TIDAK men-delete penduduk —
   ubah `status_dasar` + tulis baris di modul peristiwanya + catat `log_penduduk`.
   Baca `references/opensid-flow.md` SEBELUM mengerjakan modul peristiwa
   (kelahiran, kematian, mutasi) atau modul yang menyentuh KK.
3. **Efek samping dalam transaction.** Peristiwa yang menyentuh >1 tabel
   (mis. kelahiran = insert penduduk + update KK + insert kelahiran + log)
   wajib `DB::transaction()`. Penomoran surat wajib `lockForUpdate()`.
4. **Satu pola untuk semua modul.** Setiap modul CRUD memakai anatomi file, penamaan,
   struktur controller, FormRequest, dan pola filter yang SAMA
   (lihat `references/konvensi-laravel.md`). Jangan berimprovisasi per modul.
5. **Filter/sort/pagination = server-side.** Nama query string mengikuti atribut
   `name` pada form GET di halaman FE (snake_case, mis. `q`, `dusun`, `sort`, `dir`).
   Model expose `scopeFilter(array $input)`.
6. **Seeder dari JSON FE.** `assets/data/<modul>.json` di repo FE = sumber seeder.
   Saat menyeder, pecah data denormalisasi menjadi relasi (lookup `penduduk_id` via nik).
7. **Validasi di FormRequest**, bukan di controller. Aturan kunci: `nik`/`no_kk`
   16 digit, tanggal ISO, nilai enum harus ada di tabel referensi.
8. **Laporan turunan tidak punya tabel.** Statistik, calon pemilih, agregat wilayah =
   query dari `penduduk`/relasi (bukan tabel tersendiri).
9. **Popup konfirmasi & error WAJIB di setiap simpan/ubah** (permintaan user, semua modul):
   - JS form: `SD.formGuard` (tanpa opsi `demo`) → popup error validasi klien / popup
     konfirmasi → POST natif.
   - Error server tampil sebagai popup **otomatis** dari `layouts/app.blade.php`
     (`#sdServerErrors`): validasi FormRequest (`$errors`) dan flash `'gagal'`.
   - Controller store/update: bungkus panggilan service dengan helper base
     `$this->simpanAman(fn () => $this->service->buat(...), '<entitas>')` (di
     `Controller.php`): error sistem → `report()` + kembali ke form dengan flash `'gagal'`;
     ValidationException tetap jadi error validasi. Rollback = `DB::transaction` di service.
     Jangan biarkan error sistem jadi halaman 500.

## Anatomi setiap modul (Laravel)

```
database/migrations/xxxx_create_<tabel>_table.php
database/seeders/<Modul>Seeder.php          # baca assets/data/<modul>.json
app/Models/<Modul>.php                      # relasi + scopeFilter + casts
app/Http/Requests/<Modul>StoreRequest.php   # + UpdateRequest (boleh 1 file jika sama)
app/Http/Controllers/<Modul>Controller.php  # resource: index/create/store/edit/update/destroy
app/Services/<Modul>Service.php             # HANYA jika ada efek samping multi-tabel
resources/views/<modul>/index.blade.php     # konversi <modul>.html
resources/views/<modul>/form.blade.php      # konversi <modul>-form.html (create+edit)
routes/web.php                              # Route::resource('<modul>', ...)
tests/Feature/<Modul>Test.php               # happy path + aturan bisnis kunci
```

## Alur kerja (langkah demi langkah)

1. **Pahami domainnya dulu.** Baca `references/opensid-flow.md` untuk modul yang
   dikerjakan: entitas apa yang disentuh, efek samping apa yang wajib terjadi.
2. **Skema tabel.** Baca `references/db-schema.md` — mapping kolom sudah diturunkan
   dari JSON FE. Buat migration (FK + index + unique sesuai catatan di sana).
3. **Model + relasi + `scopeFilter`** mengikuti pola di `references/konvensi-laravel.md`.
4. **Seeder** dari JSON FE (path repo FE dicatat di `references/konvensi-laravel.md`).
   Urutan seeding wajib: referensi → wilayah → penduduk → keluarga → modul lain.
5. **FormRequest** — aturan dari kolom DB + nilai referensi.
6. **Controller (+ Service bila multi-tabel).** Resource standar; peristiwa memanggil
   Service yang membungkus transaction + log.
7. **Blade** — konversi HTML statis: baris `<tr>` → `@foreach`, filter GET → nilai
   `request()`, `@selected/@checked`, pagination → `$items->links()`, tombol hapus →
   form `@csrf @method('DELETE')`. Komentar petunjuk Blade sudah tersemat di HTML FE.
8. **Route + menu** — `Route::resource` (kebab-case URI), share `activeKey` untuk sidebar.
9. **Uji.** Feature test minimal: list terfilter, store valid/invalid, dan **aturan
   bisnis kunci** modul itu (mis. kematian mengubah status_dasar; nomor surat urut).
   Jalankan `php artisan test` dan laporkan hasil apa adanya.

## Definition of Done — modul TIDAK selesai sebelum SEMUA tercentang

**File lengkap (anatomi di atas):**
- [ ] Migration: FK `penduduk_id`/`keluarga_id` benar, unique (`nik`, `no_kk`, dll), index kolom filter.
- [ ] Seeder jalan dari JSON FE tanpa error; jumlah record cocok dgn JSON; **terdaftar di
      `DatabaseSeeder`** pada urutan dependensi yang benar; `migrate:fresh --seed` hijau.
- [ ] Model: relasi + `scopeFilter` (semua field form filter FE + `q`) + `scopeUrut` (whitelist).
- [ ] FormRequest menolak: NIK ≠ 16 digit, nilai di luar referensi, tanggal masa depan (lahir/mati).
- [ ] Controller resource (+ Service bila efek samping multi-tabel, dalam transaction).
- [ ] Blade index + form = tampilan identik dgn HTML statis (class & struktur tidak berubah).
- [ ] **Popup simpan**: form pakai `SD.formGuard`; store/update ber-`try/catch` + flash
      `'gagal'`; feature test: error validasi → halaman form memuat `id="sdServerErrors"`,
      dan kegagalan sistem → redirect back + `assertSessionHas('gagal')` + data tidak tersimpan
      (contoh: `MutasiTest::test_store_gagal_sistem_rollback_dan_flash_gagal` — lempar
      exception dari `LogPenduduk::creating` lalu pastikan status_dasar ikut ter-rollback).
- [ ] Feature test modul ini hijau — dan **seluruh suite** `php artisan test` tetap hijau
      (route berubah bisa mematahkan test lama, mis. redirect `/`).

**Integrasi — bagian yang paling sering kelewat:**
- [ ] **Menu sidebar di `layouts/app.blade.php`**: ganti `href="#"` modul ini →
      `{{ route('<modul>.index') }}` + atur state `active`/buka grup. Setelah selesai,
      `grep -rn '\.html' resources/views/` harus **0 hasil** — link `.html` relatif pernah
      menyebabkan `MethodNotAllowedHttpException` (`/penduduk/penduduk.html` tertangkap
      pola route `penduduk/{penduduk}`).
- [ ] Tombol/link antarmodul di Blade lain yang menunjuk modul ini (mis. "Buat Surat",
      angka agregat wilayah) ikut diarahkan ke route baru.
- [ ] Bila JSON FE berubah, **salin ulang** ke `be/database/seeders/data/` (dua salinan
      harus identik) dan jalankan ulang seeder.

**Verifikasi hidup (WAJIB, bukan cuma test):**
- [ ] `php artisan view:clear` lalu curl semua route modul (index/create/edit) = HTTP 200,
      dan satu putaran CRUD nyata via HTTP (POST + PUT + DELETE dgn CSRF) berhasil.
- [ ] Screenshot halaman index dari server hidup — bandingkan dgn HTML statis FE.
- [ ] Klik-jalur dari sidebar: menu modul ini dan menu modul lain tidak ada yang nyasar.

> Referensi rinci: `references/opensid-flow.md` (domain & efek samping),
> `references/konvensi-laravel.md` (struktur, penamaan, pola kode),
> `references/db-schema.md` (tabel & kolom per modul). Baca yang relevan
> saat mengerjakan langkah terkait.

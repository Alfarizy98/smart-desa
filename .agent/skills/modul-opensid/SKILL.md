---
name: modul-opensid
description: Scaffold a new Smart Desa admin module (halaman list + form) mengacu pada struktur OpenSID. Gunakan saat user minta "buat modul <X>" (mis. Kartu Keluarga, Mutasi, Kelahiran, Kematian, Surat, Bantuan, Inventaris) atau menambah halaman list/tabel + form create/edit ke proyek Smart Desa. Menjaga konsistensi design system (Bootstrap 5.3, Bootstrap Icons, vanilla JS, hijau #198754) dan arsitektur statis-HTML + JSON yang siap dikonversi ke Laravel Blade.
---

# Membuat Modul Smart Desa (pola OpenSID)

Skill ini menghasilkan modul admin baru yang **konsisten** dengan proyek Smart Desa:
UI premium/minimalis, **HTML statis** (siap jadi Blade), **data dummy di JSON**
(siap jadi seeder Laravel), dan **JS hanya untuk UX**.

## Prinsip inti (WAJIB dipatuhi)

1. **Tech stack tetap**: HTML5 + Bootstrap 5.3 (CDN) + Bootstrap Icons + **vanilla JS**.
   Tanpa jQuery/React/Vue/Tailwind/template dashboard pihak ketiga. **Light mode** saja
   (variabel dark mode disiapkan tapi tidak diaktifkan). Warna utama `#198754`.
2. **Statis, bukan dinamis**: baris tabel, pagination, stats, dan nilai form dirender
   sebagai **HTML statis** — bukan di-generate JS. Tujuannya agar 1:1 dikonversi ke
   Blade (`@foreach`, `@selected`, `$x->links()`) oleh tim backend Laravel.
3. **Data → JSON**: setiap modul punya `assets/data/<modul>.json` (array record,
   field **snake_case**) + pakai/kembangkan `assets/data/referensi.json` untuk lookup.
   JSON = sumber kebenaran untuk membuat baris statis dan bahan seeder BE.
4. **Filter & aksi via form biasa**: filter/search = `<form method="get">` dengan
   atribut `name` snake_case; hapus/simpan = `<form method="post">` dengan komentar
   `@csrf`/`@method(...)`. JS **tidak** melakukan filtering/pagination/CRUD.
5. **JS hanya UX**: sidebar/topbar (sudah di `layout.js`), pemilihan baris → bulk bar,
   scrollspy form, field kondisional, pratinjau foto, validasi klien. Tidak me-render data.
6. **CSS tidak di HTML**: pakai ulang class yang ada di `assets/css/style.css`. Jika perlu
   komponen baru, tambahkan section bernomor + berkomentar di `style.css` (jangan inline).
7. **Bahasa Indonesia** untuk semua teks yang tampil ke pengguna.
8. **Aksesibilitas**: `aria-label`, label terhubung `for`/`id`, fokus keyboard, ikon `aria-hidden`.
9. **Popup konfirmasi & error WAJIB di setiap form simpan/ubah** (permintaan user, berlaku
   semua modul): submit form → `SD.formGuard(form, {...})` dari `layout.js`. Data tidak
   lengkap → popup error berisi daftar field; lengkap → popup konfirmasi ("Simpan … baru?" /
   "Simpan perubahan …?") baru kemudian dikirim. **Jangan** pakai `confirm()`/`alert()`
   bawaan browser, dan jangan bikin handler submit sendiri. Popup lain (hapus, dsb.):
   `SD.confirm()` / `SD.alert()`. Rincian: `references/form-page.md` → "Popup simpan".

## Anatomi setiap modul

Umumnya sebuah modul = **2 halaman + 1 data JSON + (opsional) 1 JS UX**:

```
<modul>.html            # halaman daftar (list): stats + filter + tabel + pagination + modal
<modul>-form.html       # halaman tambah/ubah (create/edit): form bersection + scrollspy
assets/data/<modul>.json# data dummy (array, snake_case) — untuk baris statis & seeder BE
assets/js/<modul>.js    # UX list (pemilihan baris → bulk bar). Boleh dipakai ulang polanya.
assets/js/<modul>-form.js# UX form (scrollspy, field kondisional, validasi)
```

Selalu muat script pada tiap halaman dengan urutan:
`bootstrap.bundle` → `assets/js/layout.js` (shared) → script khusus halaman.

## Alur kerja (langkah demi langkah)

1. **Tentukan field modul.** Baca `references/module-catalog.md` untuk daftar modul
   OpenSID dan field umumnya. Konfirmasi ke user hanya bila field inti ambigu.
2. **Susun skema JSON** (snake_case, id numerik). Tulis `assets/data/<modul>.json`.
   Untuk data banyak/berpola, generate via skrip Node di scratchpad lalu tulis file —
   jangan mengetik ratusan baris manual. Contoh generator ada di riwayat (dataset penduduk).
3. **Bangun halaman list** meniru `penduduk.html`. Ikuti `references/list-page.md`.
   - Render baris `<tr>` statis dari JSON (boleh via skrip Node yang mengeluarkan HTML lalu
     disisipkan ke `<tbody>`), termasuk avatar SVG data-URI bila ada foto.
   - Filter `<form method="get">`, opsi `<select>` selaras nilai di JSON.
   - Toolbar search (GET `name="q"`), header sortir = link `?sort=&dir=`, pagination statis.
   - Modal Rincian (contoh statis) + modal Hapus (`<form method="post">`).
4. **Bangun halaman form** meniru `penduduk-form.html`. Ikuti `references/form-page.md`.
   - Kelompokkan field ke section berkartu + `form-nav` (scrollspy).
   - Setiap input `name` snake_case = nama kolom DB. `<form method="post" action="#">`.
   - Field kondisional pakai `.cond-group`, pilihan biner pakai `.segmented`.
5. **Tambah JS UX** bila perlu (salin pola `penduduk.js` / `penduduk-form.js`).
   Jangan menambahkan logika data/CRUD di JS.
6. **Hubungkan navigasi**: aktifkan menu sidebar terkait (set `active`, buka grup),
   tautkan tombol "Tambah" → `<modul>-form.html`, aksi "Ubah" → `<modul>-form.html?id=N`.
7. **Sisipkan petunjuk Blade** sebagai komentar HTML di titik dinamis
   (`route(...)`, `@csrf`, `@method('DELETE')`, `@selected(...)`, `->links()`).
8. **Verifikasi**: `node --check` semua JS, `JSON.parse` semua JSON, dan sweep referensi
   (tidak ada id/asset yang menggantung). Laporkan hasil apa adanya.

## Design system singkat

Baca `references/design-system.md` untuk token warna, radius, shadow, dan **daftar class
komponen siap pakai** (`stat-card`, `stat-chip`, `badge-soft.is-*`, `filter-panel`,
`bulk-bar`, `table-foot/pagination`, `form-nav`, `form-section`, `segmented`, `cond-group`,
`timeline`, `person`, `gender-pill`, dll). Utamakan pakai ulang class ini.

## Checklist sebelum selesai

- [ ] `assets/data/<modul>.json` valid, field snake_case, cocok dgn opsi filter & tabel.
- [ ] `<modul>.html`: baris statis, filter GET, sort link, pagination statis, modal hapus POST.
- [ ] `<modul>-form.html`: section + scrollspy, semua input `name`, `method="post"`, field wajib bertanda `*`.
- [ ] **Form memakai `SD.formGuard`**: dicoba di browser → submit kosong memunculkan popup
      "Data belum lengkap" (daftar field benar), submit lengkap memunculkan popup konfirmasi.
- [ ] JS hanya UX; tidak me-render/memfilter data. Lulus `node --check`.
- [ ] Menu sidebar aktif benar; tombol Tambah/Ubah tertaut.
- [ ] Komentar petunjuk Blade tersemat di titik dinamis.
- [ ] Teks Bahasa Indonesia; aksesibilitas terjaga; tidak ada CSS inline baru.

> Referensi rinci: `references/design-system.md`, `references/list-page.md`,
> `references/form-page.md`, `references/module-catalog.md`. Baca file yang relevan
> saat mengerjakan langkah terkait.

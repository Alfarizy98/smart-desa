# Pola Halaman Form Tambah/Ubah (`<modul>-form.html`)

Contoh acuan lengkap: `penduduk-form.html` + `assets/js/penduduk-form.js`.

## Kerangka

```
.app
  aside.sidebar / .sidebar-backdrop / header.topbar   ← identik; breadcrumb: … / <Modul> / Tambah
  main.app__content
    .page-head   ← judul (#pageTitle "Tambah <Modul>") + tombol Kembali (→ <modul>.html)
    form#...Form  (method="post" action="#")           ← komentar store/update + @csrf
      .form-layout
        nav.form-nav        ← daftar section <a data-nav href="#sec-...">
        div
          section.card.form-section#sec-...  × beberapa
          .form-actionbar   ← status msg + Batal(link) + Reset + Simpan(submit)
  footer
  scripts: bootstrap → layout.js → <modul>-form.js
```

## Aturan penting

- **Kelompokkan field ke section berkartu.** Tiap section: header dgn `.form-section__icon`
  + `.form-section__meta`, isi `.row.g-3` berisi kolom. Beri `id="sec-..."` dan entri di `.form-nav`.
- **Setiap input WAJIB punya `name` snake_case** = nama kolom DB (mis. `nik`, `no_kk`,
  `tanggal_lahir`, `status_dasar`). Ini kunci agar form langsung jalan di Laravel.
- **`<form method="post" action="#">`** + komentar:
  `store()` untuk tambah / `update()` + `@method('PUT')` untuk ubah, sertakan `@csrf`.
- **Field wajib**: label `.form-label.req` (otomatis tanda `*`) + input `required` +
  `.invalid-feedback`.
- **Pilihan biner** (mis. jenis kelamin): `.segmented` (radio + label ikon).
- **Field kondisional**: bungkus `.cond-group`; ditampilkan JS via `.show` sesuai nilai
  pemicu (contoh: akta perkawinan muncul saat "Kawin"; paspor/KITAS saat "WNA").
- **Foto**: `.photo-upload` (preview + `input[type=file]` tersembunyi via label tombol).
- **Nilai mode Ubah** diisi server. Di template statis biarkan kosong; boleh sisipkan
  komentar contoh `value="{{ old('nik', $x->nik) }}"` pada 1–2 field sbagai petunjuk.
- **Action bar lengket** `.form-actionbar` di bawah: Batal (link ke list), Reset, Simpan (submit).

## JS UX (`<modul>-form.js`)

Salin pola `penduduk-form.js`. Tangani **hanya**:
1. **Mode label** dari `?id=` → ubah `#pageTitle`, `#crumbMode`, `#submitText`, `document.title`.
   (Tidak mengambil/mengisi data — itu tugas BE.)
2. **Scrollspy** `IntersectionObserver` → set `.active` pada `.form-nav a`.
3. **Field kondisional** → toggle `.cond-group.show` (sinkronkan sekali saat load agar
   mode Ubah yang sudah terisi tampil benar).
4. **Pratinjau foto** via `URL.createObjectURL` (+ batas ukuran).
5. **Validasi klien**: NIK 16 digit, radio wajib, `checkValidity()`; jika valid, di preview
   statis `preventDefault` + tampilkan pesan sukses — **beri komentar** agar blok ini
   dihapus di Laravel supaya form POST natif ke controller.
6. **Reset** → bersihkan `was-validated` & sinkronkan ulang kondisional.

Jangan menambah logika penyimpanan/pengambilan data di JS.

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
5. **Simpan = `SD.formGuard` (WAJIB, lihat "Popup simpan" di bawah)**: validasi klien
   (NIK 16 digit, radio wajib, `checkValidity()`) → popup error / popup konfirmasi.
   Di preview statis isi opsi `demo` (pesan sukses, form tidak dikirim) — **beri komentar**
   agar `demo` dihapus di Laravel supaya form POST natif ke controller.
6. **Reset** → bersihkan `was-validated` & sinkronkan ulang kondisional.

Jangan menambah logika penyimpanan/pengambilan data di JS.

## Popup simpan (WAJIB setiap modul)

Setiap form tambah/ubah memakai `SD.formGuard` dari `layout.js` (popup bergaya modal hapus,
CSS `.sd-dialog` di `style.css`). Alurnya:

1. Klik Simpan → validasi klien. Gagal → **popup error** "Data belum lengkap" + daftar label
   field yang salah → tombol "Periksa isian" menggulir ke field pertama.
2. Lolos → **popup konfirmasi** ("Simpan <entity> baru?" / "Simpan perubahan <entity>?")
   + ringkasan data (mis. "Nama — NIK"). "Periksa lagi" = batal, "Ya, simpan" = kirim.
3. Dikirim → tombol submit disabled + spinner "Menyimpan…" (cegah dobel kirim).

```js
window.SD.formGuard($("#dataForm"), {
  entity: "data kelahiran",                        // dipakai di judul popup
  isEdit: !!new URLSearchParams(location.search).get("id"),  // BE: location.pathname.endsWith("/edit")
  beforeValidate() { /* setCustomValidity, toggle pesan radio, dsb. */ },
  extraCheck() { return []; },                     // label field tak valid di luar HTML5
  detail() { return `${nama} — ${nik}`; },         // ringkasan di popup konfirmasi
  demo() { /* HANYA HTML statis — HAPUS di Laravel */ },
});
```

- Label di daftar error diambil dari `<label for>`; radio/checkbox dari `.form-label` grupnya.
  Pastikan setiap field wajib punya label yang jelas.
- Popup lain: `SD.confirm({title, message, detail, confirmText, confirmClass})` → Promise<boolean>,
  `SD.alert({title, message, items})`. Jangan `window.confirm/alert`.
- Form generik `#dataForm` + `form-ux.js` **sudah** memakai formGuard: cukup set
  `data-entity="Mutasi"` (judul popup), `data-mode="edit"` untuk halaman pengaturan yang
  selalu ubah, NIK ber-class `js-nik`, nama dengan `name^="nama"` + `required` (ringkasan).
- Contoh lengkap form khusus: `assets/js/penduduk-form.js` bagian 5,
  `assets/js/kartu-keluarga-form.js` bagian 4.


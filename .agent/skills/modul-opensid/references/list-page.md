# Pola Halaman List (`<modul>.html`)

Contoh acuan lengkap: `penduduk.html`. Salin strukturnya, ganti kolom & data.

## Kerangka halaman

```
.app
  aside.sidebar            ← salin dari halaman lain; set menu terkait .active + buka grup
  .sidebar-backdrop
  .app__main
    header.topbar          ← identik (breadcrumb menyesuaikan)
    main.app__content
      .page-head           ← judul + tombol (Impor, Ekspor dropdown, Tambah → form.html)
      .row (mini stats)    ← beberapa .stat-chip; angka STATIS dari total dataset
      form.filter-panel    ← FILTER = <form method="get" action="<modul>.html">
      .card (tabel)
        .card-header > .table-toolbar
          form.search-inline (method=get, input name="q")
          span#... "N data"  (statis)
        .bulk-bar#bulkBar   ← butuh JS UX (pemilihan baris)
        .table-wrap > table#...Table
          thead (checkbox #checkAll, kolom; sebagian header = <a href="?sort=..">)
          tbody#...Body      ← BARIS <tr> STATIS (dari JSON, mis. 15 baris = 1 halaman)
        .empty-state (d-none)
        .table-foot          ← per-page select (name="per_page") + pagination STATIS
      footer.app-footer
  (modals: Rincian + Hapus)
  scripts: bootstrap → layout.js → <modul>.js
```

## Aturan penting

- **Baris tabel statis.** Ambil ~1 halaman (mis. 15) record pertama dari
  `assets/data/<modul>.json`. Untuk banyak baris, generate HTML via skrip Node di
  scratchpad (keluarkan string `<tr>…`), lalu sisipkan ke `<tbody>` — hindari mengetik manual.
  - Kolom checkbox: `<input type="checkbox" name="pilih[]" value="{id}">`.
  - Kolom nomor: 1..N statis.
  - Avatar (jika ada foto/nama): SVG data-URI inline (lihat generator penduduk), bukan JS.
  - Status → `.badge-soft.is-*` sesuai pemetaan di design-system.
  - Kolom aksi: dropdown (Rincian → modal; Ubah → `<modul>-form.html?id={id}`;
    aksi cetak/relasi; Hapus → modal hapus).
- **Filter = form GET.** Bungkus kartu filter dengan `<form method="get">`. Tiap `<select>`
  punya `name` snake_case = nama kolom/param. Nilai opsi harus **sama persis** dgn nilai di JSON.
  Tombol "Terapkan" = `type="submit"`; "Reset" = `<a href="<modul>.html">`.
  - Sisipkan komentar: `<!-- @selected(request('kolom')=='...') -->` di titik opsi.
- **Sort** = link header `?sort=kolom&dir=asc` (server `orderBy`). Jangan sort via JS.
- **Pagination statis**: markup `.pagination` dengan `?page=N` (prev disabled di hal. 1,
  hal. 1 `.active`). Komentari: `<!-- Laravel: {{ $rows->links() }} -->`.
- **Per-page**: `<select name="per_page">`; komentari `onchange="this.form.submit()"` untuk BE.
- **Mini stats**: angka STATIS = agregat dataset (total, per gender/status, dsb).

## Modal

- **Rincian**: isi contoh STATIS (satu record) di dalam `.modal-body` memakai `.info-row`.
  Komentari bahwa BE mengisi per baris (Blade/AJAX show).
- **Hapus**: `<form method="post" action="#">` + komentar `@csrf @method('DELETE')`;
  tombol submit merah. Batal = `data-bs-dismiss="modal"`.

## JS UX (`<modul>.js`)

Hanya menangani **pemilihan baris → bulk bar** (salin `penduduk.js`):
`#checkAll` toggle semua, perubahan checkbox → hitung & tampilkan `#bulkBar`,
highlight `tr.is-selected`, atur state indeterminate. **Tanpa** filter/sort/paginate/CRUD.

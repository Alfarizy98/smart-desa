# Design System — Smart Desa

Semua token & class ada di `assets/css/style.css` (terbagi 19 section berkomentar).
**Jangan menaruh CSS di HTML.** Pakai ulang class berikut; jika butuh komponen baru,
tambahkan section bernomor baru di `style.css`.

## Token (CSS variables, di `:root`)

| Kategori | Variabel | Nilai |
|---|---|---|
| Primary | `--sd-primary` | `#198754` |
| Primary hover | `--sd-primary-hover` | `#157347` |
| Primary soft | `--sd-primary-soft` / `-2` | `#e8f5ee` / `#d6ecdf` |
| Background | `--sd-bg` | `#f4f6f8` |
| Surface | `--sd-surface` | `#ffffff` |
| Border | `--sd-border` / `-strong` | `#e9ecef` / `#dee2e6` |
| Teks | `--sd-text` / `-muted` / `-soft` | `#1f2933` / `#6c757d` / `#9aa5b1` |
| Aksen | `--sd-accent-blue/amber/cyan/rose/purple` | untuk kategori/chart |
| Radius | `--sd-radius-sm/`(default)`/lg/pill` | `10 / 14 / 18 / 999px` |
| Shadow | `--sd-shadow-xs/sm/`(default)`/lg` | lembut berlapis |
| Layout | `--sd-sidebar-w`, `--sd-navbar-h` | `264px`, `72px` |
| Motion | `--sd-ease`, `--sd-speed` | `cubic-bezier(.4,0,.2,1)`, `.28s` |

> Dark mode: blok `[data-theme="dark"]` sudah disiapkan sebagai komentar — **jangan
> aktifkan** kecuali diminta. Selalu pakai variabel, jangan hardcode warna.

## Ikon tint (latar lembut untuk ikon)
`.tint-green .tint-blue .tint-amber .tint-cyan .tint-rose .tint-purple`

## Class komponen siap pakai

### Kartu & header
- `.card`, `.card-header`, `.card-body`, `.card-title`, `.card--flush`
- `.page-head` (judul + aksi halaman); `h1 span` → highlight hijau.

### Statistik
- `.stat-card` (dashboard: ikon, angka besar, tren). Sub: `__top __icon __label __value __trend(.up/.down) __foot`.
- `.stat-chip` (ringkas untuk header list). Sub: `__icon __value __label`.

### Badge / status pill
- `.badge-soft` + varian: `.is-active` (hijau), `.is-inactive` (abu), `.is-pending`
  (amber), `.is-moved` (biru), `.is-dead` (merah). Pola label OpenSID:
  Hidup→`is-active`, Mati→`is-dead`, Pindah→`is-moved`, Hilang→`is-inactive`.
- `.gender-pill.l` (biru, "L") / `.gender-pill.p` (rose, "P").

### Tombol
- `.btn-primary` (hijau, shadow), `.btn-outline-primary`, `.btn-soft` (hijau lembut),
  `.btn-ghost` (netral berborder), `.btn-icon` (persegi 38px).

### Tabel
- Bungkus `<div class="table-wrap">` (scroll-x). `.table` sudah distyle (header uppercase,
  hover baris, border tipis). Sel orang: `.person > .person__avatar + (.person__name/.person__sub)`.
  Angka: `.mono` (tabular). Baris terpilih: `tr.is-selected`.
- Header sortir: buat `<a href="?sort=kolom&dir=asc">` (server-side).

### Filter & toolbar (list page)
- `.filter-panel` (kartu filter). `.table-toolbar` + `.search-inline` (input search bulat).
- Chip filter aktif (opsional, kalau BE render): `.filter-chips > .filter-chip`.

### Bulk bar & pagination
- `.bulk-bar` (muncul via class `.show` dari JS UX saat ada baris terpilih). `__count`.
- `.table-foot` (footer), `.per-page`, `.pagination .page-link` (sudah distyle).
- Empty state: `.empty-state` (ikon + pesan).

### Form (form page)
- Layout: `.form-layout` (grid nav + isi). Navigasi section: `.form-nav > a[data-nav]`.
- Section: `<section class="card form-section" id="sec-...">` dengan header
  `.form-section__icon` + `.form-section__meta (strong/small)`.
- Wajib: `.form-label.req` (menambах `*` merah). Hint: `.form-hint`.
- Field kondisional: `.cond-group` (disembunyikan) → tambah `.show` via JS.
- Pilihan biner elegan: `.segmented` (radio + label; mis. jenis kelamin).
- Foto: `.photo-upload > .photo-preview + input[type=file]`.
- Action bar lengket: `.form-actionbar` (di bawah, glass).

### Lain-lain
- Timeline: `.timeline > .timeline__item > (.timeline__dot + __title/__desc/__meta)`.
- Info baris (detail): `.info-row > .info-row__icon + (__label/__value)`.
- Notifikasi dropdown: `.notif > .notif__icon + .notif__body`.

## Aturan tambahan
- Sudut membulat 10–18px, shadow lembut, whitespace lega.
- Glassmorphism hanya untuk komponen kecil (topbar, action bar, badge announcement).
- Animasi hanya CSS transition; hormati `prefers-reduced-motion`.
- Responsif 320px→desktop; sidebar jadi drawer < 992px (sudah ditangani `layout.js`).

## Dropdown (`<select>`)
Semua `<select class="form-select">` otomatis jadi dropdown kustom (Tom Select) lewat
`assets/js/select.js` — **jangan** pakai select native. Tiap halaman ber-select wajib memuat
`tom-select.bootstrap5.min.css` (sebelum style.css) + `tom-select.complete.min.js` + `select.js`
(paling akhir sebelum `</body>`). Konfigurasi via atribut:
`data-search="true|false"` (default otomatis bila opsi ≥ 8), `data-placeholder`, `data-clear="true"`,
`data-native` (opt-out). `<option value="" disabled>` = placeholder; `<option value="">Semua</option>`
= pilihan nyata. Baris/elemen dinamis: panggil `SDSelect.initAll(elemenBaru)`.

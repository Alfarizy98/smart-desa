# Rencana: Konversi Field Tanggal ke Tempus Dominus (sisi BE)

> Status: **MENUNGGU FE SELESAI**. FE sudah mulai (markup input-group + `assets/js/datepicker.js`),
> tapi CDN library belum ditambahkan ke HTML mana pun → FE belum final.
> Eksekusi BE baru dijalankan setelah FE menandai selesai.

## Keputusan FE yang sudah pasti (dari `assets/js/datepicker.js`)

- Library: **Tempus Dominus** (butuh **Popper.js**), init via `new tempusDominus.TempusDominus(el, opts)`
  untuk tiap `.js-datepicker`.
- **Format nilai: `yyyy-MM-dd`** (ISO, IDENTIK dengan `<input type="date">` lama) → **validasi &
  prefill BE tidak perlu berubah**. Ini poin krusial.
- Locale kalender: `id` (tampilan Bahasa Indonesia). Clock **dimatikan** (date-only).
- Time field (`waktu_lahir`) TIDAK dikonversi — tetap `<input type="time">`.

## Pola markup FE (pengganti `<input type="date">`)

```html
<div class="input-group js-datepicker" id="dp-fmDob" data-td-target-input="nearest" data-td-target-toggle="nearest">
  <input type="text" class="form-control" id="fmDob" name="tanggal_lahir" data-td-target="#dp-fmDob" autocomplete="off" placeholder="yyyy-mm-dd" />
  <span class="input-group-text" data-td-target="#dp-fmDob" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
</div>
```

## Field tanggal yang harus dikonversi di BE (modul yang SUDAH ada)

| File Blade | Field | id |
|---|---|---|
| `penduduk/form.blade.php` | tanggal_lahir | fmDob |
| `penduduk/form.blade.php` | tanggal_kawin | fmTglKawin |
| `penduduk/form.blade.php` | tanggal_cerai | fmTglCerai |
| `penduduk/form.blade.php` | tanggal_akhir_paspor | fmPasporAkhir |
| `penduduk/form.blade.php` | tanggal_akhir_kitas | fmKitasAkhir |
| `kartu-keluarga/form.blade.php` | tanggal_terbit | fmTglTerbit |

Modul mendatang (kematian `tanggal_mati`, mutasi `tanggal`, kelahiran `tanggal_lahir`,
surat `tanggal`, pemerintah-desa `tanggal_pengangkatan/pemberhentian/sk`, artikel
`tanggal_kirim`, identitas) langsung pakai pola baru sejak dibuat.

## Langkah eksekusi BE (setelah FE selesai)

1. **Sinkronkan aset**: salin `assets/js/datepicker.js` FE → `be/public/assets/js/`.
   Salin juga CSS/JS Tempus Dominus + Popper bila FE menaruhnya lokal; kalau via CDN,
   **catat versi persisnya** dan pakai yang sama.

2. **Layout**: tambahkan di `layouts/app.blade.php` (atau `@push` pada form saja):
   - `@push('styles')`: CSS Tempus Dominus.
   - Sebelum `@stack('scripts')`: Popper → Tempus Dominus JS.
   - Urutan wajib: `bootstrap.bundle` → Popper → Tempus Dominus → `datepicker.js`.
   Karena hanya form yang butuh, lebih rapi via `@push` di masing-masing form
   (mirip pola Tom Select di penduduk/kk form).

3. **Konversi tiap field** (6 field di atas): ganti
   `<input type="date" class="form-control @error('X') is-invalid @enderror" id="ID" name="X" value="{{ $tgl('X') }}" />`
   menjadi blok input-group TD. WAJIB dipertahankan:
   - `name="X"`, `id="ID"`, `value="{{ $tgl('X') }}"` (format `Y-m-d` cocok dgn TD).
   - `@error('X') is-invalid @enderror` tetap di input dalam.
   - `<x-ferr for="X" />` DIPINDAH ke SETELAH `</div>` input-group (bukan di dalam).

4. **GOTCHA Bootstrap input-group + validasi**: `.invalid-feedback` tidak tampil
   untuk input di dalam `.input-group` kecuali grup diberi kelas **`has-validation`**.
   → tambahkan `has-validation` ke `class="input-group js-datepicker has-validation"`
   dan taruh `<x-ferr>` sebagai sibling setelah grup. (Uji border + pesan error tetap muncul.)

5. **Server-side (kemungkinan besar TANPA perubahan)**: format `yyyy-MM-dd` = ISO,
   rule `date` + `before_or_equal:today` tetap jalan; `$tgl()` prefill sudah `Y-m-d`.
   OPSIONAL perketat: tambah `date_format:Y-m-d` pada rule tanggal.
   **Jika ternyata FE mengubah format** (mis. `dd-MM-yyyy`): normalisasi di controller
   (`Carbon::createFromFormat(...)->toDateString()` sebelum simpan) + ubah `$tgl()`
   agar output format tampil TD.

6. **Field required**: input TD = `type="text"`, `required` HTML5 tetap berfungsi.
   Untuk field tanggal yang wajib (mis. `tanggal_terbit` KK saat ini nullable — cek),
   pertahankan mark `req` + `required` bila memang wajib.

## Verifikasi (Definition of Done)

- Browser: klik ikon kalender → popup TD Bahasa Indonesia muncul, pilih tanggal →
  input terisi `yyyy-mm-dd` → submit → tersimpan benar di DB.
- Mode ubah: tanggal lama ter-prefill & tampil di picker.
- Validasi: field tanggal wajib yang kosong → border merah + `<x-ferr>` kontekstual tampil
  (verifikasi gotcha `has-validation`).
- `grep -rn 'type="date"' be/resources/views/` → 0 (semua sudah TD).
- `diff` datepicker.js FE ↔ BE identik. Seluruh `php artisan test` hijau.

## Risiko

- **Format mismatch** FE↔BE (paling berisiko) — mitigasi di langkah 5.
- **TD di dalam modal** (belum ada sekarang; muncul saat modul surat) — popup bisa
  terpotong; siapkan opsi `display.viewMode`/z-index / `useCurrent` bila perlu.
- **Versi CDN** — samakan persis dengan FE agar perilaku konsisten.

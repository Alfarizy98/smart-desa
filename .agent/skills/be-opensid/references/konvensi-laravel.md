# Konvensi Laravel — pola SAMA untuk semua modul

FE statis (sumber konversi): root repo `smart-desa/` — HTML per modul di root.
Proyek Laravel: subfolder **`be/`** di repo yang sama (Laravel 13, MySQL `smart_desa`,
locale id) — jalankan semua perintah artisan/composer dari `be/`. JSON seeder SUDAH
disalin ke `be/database/seeders/data/` (sumber kebenaran untuk seeding); aset FE
(css/js/img) sudah ada di `be/public/assets/`.

## Penamaan

| Hal | Konvensi | Contoh |
|---|---|---|
| Tabel | jamak snake_case | `penduduk` (tak lazim dijamakkan), `keluarga`, `kelahiran`, `mutasi`, `surat` |
| Model | singular StudlyCase | `Penduduk`, `Keluarga`, `Kelahiran` |
| Controller | `<Model>Controller` | `KelahiranController` |
| Route name/URI | kebab-case, ikuti nama file HTML FE | `kartu-keluarga`, `pemerintah-desa` |
| Kolom | snake_case = atribut `name` di form FE | `tanggal_lahir`, `status_kawin` |
| View | `resources/views/<modul>/{index,form}.blade.php` | `kartu-keluarga/index` |

Catatan: nama tabel Indonesia tidak dijamakkan paksa (set `protected $table` eksplisit
di setiap model — jangan andalkan tebakan pluralisasi Eloquent).

## Route (routes/web.php)

```php
Route::middleware('auth')->group(function () {
    Route::resource('penduduk', PendudukController::class)->parameters(['penduduk' => 'penduduk']);
    Route::resource('kartu-keluarga', KeluargaController::class);
    // halaman baca-saja / laporan turunan: hanya index
    Route::get('calon-pemilih', [CalonPemilihController::class, 'index'])->name('calon-pemilih.index');
});
```

## Service untuk efek samping multi-tabel (RUJUKAN: KeluargaService)

Modul dengan operasi lintas-tabel (KK: tautkan kepala/anggota, jadikan-kepala,
pecah, keluarkan, ubah-shdk; nanti kelahiran/kematian/mutasi) memakai
`app/Services/<Modul>Service.php` — controller tipis, tiap operasi
`DB::transaction()` + `LogPenduduk::catat(...)`. Contoh lengkap sudah ada:
`app/Services/KeluargaService.php` + `app/Models/LogPenduduk.php` (helper `catat()`).
Aturan invarian dijaga di Service (mis. KK: tepat 1 kepala — `lepasKepalaLama()`
sebelum set kepala baru). Aksi anggota = route bersarang
`<modul>/{induk}/anggota/{nik}/<aksi>` didaftarkan SEBELUM `Route::resource`.
Di Blade, modal aksi baris meneruskan target via `data-action`/`data-nama`
(satu modal dipakai semua baris) — lihat `resources/views/kartu-keluarga/show.blade.php`.

## Error validasi inline per-field — WAJIB di semua form

Tiap `<input>/<select>/<textarea>` diberi `@error('X') is-invalid @enderror` pada
class + `<x-ferr for="X" />` tepat setelahnya (komponen di
`resources/views/components/ferr.blade.php`).
**PENTING**: komponen SELALU merender `.invalid-feedback` (TANPA `d-block`), berisi
pesan `@error` bila ada, atau pesan fallback `pesan` (default "Wajib diisi.") bila
tidak. Ini krusial karena form pakai `novalidate` → validasi client-side (JS
menambah `.was-validated`) hanya memberi border merah; tanpa div yang selalu ada,
pesan TIDAK muncul client-side (bug: "border merah tanpa teks"). Bootstrap yang
mengatur tampil: `.is-invalid ~ .invalid-feedback` (server) / `.was-validated
:invalid ~ .invalid-feedback` (client). **Pesan fallback WAJIB kontekstual per field** (jangan biarkan default monoton
"Isian ini belum sesuai." untuk field wajib) — isi prop `pesan` sesuai maksud field:
`<x-ferr for="rw" pesan="Nomor RW wajib diisi." />`,
`<x-ferr for="dusun" pesan="Silakan pilih dusun." />`,
`<x-ferr for="email" pesan="Format email tidak valid." />`.
Server-side message (Laravel + `attributes()`) sudah kontekstual otomatis; prop
`pesan` hanya untuk jalur client-side.
Ringkasan `@if($errors->any())` tetap di atas form. Field WAJIB: label class `req`
(bintang) + atribut `required`, konsisten dgn `required` di FormRequest. Nama field
di pesan dirapikan via `attributes()` (mis. 'rw' => 'RW'). Radio group → `<x-ferr>`
manual setelah `.segmented`. `name` array (`anggota[][nik]`) TIDAK diberi ferr.
Section "Alamat & Domisili" (dusun, rw, rt, alamat, status_penduduk, status_dasar)
= semua wajib di kedua modul.

## Field tanggal — komponen `<x-datepicker>` (Tempus Dominus)

Semua field tanggal pakai **Tempus Dominus** (BUKAN `<input type="date">`). Komponen
`resources/views/components/datepicker.blade.php`:
`<x-datepicker id="fmDob" name="tanggal_lahir" :value="$tgl('tanggal_lahir')" pesan="Tanggal lahir tidak valid." />`
- Format nilai `yyyy-MM-dd` (ISO) → validasi Laravel `date`/`before_or_equal:today` &
  prefill `->format('Y-m-d')` TANPA perubahan. Locale kalender `id`, date-only (clock off).
- **GOTCHA (pola resmi Bootstrap)**: input di dalam `.input-group` → grup berkelas
  `has-validation` DAN `<x-ferr>` (`.invalid-feedback`) diletakkan sebagai anak
  TERAKHIR DI DALAM grup (bukan setelahnya). Ini 2 hal sekaligus: (a) input & ikon
  MENYATU (sudut kanan input rata) — kalau `has-validation` tapi feedback di LUAR grup,
  input malah terpisah dari ikon (gap); (b) feedback tampil karena jadi sibling langsung
  `.is-invalid`. Sudah ditangani komponen `<x-datepicker>`/`<x-timepicker>`.
- Field jam pakai **`<x-timepicker>`** (Tempus Dominus mode jam-saja, format `HH:mm`
  24-jam, ikon `bi bi-clock`): `<x-timepicker id="fmWaktuLahir" name="waktu_lahir" :value="..." />`.
  Cocok dgn validasi `date_format:H:i`. Prefill: `substr($model->kolom, 0, 5)` (buang detik).
- Library di `layouts/app.blade.php` (global): CSS TD + Popper + TD JS + `datepicker.js`
  (versi: tempus-dominus@6.7.7, @popperjs/core@2.11.8 — samakan dgn FE). `datepicker.js`
  init semua `.js-datepicker`; disalin dari FE.

## Autocomplete penduduk (Tom Select remote) — WAJIB, jangan render semua opsi

Dropdown pilih-penduduk (kepala KK, ayah/ibu, pemohon surat, ketua wilayah, anggota)
memakai `<select class="js-penduduk-select" data-url="{{ route('penduduk.cari') }}">`.
JANGAN `@foreach` seluruh penduduk jadi `<option>` (tidak scalable utk ribuan jiwa +
memberatkan render). `penduduk-select.js` (mode remote bila ada `data-url`) fetch
on-demand ke endpoint `penduduk.cari` (`GET penduduk/cari?q=&tanpa_kk=1`,
return JSON `[{nik,text}]`, limit 25). Untuk **mode ubah**, render HANYA opsi terpilih
`<option value="{{$nik}}" selected>{{$nama}} - {{$nik}}</option>` agar labelnya
tampil tanpa fetch. `data-url` boleh diberi query (mis. `tanpa_kk=1` = hanya penduduk
belum ber-KK). Endpoint contoh ada di `PendudukController::cari()`; route didaftarkan
SEBELUM `Route::resource('penduduk')`.

## Controller — resource standar, tipis

```php
public function index(Request $request)
{
    $items = Kelahiran::with('bayi', 'ibu')
        ->filter($request->query())          // scopeFilter di model
        ->latest('tanggal_lahir')
        ->paginate(10)
        ->withQueryString();

    return view('kelahiran.index', [
        'items' => $items,
        'stats' => Kelahiran::stats(),        // angka stat-card
        'referensi' => Referensi::opsi(['penolong']),
        'activeKey' => 'kelahiran',           // untuk sidebar
    ]);
}
```

- `store/update` menerima FormRequest; ambil `$request->validated()`.
- Peristiwa multi-tabel (kelahiran/kematian/mutasi) → delegasikan ke
  `app/Services/<Modul>Service.php` yang membungkus `DB::transaction()`.
- `destroy` peristiwa harus MEMBALIKKAN efeknya (mis. hapus kematian →
  status_dasar kembali `hidup` + hapus log terkait) — juga dalam transaction.

## scopeFilter — satu pola untuk semua list

```php
public function scopeFilter($q, array $in)
{
    return $q
        ->when($in['q'] ?? null, fn ($q, $v) =>
            $q->where(fn ($q) => $q->where('nama', 'like', "%$v%")
                                   ->orWhere('nik', 'like', "%$v%")))
        ->when($in['dusun'] ?? null, fn ($q, $v) => $q->whereRelation('wilayahRt.parent.parent', 'nama', $v))
        ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
        ->when($in['tanggal_dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
        ->when($in['tanggal_sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v));
}
```

- Kunci filter = atribut `name` pada `<form method="get">` halaman FE (jangan ganti nama).
- Sort: `?sort=<kolom>&dir=asc|desc` — WAJIB whitelist kolom
  (`in_array($sort, ['nama','tanggal',...])`), default terbaru dulu.
- Pagination default **10**/halaman + `withQueryString()` agar filter bertahan.

## FormRequest — aturan baku

```php
'nik'          => ['required', 'digits:16', Rule::unique('penduduk')->ignore($this->penduduk)],
'no_kk'        => ['required', 'digits:16'],
'jenis_kelamin'=> ['required', Rule::in(['L', 'P'])],
'tanggal_lahir'=> ['required', 'date', 'before_or_equal:today'],
'agama'        => ['required', Rule::exists('referensi', 'nama')->where('kategori', 'agama')],
```

Pesan error Bahasa Indonesia (set di `lang/id/validation.php`, `APP_LOCALE=id`).

## Seeder dari JSON FE

- Baca file dari repo FE: `json_decode(file_get_contents(<repo-fe>/assets/data/<modul>.json))`
  — atau salin JSON ke `database/seeders/data/` di repo BE (pilih satu, konsisten).
- **Urutan** di `DatabaseSeeder`: `Referensi → Wilayah → Penduduk → Keluarga →
  Kelahiran/Kematian/Mutasi → Surat → Jabatan → PemerintahDesa → IdentitasDesa`.
- Resolve denormalisasi saat seeding: `nik` → `penduduk_id` (lookup),
  string `dusun/rw/rt` → `wilayah_id`, `jenis_surat` → id referensi.
  Simpan TETAP kolom snapshot (mis. `nama` pelapor) bila memang snapshot.
- Identitas desa = 1 baris (pola settings): tabel `identitas_desa` single-row
  atau key-value `pengaturan` — pilih single-row (lebih sederhana, cocok form FE).

## Konversi Blade dari HTML statis

**Layout bersama SUDAH ada**: `be/resources/views/layouts/app.blade.php`
(shell sidebar+topbar+footer hasil ekstraksi `penduduk.html`). Modul baru cukup
`@extends('layouts.app')` + `@section('title')` + `@section('content')` +
`@push('styles')/@push('scripts')`. Contoh konversi lengkap (list + form + modal
hapus + pagination bootstrap-5): `be/resources/views/penduduk/`.

- Halaman FE sudah menyisipkan komentar petunjuk (`{{-- route(...) --}}`, `@csrf`,
  `@method('DELETE')`, `@selected(...)`, `->links()`) di titik dinamis — ikuti itu.
- Pecah kerangka jadi `layouts/app.blade.php` (sidebar + topbar dari `index.html`,
  sekali saja) + `@yield('content')`; sidebar aktif pakai `$activeKey`.
- Baris tabel statis → `@forelse($items as $item)`; stat-card → angka dari
  `$stats`; opsi select → loop referensi + `@selected(request('x') === ...)`.
- JANGAN mengubah class/struktur markup — tampilan harus identik dengan FE statis.
- Aset `assets/css/style.css` & `assets/js/*.js` disalin apa adanya ke `public/`.

## Auth & role (default)

- Login session (guard web), tabel `users` (`role` enum admin|operator).
- `admin`: semua modul; `operator`: CRUD data, tanpa Pengaturan/identitas desa.
- Halaman login FE sudah ada (`login.html`) — konversi jadi view auth.

## Ekspor (Excel / PDF / Cetak) — pola SAMA per modul

- Paket: `maatwebsite/excel` (Excel) + `barryvdh/laravel-dompdf` (PDF) — SUDAH terpasang.
- Kelas `app/Exports/<Modul>Export.php` (`FromCollection,WithHeadings,WithMapping,
  ShouldAutoSize`) — konstruktor terima `array $filter` + `?array $ids`, query pakai
  `scopeFilter`+`scopeUrut` yang SAMA dgn list. Ekspor **mengikuti filter aktif**:
  Blade teruskan `request()->except('page')` ke route.
- Route: `<modul>/ekspor/excel` & `<modul>/ekspor/pdf` (GET), didaftarkan SEBELUM
  `Route::resource`. PDF: `?stream=1` → `->stream()` (menu Cetak, buka tab baru);
  default `->download()`. "Ekspor Terpilih" (bulk) → `?ids=1,2,3`, JS kumpulkan dari
  checkbox tercentang.
- **View PDF ramah dompdf**: CSS sederhana saja (tanpa flex/grid/webfont eksternal),
  font `DejaVu Sans`, `border-collapse`. Header `/Count` sering 0 — abaikan; verifikasi
  isi dgn render (`qlmanage -t`), bukan angka halaman.
- **KEAMANAN — samarkan identitas sensitif di ekspor**: NIK & No. KK adalah data
  pribadi; berkas ekspor bisa tersebar. Pakai accessor masking (`getNikTersamarAttribute`
  → `Penduduk::samarkanNik()`: 4 awal + 4 akhir, tengah `*`, mis. `3203********0000`).
  Ekspor Excel & PDF WAJIB memakai versi tersamar, BUKAN NIK asli. Uji: berkas ekspor
  0 kemunculan NIK 16-digit polos.

## Baris dinamis (tabel anggota, dsb.) — indeks array WAJIB eksplisit

Baris yang ditambah via JS dari `<template>` dgn `name="anggota[][nik]"` +
`name="anggota[][shdk]"` → di PHP nik & shdk masuk indeks BERBEDA (`anggota[0][nik]`,
`anggota[1][shdk]`) sehingga TIDAK berpasangan (shdk hilang → default). Perbaikan:
JS memberi indeks eksplisit per baris saat clone — `anggota[]` → `anggota[N]`
(lihat `kartu-keluarga-form.js addAnggotaRow`). Tanpa ini "tambah anggota" tampak
jalan tapi data pasangan rusak. Uji server-side pairing (kirim `anggota[0][nik]` +
`anggota[0][shdk]`, assert shdk tersimpan benar).

**Dropdown penduduk anti-duplikat**: select `js-penduduk-select` ber-atribut
`data-exclude-form` mengecualikan NIK yang sudah dipilih di select lain dalam form
yang sama (kepala + anggota lain) — orang yang sama tak bisa dipilih dua kali
(`penduduk-select.js`). Server tetap jadi jaring pengaman (Service skip kepala/dedup).

**JANGAN pakai `tanpa_kk=1` untuk "Tambah Anggota"**: dengan data seed semua
penduduk SUDAH punya KK, `tanpa_kk` → dropdown KOSONG → fitur tampak rusak
("tidak bisa tambah"). Pakai `exclude_kk=<id>` (endpoint `penduduk.cari`) yang
menampilkan semua penduduk KECUALI anggota KK ini; yang dari KK lain akan DIPINDAH
(Service tautkan + catat log). `tanpa_kk` hanya cocok kalau memang ada penduduk
tak ber-KK (mis. bayi baru).

## Jebakan yang SUDAH pernah terjadi (jangan diulang)

1. **Link relatif `.html` di Blade** → `/penduduk/penduduk.html` cocok ke route
   `penduduk/{penduduk}` (PUT/PATCH/DELETE) = `MethodNotAllowedHttpException`.
   Semua link harus `route()`/`url()`; modul yang belum dibangun pakai `#`.
2. **MySQL menolak `UPDATE` dgn subquery ke tabel yang sama** (mis. update
   `wilayah.ketua_id` pakai `whereHas('parent')`). Pola aman: `->value('id')`
   dulu, lalu `whereKey($id)->update(...)`.
3. **SQLite (testing) tidak bisa ALTER ADD CONSTRAINT** — bungkus penambahan FK
   lintas-migration dgn `if (Schema::getConnection()->getDriverName() !== 'sqlite')`.
4. **Data dummy FE bisa tidak sinkron antar-file** (penomoran RW/RT penduduk ≠
   wilayah-*.json; `no_kk` penduduk ≠ kartu-keluarga.json). Seeder harus toleran:
   `firstOrCreate` simpul yang hilang / catat penyimpangan di laporan — jangan gagal diam-diam.
5. **Test bawaan bisa patah oleh perubahan route** (mis. `/` di-redirect) —
   jalankan seluruh suite, bukan hanya test modul baru.
6. **Nama duplikat di data dummy itu wajar** (mis. 3 orang "Ratih Hidayat" ber-NIK
   beda) — jangan "memperbaiki" hasil pencarian yang sebenarnya benar.
6b. **Vocab enum bisa beda antar-JSON untuk konsep sama.** `kelahiran.json.penolong`
   = [Dokter, Bidan, Perawat, Dukun Bayi] TAPI referensi `penolong_kelahiran`
   (dipakai penduduk) = [Dokter, Bidan/Perawat, Dukun, ...]. Validasi
   `exists:referensi` lintas-modul bisa menolak nilai yang sah. Solusi: modul yang
   punya vocab sendiri pakai const model + `Rule::in(Model::KONST)` (lihat
   `Kelahiran::PENOLONG`), JANGAN paksakan ke referensi modul lain. Gejala di test:
   store gagal → `assertRedirect` gagal → error samar "Call to a member function
   all() on array" (Laravel merender pesan session errors).
7. **JS UX prototipe FE mencegat submit** — blok berkomentar "DEMO STATIS ...
   HAPUS blok ini di Laravel" memanggil `e.preventDefault()` SETELAH validasi lolos,
   sehingga form di browser "tidak terjadi apa-apa" (curl/test tetap lolos karena
   tanpa JS!). Saat menyalin `assets/js/*` ke `be/public/`, WAJIB
   `grep -n "DEMO" be/public/assets/js/*.js` dan hapus semua blok itu
   (sudah dibersihkan: penduduk-form.js, form-ux.js, kartu-keluarga-form.js;
   `app.js` #addCitizenForm masih demo — bereskan saat modul dasbor).
   Verifikasi BE harus mencakup submit lewat browser sungguhan, bukan curl saja.
8. **Salinan aset `be/public/assets/` bisa BASI** — FE terus berkembang setelah copy
   awal (JS baru, section CSS baru). Sebelum mengerjakan modul: `diff -q` tiap file
   `assets/{css,js}` FE vs `be/public/assets` dan sinkronkan (kecuali perbedaan yang
   memang disengaja, mis. blok DEMO yang dihapus). Bug nyata: `syncHamil` ada di FE
   tapi tidak di BE → cond-group hamil tak pernah muncul.
9. **Upload file butuh `php artisan storage:link`** (sekali per instalasi) — tanpa
   symlink, file tersimpan tapi tidak pernah tampil. Form upload wajib
   `enctype="multipart/form-data"`; simpan via `store('<folder>', 'public')`.
10. **Resolusi wilayah di controller harus `resolveAtauBuatRt()`** (bukan `cariRt()`
    yang hanya mencari) — RW/RT adalah input teks bebas; tanpa firstOrCreate +
    normalisasi 3 digit ("2"→"002"), kombinasi baru menghasilkan `wilayah_id=null`
    dan alamat hilang DIAM-DIAM. Uji simpan wajib memverifikasi nilai TERSIMPAN
    field-per-field, bukan hanya redirect sukses.
11. **Modal Bootstrap WAJIB lewat `@push('modals')`** (layout merendernya di level
    body, di luar `.app`) — JANGAN taruh modal di dalam `@section('content')`:
    konten berada dalam `main.animate-in` yang ber-transform/animasi, membentuk
    stacking context yang menjebak modal DI BAWAH backdrop (tampak redup, tombol
    tak bisa diklik). FE statis juga menaruh modal di luar `.app` — ikuti itu.
    Uji stacking via puppeteer: `document.elementFromPoint` di tengah tombol modal
    harus mengembalikan tombolnya, bukan `.modal-backdrop`.

12. **Jangan campur `@php(...)` satu-baris dengan blok `@php … @endphp`** di view yang
    sama — Blade salah memasangkan blok sehingga variabel di blok lain "Undefined"
    (pernah: `$ayahNik` hilang di form penduduk). Selalu pakai blok `@php … @endphp`.
13. **Dropdown tanpa opsi kosong mengarang data** — `<select>` tanpa `<option value="">`
    otomatis terkirim dengan opsi pertama (mis. agama "Islam") walau operator tak memilih.
    Field opsional/bercabang WAJIB punya opsi kosong; nilai lama yang tidak ada di daftar
    (mis. dusun `LUAR DESA` di form warga) harus dirender sebagai kosong, bukan dibiarkan
    browser memilih opsi pertama.

14. **Jangan cache objek model** (`Cache::remember(..., fn () => Model::first())`) —
    Laravel 13 `cache.serializable_classes=false` → di cache file/DB objek kembali
    sebagai `__PHP_Incomplete_Class` (500). Test TIDAK menangkapnya (store `array`).
    Cache `->getAttributes()` lalu `(new Model)->newFromBuilder($attr)`; lihat
    `IdentitasDesa::ambil()` + assertion `assertIsArray(Cache::get(...))` di test.
15. **Breadcrumb topbar** dibangun dari `$activeKey` (peta `$crumbs` di
    `layouts/app.blade.php`) — modul baru WAJIB menambah entrinya, selain menu sidebar.
16. **`@json([...])` dengan literal array di atribut HTML pecah** (Blade memecah argumen
    di koma). Di atribut pakai `data-x="{{ json_encode([...]) }}"`; `@json($var)` aman.
17. **Alias kolom agregat ≠ nama kolom ber-cast** — `selectRaw('sum(aktif=1) aktif')`
    ikut di-cast `bool` → angka jadi 1. Pakai alias `jml_aktif`, dst.
18. **Modal form (tambah/ubah di modal)**: form `.js-jenis-form` + hidden `_modal`
    (`add`/`edit`) & `_id`; saat error server Blade beri `data-auto-open` pada modal yg
    cocok (`old('_modal')`), JS membukanya SETELAH popup `#sdServerErrors` ditutup
    (`hidden.bs.modal`, once) — jangan dibuka bersamaan (popup tertumpuk). Rujukan:
    `jenis-surat/index.blade.php` + `surat-pengaturan.js`.
19. **TinyMCE + formGuard**: submit natif formGuard tidak memicu sinkronisasi TinyMCE →
    WAJIB `beforeValidate() { tinymce.triggerSave() }`. Rujukan: `surat-template.js`.
20. **`old()` berisi input ASLI, bukan hasil `prepareForValidation()->merge()`** — isi
    ulang field form pakai nama field di form (mis. `old('sumber_desa')`), bukan nama
    kolom hasil merge (`sumber_field`). Rujukan: `kode-isian/index.blade.php`.
21. **Label popup formGuard untuk `<select>` Tom Select**: Tom Select memindah
    `label[for]` ke input buatannya → `fieldLabel` mencari `.form-label` di wadah
    `.mb-3`/`.col-*`. Bungkus field di wadah itu, jangan `.mb-1` (popup jadi "sumber_desa").
22. **Field bergantung pilihan (tipe → dropdown sumber)**: field yang tidak berlaku
    di-`disabled` (tidak divalidasi formGuard & tidak dikirim) + `hidden`; yang aktif
    `required`. Tom Select: `ts.disable()/enable()`. Rujukan: `surat-kode-isian.js`.

23. **Form langkah antara (tidak menyimpan)** — mis. cetak surat langkah 2 → editor:
    `SD.formGuard(form, { confirm: false })` → popup error tetap, tanpa popup konfirmasi.
    Konfirmasi simpan ditaruh di langkah yang benar-benar menyimpan.
24. **Autocomplete penduduk ber-id**: `data-value-field="id"` (kirim `penduduk_id`) +
    `penduduk.cari?status_warga=semua&tanpa_nik=1` bila non-warga tanpa NIK boleh
    dipilih. JSON `cari` = `[{id, nik, text}]`; label non-warga berakhiran "(non-warga)".
25. **PDF dompdf**: pakai font inti `Helvetica` (tidak di-embed → file KB, bukan MB) dan
    ganti URL `asset('storage')` → `storage_path('app/public')` untuk gambar.
    Rujukan: `surat/pdf.blade.php`, `SuratController@pdf`.

## Mesin surat (`SuratMerge`) — pakai, jangan tulis ulang

`(new SuratMerge)->gabung($html, ['jenis' => $jenis, 'penduduk' => $p, 'nomor_surat' => ..,
'tanggal' => .., 'keperluan' => .., 'penandatangan' => ['nama'=>..,'jabatan'=>..],
'manual' => [kode => nilai]])`. Satu jalur warga & non-warga. Teks di-escape (hanya
`[logo]` HTML); kosong → "-"; konteks tak diberikan / kode tak dikenal → `[kode]`
dibiarkan. Kode manual yg dipakai template: `KodeIsianRegistry::manualDalam($html)`.

## Warga vs non-warga (`status_warga` + `WargaScope`) — WAJIB dipahami tiap modul
- `Penduduk::query()`/relasi = **warga saja** (global scope). Statistik, KK, wilayah,
  calon pemilih, peristiwa → otomatis bersih dari non-warga; JANGAN ditambah filter manual.
- Butuh non-warga juga → `Penduduk::semua()` (list & ekspor & hapus-terpilih Penduduk,
  pemohon surat). Route `{penduduk}` sudah membuka keduanya (`resolveRouteBindingQuery`).
- Rule validasi mentah (`exists:penduduk,nik`) **TIDAK** terkena scope → modul yang hanya
  untuk warga pakai `Penduduk::ruleNikWarga()` (KK, kelahiran, kematian sudah).
- Autocomplete `penduduk.cari`: default warga; `?status_warga=non_warga|semua` untuk surat.
- Form Penduduk: radio `status_warga`; field `[data-wajib-warga]` wajib hanya bagi warga
  (JS + `PendudukRequest` bercabang). "Jadikan Warga" (non-warga → warga) = simpan form
  ubah dgn jenis Warga → otomatis Mutasi **Pindah Masuk** + log `pindah_masuk`; NIK wajib.
- Test wajib bila modul baru menyentuh penduduk: non-warga tidak muncul/ditolak di tempat
  yang hanya untuk warga (contoh: `PendudukTest::test_modul_kependudukan_menolak_nik_non_warga`).

## Testing minimum per modul

1. `index` terfilter (1 filter utama + `q`) mengembalikan subset benar.
2. `store` valid → record bertambah + efek samping terjadi (cek tabel terdampak).
3. `store` invalid (NIK 15 digit / enum liar / tanggal masa depan) → error validasi.
4. Aturan bisnis kunci modul (dari opensid-flow.md), mis. nomor surat urut per tahun.

## Dropdown kustom (`select.js`)
`layouts/app.blade.php` sudah memuat Tom Select (CSS+JS) dan `assets/js/select.js` (paling akhir,
setelah `@stack('scripts')`) → semua `<select class="form-select">` otomatis jadi dropdown kustom.
**Jangan** push ulang CDN Tom Select di view; cukup push `penduduk-select.js` bila butuh picker penduduk.
Konfigurasi via `data-search`, `data-placeholder`, `data-clear`, `data-native` (lihat header select.js).
Mengubah nilai select dari JS: pakai `el.tomselect.setValue(v)` (bila ada), bukan `el.value = v`.
Elemen dinamis: `SDSelect.initAll(elemenBaru)`.

## Popup konfirmasi & error saat simpan (WAJIB semua modul)
- **Klien**: `<modul>-form.js` memanggil `window.SD.formGuard(form, { entity, isEdit:
  location.pathname.endsWith("/edit"), beforeValidate, detail })` — TANPA `demo`.
  Jangan tulis handler `submit` sendiri. Form generik (`#dataForm` + `form-ux.js`) sudah
  memanggil formGuard otomatis (entity dari `data-entity`, ubah = ada `@method('PUT')` /
  `data-mode="edit"`, ringkasan = input `nama*` wajib + NIK).
- **Server → popup**: layout merender `<script type="application/json" id="sdServerErrors">`
  bila `$errors->any()` atau `session('gagal')`; `layout.js` menampilkannya via `SD.alert`.
  Tidak perlu kode per view (alert `$errors` lama di view boleh tetap ada).
- **Controller** — pakai helper base `Controller::simpanAman()`:
  ```php
  public function store(XRequest $request): RedirectResponse
  {
      $x = $this->simpanAman(fn () => $this->service->buat($request->validated()), 'mutasi');
      return redirect()->route('x.index')->with('sukses', '…');
  }
  // Tanpa service: $this->simpanAman(fn () => DB::transaction(fn () => …), 'penduduk');
  ```
  `simpanAman` meneruskan ValidationException/HttpException apa adanya; exception lain →
  `report()` + `HttpResponseException(back()->withInput()->with('gagal', …))`.
- Blade: **jangan** tulis `@json([...])` multi-baris (Blade gagal parse) — siapkan array
  di `@php` lalu `@json($var)`.


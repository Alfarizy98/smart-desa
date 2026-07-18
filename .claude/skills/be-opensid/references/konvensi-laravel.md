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
7. **JS UX prototipe FE mencegat submit** — blok berkomentar "DEMO STATIS ...
   HAPUS blok ini di Laravel" memanggil `e.preventDefault()` SETELAH validasi lolos,
   sehingga form di browser "tidak terjadi apa-apa" (curl/test tetap lolos karena
   tanpa JS!). Saat menyalin `assets/js/*` ke `be/public/`, WAJIB
   `grep -n "DEMO" be/public/assets/js/*.js` dan hapus semua blok itu
   (sudah dibersihkan: penduduk-form.js, form-ux.js, kartu-keluarga-form.js;
   `app.js` #addCitizenForm masih demo — bereskan saat modul dasbor).
   Verifikasi BE harus mencakup submit lewat browser sungguhan, bukan curl saja.

## Testing minimum per modul

1. `index` terfilter (1 filter utama + `q`) mengembalikan subset benar.
2. `store` valid → record bertambah + efek samping terjadi (cek tabel terdampak).
3. `store` invalid (NIK 15 digit / enum liar / tanggal masa depan) → error validasi.
4. Aturan bisnis kunci modul (dari opensid-flow.md), mis. nomor surat urut per tahun.

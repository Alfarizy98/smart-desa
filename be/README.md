# Smart Desa — Backend

Aplikasi Laravel 13 (PHP ≥ 8.4) dengan Blade SSR. Cara memasang, daftar modul, alur Layanan
Mandiri, dan batas unggahan ada di [`../README.md`](../README.md). Halaman ini untuk pengembang.

## Perintah

```bash
php artisan serve            # http://localhost:8000
php artisan migrate          # setelah menarik perubahan baru
php artisan test             # SQLite in-memory, tidak menyentuh DB lokal
php artisan optimize:clear   # bersihkan cache konfigurasi, route, dan view
```

Tema premium (hanya di mesin penjual): `tema:kunci`, `tema:paket`, `tema:lisensi`.

## Susunan kode

| Lokasi | Isi |
|---|---|
| `routes/web.php` | Semua route: situs publik, Layanan Mandiri, panel admin |
| `app/Http/Controllers`, `app/Http/Requests` | Controller dan validasi |
| `app/Models` | Model; `Scopes/WargaScope` menyembunyikan penduduk non-warga |
| `app/Services` | Proses multi-tabel (surat, mutasi, kelahiran, kematian, KK, pengaduan) |
| `app/Support` | Peta izin, penomoran, penggabung surat, pembersih HTML, notifikasi, tema |
| `app/Contracts` | `PengirimPesan` (adapter OTP & notifikasi) |
| `app/Exports` | Ekspor Excel |
| `resources/views/web` | Situs publik; `web/mandiri` = panel warga |
| `resources/themes` | Tema web bawaan |
| `tests/Feature` | Tes per modul |

## Hal yang perlu diperhatikan

- **Route admin baru wajib dipetakan** di `App\Support\PetaIzin`. Tanpa itu ditolak 403, dan
  `PetaIzinTest` gagal.
- **Penduduk non-warga** tersembunyi secara bawaan. Pakai `Penduduk::semua()` bila non-warga juga
  harus ikut.
- **Halaman warga** memakai middleware `warga` atau `warga:aktif`, bukan `auth:warga`. Data selalu
  dibatasi ke pemilik akun di server.
- **Berkas berisi data pribadi** disimpan di disk `local` (privat) dan hanya dikirim lewat
  controller yang memeriksa izin.
- **Jangan hubungi layanan WhatsApp/email asli** dari tes atau saat pengembangan. Buat di balik
  `PengirimPesan`.
- **Data uji** memakai data fiktif saja.

## Dokumen rencana

- [`docs/rencana-modul-surat.md`](docs/rencana-modul-surat.md)
- [`docs/rencana-datepicker-tempusdominus.md`](docs/rencana-datepicker-tempusdominus.md)

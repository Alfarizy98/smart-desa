# Smart Desa — Sistem Informasi Desa

Aplikasi administrasi desa (mengacu pada alur & modul **OpenSID**) dengan UI premium-minimalis.
Repo ini berisi dua bagian yang berjalan beriringan:

| Bagian | Lokasi | Teknologi | Peran |
|---|---|---|---|
| **Frontend prototipe** | root (`*.html`, `assets/`) | HTML statis + Bootstrap 5.3 + vanilla JS | Sumber kebenaran desain & kontrak data — dirancang 1:1 untuk dikonversi ke Blade |
| **Backend** | [`be/`](be/) | Laravel 13 (PHP ≥ 8.4) + Blade SSR + MySQL | Aplikasi sesungguhnya; mengonversi halaman FE modul demi modul |

## Arsitektur singkat

- **Prototipe FE = kontrak.** Setiap atribut `name` pada input = nama kolom database
  (snake_case). Setiap `assets/data/<modul>.json` = bahan seeder. Setiap
  `<form method="get">` (filter/search/sort) = query string yang di-handle server.
  Baris tabel, pagination, dan statistik dirender **statis** agar konversi ke Blade
  (`@foreach`, `@selected`, `$rows->links()`) bersifat mekanis.
- **JS hanya untuk UX** (sidebar, bulk-bar, scrollspy, field kondisional, validasi
  klien) — tidak ada filtering/CRUD di JS.
- **Penduduk adalah entitas pusat** di backend: modul lain ber-relasi lewat FK
  `penduduk_id`; peristiwa (kelahiran/kematian/mutasi) tidak menghapus data,
  melainkan mengubah `status_dasar` dan tercatat sebagai log.
- **Laporan turunan** (calon pemilih, agregat wilayah, statistik) bukan tabel
  tersendiri — dihitung dari data penduduk.

## Menjalankan backend (Laravel)

Prasyarat: PHP ≥ 8.4 (`composer.lock` mengunci paket Symfony 8.x yang butuh 8.4)
dengan ekstensi `pdo_sqlite`/`pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `fileinfo`;
Composer; MySQL 8 / MariaDB (produksi) atau SQLite (lokal).

### Lokal cepat dengan SQLite (tanpa server DB)

`.env.example` sudah default `DB_CONNECTION=sqlite` → file `database/database.sqlite`.

```bash
cd be
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # PowerShell: New-Item database\database.sqlite
php artisan migrate --seed       # seeder membaca database/seeders/data/*.json
php artisan storage:link         # foto/logo unggahan tampil via /storage
php artisan serve                # http://localhost:8000
```

`.env.example` sudah memakai `APP_LOCALE=id`. Bila `.env` lama masih `en`, ganti ke `id` agar tanggal
tampil dalam Bahasa Indonesia.

Situs publik desa ada di `http://localhost:8000/` (tanpa login); panel admin di `/admin/...`.
Masuk di `http://localhost:8000/masuk` dengan akun seeder, mis. **`andi.baso`** (Super Admin)
— semua akun dummy memakai kata sandi `admin123`. Bila `APP_ENV=production`, seeder mengacak
sandinya dan menampilkannya sekali di terminal.

`.env.example` memakai `APP_DEBUG=false`. Saat mengembangkan di komputer sendiri boleh diubah ke
`true` agar rincian error tampil; di server produksi harus tetap `false`.

### Memasang di server produksi

1. Salin `be/.env.production.example` menjadi `.env`, isi bagian yang kosong, lalu `php artisan key:generate`.
2. `TRUSTED_PROXIES`: isi IP proxy bila aplikasi di belakang Nginx/Cloudflare. Tanpa ini semua
   pengunjung terbaca sebagai satu IP dan pembatas percobaan login bisa memblokir semua orang.
3. `php artisan migrate --force`, `php artisan storage:link`, lalu `php artisan config:cache`.
4. Jangan membawa `SD_TEMA_KUNCI_PRIVAT` ke server desa.

### Aturan keamanan saat menambah halaman

- Skrip inline ditulis `<script @nonce>`; tanpa itu diblokir Content-Security-Policy (`HeaderKeamanan`).
- Atribut `onclick`/`onchange` tidak berfungsi. Pakai `addEventListener`, atau yang sudah ada di
  `layout.js`: `data-kirim-otomatis`, `data-print`, `data-konfirmasi="Hapus ini?"`.
- Tag CDN wajib punya `integrity` dan `crossorigin`. Pustaka yang memuat potongan skripnya sendiri
  disimpan di `public/assets/vendor`.
- Foto/berkas warga disimpan di disk `local` dan dikirim lewat route berizin (`App\Support\BerkasPrivat`).

Reset data dummy kapan saja: `php artisan migrate:fresh --seed`.
Setelah menarik perubahan baru, jalankan `php artisan migrate` untuk tabel/kolom tambahan.
Test (`php artisan test`) selalu memakai SQLite in-memory, terpisah dari DB lokal.

### MySQL

Langkahnya sama; ganti pengaturan database di `.env` lalu `php artisan migrate --seed`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_desa
DB_USERNAME=root
DB_PASSWORD=
```

Aset UI dimuat via CDN (Bootstrap & Bootstrap Icons) sehingga `npm install` /
Vite **tidak wajib** untuk pengembangan Blade saat ini.

### Batas unggahan

| Unggahan | Batas |
|---|---|
| Foto KK (pendaftaran warga) | 5 MB, JPG/PNG |
| Dokumen warga | 5 MB, JPG/PNG/PDF, maks. 30 berkas per akun |
| PDF di Media & Library, JDIH, dan arsip surat | 2 MB |
| Paket tema (`.zip`) | 5 MB |
| Gambar di Media & Library | 4 MB per gambar, maks. 20 sekali unggah |
| Gambar hero beranda | 4 MB |
| Foto penduduk, perangkat desa, SOTK, sampul artikel, foto pengaduan, logo | 2 MB |
| Favicon | 512 KB |

Batas PHP harus mengikuti, karena bawaannya hanya 2 MB per berkas. Setel di `php.ini`, lalu
jalankan ulang server:

```ini
upload_max_filesize = 5M
; Media & Library mengirim semua berkas dalam satu permintaan (hingga 20 × 4 MB).
; Cukup 8M bila unggahan selalu satu per satu.
post_max_size = 105M
max_file_uploads = 20
```

Di server produksi, batas web server juga harus sama (mis. `client_max_body_size` pada Nginx).

## Melihat prototipe frontend

Tidak perlu build — buka langsung `index.html` di browser, atau serve statis:

```bash
npx serve .        # atau: php -S localhost:3000
```

## Status modul

| Modul | Prototipe FE | Backend Laravel |
|---|---|---|
| Beranda (dashboard) | ✅ `index.html` | ✅ (`/admin`): ringkasan dari data penduduk & layanan; data pribadi hanya tampil bagi yang berizin, NIK & No. KK disamarkan |
| Data Penduduk (warga + non-warga) | ✅ list + form + detail | ✅ CRUD (`/admin/penduduk`) + seeder, status warga/non-warga |
| Kartu Keluarga | ✅ list + form + detail | ✅ CRUD (`/admin/kartu-keluarga`) |
| Mutasi Penduduk (pindah masuk/keluar) | ✅ list + form | ✅ CRUD (`/admin/mutasi`) |
| Kelahiran | ✅ list + form | ✅ CRUD (`/admin/kelahiran`) |
| Kematian | ✅ list + form | ✅ CRUD (`/admin/kematian`) |
| Calon Pemilih (laporan turunan) | ✅ | ✅ (`/admin/calon-pemilih`): query dari penduduk per tanggal pemilihan, filter + urut + ekspor Excel/PDF (tanpa tabel) |
| Layanan Surat | ✅ 10 halaman | ✅ langkah 0–8 selesai (lihat di bawah) |
| Artikel + Kategori Artikel | ✅ list + form | ✅ (`/admin/artikel`, `/admin/kategori-artikel`): CRUD, gambar sampul, terbit/hapus massal, jadwal terbit; editor **builder blok** (`artikel-blok.js`): isi disusun per blok (seret & lepas dari palet, ↑ ↓, duplikat, hapus, Enter = paragraf baru, tebal/miring/tautan), mode Susun Blok / Pratinjau Live, panel kanan menempel 3 tab (Komponen · Publikasi & SEO · Analisis), artikel lama otomatis dipecah jadi blok (bagian tak dikenal → blok Kode HTML); analisis SEO & keterbacaan, pratinjau Google/media sosial, tag, judul & deskripsi SEO, keterangan foto, simpan otomatis + pulihkan draf, pratinjau tanpa menyimpan; **Komponen** design system sebagai blok (paragraf + dropcap, subjudul + bar aksen, daftar, gambar + kredit foto, teks & foto, pull quote, kotak info/sukses/peringatan/penting, poin penting, kutipan, sorotan angka, info acara, langkah, tabel, tombol, unduhan, tanya jawab, foto, galeri, dua kolom, pemisah) — gaya di `public/assets/css/konten.css`, dipakai editor & web; HTML dibersihkan (`HtmlBersih`) |
| Media Library | — | ✅ (`/admin/media`, menu tersendiri di sidebar): pustaka gambar (folder Artikel/Kegiatan/Umum), unggah tarik-lepas banyak file, judul + teks alternatif, hapus dilindungi bila masih dipakai; modal **Pilih dari Media Library** di sampul artikel, blok gambar/galeri di editor artikel, editor halaman statis (tombol "Media" TinyMCE), dan hero web. Izin mengikuti modul Artikel |
| Halaman Statis, Menu Navbar, Pengaturan Web | — (menu navbar ✅) | ✅ (`/admin/halaman-statis`, `/admin/menu-web`, `/admin/pengaturan-web`): menu 2 tingkat + urutan, slug tersinkron ke menu, hero/sekilas info/sambutan/media sosial |
| Section Beranda | — | ✅ (`/admin/section-beranda`): nyalakan/matikan + urutkan (seret / ↑↓) section beranda, judul/alis/deskripsi per section; section baru Galeri (folder Media Library + lightbox), Peta & Wilayah (koordinat Identitas Desa + rekap wilayah), APBDes (anggaran/realisasi), Produk UMKM (gambar Media Library + tombol WhatsApp); section tanpa isi otomatis disembunyikan |
| Situs web publik | — | ✅ `/`, `/berita`, `/kategori/{slug}`, `/artikel/{slug}`, `/halaman/{slug}`, `/sotk`, `/jdih`: beranda gaya portal desa, halaman berita/artikel gaya portal berita (slider, daftar bernomor, terpopuler, bagikan), bagan SOTK, katalog produk hukum |
| Pengaduan warga (publik) | — | ✅ `/pengaduan` (boleh anonim — identitas tidak disimpan; foto opsional) + `/pengaduan/status` (nomor tiket + kode lacak, dibuka lewat session 15 menit) |
| Layanan Mandiri (akun warga) | — | ✅ `/layanan-mandiri` + `/admin/warga-akun`, `/admin/pesan-warga` (lihat [Layanan Mandiri](#layanan-mandiri-akun-warga)) |
| Wilayah Administratif (Dusun → RW → RT) | ✅ 3 level | ✅ (`/admin/wilayah` → `/admin/wilayah/{id}`): CRUD + urutan + ekspor, agregat dari penduduk/KK |
| Identitas Desa | ✅ settings form | ✅ (`/admin/identitas-desa`) |
| Pemerintah Desa (+ bagan organisasi) | ✅ | ✅ (`/admin/pemerintah-desa`): CRUD + foto + urutan + ekspor + biodata PDF; isi otomatis dari penduduk; sumber penanda tangan surat |
| Jabatan (master) | ✅ | ✅ (`/admin/jabatan`): CRUD + urutan + ekspor + pratinjau bagan (Highcharts) |
| SOTK (Struktur Organisasi & Tata Kerja) | — | ✅ (`/admin/sotk`, Info Desa → SOTK): satu form untuk semua kotak bagan yang posisinya tetap (`Sotk::SLOT`: kades, BPD, sekdes, kasi/kaur, kadus) — jabatan, nama, NIPD, HP, foto, tanda "lowong"; isi bisa diambil dari perangkat aktif Pemerintah Desa (fotonya dipakai bila kotak tanpa foto sendiri); pratinjau bagan memakai partial yang sama dengan halaman publik `/sotk` |
| Pengaduan Warga | ✅ list + detail | ✅ (`/admin/pengaduan`): tanggapan, ubah status, ekspor |
| JDIH (Produk Hukum Desa) | — | ✅ (`/admin/jdih`, menu tersendiri di sidebar): CRUD dokumen dengan metadata standar Permenkumham No. 8/2019 (tipe, jenis, nomor/tahun, T.E.U. badan, tanggal penetapan/pengundangan, bidang hukum, subjek, abstrak, status hukum), unggah PDF + lihat/unduh, status publikasi Terbit/Draf; publik: `/jdih` (cari + filter jenis/tahun/status hukum), `/jdih/{slug}` (detail + dokumen terkait), `/jdih/{slug}/unduh` — hanya dokumen Terbit |
| Pembangunan | — | ✅ (`/admin/pembangunan`, menu tersendiri): kegiatan (bidang, tahun anggaran, sumber dana, anggaran, volume, pelaksana, jadwal, dusun, titik peta, foto) + **dokumentasi progres** (tanggal, persentase, foto). Progres & status (Belum Dimulai/Berjalan/Selesai) = dokumentasi bertanggal terbaru (`PembangunanService`). Publik: `/pembangunan` (ringkasan anggaran, filter tahun/status) dan `/pembangunan/{slug}` (linimasa progres + peta), hanya yang Terbit |
| Peta Desa | — | ✅ (`/admin/peta`, `/admin/peta-kategori`): objek **titik / area / garis** per kategori (warna + ikon), digambar langsung di peta (klik, geser simpul, urungkan, citra satelit Esri sebagai bantuan). Geometri disimpan sebagai GeoJSON dan divalidasi ulang di server. Publik: `/peta` menampilkan kantor desa, objek aktif, dan titik pembangunan dengan legenda yang bisa dinyalakan/dimatikan (`App\Support\PetaDesa`, `assets/js/peta-desa.js`) |
| Lembaga Desa | — | ✅ (`/admin/lembaga`, submenu **Info Desa**): profil lembaga (kode, kategori BPD/LPM/PKK/Karang Taruna/Posyandu/dll., SK pembentukan, kontak, logo dari Media Library), pengurus & anggota diambil dari data penduduk (hanya warga hidup, sekali per lembaga, satu Ketua), izin modul `lembaga` (peran lama mewarisi dari `pemdes`) |
| Buku Inventaris Desa | — | ✅ (`/admin/administrasi/inventaris`, menu **Buku Inventaris Desa**): aset desa per golongan, termasuk tanah kas desa; rekap, rekap PDF, dan kartu PDF per aset. Izin modul `buku_administrasi` |
| Kesehatan | — | ✅ (`/admin/kesehatan`, menu **Kesehatan**): pemantauan balita dari data penduduk (0–60 bulan) — z-skor BB/U, PB-TB/U, BB/PB-TB & status gizi (stunting/wasting/underweight) sesuai Permenkes 2/2020 memakai tabel resmi WHO, koreksi cara ukur ±0,7 cm, grafik pertumbuhan SVG, dasbor prevalensi + tren 12 bulan + rekap per dusun, ekspor Excel; ibu hamil (HPL otomatis, faktor risiko otomatis: usia, KEK, TB < 145 cm, anak ke-4+), sinkron kolom `hamil` penduduk; posyandu = Lembaga kategori Posyandu |
| Laporan | — | ✅ (`/admin/laporan`): rekap + ekspor Excel/PDF |
| Statistik (Indeks Desa) | ✅ list + form | ✅ (`/admin/statistik`) |
| Login & halaman error (403/404/500/503) | ✅ | ✅ (`/masuk`): batas percobaan login, sesi dicabut saat akun/peran dinonaktifkan |
| Pengguna & Hak Akses | ✅ | ✅ (`/admin/pengguna`, `/admin/hak-akses`): matriks izin per modul × aksi (lihat/tambah/ubah/hapus), izin khusus per pengguna |
| Profil Saya | — | ✅ (`/admin/akun`): ubah data akun & kata sandi |
| Pengaturan Sistem | — | ✅ (`/admin/pengaturan`): brand/logo, regional, keamanan login, kontak bantuan, mode pemeliharaan |
| Tema Web | — | ✅ (`/admin/tema`, Pengaturan → Tema Web): koleksi tema (bawaan `resources/themes`, unggahan `.zip` → `storage/app/tema`), pratinjau khusus admin, sesuaikan warna/font/sudut dengan pratinjau langsung, **tema premium berlisensi** (ECDSA, per domain, opsional masa berlaku). Repo hanya berisi tema gratis; sumber tema premium disimpan di luar repo dan dijual sebagai .zip. Penjual: `php artisan tema:kunci` (sekali), `php artisan tema:paket <folder-tema>` (buat & periksa .zip), `php artisan tema:lisensi <tema> <domain> --pembeli= --sampai=`; kunci privat hanya di mesin penjual |
| Notifikasi (lonceng topbar) | ✅ (dummy) | ✅ (`/admin/notifikasi`): diturunkan dari data — permohonan surat, pengaduan baru, kode OTP & verifikasi akun warga, foto KK yang menunggu diinput, pesan warga; sesuai hak akses; "Tandai dibaca" per pengguna |
| Halaman informasi footer | — | ✅ `/admin/privasi`, `/admin/ketentuan`, `/admin/bantuan` (panduan modul sesuai hak akses + FAQ) |

Hak akses: setiap route di balik login melewati middleware `izin` dan **wajib** terpetakan
di `App\Support\PetaIzin` (route baru tanpa peta ditolak 403; `PetaIzinTest` memeriksanya).
Halaman yang cukup login saja masuk `PetaIzin::UMUM`; route yang dipakai beberapa modul (pencarian
penduduk) masuk `PetaIzin::SALAH_SATU`.

Pengaman lain:

- Hanya Super Admin yang bisa membuat atau mengubah akun Super Admin.
- Staf lain tidak bisa memberi izin, atau mengelola akun dan peran, yang izinnya melebihi miliknya.
- Teks berawalan `=` di ekspor Excel ditulis sebagai teks, bukan rumus (`App\Support\NilaiExcelAman`).
- Berkas dari warga (Dokumen dan foto KK) disimpan privat di `storage/app/private`.

Semua form simpan memakai popup konfirmasi & popup error (`SD.formGuard`).
Menu sidebar yang halamannya belum dibangun di Laravel bertanda **"Segera"**.

## Layanan Mandiri (akun warga)

Akun warga memakai guard `warga`, terpisah dari akun admin. `/layanan-mandiri` mengarah ke halaman
masuk (yang sudah masuk: ke beranda akunnya). Katalog surat `/layanan-mandiri/surat` bisa dilihat
tanpa login.

### Pendaftaran

```
1. NIK
2. Data diri: No. KK, nama sesuai KTP, tempat & tanggal lahir, no. HP, email,
   pengiriman OTP (WhatsApp atau email), PIN 6 digit, persetujuan UU PDP
3. Data dicocokkan dengan Data Penduduk SEBELUM OTP dibuat
   ├─ cocok       → OTP → akun Aktif
   ├─ tidak cocok → pop-up "Data tidak cocok"; pada percobaan ke-3 muncul "Ajukan Verifikasi"
   │                → Menunggu Verifikasi (tanpa OTP) → petugas menyetujui atau menolak
   └─ belum ada   → pop-up kirim foto KK + no. HP → petugas menginput data
                    → petugas mengabari warga → warga mendaftar ulang
```

- **Cocok** berarti NIK, No. KK, nama, tempat lahir, dan tanggal lahir sama, dan penduduknya
  berstatus hidup. No. HP tidak ikut dicocokkan. Nama dan tempat lahir dibandingkan tanpa
  memandang huruf besar/kecil, spasi, dan tanda baca.
- **Belum ada** berarti NIK dan No. KK tidak tercatat, serta tidak ada penduduk dengan nama dan
  tanggal lahir tersebut.
- Syarat umur: 17 tahun ke atas, atau sudah menikah. Satu penduduk hanya punya satu akun.
- Bila data desa berubah setelah OTP dibuat, akun menjadi *Menunggu Verifikasi* dan warga
  mengajukan verifikasi dari halaman status akunnya.
- Pendaftaran yang ditolak boleh diulang.
- **Keterbatasan:** semua data yang dicocokkan tercetak di KTP/KK, sehingga pemegang fotokopinya
  masih bisa mendaftar memakai no. HP sendiri.

### Masuk & PIN

- Masuk di `/layanan-mandiri/masuk` (foto = gambar hero dari Pengaturan Web) dengan NIK + PIN
  6 digit angka. Lupa PIN lewat OTP.
- PIN yang mudah ditebak ditolak (`WargaAkun::pinLemah`: berulang/berurutan, tanggal lahir di NIK,
  potongan NIK atau no. HP).
- Akun lama dengan sandi format lama tetap bisa masuk, lalu diminta mengganti ke PIN.
- Keluar otomatis setelah 15 menit tanpa aktivitas.
- Warga yang *Menunggu Verifikasi* atau *Ditolak* tetap bisa masuk, hanya untuk melihat status akunnya.

### Panel warga

| Menu | Isi |
|---|---|
| Beranda | Sapaan, permohonan terakhir beserta tahapnya, menu layanan, draf, pesan terbaru |
| Surat (`surat-saya`) | Tombol Ajukan; tab **Permohonan** (status, tahap, catatan, batal) dan **Arsip** (surat selesai atas nama pemilik akun, termasuk yang dibuat di kantor, dan yang diajukan akun ini untuk anggota KK; lihat di halaman yang sama atau unduh PDF) |
| Dokumen | Unggah KTP/KK/berkas lain (pilih file atau kamera, jenis dicek dari isinya); opsi berlaku untuk anggota satu KK; dilampirkan ke permohonan yang *Diperiksa*/*Belum Lengkap* bila petugas memintanya |
| Biodata | Kartu bergaya E-KTP, Kartu Keluarga (NIK anggota lain disamarkan, cetak & unduh PDF), Ajukan Koreksi ke Pengaduan |
| Pesan | Tab Masuk (dengan lencana belum dibaca) dan Terkirim; tulis dan balas pesan ke petugas (maks. 20 pesan baru sehari), ditambah kabar otomatis status permohonan & tanggapan pengaduan |
| Pengaturan | Ringkasan profil dan ganti PIN (PIN lama wajib, 5× salah dikunci 15 menit, perangkat lain otomatis keluar) |

Profil akun di sidebar menautkan ke Pengaturan. Warga hanya bisa mengunggah berkas di dua tempat:
menu Dokumen dan foto KK saat pendaftaran.

**Ajukan surat** terdiri dari dua langkah: pilih jenis surat (keterangan tambahan dan no. HP aktif),
lalu satu halaman isian (pemohon diri sendiri atau anggota KK, kolom sesuai jenis surat, keperluan,
masa berlaku, pernyataan). Draf tersimpan otomatis. Maks. 3 pengajuan aktif dan 5 sehari; hanya bisa
dibatalkan sebelum diproses.

Surat yang diterbitkan petugas langsung masuk arsip dan permohonannya menjadi *Siap Diambil* tanpa
menunggu tanda tangan. Warga mengunduh PDF yang dibuat dari isi surat; PDF unggahan (mis. bertanda
tangan) opsional dan menggantikannya (`PermohonanSurat::bisaDiunduh`, `SuratService::kirimPdf`).
Setelah diunduh, permohonan menjadi *Sudah Diambil*. Estimasi dan biaya diisi di Pengaturan Surat.
Surat juga bisa ditandatangani secara elektronik (TTE Web Desa atau BSrE, dengan passphrase per pejabat)
dari halaman detail Arsip Layanan. PDF surat disimpan privat (`storage/app/private/surat-pdf`) dan hanya
bisa dibuka pengguna yang berizin atau warga pemiliknya. Keasliannya dicek publik di `/verifikasi-surat`.

### Sisi petugas

- **Akun Warga** (`/admin/warga-akun`): menyetujui atau menolak pendaftar yang menunggu verifikasi
  (cocokkan KTP & KK dulu; NIK harus sudah ada di Data Penduduk), meneruskan kode OTP, memblokir akun.
- **Pengajuan input data** (di halaman yang sama): lihat foto KK, input datanya di Data Penduduk,
  tandai *Sudah diinput* (foto KK terhapus), lalu kabari warga lewat WhatsApp.
- **Pesan Warga** (`/admin/pesan-warga`): daftar percakapan (Belum dibaca/Semua, cari nama, NIK, atau
  subjek), buka dan balas; percakapan selalu dimulai warga. Izin modul `pesan_warga` (lihat = baca,
  tambah = balas; peran lihat-saja tidak menandai pesan sebagai dibaca).

### Pengiriman OTP & notifikasi

Lewat kontrak `App\Contracts\PengirimPesan`. Implementasi sekarang **tiruan**
(`PesanLewatPetugas`): tidak ada yang terkirim otomatis, baik WhatsApp maupun email. Kode tampil di
panel admin dan diteruskan petugas. Ganti implementasinya di `AppServiceProvider` untuk memakai
layanan sungguhan.

### Batas percobaan

| Hal | Batas |
|---|---|
| Kode OTP | berlaku 24 jam, hangus setelah 5× salah, minta ulang setelah 60 detik |
| Permintaan OTP | 5 per NIK per hari |
| Isian daftar yang tidak cocok | 5 per NIK per hari |
| Masuk | 5 percobaan per 15 menit |
| Formulir publik | 8 kiriman per menit dan 60 per jam untuk tiap alamat IP |

Tabel: `warga_akun`, `pengajuan_data`, `permohonan_draf`, `dokumen_warga`, `permohonan_lampiran`, `pesan` (utas = pesan pertama + balasan ber-`utas_id`).

## Progres modul Layanan Surat

Rencana lengkap: [`be/docs/rencana-modul-surat.md`](be/docs/rencana-modul-surat.md).

| # | Langkah | Status | Hasil |
|---|---|---|---|
| 0 | Penduduk non-warga (`status_warga` + `WargaScope`) | ✅ | Non-warga di tabel `penduduk`, tombol "Jadikan Warga" |
| 1 | Identitas desa (tabel + halaman) | ✅ | `/admin/identitas-desa` |
| 2 | Jenis surat + editor template TinyMCE | ✅ | `/admin/jenis-surat` (Pengaturan Surat) |
| 3 | Kode isian kustom + mesin `SuratMerge` | ✅ | `/admin/kode-isian`, pratinjau template dgn pemohon contoh. Kode manual punya **bentuk isian** (teks singkat/panjang, angka, tanggal, pilihan + daftar pilihan, contoh isian) yang dipakai form warga & form cetak petugas; tanggal tercetak "5 Januari 2026" |
| 4 | Alur cetak 3 langkah → arsip + cetak/PDF | ✅ | `/admin/surat/cetak` → `/admin/surat/{id}` (+ `/pdf`) |
| 5 | Arsip Layanan (list + filter + stats) + seeder `surat.json` | ✅ | `/admin/surat` (preview/unggah PDF, ekspor, hapus) |
| 6 | Permohonan surat warga | ✅ | `/admin/permohonan-surat` → proses via Cetak Surat (`?permohonan=ID`) |
| 7 | Pengaturan umum (kop surat) + daftar persyaratan | ✅ | `/admin/pengaturan-surat` (kode `[kop_surat]`/`[footer_surat]`), `/admin/persyaratan-surat` |
| 8 | Test akhir + verifikasi hidup seluruh modul | ✅ | `ModulSuratE2ETest` — modul Surat **selesai** |

Catatan untuk langkah berikutnya:
- Penanda tangan surat = perangkat **aktif** di Pemerintah Desa pada jabatan berkode
  `KADES`/`SEKDES` (satu pemegang aktif per jabatan). Bila kosong, cadangan dari
  isian kades/sekdes di Identitas Desa.
- Kolom "User" di arsip (`surat.user_id`) terisi otomatis dengan pengguna yang menerbitkan surat.
- Permohonan dicatat operator (`permohonan_surat.sumber` = `Operator`) atau diajukan warga dari akun
  Layanan Mandiri (`Online`); keduanya masuk ke daftar yang sama.
- Arsip hasil impor tanpa template (mis. "Surat Keterangan Belum Menikah") tidak punya
  `isi_html` → PDF hanya tersedia setelah operator mengunggah PDF bertanda tangan.

`Referensi` (lookup agama, pendidikan, SHDK, dsb.) sudah tersedia di backend
(model + seeder dari `referensi.json`).

## Struktur repo

Panduan untuk pengembang backend (perintah, susunan kode, hal yang perlu diperhatikan):
[`be/README.md`](be/README.md).

```
smart-desa/
├── *.html                  # halaman prototipe (list, form, detail per modul)
├── assets/
│   ├── css/style.css       # design system (token + komponen, section bernomor)
│   ├── js/                 # layout.js (shared) + JS UX per halaman
│   └── data/*.json         # data dummy per modul = bahan seeder BE
├── be/                     # aplikasi Laravel (composer project terpisah)
│   ├── app/                # Models, Http/Controllers, Requests
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/        # + seeders/data/*.json (salinan dari assets/data)
│   ├── resources/views/    # layouts/app.blade.php + view per modul
│   └── routes/web.php
└── .claude/skills/         # panduan scaffold modul FE (modul-opensid) & BE (be-opensid)
```

## Konvensi kontribusi

- Teks antarmuka & pesan validasi **Bahasa Indonesia**; warna utama hijau `#198754`.
- Field/kolom/query-string **snake_case**; NIK & No. KK 16 digit; tanggal ISO `YYYY-MM-DD`.
- Filter, sort, dan pagination selalu **server-side** (query string dari form GET).
- Modul FE baru di-scaffold mengikuti `.claude/skills/modul-opensid`;
  lapisan backend mengikuti `.claude/skills/be-opensid` (satu pola untuk semua modul:
  migration → model + `scopeFilter` → FormRequest → resource controller → Blade).
- Peristiwa multi-tabel wajib `DB::transaction()`; penomoran surat pakai `lockForUpdate()`.

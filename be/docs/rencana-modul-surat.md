# Rencana: Modul Surat (Template + Kode Isian + TinyMCE)

> Status: **SELESAI 2026-12-13** (langkah 0–8). Pekerjaan lanjutan: layanan mandiri warga
> (butuh modul login), penanda tangan dari tabel `pemerintah_desa`.
> Modul terbesar sejauh ini — sub-sistem dengan mesin mail-merge. Dikerjakan penuh
> (9 halaman) mengikuti sekuens internal di bawah.

## Inti yang diminta user

Sistem **template surat** dengan **kode isian yang bisa dikustom**, digabung lewat
**TinyMCE**. Alurnya (pola OpenSID): admin menyusun template per jenis surat berisi
placeholder `[kode]`; saat menerbitkan surat, `[kode]` di-*replace* dengan data nyata
(mail-merge) lalu diedit/pratinjau/cetak di TinyMCE.

## Peta halaman FE → rencana BE

| FE HTML | Fungsi | Rencana BE |
|---|---|---|
| `surat.html` | Arsip Layanan Surat (surat terbit) | `surat.index` (list arsip) |
| `surat-cetak.html` | Pilih jenis surat (cetak, langkah 1/3) | `surat.cetak` (pilih jenis) |
| `surat-cetak-form.html` | Isi no surat + pemohon + ttd (2/3) | `surat.cetak.form` |
| `surat-cetak-editor.html` | TinyMCE + kode isian, pratinjau/cetak (3/3) | `surat.cetak.editor` |
| `surat-permohonan.html` | Permohonan surat dari warga | `permohonan-surat.index` |
| `surat-form.html` | Form permohonan (create/edit) | `permohonan-surat.{create,edit}` |
| `surat-pengaturan.html` | Master jenis surat + template | `jenis-surat.index` (+ template) |
| `surat-pengaturan-umum.html` | Pengaturan umum (kop surat, TinyMCE) | `surat.pengaturan-umum` |
| `surat-persyaratan.html` | Daftar persyaratan per jenis | bagian dari `jenis-surat` |

## Mesin Kode Isian (jantung modul)

Daftar kode dari `surat-cetak-editor.js` (16 kode sistem):
`logo, nama_desa, sebutan_desa, nama_kecamatan, nama_kabupaten, alamat_desa,
kode_pos, nama_kades, jabatan_kades, nomor_surat, tanggal_surat, nama_pemohon,
nik_pemohon, keperluan, kode_desa, kode_surat`.

TinyMCE menyisipkan `[kode]` via menu "Kode Isian". Saat terbit/simpan, server
me-*resolve* tiap `[kode]` → nilai. **Rancangan mesin (server-side, `SuratMerge`)**:

1. **Registry kode isian** = peta `kode → resolver`. Tiga sumber nilai:
   - **Identitas desa** (dari tabel identitas_desa/JSON): nama_desa, nama_kecamatan,
     nama_kabupaten, alamat_desa, kode_pos, kode_desa, logo, sebutan_desa, nama_kades,
     jabatan_kades.
   - **Konteks surat** (saat penerbitan): nomor_surat, tanggal_surat, kode_surat,
     keperluan, penandatangan.
   - **Pemohon (SELALU penduduk_id)**: nama_pemohon, nik_pemohon, dan field lain
     (pekerjaan, alamat, dll) via kode `penduduk` → resolve dari relasi `penduduk`.
     Warga & non-warga SAMA-SAMA penduduk (beda `status_warga`), jadi **satu jalur
     merge**. Non-warga cukup datanya seadanya (banyak field boleh kosong).
2. **Kode isian KUSTOM** (permintaan utama user) — tabel `kode_isian`:
   `(kode, label, tipe[penduduk|desa|konstanta|manual], sumber_field, nilai_default)`.
   - `penduduk`: `sumber_field` = kolom penduduk (mis. pekerjaan) → auto dari pemohon.
   - `desa`: `sumber_field` = kolom identitas desa.
   - `konstanta`: nilai tetap (`nilai_default`).
   - `manual`: diisi operator saat cetak (form dinamis).
   Menu "Kode Isian" di TinyMCE di-*fetch* dari endpoint `kode-isian` (sistem + kustom)
   → jadi daftar bisa bertambah tanpa ubah kode.
3. **Resolve** = `preg_replace_callback('/\[([a-z0-9_.]+)\]/', ...)` pada HTML template,
   ganti tiap kode dgn nilainya (escape HTML utk teks; `logo` → `<img>`).
   Kode tak dikenal → biarkan apa adanya (atau tandai `[?kode]`).

## Rancangan tabel

- **`jenis_surat`** (master, dari surat-pengaturan): `(id, nama, kode_klasifikasi,
  persyaratan[json/text], sumber[bawaan|kustom], template_html LONGTEXT, aktif,
  boleh_non_warga BOOL)`.
  Template = HTML dgn `[kode]`. Seed jenis dari `referensi.jenis_surat` + template awal.
  `boleh_non_warga` = apakah jenis ini boleh diajukan pemohon non-warga (mis. Domisili
  boleh; SKTM/Pengantar KTP hanya warga). Validasi & pilihan jenis di layanan mandiri
  non-warga difilter oleh flag ini.
- **`surat`** (arsip terbit, dari surat.json): `(id, no_surat, jenis_surat_id FK,
  penduduk_id FK (pemohon — warga MAUPUN non-warga, keduanya penduduk; lihat
  "Prasyarat model Penduduk"), nik_pemohon + nama_pemohon snapshot (arsip utuh),
  tanggal, keperluan, penandatangan, status[Selesai|Diproses|Menunggu|Ditolak],
  keterangan, isi_html LONGTEXT [hasil merge])`.
  → **TIDAK ada** `is_warga`/`data_pemohon` JSON lagi — pemohon SELALU `penduduk_id`
  (satu jalur merge). Status warga/non-warga dibaca dari `penduduk.status_warga`.
  Stats "Warga vs Non-warga" di surat.html = join ke `penduduk.status_warga`.
- **`kode_isian`** (registry kustom): lihat di atas.
- **`permohonan_surat`** (permohonan warga MAUPUN non-warga):
  `(id, jenis_surat_id, penduduk_id FK, nik_pemohon, nama_pemohon snapshot,
  tanggal, keperluan, status, keterangan)`.
- **`surat_counter`** (nomor urut per tahun, spt disebут di opensid-flow): penomoran
  `KLASIFIKASI/NNN/DS/TAHUN`, ambil `lockForUpdate()`.
- **Pengaturan umum** (kop surat, dll): tabel single-row atau gabung ke identitas_desa.

## TinyMCE

- CDN sama dgn FE: `tinymce@6.8.5` (self-host CDN, `license_key: 'gpl'`).
- Editor template (pengaturan) & editor cetak (penerbitan) sama-sama pakai menu
  "Kode Isian" yg fetch dari endpoint registry.
- `<textarea name="template_html">` / `name="isi_html"` — TinyMCE auto-sync ke textarea
  saat submit → POST natif ke controller (HAPUS blok "DEMO STATIS" di
  surat-cetak-editor.js saat salin ke BE — lihat jebakan #7 skill).
- Simpan HTML apa adanya (jangan strip). Validasi ringan (nullable string longtext).

## Alur penerbitan (cetak) — 3 langkah

1. `surat/cetak` → pilih jenis surat (grid kartu).
2. `surat/cetak/{jenis}/form` → isi nomor (auto-generate via counter), **pemohon**,
   penandatangan, keperluan → "Lanjut". Pemohon punya **toggle Warga / Non-warga**:
   - **Warga**: autocomplete penduduk (`penduduk.cari`) → `penduduk_id` (kode `penduduk`
     resolve dari relasi).
   - **Non-warga**: form isi manual — nama, NIK (opsional), + field pemohon yang
     dibutuhkan template (server men-scan kode `penduduk` di template jenis itu →
     render input dinamis). Tersimpan ke `data_pemohon` JSON.
   - Ditambah field untuk kode `manual` milik template (mis. `[nama_usaha]`).
3. `surat/cetak/{jenis}/editor?...` → server render template + **resolve kode isian**
   (desa + konteks + pemohon[warga:relasi / non-warga:data_pemohon] + manual) →
   tampil di TinyMCE (sudah terisi, bisa diedit) → Pratinjau/Cetak (browser print
   `@media print .letter-sheet`) / **Unduh PDF** (dompdf) / **Simpan ke Arsip**
   (POST `isi_html` + `is_warga`/`penduduk_id`/`data_pemohon` → tabel `surat`).

## Output cetak/PDF

- **MVP**: cetak browser (spt FE — `.print-sheet` + `@media print` A4). Cepat, WYSIWYG.
- **Opsi lanjut**: generate PDF via dompdf (sudah terpasang) dari `isi_html` untuk
  arsip/unduh. Catatan: dompdf terbatas utk CSS kompleks TinyMCE — perlu template
  CSS sederhana. Rekomendasi: browser-print dulu, PDF menyusul bila perlu.

## Rekomendasi urutan implementasi (bertahap)

**Fase 1 (MVP inti — nilai terbesar):**
1. `jenis_surat` (migration+model+seeder+CRUD `surat-pengaturan`) + editor template
   TinyMCE dgn kode isian.
2. `kode_isian` registry (sistem + kustom) + endpoint fetch + `SuratMerge` engine.
3. Alur cetak 3 langkah → render + resolve → arsip (`surat` table) → browser print.

**Fase 2:** Arsip `surat.index` (list + filter + stats), penomoran counter, permohonan warga.

**Fase 3:** Pengaturan umum (kop surat), daftar persyaratan, ekspor PDF (dompdf), cetak massal.

## KEPUTUSAN (SUDAH DITETAPKAN user, 2026-07-23)

1. **Kode isian kustom** = 3 tipe: **penduduk** (auto tarik kolom penduduk pemohon),
   **desa** (dari identitas desa), **manual** (operator isi saat cetak → field dinamis
   di form cetak). TANPA tipe "konstanta". Tabel `kode_isian.tipe ENUM[penduduk,desa,manual]`
   (+ kode sistem bawaan yg selalu ada).
2. **Output = KEDUANYA**: browser print (`@media print` A4) DAN unduh PDF (dompdf).
   Konsekuensi: `isi_html` hasil merge dipakai dua jalur — pastikan ada CSS cetak
   sederhana yg aman untuk dompdf (hindari fitur CSS yg tak didukung dompdf).
3. **Cakupan = SEMUA sekaligus** (9 halaman): jenis+template, kode isian, alur cetak,
   arsip, permohonan warga, pengaturan umum (kop), persyaratan. Modul penuh.
4. **Template awal = 3-4 contoh**: Domisili, SKTM, Usaha, Pengantar KTP — lengkap
   dgn kode isian terpasang, siap dites.
5. **Non-warga = penduduk ber-`status_warga='non_warga'`** (ditetapkan 2026-07-24):
   non-warga MASUK tabel penduduk juga (posisi setara warga), dibedakan kolom
   `status_warga`. Pemohon surat selalu `penduduk_id` (satu jalur). Transisi
   "pindah jadi warga" = cukup UPDATE `status_warga` (+ Pindah Masuk). Lihat
   "Prasyarat: perubahan model Penduduk".

## PRASYARAT: perubahan model Penduduk (dikerjakan SEBELUM modul surat)

> **Status: SELESAI (2026-12-06).** Catatan implementasi yang berbeda dari rencana:
> - Label dusun non-warga = `LUAR DESA` (mengikuti simpul wilayah terkunci yang sudah ada).
> - "Jadikan Warga" = tombol di rincian → form ubah dgn jenis Warga terpilih
>   (`?jadikan_warga=1`); saat disimpan otomatis membuat Mutasi Pindah Masuk
>   (asal = alamat_sebelumnya / LUAR DESA). NIK wajib pada transisi ini.
> - Modul KK/Kelahiran/Kematian menolak NIK non-warga (`Penduduk::ruleNikWarga()`).
> - Hapus Mutasi otomatis itu TIDAK mengembalikan status ke non-warga (cukup status_dasar).

Non-warga disimpan di tabel `penduduk` yang sama, hanya beda `status_warga`.
Ini menyentuh model Penduduk (bukan cuma surat), tapi dibuat agar modul lama TIDAK
perlu diubah lewat **global scope**.

- **Kolom baru**: `penduduk.status_warga ENUM['warga','non_warga'] DEFAULT 'warga'`
  (indexed). 48 penduduk existing → otomatis 'warga'. (Satu-satunya perubahan kolom.)
- **Global scope `WargaScope`** di model Penduduk: default hanya `status_warga='warga'`.
  Efek: SEMUA query lama (stats penduduk, KK, wilayah agregat, calon pemilih, relasi
  kelahiran/kematian/mutasi, autocomplete warga) otomatis hanya melihat warga —
  **tanpa ubah satu baris pun** di modul yg sudah jadi. Non-warga tak mencemari
  demografi. (Wajib jalankan ulang seluruh test → pastikan tetap hijau.)
- **List Data Penduduk MENAMPILKAN non-warga** (permintaan user): `penduduk.index`
  meng-*opt out* scope (`withoutGlobalScope`) + filter baru **`status_warga`**
  (Semua/Warga/Non-warga) → operator bisa lihat & hitung non-warga. Chip stat bisa
  tambah "Non-warga". (Stats demografi tetap warga-only via scope; list = semua.)
- **Dusun "Luar Desa" sebagai penanda/filter** (ide user): non-warga tak punya
  dusun/RT desa. Accessor `getDusunAttribute` mengembalikan **"Luar Desa"** bila
  `status_warga='non_warga'` (tanpa kolom dusun baru; `wilayah_id` boleh NULL).
  Filter dusun di list penduduk tambah opsi **"Luar Desa"** → memetakan ke
  `status_warga='non_warga'`. Jadi model filter tetap berbasis dusun spt sekarang,
  dan "Luar Desa" ⟺ non-warga.
- **Form Penduduk — mode Non-warga (mandatory dilonggarkan)**: toggle "Jenis: Warga /
  Non-warga". Bila **Non-warga**, wajib CUKUP `nama` (+ `nik` opsional, 16 digit bila
  diisi); RW/RT/alamat/agama/tanggal_lahir/dusun **TIDAK wajib** (dusun auto "Luar Desa",
  wilayah_id null). Validasi `PendudukRequest` bercabang pada `status_warga`.
- **Autocomplete surat**: picker **warga** pakai scope (warga saja); picker **non-warga**
  buka scope + filter `status_warga='non_warga'`. Endpoint `penduduk.cari` tambah param
  `status_warga`.
- **Transisi non-warga → warga** ("Jadikan Warga"): set `status_warga='warga'` +
  tetapkan KK/dusun/wilayah + catat **Pindah Masuk** (modul Mutasi). Data & riwayat utuh.

### Implikasi "isian manual" (tipe kode kustom baru)
- Tiap `jenis_surat` bisa punya beberapa kode isian bertipe `manual` (mis. `[nama_usaha]`).
- Di **form cetak langkah 2**, server men-scan template jenis itu → temukan kode `manual`
  → render **input dinamis** per kode. Nilai yg diisi operator masuk ke konteks merge.
- Perlu tabel penghubung mana kode manual milik jenis mana, ATAU deteksi otomatis dari
  isi template (`preg_match_all` kode yg terdaftar bertipe manual). Rekomendasi: deteksi
  otomatis dari template (lebih sederhana, tak perlu tabel pivot).

### Pemohon di modul surat (validasi & merge — SATU jalur)
- Pemohon SELALU `penduduk_id` (warga & non-warga sama-sama penduduk). Merge kode
  `[nama_pemohon]`, `[pekerjaan]`, `[alamat]`, dst. baca dari relasi penduduk — TANPA
  cabang warga/non-warga di engine. Non-warga cukup datanya seadanya.
- **Validasi cetak/permohonan**: `penduduk_id`/`nik` wajib ada di penduduk (buka scope
  agar non-warga ikut valid). Snapshot `nama_pemohon`+`nik_pemohon` disimpan di arsip.
- **`boleh_non_warga`**: bila jenis surat `false`, pemohon harus `status_warga='warga'`
  (validasi tolak non-warga). Layanan mandiri non-warga hanya lihat jenis `true`.

### Definisi warga vs non-warga (FINAL 2026-07-24)
- **Warga & non-warga sama-sama di tabel `penduduk`**, dibedakan `status_warga`
  (`warga`/`non_warga`). Non-warga muncul di list penduduk (opt-out scope) + terhitung,
  tapi TIDAK di demografi (global scope warga-only). Dusun non-warga = "Luar Desa".
- **`status_penduduk`** (Tetap/Tidak Tetap) = ketetapan domisili, BEDA dari `status_warga`.
- **Pindah jadi warga** = update `status_warga` + Pindah Masuk (data sudah ada).

### Layanan mandiri (self-service) — arah ke depan
> **2026-12-22**: login warga selesai (`/layanan-mandiri`, NIK/no. HP + kata sandi, tabel
> `warga_akun` terpisah dari `users`; aktivasi lewat OTP). Ajukan (dengan draf), pantau, dan batalkan
> surat dari akun juga selesai (`WebMandiriSuratController`). Warga tidak mengunggah berkas.
> **2026-12-23**: warga mengunduh sendiri PDF bertanda tangan yang diunggah petugas dari Permohonan Surat.
> **2026-12-23**: form pengajuan jadi satu halaman; kolom per jenis surat = kode isian manual di template, bentuknya (`kode_isian.jenis_input`, `pilihan`, `petunjuk`) diatur petugas di Kode Isian.
- **Warga**: login akun tertaut (`users.penduduk_id`), hanya penduduk `status_dasar='hidup'`
  & `status_warga='warga'`. Ajukan/cetak surat sendiri (pemohon = dirinya).
- **Non-warga**: form publik/mandiri; jenis surat DIFILTER `boleh_non_warga=true`; data
  pemohon dibuat sbg penduduk `status_warga='non_warga'`.
- (Auth & akun = modul Pengguna/Login; disiapkan tapi di luar modul surat.)

## Urutan implementasi (semua dikerjakan; sekuens internal biar aman)

0. ✅ **SELESAI 2026-12-06** — **Perubahan model Penduduk** (prasyarat, lihat bagian di atas): kolom `status_warga`
   + global scope `WargaScope` + list penduduk opt-out & filter status/"Luar Desa" +
   accessor dusun "Luar Desa" + mode Non-warga di form (mandatory dilonggarkan) +
   param `status_warga` di `penduduk.cari` + aksi "Jadikan Warga". **Jalankan ulang
   SELURUH test suite** → pastikan modul lama tetap hijau (scope tidak merusak).
1. ✅ **SELESAI 2026-12-06** — `identitas_desa` (tabel + seeder + halaman pengaturan
   `identitas-desa`; baca via `IdentitasDesa::ambil()`) (belum ada tabelnya — dibutuhkan kode isian `desa`; saat ini masih
   baca JSON). Buat tabel + seeder dari identitas-desa.json dulu.
2. ✅ **SELESAI 2026-12-06** — `jenis_surat` + template (CRUD `jenis-surat`, halaman
   `jenis-surat.template` dgn TinyMCE 6 CDN + menu "Kode Isian" + panel kode terpakai).
   Sumber Sistem = hanya-baca (403 ubah/hapus/template; Duplikat → Kustom nonaktif).
   Daftar kode sementara = konstanta `App\Support\KodeIsian::SISTEM` (langkah 3 → tabel).
   Seeder: 12 jenis dari surat-jenis.json + 4 template contoh (`seeders/data/template-surat/`).
   Menu sidebar grup baru "Layanan Surat" (menggantikan "Administrasi").
3. ✅ **SELESAI 2026-12-06** — `kode_isian` (tabel kustom: tipe penduduk|desa|manual,
   `sumber_field` dari whitelist `KodeIsian::SUMBER_*`) + `App\Support\KodeIsianRegistry`
   (sistem + kustom, `untukEditor()`, `kodeDalam()`, `manualDalam()` → input dinamis
   form cetak langkah 4) + `App\Support\SuratMerge::gabung($html, $konteks)` +
   endpoint `kode-isian.daftar` (JSON) + halaman `kode-isian.index` (CRUD modal) +
   pratinjau template dgn pemohon contoh (`jenis-surat.pratinjau`).
   Aturan merge: teks di-escape, kosong → "-", konteks tak diberikan / kode tak
   dikenal → `[kode]` dibiarkan. Seeder: 3 kode manual Surat Usaha + 2 contoh.
4. ✅ **SELESAI 2026-12-06** — Alur cetak 3 langkah `cetak-surat.*`
   (index pilih jenis aktif+bertemplate → form: nomor/tanggal/pemohon/keperluan/ttd +
   input dinamis kode manual → draf di session `cetak_surat.{jenis}` → editor TinyMCE
   berisi hasil SuratMerge → terbit) → tabel `surat` + `surat_counter` (SuratService,
   lockForUpdate) → `surat.show` (cetak browser) + `surat.pdf` (dompdf, Helvetica).
   Catatan implementasi:
   - Nomor `KLASIFIKASI/NNN/DS/TAHUN`, NNN urut per TAHUN lintas jenis (bisa diubah
     operator; bentrok ditolak di form & saat terbit → kembali ke form).
   - Pemohon = `penduduk_id` (autocomplete `data-value-field="id"`; non-warga tanpa NIK
     ikut via `tanpa_nik=1` hanya bila `boleh_non_warga`).
   - Penanda tangan sementara dari Identitas Desa (kades / sekdes) — ganti ke
     `pemerintah_desa` saat modul itu dibangun.
   - Seeder arsip dari surat.json → langkah 5.
5. ✅ **SELESAI 2026-12-13** — Arsip `surat.index` (list + filter tahun/bulan/jenis/dusun
   + cari + urut, chip stats, modal statistik per jenis, preview PDF di iframe, unggah PDF
   bertanda tangan `file_pdf` (menggantikan PDF generate), ekspor Excel/PDF/cetak daftar,
   hapus). Kolom baru `surat.user_id` + `file_pdf`. `SuratSeeder` dari surat.json
   (peta nama jenis, merge isi bila bertemplate, sinkron `surat_counter`).
   Hapus arsip tidak memundurkan counter.
6. ✅ **SELESAI 2026-12-13** — Permohonan `permohonan-surat.*` (list + chip stats per status
   + filter/cari/urut, form tambah/ubah oleh operator, pil aksi per status, menu ⋮:
   belum lengkap/periksa lagi/batalkan [catatan wajib]/hapus). Proses = pil "Sedang
   Diperiksa" → `cetak-surat.form?permohonan=ID` (pemohon+keperluan terisi) → terbit →
   permohonan Menunggu Tandatangan + `surat_id` (SuratService, lockForUpdate) → Siap
   Diambil → Sudah Diambil. Ubah/hapus hanya sebelum diproses (hapus juga saat Dibatalkan).
   Seeder: NIK luar → penduduk non-warga; JSON FE ditambah kolom `catatan`.
   Pengajuan oleh warga: `/layanan-mandiri/surat` (2026-12-22).
7. ✅ **SELESAI 2026-12-13** — Pengaturan umum `pengaturan-surat.*` (tab Header/Footer,
   TinyMCE + menu Kode Isian + Salin Template/Kembalikan Standar; tabel satu baris
   `pengaturan_surat`). Kop/footer dipakai lewat kode isian baru `[kop_surat]` /
   `[footer_surat]` (SuratMerge menyisipkan template + min-height sebelum merge) →
   template bawaan tidak lagi menyalin kop. Daftar persyaratan `persyaratan-surat.*`
   (`syarat_surat` + pivot `jenis_surat_syarat`, modal tambah/ubah, hapus) + checklist
   persyaratan di form permohonan sesuai jenis terpilih.
   Catatan: template di surat-pengaturan-umum.json FE memakai kode gaya OpenSID
   ([SEbutan_kabupaten] dst.) → seeder memakai template standar BE, hanya tinggi dari JSON.
8. ✅ **SELESAI 2026-12-13** — `ModulSuratE2ETest` di atas DatabaseSeeder lengkap: semua
   template bawaan ter-merge tanpa `[kode]` tersisa, PDF ter-generate (`%PDF`), lembar cetak
   = isi arsip = sumber PDF, perubahan kop hanya berlaku utk surat berikutnya, alur
   permohonan→cetak→terbit→diambil, semua halaman 200 + submenu tanpa `href="#"`/`.html`,
   kegagalan sistem (permohonan/persyaratan/pengaturan) → flash `gagal` + rollback.
   Verifikasi hidup: migrate:fresh --seed, curl semua route, cek visual surat terbit.
   **Modul Surat SELESAI.**

## Risiko / catatan

- **Keamanan HTML template** — HTML dari TinyMCE disimpan & dirender; risiko XSS bila
  template dibuat non-admin. Karena admin-only + di-print, risiko rendah, tapi sanitize
  saat render publik bila ada.
- **Global scope `WargaScope` bisa "membocori" ke tempat tak terduga** — beberapa query
  mungkin JUSTRU perlu non-warga (mis. arsip surat non-warga, unique NIK cek). Audit tiap
  `Penduduk::` saat implementasi langkah 0; buka scope eksplisit di tempat yg butuh
  (`withoutGlobalScope`). Jalankan ulang seluruh test tiap perubahan.
- **NIK unik lintas warga/non-warga** — non-warga tetap punya NIK; unique `nik` mencegah
  satu orang dobel. Saat "Jadikan Warga", record sama dipertahankan (tak ada duplikat).
- **Kode isian tak lengkap** — jika template pakai `[kode]` yg tak ada di registry,
  tampilkan apa adanya + peringatan; jangan error.
- **Aset FE** — banyak `surat-*.js` (cetak-editor, pengaturan, dll) perlu disalin +
  hapus blok DEMO; `diff` FE↔BE tiap file (jebakan #8).
- **TinyMCE di dalam modal/print** — pastikan z-index & sinkron textarea sebelum submit.

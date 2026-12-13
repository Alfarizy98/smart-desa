# Skema DB — diturunkan dari assets/data/*.json FE

Kolom snake_case JSON = kolom tabel. Di bawah hanya dicatat PERBEDAAN terhadap JSON:
FK pengganti denormalisasi, kolom turunan yang dihapus, index, dan tipe penting.
Semua tabel: `id` BIGINT PK, `timestamps`; tanggal `DATE` (ISO), uang/nilai `DECIMAL`.

## referensi
`(id, kategori, kode?, nama, urutan?)` — isi dari `referensi.json` (24 kategori:
agama, pendidikan, pekerjaan, status_kawin, shdk, status_penduduk, status_dasar,
golongan_darah, kewarganegaraan, jenis_surat, penandatangan, status_surat,
jenis_mutasi, alasan_mutasi, cacat, sakit_menahun, cara_kb, ktp_el, asuransi,
jenis_kelahiran, tempat_dilahirkan, penolong_kelahiran, suku, dusun*).
Unique `(kategori, nama)`.
*dusun dipakai untuk seeding `wilayah`, setelah itu sumber kebenaran = tabel wilayah.

## wilayah  (dari wilayah-dusun/rw/rt.json — self-referencing)
`(id, level ENUM[dusun,rw,rt], nama, parent_id FK→wilayah, ketua_id FK→penduduk NULL,
urutan, locked BOOL)` — baris "LUAR DESA" `locked=true`.
Kolom `kk, jumlah, laki, perempuan` di JSON = **agregat, JANGAN dibuat kolom**.
Index `(level, parent_id)`.

## penduduk  (48 record — pusat, 60 field paritas OpenSID)
Sudah termasuk field OpenSID: `tag_id_card, ktp_el, suku, waktu_lahir,
jenis_kelahiran, tempat_dilahirkan, penolong_kelahiran, berat_lahir DECIMAL(4,1),
panjang_lahir SMALLINT, tanggal_cerai, negara_asal, tanggal_akhir_paspor,
tanggal_akhir_kitas, hamil, jenis_asuransi, no_asuransi, bpjs_ketenagakerjaan,
telegram, foto`. Semua kolom `penduduk.json` KECUALI:
- `umur` → HAPUS (hitung dari `tanggal_lahir`, accessor/Carbon).
- `dusun, rw, rt` → ganti `wilayah_id` FK→wilayah(level=rt).
- `no_kk`, `kepala_keluarga` → ganti `keluarga_id` FK→keluarga (nullable saat seeding
  tahap penduduk; diisi saat seeding keluarga).
- `nik_ayah/nama_ayah, nik_ibu/nama_ibu` → PERTAHANKAN (snapshot, ortu bisa non-warga)
  + tambah `ayah_id, ibu_id` FK→penduduk NULL.
- Tambah: `foto` NULL, `status_dasar` default 'hidup'.
- **`status_warga` ENUM['warga','non_warga'] default 'warga'** (indexed) — non-warga
  (orang luar desa, mis. pemohon surat) ada di tabel yang SAMA. Non-warga: `wilayah_id`
  NULL, dusun tampil `LUAR DESA`, `jenis_kelamin`/`agama` boleh NULL. Global scope
  `WargaScope` → query default warga saja (lihat konvensi-laravel.md "Warga vs non-warga").
Unique `nik` (lintas warga/non-warga). Index: `keluarga_id, wilayah_id, status_dasar, jenis_kelamin, status_warga`.
Enum-like (agama, pendidikan_kk, pekerjaan, status_kawin, shdk, dst) → VARCHAR +
validasi `Rule::exists('referensi',...)` (bukan ENUM MySQL, agar mudah tambah nilai).

## keluarga  (dari kartu-keluarga.json)
`(id, no_kk UNIQUE 16, wilayah_id FK, alamat, kelas_sosial, tanggal_terbit, status)`.
- `nik_kepala, kepala_keluarga, jenis_kelamin_kepala, jumlah_anggota` → HAPUS
  (turunan: anggota ber-`shdk='Kepala Keluarga'`; hitung via relasi/withCount).
- `anggota[]` di JSON → BUKAN tabel; anggota = `penduduk.keluarga_id` + `penduduk.shdk`.
  Saat seeding: set `keluarga_id` penduduk dari `anggota[].nik`.

## log_penduduk  (baru — tidak ada di JSON, WAJIB dibuat)
`(id, penduduk_id FK, peristiwa ENUM[lahir,mati,pindah_keluar,pindah_masuk,hilang,
ubah_data], tanggal, ref_type?, ref_id?, keterangan, user_id FK→users)`.
Index `(penduduk_id, peristiwa, tanggal)`.

## kelahiran  (14 record)
Kolom JSON, dengan: `nik_anak/nama_anak` → `anak_id` FK→penduduk (bayi dibuat saat
peristiwa; saat seeding, lookup nik_anak). `nik_ayah/nama_ayah, nik_ibu/nama_ibu` →
snapshot + `ayah_id, ibu_id` FK NULL. `dusun` → via wilayah bayi (hapus kolom).
`berat_kg` DECIMAL(4,1), `panjang_cm` SMALLINT, `jam_lahir` TIME.

## kematian  (12 record)
`penduduk_id` FK (dari `nik`); snapshot `nama, nik` PERTAHANKAN (baris historis bisa
merujuk penduduk lama). `tempat_lahir, tanggal_lahir, jenis_kelamin, umur, dusun` →
HAPUS (ambil dari relasi; umur saat wafat = hitung `tanggal_mati - tanggal_lahir`).
Kolom: `no_surat, tanggal_mati, sebab, tempat_mati, penyebab_detail, pelapor, status`.

## mutasi  (10 record)
`penduduk_id` FK NULL (Pindah Masuk bisa dibuat sebelum penduduk ter-record →
Service mengisi setelah insert penduduk). Kolom: `jenis_mutasi, tanggal, asal,
tujuan, alasan, no_surat, keterangan, status` + snapshot `nik, nama`.
`dusun, jenis_kelamin` → dari relasi.

## surat  (18 record — surat.json, `SuratSeeder`)
✅ SUDAH ADA. `(id, jenis_surat_id FK NULL nullOnDelete, nama_surat snapshot, no_surat NULL
UNIQUE, tahun, nomor_urut [UNIQUE tahun+nomor_urut], penduduk_id FK NULL (warga/non-warga),
nik_pemohon + nama_pemohon snapshot, tanggal, keperluan, penandatangan, jabatan_penandatangan,
status enum Menunggu|Diproses|Selesai|Ditolak, keterangan, isian_manual JSON, isi_html LONGTEXT NULL,
user_id FK users NULL (operator penerbit), file_pdf NULL (PDF bertanda tangan yg diunggah))`.
Seeder memetakan nama jenis surat.json → surat-jenis.json (tak berpadanan → jenis_surat_id NULL),
merge isi_html bila jenis bertemplate, lalu sinkron `surat_counter` ke MAX(nomor_urut) per tahun.
Hapus arsip TIDAK memundurkan counter.
`surat_counter (tahun PK, nomor_terakhir)`. Terbit HANYA lewat `SuratService::terbitkan()`
(transaction + lockForUpdate counter). Relasi `penduduk()` tanpa WargaScope.

## permohonan_surat  (10 record — surat-permohonan.json, `PermohonanSuratSeeder`)
✅ SUDAH ADA. `(id, no_antrean UNIQUE NULL [A-NNN], jenis_surat_id FK NULL, nama_surat snapshot,
penduduk_id FK NULL (warga/non-warga), nik_pemohon + nama_pemohon snapshot, no_hp, keperluan,
tanggal_kirim, status enum Belum Lengkap|Sedang Diperiksa|Menunggu Tandatangan|Siap Diambil|
Sudah Diambil|Dibatalkan, catatan (alasan belum lengkap/batal), surat_id FK surat NULL)`.
Transisi = `PermohonanSurat::TRANSISI`; Sedang Diperiksa → Menunggu Tandatangan HANYA lewat
`SuratService::terbitkan()` (draf cetak membawa `permohonan_id`, permohonan di-lockForUpdate,
set surat_id). Seeder: NIK tak dikenal → dibuat penduduk non-warga.

## pengaturan_surat  (1 baris — `PengaturanSurat::ambil()`, di-cache)
✅ SUDAH ADA. `(tinggi_header_cm, template_header, tinggi_footer_cm, template_footer)`.
Template standar = `resources/surat/kop-standar.html` & `footer-standar.html`. Disisipkan ke
surat lewat kode isian `[kop_surat]` / `[footer_surat]` (SuratMerge, sebelum merge kode lain).
Template jenis surat seeder TIDAK menyalin kop lagi — memakai kedua kode ini.

## syarat_surat + jenis_surat_syarat  (8 record — surat-persyaratan.json)
✅ SUDAH ADA. `syarat_surat (kode UNIQUE PS-NN, nama, keterangan, wajib, aktif)` +
pivot `jenis_surat_syarat (jenis_surat_id, syarat_surat_id)` cascade. Relasi
`JenisSurat::syarat()`. Ditampilkan sbg checklist di form permohonan.

## jenis_surat  (12 record — surat-jenis.json)
✅ SUDAH ADA. `(id, nama UNIQUE, kode_klasifikasi, lampiran JSON array, masa_berlaku NULL
('-' di JSON = NULL), sumber enum Sistem|Kustom, aktif, favorit, boleh_non_warga,
template_html LONGTEXT NULL)`. Sistem = hanya-baca (403); ubah via Duplikat → Kustom.
Template memakai kode `[kode]` (daftar: `App\Support\KodeIsian`). Stats pakai alias
`jml_*` (lihat jebakan 17).

## kode_isian  (5 record contoh — KodeIsianSeeder)
✅ SUDAH ADA. `(id, kode UNIQUE [a-z][a-z0-9_]*, keterangan, tipe enum penduduk|desa|manual,
sumber_field NULL)`. `sumber_field` WAJIB dari whitelist `KodeIsian::SUMBER_PENDUDUK` /
`SUMBER_DESA` (bukan kolom bebas). Kode sistem TIDAK di tabel — konstanta
`App\Support\KodeIsianRegistry::SISTEM`; kode kustom tak boleh bentrok dengannya.
Merge: `App\Support\SuratMerge`.

## jabatan  (12 record — master)
Kolom JSON apa adanya; `jabatan_atasan` (nama) → HAPUS, pakai `jabatan_atasan_id`
self-FK. `jml_pegawai` → HAPUS (withCount dari pemerintah_desa).

## pemerintah_desa  (12 record)
Kolom JSON, dengan: `jabatan` (nama) → `jabatan_id` FK→jabatan;
`nik` → tambah `penduduk_id` FK NULL (perangkat biasanya warga); `pendidikan, agama,
jenis_kelamin, tempat/tanggal_lahir` boleh snapshot (perangkat bisa non-warga).
`atasan_id` self-FK NULL (untuk bagan). `foto` path storage.

## identitas_desa  (single row — pola settings)
✅ SUDAH ADA. Semua field `identitas-desa.json` sebagai kolom, 1 baris (`jenis` =
sebutan desa: Desa/Kelurahan). `logo` = path disk public (`logo-desa/…`).
Baca SELALU lewat `IdentitasDesa::ambil()` (cache, dibuang otomatis saat disimpan) —
jangan baca JSON seeder lagi. Accessor: `sebutan_desa`, `logo_url`.
Halaman: `identitas-desa.edit` / `identitas-desa.update` (GET/PUT, tanpa index).

## users  (baru)
`(id, name, username UNIQUE, password, role ENUM[admin,operator], penduduk_id NULL)`.

## Tanpa tabel (laporan turunan)
`calon-pemilih.json`, agregat `wilayah-*.json` (kk/laki/perempuan), statistik →
query dari penduduk/log (lihat opensid-flow.md §7).

## Urutan migration (karena FK)
`users → referensi → wilayah → keluarga → penduduk → log_penduduk → kelahiran →
kematian → mutasi → surat(+counter) → jabatan → pemerintah_desa → identitas_desa`.
Catatan siklus FK `keluarga ↔ penduduk`: buat `keluarga` dulu TANPA constraint ke
penduduk (tak ada kolom kepala), lalu `penduduk.keluarga_id` FK → aman, tak ada siklus.

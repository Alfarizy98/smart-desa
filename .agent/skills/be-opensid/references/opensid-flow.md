# Flow Domain OpenSID (wajib dipahami sebelum coding)

OpenSID memodelkan desa sebagai: **penduduk** (individu) yang tergabung dalam
**keluarga** (KK), tinggal di **wilayah** berjenjang (dusun → RW → RT), mengalami
**peristiwa** (lahir, mati, pindah, datang), dan dilayani lewat **surat**.
Semua angka statistik/laporan DITURUNKAN dari data ini — tidak pernah diinput manual.

## 1. Penduduk — entitas pusat

- Identitas: `nik` (16 digit, unique), biodata, dokumen, relasi orang tua
  (`nik_ayah/nama_ayah`, `nik_ibu/nama_ibu` — orang tua bisa saja bukan warga desa,
  jadi simpan nik+nama apa adanya, TAMBAH `ayah_id`/`ibu_id` nullable jika warga).
- `status_penduduk`: **Tetap / Tidak Tetap** — jenis kependudukan administratif.
- `status_dasar`: **hidup / mati / pindah / hilang** — kondisi terkini, HANYA boleh
  berubah melalui modul peristiwa (bukan diedit langsung di form penduduk).
- Semua perubahan penting dicatat di **`log_penduduk`**:
  `(penduduk_id, peristiwa[lahir|mati|pindah_keluar|pindah_masuk|hilang|ubah_data],
  tanggal, ref_id peristiwa, keterangan, user_id)`. Log = jejak audit + bahan
  statistik pertumbuhan penduduk.

## 2. Keluarga (KK)

- `no_kk` 16 digit unique; anggota = penduduk dengan `keluarga_id` + `shdk`
  (Status Hubungan Dalam Keluarga: Kepala Keluarga, Suami, Istri, Anak, dst).
- **Aturan**: tepat SATU anggota ber-`shdk` "Kepala Keluarga" per KK aktif.
  `kepala_keluarga`/`nik_kepala`/`jumlah_anggota` di JSON FE = kolom turunan
  (hitung dari relasi, jangan simpan ganda; kalau disimpan, sinkronkan di Service).
- Pecah KK / pindah KK = ubah `keluarga_id` + `shdk` anggota → catat `log_penduduk`
  (peristiwa `ubah_data`).
- KK punya `status` Aktif/Arsip — KK jadi Arsip bila semua anggota mati/pindah.

## 3. Peristiwa kependudukan (modul + efek samping WAJIB)

Setiap peristiwa = **1 insert di tabel modulnya + efek ke penduduk/KK + 1 log**,
semua dalam satu `DB::transaction()`.

### Kelahiran
1. Insert `kelahiran` (data bayi + penolong + orang tua).
2. **Insert penduduk baru** (bayi): `status_dasar=hidup`, `shdk=Anak`,
   `keluarga_id` = KK ibu (default), `nik` boleh sementara/null (belum terbit).
3. `log_penduduk` peristiwa `lahir`.
- Validasi: ibu wajib penduduk terdaftar & `status_dasar=hidup`; tanggal lahir ≤ hari ini.

### Kematian
1. Insert `kematian` (sebab, tempat, pelapor, no_surat).
2. **Update penduduk**: `status_dasar=mati`.
3. `log_penduduk` peristiwa `mati`.
4. Bila almarhum kepala keluarga → KK butuh kepala baru (tandai / minta operator
   memilih pengganti; jangan otomatis menebak).
- Validasi: penduduk `status_dasar=hidup`; `tanggal_mati` ≥ tanggal_lahir, ≤ hari ini.

### Mutasi — HANYA Pindah Masuk & Pindah Keluar
(kelahiran/kematian TIDAK dicatat di mutasi — modulnya sendiri)

**Pindah Keluar**: insert `mutasi(jenis=Pindah Keluar, tujuan, alasan)` →
penduduk `status_dasar=pindah` → log `pindah_keluar`.
Bila seluruh KK pindah → KK `status=Arsip`.

**Pindah Masuk**: insert `mutasi(jenis=Pindah Masuk, asal)` →
**insert penduduk baru** (atau gabung KK yang ada / buat KK baru) → log `pindah_masuk`.

## 4. Wilayah (dusun → RW → RT)

- Satu tabel self-referencing: `wilayah(id, level[dusun|rw|rt], nama, parent_id,
  ketua_id → penduduk)`. Baris khusus "LUAR DESA" terkunci (tidak bisa diedit/dihapus).
- Penduduk menempel ke RT (`wilayah_id`); dusun/rw diturunkan dari parent chain.
  (Di JSON FE `dusun/rw/rt` masih string terpisah — saat seeding, resolve ke `wilayah_id`.)
- Angka KK/L/P per wilayah = **agregat query**, bukan kolom. Invarian: Dusun = Σ RW,
  RW = Σ RT, `jumlah = laki + perempuan`.
- Hapus wilayah DITOLAK bila masih ada penduduk di dalamnya.

## 5. Layanan surat

- Master `jenis_surat` (nama + kode klasifikasi, mis. 470/474.x) — dari referensi.
- Alur status: **Menunggu → Diproses → Selesai / Ditolak** (simpan siapa & kapan).
- **Penomoran**: format `KLASIFIKASI/NNN/DS/TAHUN` (contoh `470/012/DS/2026`),
  `NNN` = counter urut **per tahun** — ambil nomor dalam transaction +
  `lockForUpdate()` agar tidak dobel. Nomor terbit saat surat disetujui/dicetak,
  bukan saat permohonan dibuat.
- Data pemohon di-snapshot dari `penduduk` saat cetak (isi otomatis dari relasi).

## 6. Pemerintah desa & jabatan

- `jabatan` = master self-ref (`jabatan_atasan_id`) + atribut bagan organisasi.
- `pemerintah_desa` (perangkat) ber-relasi ke `jabatan_id`, opsional `penduduk_id`.
  Status Aktif/Nonaktif via tanggal/SK pemberhentian — jangan hapus baris.
- Bagan organisasi dirender dari relasi atasan (`atasan_id`) — data server, bukan statis.

## 7. Laporan turunan (TANPA tabel)

- **Statistik kependudukan**: group-by atribut penduduk `status_dasar=hidup`.
- **Calon pemilih**: penduduk `status_dasar=hidup` DAN (umur ≥ 17 pada tanggal
  pemilihan ATAU `status_kawin` ≠ Belum Kawin) — hitung umur dengan Carbon
  terhadap tanggal pemilihan yang dipilih user.
- **Pertumbuhan penduduk**: hitung dari `log_penduduk` per periode.

## 8. Referensi (lookup)

Tabel `referensi.json` FE → tabel-tabel master kecil (atau satu tabel
`referensi(kategori, kode, nama)`): agama, pendidikan, pekerjaan, status_kawin,
shdk, status_penduduk, status_dasar, golongan_darah, kewarganegaraan, jenis_surat,
penandatangan, status_surat, jenis_mutasi, alasan_mutasi, dusun.
Nilai enum di form WAJIB divalidasi terhadap referensi (`Rule::exists`/`Rule::in`).

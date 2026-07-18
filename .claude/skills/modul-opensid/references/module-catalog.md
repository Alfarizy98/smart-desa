# Katalog Modul OpenSID (acuan field)

Ringkasan modul umum OpenSID + field inti (snake_case) sebagai titik awal skema
`assets/data/<modul>.json`. Sesuaikan/konfirmasi bila kebutuhan desa berbeda.
Modul **Penduduk** sudah selesai (acuan pola).

## 1. Penduduk ✅ (sudah ada — 60 field, paritas OpenSID)
`penduduk.json` — identitas + dokumen + keluarga + pendidikan + alamat + kesehatan/sosial.
Lihat `assets/data/penduduk.json` untuk skema lengkap. Sudah disetarakan dgn OpenSID
(2026-07): + `tag_id_card, ktp_el, suku`, blok kelahiran (`waktu_lahir, jenis_kelahiran,
anak_ke, tempat_dilahirkan, penolong_kelahiran, berat_lahir, panjang_lahir`),
`tanggal_cerai`, dokumen WNA (`negara_asal, tanggal_akhir_paspor/kitas`,
kewarganegaraan + "Dua Kewarganegaraan"), `hamil` (cond: perempuan), asuransi
(`jenis_asuransi, no_asuransi` [rename dr no_bpjs], `bpjs_ketenagakerjaan`),
`telegram, foto`. `status_penduduk` kini hanya Tetap/Tidak Tetap (standar OpenSID).
Form: section baru `sec-kelahiran`; opsi cacat/sakit_menahun/cara_kb/asuransi/ktp_el/
suku/jenis_kelahiran/tempat_dilahirkan/penolong_kelahiran kini ada di `referensi.json`.

## 2. Kartu Keluarga (KK) ✅ (sudah ada)
`kartu-keluarga.json` — data KK + `anggota[]`, diturunkan dari `penduduk.json`.
Field: `id, no_kk, nik_kepala, kepala_keluarga, jenis_kelamin_kepala, jumlah_anggota,
dusun, rw, rt, alamat, kelas_sosial (Prasejahtera/Sejahtera I/II/Mampu), tanggal_terbit,
status (Aktif/Arsip), anggota[] (nik, nama, shdk, jenis_kelamin, tanggal_lahir, umur,
pekerjaan, status_kawin)`. Form punya tabel anggota dinamis (`kartu-keluarga-form.js`:
tambah/hapus baris). Detail modal menampilkan ringkasan KK + tabel anggota.

## 3. Mutasi Penduduk ✅ (sudah ada)
`mutasi.json` (10 record, urut tanggal desc). Jenis HANYA: Pindah Masuk, Pindah Keluar —
kelahiran & kematian TIDAK dicatat di sini (sudah punya modul sendiri, jangan diduplikasi).
Field: `id, jenis_mutasi, nik, nama, jenis_kelamin, tanggal, dusun, asal, tujuan, alasan,
no_surat, keterangan, status (Tercatat/Proses)`. Data nyambung: Pindah Keluar dari penduduk
`status_dasar="pindah"`; Pindah Masuk = warga baru (asal luar desa, tujuan = dusun).
Referensi: `jenis_mutasi` (2 nilai), `alasan_mutasi`. Filter: jenis_mutasi, dusun,
tanggal_dari/tanggal_sampai, status. Badge jenis: Masuk→`is-active`, Keluar→`is-moved`.
Form 3 section (Data Mutasi, Data Penduduk, Perpindahan) pakai `form-ux.js` +
`penduduk-select`; `mutasi-form.js` menampilkan cond-group asal (Masuk) / tujuan
(Keluar) / alasan (keduanya) sesuai jenis.

## 3b. Calon Pemilih ✅ (sudah ada — laporan turunan, TANPA form)
`calon-pemilih.json` = objek `{ tanggal_pemilihan, calon[] }` DITURUNKAN dari
`penduduk.json` (generate ulang bila data penduduk berubah): syarat status_dasar
"hidup" DAN (umur ≥ 17 pada tanggal pemilihan ATAU status_kawin ≠ Belum Kawin).
Field calon[]: `id, nik, tag_id_card (dummy), nama, jenis_kelamin, no_kk, alamat, dusun,
rw, rt, pendidikan_kk, umur_pada_pemilihan, pekerjaan, status_kawin`.
Halaman `calon-pemilih.html` (1 halaman, baca-saja spt wilayah): page-head tombol
Daftar Pemilihan + Cetak/Unduh, filter GET (tanggal_pemilihan menentukan hitung umur,
jenis_kelamin, dusun, status_kawin), heading tengah "DAFTAR CALON PEMILIH UNTUK TANGGAL
PEMILIHAN dd-mm-YYYY", tabel 14 kolom (No·NIK link→penduduk?q=·Tag ID·Nama·L/P·No.KK
link→kartu-keluarga?q=·Alamat·Dusun·RW·RT·Pendidikan KK·Umur pada tgl·Pekerjaan·Kawin).
Tanpa checkbox/bulk/modal/form/JS khusus (hanya layout.js). Di Laravel: query turunan
penduduk + Carbon utk umur, bukan tabel sendiri.

## 4. Kelahiran ✅ (sudah ada)
`kelahiran.json` (14 record). Field: `id, no_akta, nik_anak, nama_anak, jenis_kelamin,
tempat_lahir, tanggal_lahir, jam_lahir, anak_ke, berat_kg, panjang_cm, penolong, nik_ayah,
nama_ayah, nik_ibu, nama_ibu, dusun, status (Tercatat/Proses)`. Orang tua diambil dari
`penduduk.json`. Form 2 section (Data Anak, Orang Tua).

## 5. Kematian ✅ (sudah ada)
`kematian.json` (12 record: 6 dari penduduk status "mati" + 6 historis). Field: `id,
no_surat, nik, nama, jenis_kelamin, tempat_lahir, tanggal_lahir, tanggal_mati, umur, sebab
(Sakit/Usia Tua/Kecelakaan/Lainnya), tempat_mati, penyebab_detail, dusun, pelapor, status`.
Form 2 section (Data Almarhum/ah, Data Kematian).

> Kelahiran & Kematian memakai UX bersama `assets/js/list-ux.js` (tabel id `#tableBody`)
> dan `assets/js/form-ux.js` (form id `#dataForm` + `data-entity`). Pola reusable untuk
> modul sederhana berikutnya.

## 6. Surat / Administrasi (Layanan Surat) ✅ (sudah ada)
`surat.json` (18 record) + master `jenis_surat`, `penandatangan`, `status_surat` di
`referensi.json`. Field: `id, no_surat, jenis_surat, nik_pemohon, nama_pemohon, tanggal,
keperluan, penandatangan, status (Selesai/Diproses/Menunggu/Ditolak), keterangan`.
Ada di grup sidebar **Administrasi** (activeKey "surat" → grup Administrasi terbuka).
Form 2 section (Data Surat, Data Pemohon), pakai `form-ux.js`.

## 7. Sertifikat
Field: `id, no_sertifikat, jenis, nama_pemohon, nik_pemohon, tanggal_terbit, masa_berlaku, status`.

## 8. Bantuan (Program Bantuan Sosial)
Field: `id, nama_program, penerima (nik/nama), sasaran (Individu/Keluarga), periode,
nominal, sumber_dana, status`.

## 9. Inventaris / Aset Desa
Field: `id, kode, nama_barang, kategori, jumlah, satuan, kondisi (Baik/Rusak Ringan/Rusak
Berat), tahun_perolehan, asal, nilai, lokasi`.

## 10. Wilayah Administratif (Dusun) ✅ (sudah ada)
`wilayah-dusun.json` — agregat per dusun dari `penduduk.json` + `kartu-keluarga.json`.
Field: `id, dusun, nama_kepala, nik_kepala, rw, rt, kk, jumlah (L+P), laki, perempuan, locked`.
Halaman `wilayah.html` di grup **Info Desa**. Fitur khusus:
- Kolom **Aksi di posisi ke-2** (setelah No): urut turun/naik (disabled di ujung), rincian
  (ungu), edit, hapus, unduh, tombol "Peta". Baris **LUAR DESA** selalu #1 & terkunci
  (`locked`) — up/down/edit/hapus disabled.
- Angka RW/RT/KK/L+P/L/P = **tautan** ke halaman terfilter (`penduduk.html?dusun=…&jenis_kelamin=L`,
  `kartu-keluarga.html?dusun=…`).
- Baris **TOTAL** di `<tfoot>` (jumlah kolom numerik, bold). `L+P == L + P` per baris & total.
- Toolbar: Tambah Dusun (modal), Cetak (`[data-print]` di layout.js), Unduh (dropdown),
  Bersihkan (reset). Modal: dusun (add/edit), rincian RW/RT, peta, hapus (tolak jika ada penduduk).
- Tanpa JS khusus (search/urut/pagination = server). CSS di section 20 `style.css`.

### Drill-down RW / RT (hierarki 3 level)
Pendekatan: **3 halaman terpisah** — `wilayah.html` (Dusun) → `wilayah-rw.html?dusun=…`
(RW) → `wilayah-rt.html?dusun=…&rw=…` (RT). Baris Dusun: ikon Rincian + angka RW →
`wilayah-rw.html?dusun=X`. Baris RW: Rincian + angka RT → `wilayah-rt.html?dusun=X&rw=Y`.
- **RW** ✅ (`wilayah-rw.json`, `wilayah-rw.html`): kolom No·Aksi·RW·Ketua RW(NIK)·RT·KK·L+P·L·P + TOTAL.
  Ketua RW pakai dropdown penduduk (`js-penduduk-select`). Agregat per RW dijumlah = total Dusun.
  Data statis merender 1 dusun (Melati) sbg contoh; `?dusun` memfilter saat di Laravel.
- **RT** ✅ (`wilayah-rt.json`, `wilayah-rt.html`): kolom No·Aksi·RT·Ketua RT·KK·L+P·L·P + TOTAL.
  Aksi "lihat penduduk" → `penduduk.html?dusun=…&rw=…&rt=…`. Ketua RT pakai dropdown penduduk.
- **Hierarki**: tiap Dusun 3 RW, tiap RW 3 RT (Dusun 4 · RW 12 · RT 36 · Jiwa 48). Ketiga level
  **konsisten**: Dusun=ΣRW, RW=ΣRT, `L+P=L+P` per baris. Digenerate 1 builder (sumber tunggal)
  agar angka lintas-level selalu nyambung.
- **Model Laravel**: satu tabel `wilayah` self-ref (`id, level[dusun|rw|rt], nama, parent_id,
  nik_ketua`); route `wilayah.index/.rw/.rt`. Angka agregat dari relasi penduduk.

## 12. Info Desa → Pemerintah Desa (Perangkat/Aparatur) ✅ (sudah ada)
`pemerintah-desa.json` (12 perangkat). Field: `id, urutan, nama, nik, nip, jabatan,
jenis_kelamin, tempat_lahir, tanggal_lahir, pendidikan, pangkat_golongan, no_sk,
tanggal_pengangkatan, tanggal_pemberhentian, status (Aktif/Nonaktif), foto`.
List `pemerintah-desa.html` (kolom No·Aksi·Nama·NIK·Jabatan·L/P·Pendidikan·No.SK·Status;
aksi urut naik/turun + rincian + edit + hapus) + form `pemerintah-desa-form.html`
(3 section: Identitas, Kepegawaian & SK, Jabatan & Bagan). Field lengkap OpenSID: gelar
depan/belakang, nama_dengan_gelar, nipd, nip, tag_id_card, agama, pangkat_golongan,
no/tanggal_sk_pengangkatan & pemberhentian, masa_jabatan, atasan_id, bagan_tingkat/offset/
layout/warna (color picker), status_pegawai. NIK pakai dropdown penduduk, foto, form-ux.
**Pratinjau bagan organisasi** pakai **Highcharts** (type organization, tanpa jQuery):
`assets/js/pemerintah-org.js` render struktur dari NODES/LINKS statis + node "preview"
putus-putus yang live mengikuti input Jabatan/Atasan/Nama/Warna; ada tabel alternatif
(a11y). Di Laravel: ganti NODES/LINKS dgn data server (@json / endpoint). Data nyambung:
Kepala Desa/Sekretaris dari `identitas-desa.json`, Kepala Dusun dari `wilayah-dusun.json`.
Grup **Info Desa**.

## 13. Info Desa → Jabatan (master) ✅ (sudah ada)
`jabatan.json` (12, dari jabatan unik di `pemerintah-desa.json`). Field: `id, urutan, nama,
kode, jabatan_atasan, jabatan_atasan_id (self-ref), tupoksi, bagan_tingkat/offset/layout/
warna, jml_pegawai, status`. List `jabatan.html` (No·Aksi·Nama·Kode·Atasan·Tingkat·Warna
(swatch)·Pegawai(link ke pemerintah-desa terfilter)·Status; aksi urut/rincian/edit/hapus)
+ form `jabatan-form.html` (2 section: Data Jabatan self-ref atasan + tupoksi; Bagan
Organisasi tingkat/offset/layout/warna). Jadi master untuk dropdown Jabatan & Atasan di
form Pemerintah Desa. Grup **Info Desa**.

## 11. Info Desa → Identitas Desa ✅ (sudah ada)
**Pola "settings form"** — bukan list. Satu objek konfigurasi di
`assets/data/identitas-desa.json`, nilainya **ter-prefill** ke input (`value="..."`,
= edit page). Field: `nama_desa, kode_desa, jenis, alamat_kantor, kode_pos, telepon,
email, website, nama_kecamatan, kode_kecamatan, nama_kabupaten, kode_kabupaten,
nama_provinsi, kode_provinsi, nama_kepala_desa, nip_kepala_desa, nama_sekretaris,
nip_sekretaris, latitude, longitude, luas_wilayah, logo`.
Form 4 section (Wilayah, Kontak, Pejabat, Peta & Logo) memakai `form-ux.js`
(logo pakai `input.js-photo[data-preview]`). Action bar: Simpan Perubahan (tanpa list).
Ada di grup sidebar **Info Desa** (menu baru; activeKey membuka grupnya).

> Menu grup baru di sidebar: sisipkan `<li>` grup sebelum item "Laporan"
> (anchor `bi-bar-chart-fill`) di SEMUA halaman + set state buka/aktif pada halaman
> terkait. Simpan skrip patch idempotent (cek `id="<grup>Menu"`).

---

## Konvensi lintas modul

- **Status pill**: pilih pemetaan ke `.badge-soft.is-*` yang masuk akal
  (Selesai/Aktif→`is-active`, Diproses/Menunggu→`is-pending`, Ditolak/Rusak→`is-dead`,
  Pindah→`is-moved`, Nonaktif→`is-inactive`).
- **Relasi ke penduduk**: pakai `nik` + `nama` (denormalisasi ringan untuk tampilan;
  di Laravel jadi foreign key + `belongsTo`).
- **Tanggal**: simpan ISO `YYYY-MM-DD` di JSON; tampilkan format Indonesia (`dd Mon yyyy`).
- **Referensi**: opsi dropdown yang dipakai lintas modul taruh di `assets/data/referensi.json`.
- **Nomor surat/dokumen**: format contoh `470/NNN/DS/2026` — cukup dummy yang konsisten.

> Selalu konfirmasi ke user hanya untuk keputusan yang benar-benar mengubah skema
> (mis. field wajib khusus desa). Selebihnya pakai default di atas dan lanjutkan.

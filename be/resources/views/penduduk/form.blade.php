@extends('layouts.app')

@section('title', ($penduduk->exists ? 'Ubah' : 'Tambah').' Penduduk — Smart Desa')

@php
  // Nilai field: old() menang, lalu model, lalu default
  $val = fn (string $f, $d = '') => old($f, $penduduk->getAttribute($f) ?? $d);
  $tgl = fn (string $f) => old($f, $penduduk->getAttribute($f)?->format('Y-m-d') ?? '');
  // Jenis penduduk: tambah baru bisa dipra-pilih via ?status_warga=non_warga
  $statusWarga = old('status_warga', request()->boolean('jadikan_warga')
      ? 'warga' : ($penduduk->status_warga ?? request('status_warga', 'warga')));
  // Nilai bawaan isian hanya untuk warga — non-warga dibiarkan kosong (jangan mengarang data)
  $defWarga = fn (string $d) => $statusWarga === 'non_warga' ? '' : $d;
@endphp

@section('content')

        <!-- Header -->
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $penduduk->exists ? 'Ubah' : 'Tambah' }} <span>Penduduk</span></h1>
            <p id="pageSubtitle">Lengkapi data kependudukan sesuai dokumen resmi (KTP / KK).</p>
          </div>
          <a href="{{ route('penduduk.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> Kembali
          </a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">
              @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form id="pendudukForm" method="post" enctype="multipart/form-data" novalidate
              action="{{ $penduduk->exists ? route('penduduk.update', $penduduk) : route('penduduk.store') }}">
          @csrf
          @if ($penduduk->exists) @method('PUT') @endif
          <div class="form-layout">

            <!-- Section navigator -->
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-identitas" data-nav class="active"><i class="bi bi-person-badge"></i> Identitas</a>
              <a href="#sec-kelahiran" data-nav><i class="bi bi-stars"></i> Kelahiran</a>
              <a href="#sec-kawin" data-nav><i class="bi bi-heart"></i> Perkawinan</a>
              <a href="#sec-warga" data-nav><i class="bi bi-globe2"></i> Kewarganegaraan</a>
              <a href="#sec-keluarga" data-nav><i class="bi bi-diagram-3"></i> Keluarga</a>
              <a href="#sec-pendidikan" data-nav><i class="bi bi-mortarboard"></i> Pendidikan</a>
              <a href="#sec-alamat" data-nav><i class="bi bi-geo-alt"></i> Alamat</a>
              <a href="#sec-kesehatan" data-nav><i class="bi bi-heart-pulse"></i> Kesehatan</a>
              <a href="#sec-kontak" data-nav><i class="bi bi-telephone"></i> Kontak</a>
            </nav>

            <div class="form-sections">

              <!-- 1. IDENTITAS -->
              <section class="card form-section mb-3" id="sec-identitas">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-person-badge"></i></span>
                  <div class="form-section__meta">
                    <strong>Data Identitas</strong>
                    <small>Informasi utama sesuai KTP</small>
                  </div>
                </div>
                <div class="card-body">
                  <!-- Photo -->
                  <div class="photo-upload mb-4">
                    @if ($penduduk->foto)
                      <img class="photo-preview" id="photoPreview" alt="Pratinjau foto" src="{{ asset('storage/'.$penduduk->foto) }}" />
                    @else
                      <img class="photo-preview" id="photoPreview" alt="Pratinjau foto"
                           src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='92' height='92'><rect width='92' height='92' rx='16' fill='%23f0f2f4'/><circle cx='46' cy='36' r='16' fill='%23c7ced6'/><path d='M18 82c0-15 12-24 28-24s28 9 28 24' fill='%23c7ced6'/></svg>" />
                    @endif
                    <div>
                      <label class="btn btn-soft btn-sm mb-1" for="fmPhoto"><i class="bi bi-upload"></i> Unggah Foto</label>
                      <input type="file" id="fmPhoto" name="foto" accept="image/*" class="d-none @error('foto') is-invalid @enderror" />
                      <div class="photo-upload__hint">Format JPG/PNG, maks. 2 MB. Foto latar polos.</div>
                      <x-ferr for="foto" />
                    </div>
                  </div>

                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req d-block">Jenis Penduduk</label>
                      <div class="segmented" role="radiogroup" aria-label="Jenis penduduk">
                        <input type="radio" name="status_warga" id="fmStatusWarga" value="warga" required @checked($statusWarga !== 'non_warga') />
                        <label for="fmStatusWarga"><i class="bi bi-house-check"></i> Warga Desa</label>
                        <input type="radio" name="status_warga" id="fmStatusNonWarga" value="non_warga" @checked($statusWarga === 'non_warga') />
                        <label for="fmStatusNonWarga"><i class="bi bi-person-walking"></i> Non-warga</label>
                      </div>
                      <div class="form-hint" id="hintNonWarga">
                        Non-warga = orang luar desa (mis. pemohon surat). Cukup isi nama; dusun otomatis <strong>Luar Desa</strong> dan tidak dihitung di statistik.
                      </div>
                      @if ($penduduk->exists && $penduduk->isNonWarga())
                        <div class="form-hint text-success" id="hintJadiWarga">
                          <i class="bi bi-arrow-up-circle"></i> Ganti ke <strong>Warga Desa</strong> untuk menjadikannya warga — NIK &amp; alamat wajib dilengkapi, dan otomatis tercatat sebagai <strong>Mutasi Pindah Masuk</strong>.
                        </div>
                      @endif
                      <x-ferr for="status_warga" pesan="Pilih jenis penduduk." />
                    </div>

                    <div class="col-md-8">
                      <label class="form-label req" for="fmName">Nama Lengkap</label>
                      <input type="text" class="form-control @error('nama') is-invalid @enderror" id="fmName" name="nama" placeholder="Sesuai KTP" required value="{{ $val('nama') }}" />
                      <x-ferr for="nama" pesan="Nama lengkap wajib diisi." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmNik">NIK</label>
                      <input type="text" class="form-control mono @error('nik') is-invalid @enderror" id="fmNik" name="nik" placeholder="16 digit angka"
                             inputmode="numeric" maxlength="16" required data-wajib-warga value="{{ $val('nik') }}" />
                      <x-ferr for="nik" pesan="NIK wajib diisi, 16 digit angka." />
                    </div>

                    <div class="col-md-4">
                      <label class="form-label req d-block">Jenis Kelamin</label>
                      <div class="segmented" role="radiogroup" aria-label="Jenis kelamin">
                        <input type="radio" name="jenis_kelamin" id="fmSexL" value="L" required data-wajib-warga @checked($val('jenis_kelamin') === 'L') />
                        <label for="fmSexL"><i class="bi bi-gender-male"></i> Laki-laki</label>
                        <input type="radio" name="jenis_kelamin" id="fmSexP" value="P" @checked($val('jenis_kelamin') === 'P') />
                        <label for="fmSexP"><i class="bi bi-gender-female"></i> Perempuan</label>
                      </div>
                      <div class="form-hint text-danger d-none" id="sexError">Pilih jenis kelamin.</div>
                      <x-ferr for="jenis_kelamin" pesan="Pilih jenis kelamin." />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label" for="fmBirthPlace">Tempat Lahir</label>
                      <input type="text" class="form-control @error('tempat_lahir') is-invalid @enderror" id="fmBirthPlace" name="tempat_lahir" placeholder="mis. Cianjur" value="{{ $val('tempat_lahir') }}" />
<x-ferr for="tempat_lahir" pesan="Tempat lahir belum diisi." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmDob">Tanggal Lahir</label>
                      <x-datepicker id="fmDob" name="tanggal_lahir" :value="$tgl('tanggal_lahir')" pesan="Tanggal lahir tidak valid." />
                    </div>

                    <div class="col-md-5">
                      <label class="form-label" for="fmAktaLahir">No. Akta Kelahiran</label>
                      <input type="text" class="form-control @error('akta_lahir') is-invalid @enderror" id="fmAktaLahir" name="akta_lahir" placeholder="Opsional" value="{{ $val('akta_lahir') }}" />
<x-ferr for="akta_lahir" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmGoldar">Golongan Darah</label>
                      <select class="form-select @error('golongan_darah') is-invalid @enderror" id="fmGoldar" name="golongan_darah">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['golongan_darah'] ?? [] as $v)
                          <option @selected($val('golongan_darah') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="golongan_darah" pesan="Pilih golongan darah." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmAgama">Agama</label>
                      <select class="form-select @error('agama') is-invalid @enderror" id="fmAgama" name="agama" required data-wajib-warga>
                        <option value="">- Pilih Agama -</option>
                        @foreach ($referensi['agama'] ?? [] as $v)
                          <option @selected($val('agama') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="agama" pesan="Pilih agama." />
                    </div>

                    <div class="col-md-4">
                      <label class="form-label" for="fmTagId">Tag ID Card</label>
                      <input type="text" class="form-control mono @error('tag_id_card') is-invalid @enderror" id="fmTagId" name="tag_id_card"
                             placeholder="Nomor kartu identitas internal" inputmode="numeric" value="{{ $val('tag_id_card') }}" />
<x-ferr for="tag_id_card" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmKtpEl">Status Rekam KTP-el</label>
                      <select class="form-select @error('ktp_el') is-invalid @enderror" id="fmKtpEl" name="ktp_el">
                        @foreach ($referensi['ktp_el'] ?? [] as $v)
                          <option @selected($val('ktp_el', 'BELUM REKAM') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="ktp_el" pesan="Pilih status rekam KTP-el." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmSuku">Suku / Etnis</label>
                      <select class="form-select @error('suku') is-invalid @enderror" id="fmSuku" name="suku">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['suku'] ?? [] as $v)
                          <option @selected($val('suku') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="suku" pesan="Pilih suku/etnis." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 1b. DATA KELAHIRAN -->
              <section class="card form-section mb-3" id="sec-kelahiran">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-stars"></i></span>
                  <div class="form-section__meta">
                    <strong>Data Kelahiran</strong>
                    <small>Rincian kelahiran sesuai akta / laporan</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmJenisLahir">Jenis Kelahiran</label>
                      <select class="form-select @error('jenis_kelahiran') is-invalid @enderror" id="fmJenisLahir" name="jenis_kelahiran">
                        @foreach ($referensi['jenis_kelahiran'] ?? [] as $v)
                          <option @selected($val('jenis_kelahiran', 'Tunggal') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="jenis_kelahiran" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmAnakKe">Anak Ke-</label>
                      <input type="number" class="form-control @error('anak_ke') is-invalid @enderror" id="fmAnakKe" name="anak_ke" min="0" placeholder="0" value="{{ $val('anak_ke') }}" />
<x-ferr for="anak_ke" pesan="Nomor urut anak tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmWaktuLahir">Waktu / Jam Lahir</label>
                      <x-timepicker id="fmWaktuLahir" name="waktu_lahir"
                                    :value="old('waktu_lahir', substr($penduduk->waktu_lahir ?? '', 0, 5))" pesan="Jam lahir tidak valid (format 24 jam)." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTempatDilahirkan">Tempat Dilahirkan</label>
                      <select class="form-select @error('tempat_dilahirkan') is-invalid @enderror" id="fmTempatDilahirkan" name="tempat_dilahirkan">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['tempat_dilahirkan'] ?? [] as $v)
                          <option @selected($val('tempat_dilahirkan') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="tempat_dilahirkan" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPenolong">Penolong Kelahiran</label>
                      <select class="form-select @error('penolong_kelahiran') is-invalid @enderror" id="fmPenolong" name="penolong_kelahiran">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['penolong_kelahiran'] ?? [] as $v)
                          <option @selected($val('penolong_kelahiran') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="penolong_kelahiran" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmBeratLahir">Berat Lahir (kg)</label>
                      <input type="number" class="form-control @error('berat_lahir') is-invalid @enderror" id="fmBeratLahir" name="berat_lahir"
                             min="0" step="0.1" placeholder="mis. 3.2" value="{{ $val('berat_lahir') }}" />
<x-ferr for="berat_lahir" pesan="Berat lahir tidak valid (kg)." />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmPanjangLahir">Panjang (cm)</label>
                      <input type="number" class="form-control @error('panjang_lahir') is-invalid @enderror" id="fmPanjangLahir" name="panjang_lahir"
                             min="0" placeholder="mis. 48" value="{{ $val('panjang_lahir') }}" />
<x-ferr for="panjang_lahir" pesan="Panjang lahir tidak valid (cm)." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 2. PERKAWINAN -->
              <section class="card form-section mb-3" id="sec-kawin">
                <div class="card-header">
                  <span class="form-section__icon tint-rose"><i class="bi bi-heart"></i></span>
                  <div class="form-section__meta">
                    <strong>Status Perkawinan</strong>
                    <small>Data pernikahan / perceraian</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmKawin">Status Perkawinan</label>
                      <select class="form-select @error('status_kawin') is-invalid @enderror" id="fmKawin" name="status_kawin">
                        @foreach ($referensi['status_kawin'] ?? [] as $v)
                          <option @selected($val('status_kawin', 'Belum Kawin') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="status_kawin" pesan="Pilih status perkawinan." />
                    </div>
                    <!-- Muncul saat 'Kawin' -->
                    <div class="col-md-8 cond-group" id="grpKawin">
                      <div class="row g-3 w-100 m-0">
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmAktaKawin">No. Akta Perkawinan</label>
                          <input type="text" class="form-control @error('akta_kawin') is-invalid @enderror" id="fmAktaKawin" name="akta_kawin" placeholder="Opsional" value="{{ $val('akta_kawin') }}" />
<x-ferr for="akta_kawin" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmTglKawin">Tanggal Perkawinan</label>
                          <x-datepicker id="fmTglKawin" name="tanggal_kawin" :value="$tgl('tanggal_kawin')" pesan="Tanggal perkawinan tidak valid." />
                        </div>
                      </div>
                    </div>
                    <!-- Muncul saat 'Cerai' -->
                    <div class="col-md-8 cond-group" id="grpCerai">
                      <div class="row g-3 w-100 m-0">
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmAktaCerai">No. Akta Perceraian</label>
                          <input type="text" class="form-control @error('akta_cerai') is-invalid @enderror" id="fmAktaCerai" name="akta_cerai" placeholder="Opsional" value="{{ $val('akta_cerai') }}" />
<x-ferr for="akta_cerai" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmTglCerai">Tanggal Perceraian</label>
                          <x-datepicker id="fmTglCerai" name="tanggal_cerai" :value="$tgl('tanggal_cerai')" pesan="Tanggal perceraian tidak valid." />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- 3. KEWARGANEGARAAN -->
              <section class="card form-section mb-3" id="sec-warga">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-globe2"></i></span>
                  <div class="form-section__meta">
                    <strong>Kewarganegaraan & Dokumen</strong>
                    <small>Status warga negara dan dokumen imigrasi</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmWarga">Kewarganegaraan</label>
                      <select class="form-select @error('kewarganegaraan') is-invalid @enderror" id="fmWarga" name="kewarganegaraan">
                        @foreach ($referensi['kewarganegaraan'] ?? [] as $v)
                          <option value="{{ $v }}" @selected($val('kewarganegaraan', 'WNI') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="kewarganegaraan" pesan="Pilih kewarganegaraan." />
                    </div>
                    <!-- Muncul saat WNA / Dua Kewarganegaraan -->
                    <div class="col-md-8 cond-group" id="grpWna">
                      <div class="row g-3 w-100 m-0">
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmNegaraAsal">Negara Asal</label>
                          <input type="text" class="form-control @error('negara_asal') is-invalid @enderror" id="fmNegaraAsal" name="negara_asal" placeholder="mis. Malaysia" value="{{ $val('negara_asal') }}" />
<x-ferr for="negara_asal" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2"></div>
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmPaspor">No. Paspor</label>
                          <input type="text" class="form-control @error('no_paspor') is-invalid @enderror" id="fmPaspor" name="no_paspor" placeholder="Untuk WNA" value="{{ $val('no_paspor') }}" />
<x-ferr for="no_paspor" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmPasporAkhir">Tanggal Akhir Paspor</label>
                          <x-datepicker id="fmPasporAkhir" name="tanggal_akhir_paspor" :value="$tgl('tanggal_akhir_paspor')" pesan="Tanggal akhir paspor tidak valid." />
                        </div>
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmKitas">No. KITAS / KITAP</label>
                          <input type="text" class="form-control @error('no_kitas') is-invalid @enderror" id="fmKitas" name="no_kitas" placeholder="Untuk WNA" value="{{ $val('no_kitas') }}" />
<x-ferr for="no_kitas" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmKitasAkhir">Tanggal Akhir KITAS</label>
                          <x-datepicker id="fmKitasAkhir" name="tanggal_akhir_kitas" :value="$tgl('tanggal_akhir_kitas')" pesan="Tanggal akhir KITAS tidak valid." />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- 4. KELUARGA -->
              <section class="card form-section mb-3" id="sec-keluarga">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-diagram-3"></i></span>
                  <div class="form-section__meta">
                    <strong>Hubungan Keluarga</strong>
                    <small>Kartu Keluarga, SHDK, dan orang tua</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label" for="fmKK">No. Kartu Keluarga</label>
                      <input type="text" class="form-control mono @error('no_kk') is-invalid @enderror" id="fmKK" name="no_kk" placeholder="16 digit angka" inputmode="numeric" maxlength="16" value="{{ $val('no_kk') }}" />
<x-ferr for="no_kk" pesan="Nomor KK wajib diisi, 16 digit angka." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmShdk">Status Hub. Dalam Keluarga (SHDK)</label>
                      <select class="form-select @error('shdk') is-invalid @enderror" id="fmShdk" name="shdk">
                        @foreach ($referensi['shdk'] ?? [] as $v)
                          <option @selected($val('shdk', 'Anak') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="shdk" pesan="Pilih status hubungan dalam keluarga." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmAyahNik">NIK Ayah</label>
                      @php $ayahNik = $val('nik_ayah'); @endphp
                      <select class="form-select js-penduduk-select @error('nik_ayah') is-invalid @enderror" id="fmAyahNik" name="nik_ayah"
                              data-url="{{ route('penduduk.cari') }}" data-placeholder="Ketik nama atau NIK…">
                        <option value=""></option>
                        @if ($ayahNik)
                          <option value="{{ $ayahNik }}" selected>{{ $val('nama_ayah') ? $val('nama_ayah').' - '.$ayahNik : $ayahNik }}</option>
                        @endif
                      </select>
<x-ferr for="nik_ayah" />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmAyahNama">Nama Ayah</label>
                      <input type="text" class="form-control @error('nama_ayah') is-invalid @enderror" id="fmAyahNama" name="nama_ayah" placeholder="Opsional" value="{{ $val('nama_ayah') }}" />
<x-ferr for="nama_ayah" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmIbuNik">NIK Ibu</label>
                      @php $ibuNik = $val('nik_ibu'); @endphp
                      <select class="form-select js-penduduk-select @error('nik_ibu') is-invalid @enderror" id="fmIbuNik" name="nik_ibu"
                              data-url="{{ route('penduduk.cari') }}" data-placeholder="Ketik nama atau NIK…">
                        <option value=""></option>
                        @if ($ibuNik)
                          <option value="{{ $ibuNik }}" selected>{{ $val('nama_ibu') ? $val('nama_ibu').' - '.$ibuNik : $ibuNik }}</option>
                        @endif
                      </select>
<x-ferr for="nik_ibu" />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmIbuNama">Nama Ibu</label>
                      <input type="text" class="form-control @error('nama_ibu') is-invalid @enderror" id="fmIbuNama" name="nama_ibu" placeholder="Opsional" value="{{ $val('nama_ibu') }}" />
<x-ferr for="nama_ibu" />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 5. PENDIDIKAN & PEKERJAAN -->
              <section class="card form-section mb-3" id="sec-pendidikan">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-mortarboard"></i></span>
                  <div class="form-section__meta">
                    <strong>Pendidikan & Pekerjaan</strong>
                    <small>Riwayat pendidikan dan mata pencaharian</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmPendidikan">Pendidikan dalam KK</label>
                      <select class="form-select @error('pendidikan_kk') is-invalid @enderror" id="fmPendidikan" name="pendidikan_kk">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['pendidikan'] ?? [] as $v)
                          <option @selected($val('pendidikan_kk', $defWarga('Tidak/Belum Sekolah')) === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="pendidikan_kk" pesan="Pilih pendidikan dalam KK." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPendidikanTempuh">Pendidikan Sedang Ditempuh</label>
                      <select class="form-select @error('pendidikan_ditempuh') is-invalid @enderror" id="fmPendidikanTempuh" name="pendidikan_ditempuh">
                        <option value="">- Pilih -</option>
                        <option @selected($val('pendidikan_ditempuh') === 'Tidak Sedang Sekolah')>Tidak Sedang Sekolah</option>
                        @foreach ($referensi['pendidikan'] ?? [] as $v)
                          <option @selected($val('pendidikan_ditempuh') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="pendidikan_ditempuh" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPekerjaan">Pekerjaan</label>
                      <select class="form-select @error('pekerjaan') is-invalid @enderror" id="fmPekerjaan" name="pekerjaan">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['pekerjaan'] ?? [] as $v)
                          <option @selected($val('pekerjaan', $defWarga('Belum/Tidak Bekerja')) === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="pekerjaan" pesan="Pilih pekerjaan." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 6. ALAMAT & DOMISILI -->
              <section class="card form-section mb-3" id="sec-alamat">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-geo-alt"></i></span>
                  <div class="form-section__meta">
                    <strong>Alamat & Domisili</strong>
                    <small>Wilayah tempat tinggal dan status penduduk</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12 js-luar-desa d-none">
                      <div class="form-hint"><i class="bi bi-geo"></i> Non-warga tidak punya wilayah desa — dusun tercatat <strong>Luar Desa</strong>. Alamat boleh diisi alamat asalnya.</div>
                    </div>
                    <div class="col-md-6 js-wilayah-warga">
                      <label class="form-label req" for="fmDusun">Dusun</label>
                      <select class="form-select @error('dusun') is-invalid @enderror" id="fmDusun" name="dusun" required data-wajib-warga>
                        <option value="" @selected(! old('dusun', $penduduk->isNonWarga() ? '' : $penduduk->dusun)) disabled>- Pilih Dusun -</option>
                        @foreach ($dusunList as $d)
                          <option @selected(old('dusun', $penduduk->isNonWarga() ? '' : $penduduk->dusun) === $d)>{{ $d }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="dusun" pesan="Silakan pilih dusun." />
                    </div>
                    <div class="col-md-3 js-wilayah-warga">
                      <label class="form-label req" for="fmRw">RW</label>
                      <input type="text" class="form-control @error('rw') is-invalid @enderror" id="fmRw" name="rw" placeholder="001" maxlength="3" inputmode="numeric" value="{{ old('rw', $penduduk->rw) }}" required data-wajib-warga />
                      <x-ferr for="rw" pesan="Nomor RW wajib diisi." />
                    </div>
                    <div class="col-md-3 js-wilayah-warga">
                      <label class="form-label req" for="fmRt">RT</label>
                      <input type="text" class="form-control @error('rt') is-invalid @enderror" id="fmRt" name="rt" placeholder="002" maxlength="3" inputmode="numeric" value="{{ old('rt', $penduduk->rt) }}" required data-wajib-warga />
                      <x-ferr for="rt" pesan="Nomor RT wajib diisi." />
                    </div>
                    <div class="col-12">
                      <label class="form-label req" for="fmAddress">Alamat Sekarang</label>
                      <textarea class="form-control @error('alamat') is-invalid @enderror" id="fmAddress" name="alamat" rows="2" placeholder="Jalan, No. rumah, dsb." required data-wajib-warga>{{ $val('alamat') }}</textarea>
<x-ferr for="alamat" pesan="Alamat tempat tinggal wajib diisi." />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmAddressPrev">Alamat Sebelumnya</label>
                      <input type="text" class="form-control @error('alamat_sebelumnya') is-invalid @enderror" id="fmAddressPrev" name="alamat_sebelumnya" placeholder="Opsional (bagi pendatang)" value="{{ $val('alamat_sebelumnya') }}" />
<x-ferr for="alamat_sebelumnya" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmStatusPend">Status Penduduk</label>
                      <select class="form-select @error('status_penduduk') is-invalid @enderror" id="fmStatusPend" name="status_penduduk" required data-wajib-warga>
                        @foreach ($referensi['status_penduduk'] ?? [] as $v)
                          <option @selected($val('status_penduduk', 'Tetap') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="status_penduduk" pesan="Pilih status penduduk." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmStatusDasar">Status Dasar</label>
                      <select class="form-select @error('status_dasar') is-invalid @enderror" id="fmStatusDasar" name="status_dasar" required data-wajib-warga>
                        @foreach ($referensi['status_dasar'] ?? [] as $v)
                          <option value="{{ $v }}" @selected($val('status_dasar', 'hidup') === $v)>{{ ucfirst($v) }}</option>
                        @endforeach
                      </select>
<x-ferr for="status_dasar" pesan="Pilih status dasar penduduk." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 7. KESEHATAN & SOSIAL -->
              <section class="card form-section mb-3" id="sec-kesehatan">
                <div class="card-header">
                  <span class="form-section__icon tint-cyan"><i class="bi bi-heart-pulse"></i></span>
                  <div class="form-section__meta">
                    <strong>Data Kesehatan & Sosial</strong>
                    <small>Kondisi khusus dan program sosial</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmCacat">Kondisi Cacat</label>
                      <select class="form-select @error('cacat') is-invalid @enderror" id="fmCacat" name="cacat">
                        @foreach ($referensi['cacat'] ?? [] as $v)
                          <option @selected($val('cacat', 'Tidak Cacat') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="cacat" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmSakit">Sakit Menahun</label>
                      <select class="form-select @error('sakit_menahun') is-invalid @enderror" id="fmSakit" name="sakit_menahun">
                        @foreach ($referensi['sakit_menahun'] ?? [] as $v)
                          <option @selected($val('sakit_menahun', 'Tidak Ada') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="sakit_menahun" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmKB">Akseptor / Cara KB</label>
                      <select class="form-select @error('akseptor_kb') is-invalid @enderror" id="fmKB" name="akseptor_kb">
                        @foreach ($referensi['cara_kb'] ?? [] as $v)
                          <option @selected($val('akseptor_kb', 'Bukan Peserta KB') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="akseptor_kb" />
                    </div>

                    <!-- Muncul untuk jenis kelamin Perempuan -->
                    <div class="col-md-4 cond-group" id="grpHamil">
                      <div class="w-100">
                        <label class="form-label d-block">Sedang Hamil?</label>
                        <div class="segmented" role="radiogroup" aria-label="Status hamil">
                          <input type="radio" name="hamil" id="fmHamilYa" value="Ya" @checked($val('hamil') === 'Ya') />
                          <label for="fmHamilYa">Ya</label>
                          <input type="radio" name="hamil" id="fmHamilTidak" value="Tidak" @checked($val('hamil', 'Tidak') !== 'Ya') />
                          <label for="fmHamilTidak">Tidak</label>
                        </div>
                        <x-ferr for="hamil" pesan="Pilih status kehamilan." />
                      </div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmJmlAnak">Jumlah Anak</label>
                      <input type="number" class="form-control @error('jumlah_anak') is-invalid @enderror" id="fmJmlAnak" name="jumlah_anak" min="0" placeholder="0" value="{{ $val('jumlah_anak') }}" />
<x-ferr for="jumlah_anak" pesan="Jumlah anak tidak valid." />
                    </div>

                    <div class="col-md-4">
                      <label class="form-label" for="fmJenisAsuransi">Asuransi Kesehatan</label>
                      <select class="form-select @error('jenis_asuransi') is-invalid @enderror" id="fmJenisAsuransi" name="jenis_asuransi">
                        @foreach ($referensi['asuransi'] ?? [] as $v)
                          <option @selected($val('jenis_asuransi', 'Tidak Ada') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
<x-ferr for="jenis_asuransi" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmNoAsuransi">No. Asuransi / BPJS Kesehatan</label>
                      <input type="text" class="form-control mono @error('no_asuransi') is-invalid @enderror" id="fmNoAsuransi" name="no_asuransi" placeholder="Opsional" value="{{ $val('no_asuransi') }}" />
<x-ferr for="no_asuransi" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmBpjsTk">No. BPJS Ketenagakerjaan</label>
                      <input type="text" class="form-control mono @error('bpjs_ketenagakerjaan') is-invalid @enderror" id="fmBpjsTk" name="bpjs_ketenagakerjaan" placeholder="Opsional" value="{{ $val('bpjs_ketenagakerjaan') }}" />
<x-ferr for="bpjs_ketenagakerjaan" />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 8. KONTAK -->
              <section class="card form-section mb-3" id="sec-kontak">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-telephone"></i></span>
                  <div class="form-section__meta">
                    <strong>Kontak</strong>
                    <small>Nomor telepon dan email aktif</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label" for="fmTelepon">No. Telepon / HP</label>
                      <input type="tel" class="form-control @error('telepon') is-invalid @enderror" id="fmTelepon" name="telepon" placeholder="08xxxxxxxxxx" inputmode="numeric" value="{{ $val('telepon') }}" />
<x-ferr for="telepon" pesan="Nomor telepon tidak valid." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmEmail">Email</label>
                      <input type="email" class="form-control @error('email') is-invalid @enderror" id="fmEmail" name="email" placeholder="nama@email.com" value="{{ $val('email') }}" />
<x-ferr for="email" pesan="Format email tidak valid." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmTelegram">Telegram</label>
                      <input type="text" class="form-control @error('telegram') is-invalid @enderror" id="fmTelegram" name="telegram" placeholder="Nomor / username Telegram (opsional)" value="{{ $val('telegram') }}" />
<x-ferr for="telegram" />
                    </div>
                  </div>
                </div>
              </section>

              <!-- Sticky action bar -->
              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('penduduk.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                    <i class="bi bi-save"></i> <span id="submitText">Simpan Penduduk</span>
                  </button>
                </div>
              </div>

            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/penduduk-form.js') }}"></script>
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
@endpush

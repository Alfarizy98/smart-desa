@extends('layouts.app')

@section('title', ($penduduk->exists ? 'Ubah' : 'Tambah').' Penduduk — Smart Desa')

@push('styles')
  <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" />
@endpush

@php
  // Nilai field: old() menang, lalu model, lalu default
  $val = fn (string $f, $d = '') => old($f, $penduduk->getAttribute($f) ?? $d);
  $tgl = fn (string $f) => old($f, $penduduk->getAttribute($f)?->format('Y-m-d') ?? '');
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
                      <input type="file" id="fmPhoto" name="foto" accept="image/*" class="d-none" />
                      <div class="photo-upload__hint">Format JPG/PNG, maks. 2 MB. Foto latar polos.</div>
                    </div>
                  </div>

                  <div class="row g-3">
                    <div class="col-md-8">
                      <label class="form-label req" for="fmName">Nama Lengkap</label>
                      <input type="text" class="form-control" id="fmName" name="nama" placeholder="Sesuai KTP" required value="{{ $val('nama') }}" />
                      <div class="invalid-feedback">Mohon masukkan nama lengkap.</div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmNik">NIK</label>
                      <input type="text" class="form-control mono" id="fmNik" name="nik" placeholder="16 digit angka"
                             inputmode="numeric" maxlength="16" required value="{{ $val('nik') }}" />
                      <div class="invalid-feedback">NIK wajib 16 digit.</div>
                    </div>

                    <div class="col-md-4">
                      <label class="form-label req d-block">Jenis Kelamin</label>
                      <div class="segmented" role="radiogroup" aria-label="Jenis kelamin">
                        <input type="radio" name="jenis_kelamin" id="fmSexL" value="L" required @checked($val('jenis_kelamin') === 'L') />
                        <label for="fmSexL"><i class="bi bi-gender-male"></i> Laki-laki</label>
                        <input type="radio" name="jenis_kelamin" id="fmSexP" value="P" @checked($val('jenis_kelamin') === 'P') />
                        <label for="fmSexP"><i class="bi bi-gender-female"></i> Perempuan</label>
                      </div>
                      <div class="form-hint text-danger d-none" id="sexError">Pilih jenis kelamin.</div>
                    </div>
                    <div class="col-md-5">
                      <label class="form-label" for="fmBirthPlace">Tempat Lahir</label>
                      <input type="text" class="form-control" id="fmBirthPlace" name="tempat_lahir" placeholder="mis. Cianjur" value="{{ $val('tempat_lahir') }}" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmDob">Tanggal Lahir</label>
                      <input type="date" class="form-control" id="fmDob" name="tanggal_lahir" value="{{ $tgl('tanggal_lahir') }}" />
                    </div>

                    <div class="col-md-5">
                      <label class="form-label" for="fmAktaLahir">No. Akta Kelahiran</label>
                      <input type="text" class="form-control" id="fmAktaLahir" name="akta_lahir" placeholder="Opsional" value="{{ $val('akta_lahir') }}" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmGoldar">Golongan Darah</label>
                      <select class="form-select" id="fmGoldar" name="golongan_darah">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['golongan_darah'] ?? [] as $v)
                          <option @selected($val('golongan_darah') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmAgama">Agama</label>
                      <select class="form-select" id="fmAgama" name="agama">
                        @foreach ($referensi['agama'] ?? [] as $v)
                          <option @selected($val('agama') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>

                    <div class="col-md-4">
                      <label class="form-label" for="fmTagId">Tag ID Card</label>
                      <input type="text" class="form-control mono" id="fmTagId" name="tag_id_card"
                             placeholder="Nomor kartu identitas internal" inputmode="numeric" value="{{ $val('tag_id_card') }}" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmKtpEl">Status Rekam KTP-el</label>
                      <select class="form-select" id="fmKtpEl" name="ktp_el">
                        @foreach ($referensi['ktp_el'] ?? [] as $v)
                          <option @selected($val('ktp_el', 'BELUM REKAM') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmSuku">Suku / Etnis</label>
                      <select class="form-select" id="fmSuku" name="suku">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['suku'] ?? [] as $v)
                          <option @selected($val('suku') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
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
                      <select class="form-select" id="fmJenisLahir" name="jenis_kelahiran">
                        @foreach ($referensi['jenis_kelahiran'] ?? [] as $v)
                          <option @selected($val('jenis_kelahiran', 'Tunggal') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmAnakKe">Anak Ke-</label>
                      <input type="number" class="form-control" id="fmAnakKe" name="anak_ke" min="0" placeholder="0" value="{{ $val('anak_ke') }}" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmWaktuLahir">Waktu / Jam Lahir</label>
                      <input type="time" class="form-control" id="fmWaktuLahir" name="waktu_lahir" value="{{ old('waktu_lahir', substr($penduduk->waktu_lahir ?? '', 0, 5)) }}" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTempatDilahirkan">Tempat Dilahirkan</label>
                      <select class="form-select" id="fmTempatDilahirkan" name="tempat_dilahirkan">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['tempat_dilahirkan'] ?? [] as $v)
                          <option @selected($val('tempat_dilahirkan') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPenolong">Penolong Kelahiran</label>
                      <select class="form-select" id="fmPenolong" name="penolong_kelahiran">
                        <option value="">- Pilih -</option>
                        @foreach ($referensi['penolong_kelahiran'] ?? [] as $v)
                          <option @selected($val('penolong_kelahiran') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmBeratLahir">Berat Lahir (kg)</label>
                      <input type="number" class="form-control" id="fmBeratLahir" name="berat_lahir"
                             min="0" step="0.1" placeholder="mis. 3.2" value="{{ $val('berat_lahir') }}" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmPanjangLahir">Panjang (cm)</label>
                      <input type="number" class="form-control" id="fmPanjangLahir" name="panjang_lahir"
                             min="0" placeholder="mis. 48" value="{{ $val('panjang_lahir') }}" />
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
                      <select class="form-select" id="fmKawin" name="status_kawin">
                        @foreach ($referensi['status_kawin'] ?? [] as $v)
                          <option @selected($val('status_kawin', 'Belum Kawin') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <!-- Muncul saat 'Kawin' -->
                    <div class="col-md-8 cond-group" id="grpKawin">
                      <div class="row g-3 w-100 m-0">
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmAktaKawin">No. Akta Perkawinan</label>
                          <input type="text" class="form-control" id="fmAktaKawin" name="akta_kawin" placeholder="Opsional" value="{{ $val('akta_kawin') }}" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmTglKawin">Tanggal Perkawinan</label>
                          <input type="date" class="form-control" id="fmTglKawin" name="tanggal_kawin" value="{{ $tgl('tanggal_kawin') }}" />
                        </div>
                      </div>
                    </div>
                    <!-- Muncul saat 'Cerai' -->
                    <div class="col-md-8 cond-group" id="grpCerai">
                      <div class="row g-3 w-100 m-0">
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmAktaCerai">No. Akta Perceraian</label>
                          <input type="text" class="form-control" id="fmAktaCerai" name="akta_cerai" placeholder="Opsional" value="{{ $val('akta_cerai') }}" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmTglCerai">Tanggal Perceraian</label>
                          <input type="date" class="form-control" id="fmTglCerai" name="tanggal_cerai" value="{{ $tgl('tanggal_cerai') }}" />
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
                      <select class="form-select" id="fmWarga" name="kewarganegaraan">
                        @foreach ($referensi['kewarganegaraan'] ?? [] as $v)
                          <option value="{{ $v }}" @selected($val('kewarganegaraan', 'WNI') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <!-- Muncul saat WNA / Dua Kewarganegaraan -->
                    <div class="col-md-8 cond-group" id="grpWna">
                      <div class="row g-3 w-100 m-0">
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmNegaraAsal">Negara Asal</label>
                          <input type="text" class="form-control" id="fmNegaraAsal" name="negara_asal" placeholder="mis. Malaysia" value="{{ $val('negara_asal') }}" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2"></div>
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmPaspor">No. Paspor</label>
                          <input type="text" class="form-control" id="fmPaspor" name="no_paspor" placeholder="Untuk WNA" value="{{ $val('no_paspor') }}" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmPasporAkhir">Tanggal Akhir Paspor</label>
                          <input type="date" class="form-control" id="fmPasporAkhir" name="tanggal_akhir_paspor" value="{{ $tgl('tanggal_akhir_paspor') }}" />
                        </div>
                        <div class="col-md-6 p-0 pe-md-2">
                          <label class="form-label" for="fmKitas">No. KITAS / KITAP</label>
                          <input type="text" class="form-control" id="fmKitas" name="no_kitas" placeholder="Untuk WNA" value="{{ $val('no_kitas') }}" />
                        </div>
                        <div class="col-md-6 p-0 ps-md-2">
                          <label class="form-label" for="fmKitasAkhir">Tanggal Akhir KITAS</label>
                          <input type="date" class="form-control" id="fmKitasAkhir" name="tanggal_akhir_kitas" value="{{ $tgl('tanggal_akhir_kitas') }}" />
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
                      <input type="text" class="form-control mono" id="fmKK" name="no_kk" placeholder="16 digit angka" inputmode="numeric" maxlength="16" value="{{ $val('no_kk') }}" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmShdk">Status Hub. Dalam Keluarga (SHDK)</label>
                      <select class="form-select" id="fmShdk" name="shdk">
                        @foreach ($referensi['shdk'] ?? [] as $v)
                          <option @selected($val('shdk', 'Anak') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmAyahNik">NIK Ayah</label>
                      <select class="form-select js-penduduk-select" id="fmAyahNik" name="nik_ayah" data-placeholder="Cari &amp; pilih penduduk…">
                        <option value=""></option>
                        @foreach ($warga as $w)
                          <option value="{{ $w->nik }}" @selected($val('nik_ayah') === $w->nik)>{{ $w->nama }} - {{ $w->nik }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmAyahNama">Nama Ayah</label>
                      <input type="text" class="form-control" id="fmAyahNama" name="nama_ayah" placeholder="Opsional" value="{{ $val('nama_ayah') }}" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmIbuNik">NIK Ibu</label>
                      <select class="form-select js-penduduk-select" id="fmIbuNik" name="nik_ibu" data-placeholder="Cari &amp; pilih penduduk…">
                        <option value=""></option>
                        @foreach ($warga as $w)
                          <option value="{{ $w->nik }}" @selected($val('nik_ibu') === $w->nik)>{{ $w->nama }} - {{ $w->nik }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmIbuNama">Nama Ibu</label>
                      <input type="text" class="form-control" id="fmIbuNama" name="nama_ibu" placeholder="Opsional" value="{{ $val('nama_ibu') }}" />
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
                      <select class="form-select" id="fmPendidikan" name="pendidikan_kk">
                        @foreach ($referensi['pendidikan'] ?? [] as $v)
                          <option @selected($val('pendidikan_kk', 'Tidak/Belum Sekolah') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPendidikanTempuh">Pendidikan Sedang Ditempuh</label>
                      <select class="form-select" id="fmPendidikanTempuh" name="pendidikan_ditempuh">
                        <option @selected($val('pendidikan_ditempuh') === 'Tidak Sedang Sekolah')>Tidak Sedang Sekolah</option>
                        @foreach ($referensi['pendidikan'] ?? [] as $v)
                          <option @selected($val('pendidikan_ditempuh') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPekerjaan">Pekerjaan</label>
                      <select class="form-select" id="fmPekerjaan" name="pekerjaan">
                        @foreach ($referensi['pekerjaan'] ?? [] as $v)
                          <option @selected($val('pekerjaan', 'Belum/Tidak Bekerja') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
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
                    <div class="col-md-6">
                      <label class="form-label req" for="fmDusun">Dusun</label>
                      <select class="form-select" id="fmDusun" name="dusun" required>
                        <option value="" @selected(! old('dusun', $penduduk->dusun)) disabled>- Pilih Dusun -</option>
                        @foreach ($dusunList as $d)
                          <option @selected(old('dusun', $penduduk->dusun) === $d)>{{ $d }}</option>
                        @endforeach
                      </select>
                      <div class="invalid-feedback">Pilih dusun.</div>
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmRw">RW</label>
                      <input type="text" class="form-control" id="fmRw" name="rw" placeholder="001" maxlength="3" inputmode="numeric" value="{{ old('rw', $penduduk->rw) }}" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmRt">RT</label>
                      <input type="text" class="form-control" id="fmRt" name="rt" placeholder="002" maxlength="3" inputmode="numeric" value="{{ old('rt', $penduduk->rt) }}" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmAddress">Alamat Sekarang</label>
                      <textarea class="form-control" id="fmAddress" name="alamat" rows="2" placeholder="Jalan, No. rumah, dsb.">{{ $val('alamat') }}</textarea>
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmAddressPrev">Alamat Sebelumnya</label>
                      <input type="text" class="form-control" id="fmAddressPrev" name="alamat_sebelumnya" placeholder="Opsional (bagi pendatang)" value="{{ $val('alamat_sebelumnya') }}" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmStatusPend">Status Penduduk</label>
                      <select class="form-select" id="fmStatusPend" name="status_penduduk">
                        @foreach ($referensi['status_penduduk'] ?? [] as $v)
                          <option @selected($val('status_penduduk', 'Tetap') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmStatusDasar">Status Dasar</label>
                      <select class="form-select" id="fmStatusDasar" name="status_dasar">
                        @foreach ($referensi['status_dasar'] ?? [] as $v)
                          <option value="{{ $v }}" @selected($val('status_dasar', 'hidup') === $v)>{{ ucfirst($v) }}</option>
                        @endforeach
                      </select>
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
                      <select class="form-select" id="fmCacat" name="cacat">
                        @foreach ($referensi['cacat'] ?? [] as $v)
                          <option @selected($val('cacat', 'Tidak Cacat') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmSakit">Sakit Menahun</label>
                      <select class="form-select" id="fmSakit" name="sakit_menahun">
                        @foreach ($referensi['sakit_menahun'] ?? [] as $v)
                          <option @selected($val('sakit_menahun', 'Tidak Ada') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmKB">Akseptor / Cara KB</label>
                      <select class="form-select" id="fmKB" name="akseptor_kb">
                        @foreach ($referensi['cara_kb'] ?? [] as $v)
                          <option @selected($val('akseptor_kb', 'Bukan Peserta KB') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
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
                      </div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmJmlAnak">Jumlah Anak</label>
                      <input type="number" class="form-control" id="fmJmlAnak" name="jumlah_anak" min="0" placeholder="0" value="{{ $val('jumlah_anak') }}" />
                    </div>

                    <div class="col-md-4">
                      <label class="form-label" for="fmJenisAsuransi">Asuransi Kesehatan</label>
                      <select class="form-select" id="fmJenisAsuransi" name="jenis_asuransi">
                        @foreach ($referensi['asuransi'] ?? [] as $v)
                          <option @selected($val('jenis_asuransi', 'Tidak Ada') === $v)>{{ $v }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmNoAsuransi">No. Asuransi / BPJS Kesehatan</label>
                      <input type="text" class="form-control mono" id="fmNoAsuransi" name="no_asuransi" placeholder="Opsional" value="{{ $val('no_asuransi') }}" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmBpjsTk">No. BPJS Ketenagakerjaan</label>
                      <input type="text" class="form-control mono" id="fmBpjsTk" name="bpjs_ketenagakerjaan" placeholder="Opsional" value="{{ $val('bpjs_ketenagakerjaan') }}" />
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
                      <input type="tel" class="form-control" id="fmTelepon" name="telepon" placeholder="08xxxxxxxxxx" inputmode="numeric" value="{{ $val('telepon') }}" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmEmail">Email</label>
                      <input type="email" class="form-control" id="fmEmail" name="email" placeholder="nama@email.com" value="{{ $val('email') }}" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmTelegram">Telegram</label>
                      <input type="text" class="form-control" id="fmTelegram" name="telegram" placeholder="Nomor / username Telegram (opsional)" value="{{ $val('telegram') }}" />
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
  <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
@endpush

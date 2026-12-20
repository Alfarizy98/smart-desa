@extends('layouts.app')

@section('title', 'Identitas Desa — Smart Desa')

@php
  // Nilai field: old() menang, lalu data tersimpan
  $val = fn (string $f, $d = '') => old($f, $identitas->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">Identitas <span>Desa</span></h1>
            <p id="pageSubtitle">Data profil resmi desa yang dipakai pada kop surat & laporan.</p>
          </div>
          <a href="{{ route('beranda') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        {{-- data-mode="edit": halaman pengaturan selalu "ubah" (judul popup konfirmasi) --}}
        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate data-mode="edit" data-entity="Identitas Desa" data-title-html="Desa"
              action="{{ route('identitas-desa.update') }}">
          @csrf
          @method('PUT')
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-wilayah" data-nav class="active"><i class="bi bi-geo-alt"></i> Wilayah</a>
              <a href="#sec-kontak" data-nav><i class="bi bi-telephone"></i> Kontak</a>
              <a href="#sec-pejabat" data-nav><i class="bi bi-person-badge"></i> Pejabat</a>
              <a href="#sec-peta" data-nav><i class="bi bi-map"></i> Peta & Logo</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-wilayah">
                <div class="card-header"><span class="form-section__icon tint-green"><i class="bi bi-geo-alt"></i></span><div class="form-section__meta"><strong>Identitas Wilayah</strong><small>Nama & kode administratif desa</small></div></div>
                <div class="card-body"><div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label req" for="fmNamaDesa">Nama Desa</label>
                      <input type="text" class="form-control {{ $err('nama_desa') }}" id="fmNamaDesa" name="nama_desa" value="{{ $val('nama_desa') }}" required />
                      <x-ferr for="nama_desa" pesan="Nama desa wajib diisi." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmKodeDesa">Kode Desa</label>
                      <input type="text" class="form-control mono {{ $err('kode_desa') }}" id="fmKodeDesa" name="kode_desa" value="{{ $val('kode_desa') }}" inputmode="numeric" required />
                      <x-ferr for="kode_desa" pesan="Kode desa wajib diisi." />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmJenis">Jenis</label>
                      <select class="form-select {{ $err('jenis') }}" id="fmJenis" name="jenis">
                        @foreach (['Desa', 'Kelurahan'] as $j)
                          <option @selected($val('jenis', 'Desa') === $j)>{{ $j }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="jenis" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmKec">Kecamatan</label>
                      <input type="text" class="form-control {{ $err('nama_kecamatan') }}" id="fmKec" name="nama_kecamatan" value="{{ $val('nama_kecamatan') }}" />
                      <x-ferr for="nama_kecamatan" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmKodeKec">Kode Kec.</label>
                      <input type="text" class="form-control mono {{ $err('kode_kecamatan') }}" id="fmKodeKec" name="kode_kecamatan" value="{{ $val('kode_kecamatan') }}" inputmode="numeric" />
                      <x-ferr for="kode_kecamatan" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmKab">Kabupaten/Kota</label>
                      <input type="text" class="form-control {{ $err('nama_kabupaten') }}" id="fmKab" name="nama_kabupaten" value="{{ $val('nama_kabupaten') }}" />
                      <x-ferr for="nama_kabupaten" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmKodeKab">Kode Kab.</label>
                      <input type="text" class="form-control mono {{ $err('kode_kabupaten') }}" id="fmKodeKab" name="kode_kabupaten" value="{{ $val('kode_kabupaten') }}" inputmode="numeric" />
                      <x-ferr for="kode_kabupaten" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmProv">Provinsi</label>
                      <input type="text" class="form-control {{ $err('nama_provinsi') }}" id="fmProv" name="nama_provinsi" value="{{ $val('nama_provinsi') }}" />
                      <x-ferr for="nama_provinsi" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label" for="fmKodeProv">Kode Prov.</label>
                      <input type="text" class="form-control mono {{ $err('kode_provinsi') }}" id="fmKodeProv" name="kode_provinsi" value="{{ $val('kode_provinsi') }}" inputmode="numeric" />
                      <x-ferr for="kode_provinsi" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmKodePos">Kode Pos</label>
                      <input type="text" class="form-control mono {{ $err('kode_pos') }}" id="fmKodePos" name="kode_pos" value="{{ $val('kode_pos') }}" inputmode="numeric" maxlength="5" pattern="\d{5}" />
                      <x-ferr for="kode_pos" pesan="Kode pos 5 digit angka." />
                    </div>
                </div></div>
              </section>

              <section class="card form-section mb-3" id="sec-kontak">
                <div class="card-header"><span class="form-section__icon tint-blue"><i class="bi bi-telephone"></i></span><div class="form-section__meta"><strong>Kontak & Alamat</strong><small>Alamat kantor dan kanal resmi</small></div></div>
                <div class="card-body"><div class="row g-3">
                    <div class="col-md-12">
                      <label class="form-label" for="fmAlamat">Alamat Kantor Desa</label>
                      <input type="text" class="form-control {{ $err('alamat_kantor') }}" id="fmAlamat" name="alamat_kantor" value="{{ $val('alamat_kantor') }}" />
                      <x-ferr for="alamat_kantor" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTelepon">Telepon</label>
                      <input type="text" class="form-control {{ $err('telepon') }}" id="fmTelepon" name="telepon" value="{{ $val('telepon') }}" />
                      <x-ferr for="telepon" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmEmail">Email</label>
                      <input type="email" class="form-control {{ $err('email') }}" id="fmEmail" name="email" value="{{ $val('email') }}" />
                      <x-ferr for="email" pesan="Format email tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmWebsite">Website</label>
                      <input type="url" class="form-control {{ $err('website') }}" id="fmWebsite" name="website" value="{{ $val('website') }}" />
                      <x-ferr for="website" pesan="Alamat website harus diawali https://" />
                    </div>
                </div></div>
              </section>

              <section class="card form-section mb-3" id="sec-pejabat">
                <div class="card-header"><span class="form-section__icon tint-amber"><i class="bi bi-person-badge"></i></span><div class="form-section__meta"><strong>Pejabat Desa</strong><small>Kepala Desa & Sekretaris</small></div></div>
                <div class="card-body"><div class="row g-3">
                    <div class="col-12"><div class="form-hint"><i class="bi bi-info-circle"></i> Penanda tangan surat diambil dari perangkat aktif di modul <a href="{{ route('pemerintah-desa.index') }}">Pemerintah Desa</a> (jabatan berkode KADES/SEKDES). Isian di bawah hanya dipakai bila jabatan tersebut kosong.</div></div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmKades">Nama Kepala Desa</label>
                      <input type="text" class="form-control {{ $err('nama_kepala_desa') }}" id="fmKades" name="nama_kepala_desa" value="{{ $val('nama_kepala_desa') }}" />
                      <x-ferr for="nama_kepala_desa" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmNipKades">NIP Kepala Desa</label>
                      <input type="text" class="form-control mono {{ $err('nip_kepala_desa') }}" id="fmNipKades" name="nip_kepala_desa" value="{{ $val('nip_kepala_desa') }}" placeholder="Kosongkan bila tidak ada" />
                      <x-ferr for="nip_kepala_desa" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmSekdes">Nama Sekretaris Desa</label>
                      <input type="text" class="form-control {{ $err('nama_sekretaris') }}" id="fmSekdes" name="nama_sekretaris" value="{{ $val('nama_sekretaris') }}" />
                      <x-ferr for="nama_sekretaris" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmNipSekdes">NIP Sekretaris Desa</label>
                      <input type="text" class="form-control mono {{ $err('nip_sekretaris') }}" id="fmNipSekdes" name="nip_sekretaris" value="{{ $val('nip_sekretaris') }}" />
                      <x-ferr for="nip_sekretaris" />
                    </div>
                </div></div>
              </section>

              <section class="card form-section mb-3" id="sec-peta">
                <div class="card-header"><span class="form-section__icon tint-purple"><i class="bi bi-map"></i></span><div class="form-section__meta"><strong>Peta & Logo</strong><small>Koordinat kantor, luas wilayah, logo desa</small></div></div>
                <div class="card-body">
                  <div class="photo-upload mb-4">
                    @if ($identitas->logo_url)
                      <img class="photo-preview" id="logoPreview" alt="Pratinjau logo desa" src="{{ $identitas->logo_url }}" />
                    @else
                      <img class="photo-preview" id="logoPreview" alt="Pratinjau logo desa" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='92' height='92'><rect width='92' height='92' rx='16' fill='%23e8f5ee'/><g fill='%23198754'><circle cx='46' cy='40' r='16'/><rect x='26' y='60' width='40' height='8' rx='4'/></g></svg>" />
                    @endif
                    <div>
                      <label class="btn btn-soft btn-sm mb-1" for="fmLogo"><i class="bi bi-upload"></i> Unggah Logo</label>
                      <input type="file" id="fmLogo" name="logo" accept="image/*" class="d-none js-photo {{ $err('logo') }}" data-preview="#logoPreview" />
                      <div class="photo-upload__hint">Format PNG/JPG, maks. 2 MB. Latar transparan disarankan.</div>
                      <x-ferr for="logo" />
                    </div>
                  </div>
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmLat">Latitude</label>
                      <input type="text" class="form-control mono {{ $err('latitude') }}" id="fmLat" name="latitude" value="{{ $val('latitude') }}" inputmode="decimal" />
                      <x-ferr for="latitude" pesan="Latitude antara -90 s.d. 90." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmLng">Longitude</label>
                      <input type="text" class="form-control mono {{ $err('longitude') }}" id="fmLng" name="longitude" value="{{ $val('longitude') }}" inputmode="decimal" />
                      <x-ferr for="longitude" pesan="Longitude antara -180 s.d. 180." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmLuas">Luas Wilayah (km²)</label>
                      <input type="number" class="form-control {{ $err('luas_wilayah') }}" id="fmLuas" name="luas_wilayah" value="{{ $val('luas_wilayah') }}" step="0.01" min="0" />
                      <x-ferr for="luas_wilayah" />
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <button type="reset" class="btn btn-ghost">Batalkan Perubahan</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">Simpan Perubahan</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
@endpush

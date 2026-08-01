@extends('layouts.app')

@section('title', ($kematian->exists ? 'Ubah' : 'Tambah').' Kematian — Smart Desa')

@push('styles')
  <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" />
@endpush

@php
  $val = fn (string $f, $d = '') => old($f, $kematian->getAttribute($f) ?? $d);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $kematian->exists ? 'Ubah' : 'Tambah' }} <span>Kematian</span></h1>
            <p>Catat kematian; status penduduk otomatis menjadi meninggal.</p>
          </div>
          <a href="{{ route('kematian.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> Kembali
          </a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" novalidate data-entity="Kematian" data-title-html="Kematian"
              action="{{ $kematian->exists ? route('kematian.update', $kematian) : route('kematian.store') }}">
          @csrf
          @if ($kematian->exists) @method('PUT') @endif
          <div class="form-layout">

            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-alm" data-nav class="active"><i class="bi bi-person"></i> Data Almarhum</a>
              <a href="#sec-mati" data-nav><i class="bi bi-file-earmark-medical"></i> Data Kematian</a>
            </nav>

            <div class="form-sections">

              <!-- 1. DATA ALMARHUM/AH -->
              <section class="card form-section mb-3" id="sec-alm">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-person"></i></span>
                  <div class="form-section__meta"><strong>Data Almarhum/ah</strong><small>Identitas penduduk yang meninggal</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmNik">NIK</label>
                      @php $nik = $val('nik'); @endphp
                      <select class="form-select js-penduduk-select @error('nik') is-invalid @enderror" id="fmNik" name="nik"
                              data-url="{{ route('penduduk.cari') }}" data-placeholder="Ketik nama atau NIK…" required>
                        <option value=""></option>
                        @if ($nik)<option value="{{ $nik }}" selected>{{ $val('nama') ? $val('nama').' - '.$nik : $nik }}</option>@endif
                      </select>
                      <x-ferr for="nik" pesan="Pilih penduduk yang meninggal (ketik nama atau NIK)." />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label req" for="fmNama">Nama Lengkap</label>
                      <input type="text" class="form-control @error('nama') is-invalid @enderror" id="fmNama" name="nama" placeholder="Sesuai KTP" required value="{{ $val('nama') }}" />
                      <x-ferr for="nama" pesan="Nama lengkap wajib diisi." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label req d-block">Jenis Kelamin</label>
                      <div class="segmented" role="radiogroup" aria-label="Jenis kelamin">
                        <input type="radio" name="jenis_kelamin" id="fmSexL" value="L" required @checked($val('jenis_kelamin') === 'L') />
                        <label for="fmSexL"><i class="bi bi-gender-male"></i> L</label>
                        <input type="radio" name="jenis_kelamin" id="fmSexP" value="P" @checked($val('jenis_kelamin') === 'P') />
                        <label for="fmSexP"><i class="bi bi-gender-female"></i> P</label>
                      </div>
                      <div class="form-hint text-danger d-none" id="sexError">Pilih jenis kelamin.</div>
                      <x-ferr for="jenis_kelamin" pesan="Pilih jenis kelamin." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTempatLahir">Tempat Lahir</label>
                      <input type="text" class="form-control @error('tempat_lahir') is-invalid @enderror" id="fmTempatLahir" name="tempat_lahir" placeholder="mis. Cianjur" value="{{ $val('tempat_lahir') }}" />
                      <x-ferr for="tempat_lahir" pesan="Tempat lahir tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTglLahir">Tanggal Lahir</label>
                      <x-datepicker id="fmTglLahir" name="tanggal_lahir" :value="old('tanggal_lahir', $kematian->tanggal_lahir?->format('Y-m-d'))" pesan="Tanggal lahir tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmDusun">Dusun</label>
                      <select class="form-select @error('dusun') is-invalid @enderror" id="fmDusun" name="dusun" required>
                        <option value="" @selected(! $val('dusun')) disabled>- Pilih Dusun -</option>
                        @foreach ($dusunList as $d)
                          <option @selected($val('dusun') === $d)>{{ $d }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="dusun" pesan="Silakan pilih dusun." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 2. DATA KEMATIAN -->
              <section class="card form-section mb-3" id="sec-mati">
                <div class="card-header">
                  <span class="form-section__icon tint-rose"><i class="bi bi-file-earmark-medical"></i></span>
                  <div class="form-section__meta"><strong>Data Kematian</strong><small>Waktu, sebab, dan pelaporan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmTglMati">Tanggal Meninggal</label>
                      <x-datepicker id="fmTglMati" name="tanggal_mati" :value="old('tanggal_mati', $kematian->tanggal_mati?->format('Y-m-d'))" :required="true" pesan="Tanggal meninggal wajib diisi." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmSebab">Sebab</label>
                      <select class="form-select @error('sebab') is-invalid @enderror" id="fmSebab" name="sebab">
                        <option value="">- Pilih -</option>
                        @foreach ($sebabList as $s)
                          <option @selected($val('sebab') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="sebab" pesan="Pilih sebab kematian." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTempatMati">Tempat Meninggal</label>
                      <select class="form-select @error('tempat_mati') is-invalid @enderror" id="fmTempatMati" name="tempat_mati">
                        <option value="">- Pilih -</option>
                        @foreach ($tempatList as $t)
                          <option @selected($val('tempat_mati') === $t)>{{ $t }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="tempat_mati" pesan="Pilih tempat meninggal." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmNoSurat">No. Surat Kematian</label>
                      <input type="text" class="form-control @error('no_surat') is-invalid @enderror" id="fmNoSurat" name="no_surat" placeholder="Opsional" value="{{ $val('no_surat') }}" />
                      <x-ferr for="no_surat" pesan="Nomor surat tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPelapor">Pelapor</label>
                      <input type="text" class="form-control @error('pelapor') is-invalid @enderror" id="fmPelapor" name="pelapor" placeholder="mis. Keluarga" value="{{ $val('pelapor') }}" />
                      <x-ferr for="pelapor" pesan="Pelapor tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmStatus">Status</label>
                      <select class="form-select @error('status') is-invalid @enderror" id="fmStatus" name="status">
                        @foreach (['Tercatat', 'Proses'] as $s)
                          <option @selected($val('status', 'Tercatat') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="status" pesan="Pilih status." />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmPenyebab">Keterangan Penyebab</label>
                      <textarea class="form-control @error('penyebab_detail') is-invalid @enderror" id="fmPenyebab" name="penyebab_detail" rows="2" placeholder="Opsional">{{ $val('penyebab_detail') }}</textarea>
                      <x-ferr for="penyebab_detail" pesan="Keterangan tidak valid." />
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('kematian.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $kematian->exists ? 'Perbarui Kematian' : 'Simpan Kematian' }}</span></button>
                </div>
              </div>

            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
@endpush

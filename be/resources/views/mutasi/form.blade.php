@extends('layouts.app')

@section('title', ($mutasi->exists ? 'Ubah' : 'Tambah').' Mutasi — Smart Desa')

@push('styles')
  <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" />
@endpush

@php
  $val = fn (string $f, $d = '') => old($f, $mutasi->getAttribute($f) ?? $d);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $mutasi->exists ? 'Ubah' : 'Tambah' }} <span>Mutasi</span></h1>
            <p>Catat perpindahan penduduk sesuai dokumen resmi.</p>
          </div>
          <a href="{{ route('mutasi.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> Kembali
          </a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" novalidate data-entity="Mutasi" data-title-html="Mutasi"
              action="{{ $mutasi->exists ? route('mutasi.update', $mutasi) : route('mutasi.store') }}">
          @csrf
          @if ($mutasi->exists) @method('PUT') @endif
          <div class="form-layout">

            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-mutasi" data-nav class="active"><i class="bi bi-arrow-left-right"></i> Data Mutasi</a>
              <a href="#sec-penduduk" data-nav><i class="bi bi-person"></i> Data Penduduk</a>
              <a href="#sec-pindah" data-nav><i class="bi bi-signpost-split"></i> Perpindahan</a>
            </nav>

            <div class="form-sections">

              <!-- 1. DATA MUTASI -->
              <section class="card form-section mb-3" id="sec-mutasi">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-arrow-left-right"></i></span>
                  <div class="form-section__meta"><strong>Data Mutasi</strong><small>Jenis, waktu, dan dokumen pencatatan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmJenis">Jenis Mutasi</label>
                      <select class="form-select @error('jenis_mutasi') is-invalid @enderror" id="fmJenis" name="jenis_mutasi" required>
                        <option value="" @selected(! $val('jenis_mutasi')) disabled>- Pilih Jenis -</option>
                        @foreach (($referensi['jenis_mutasi'] ?? []) as $j)
                          <option @selected($val('jenis_mutasi') === $j)>{{ $j }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="jenis_mutasi" pesan="Pilih jenis mutasi." />
                      <div class="form-hint">Kelahiran &amp; kematian dicatat lewat modulnya masing-masing.</div>
                    </div>
                    <div class="col-md-3">
                      <label class="form-label req" for="fmTanggal">Tanggal Mutasi</label>
                      <x-datepicker id="fmTanggal" name="tanggal" :value="old('tanggal', $mutasi->tanggal?->format('Y-m-d'))" :required="true" pesan="Tanggal mutasi wajib diisi." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmNoSurat">No. Surat</label>
                      <input type="text" class="form-control @error('no_surat') is-invalid @enderror" id="fmNoSurat" name="no_surat" placeholder="mis. 470/0101/DS/2026" value="{{ $val('no_surat') }}" />
                      <x-ferr for="no_surat" pesan="Nomor surat tidak valid." />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label req" for="fmStatus">Status</label>
                      <select class="form-select @error('status') is-invalid @enderror" id="fmStatus" name="status">
                        @foreach (['Tercatat', 'Proses'] as $s)
                          <option @selected($val('status', 'Tercatat') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="status" pesan="Pilih status." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 2. DATA PENDUDUK -->
              <section class="card form-section mb-3" id="sec-penduduk">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-person"></i></span>
                  <div class="form-section__meta"><strong>Data Penduduk</strong><small>Identitas penduduk yang bermutasi</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmNik">NIK</label>
                      @php $nik = $val('nik'); @endphp
                      <select class="form-select js-penduduk-select @error('nik') is-invalid @enderror" id="fmNik" name="nik"
                              data-url="{{ route('penduduk.cari') }}" data-placeholder="Ketik nama atau NIK…" required>
                        <option value=""></option>
                        @if ($nik)
                          <option value="{{ $nik }}" selected>{{ $val('nama') ? $val('nama').' - '.$nik : $nik }}</option>
                        @endif
                      </select>
                      <x-ferr for="nik" pesan="Pilih penduduk (ketik nama atau NIK)." />
                      <div class="form-hint">Penduduk pindah masuk didaftarkan lebih dulu di Data Penduduk.</div>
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
                      <label class="form-label req" for="fmDusun">Dusun</label>
                      <select class="form-select @error('dusun') is-invalid @enderror" id="fmDusun" name="dusun" required>
                        <option value="" @selected(! $val('dusun')) disabled>- Pilih Dusun -</option>
                        @foreach ($dusunList as $d)
                          <option @selected($val('dusun') === $d)>{{ $d }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="dusun" pesan="Silakan pilih dusun." />
                      <div class="form-hint">Dusun tujuan (pindah masuk) atau dusun asal penduduk.</div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- 3. PERPINDAHAN -->
              <section class="card form-section mb-3" id="sec-pindah">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-signpost-split"></i></span>
                  <div class="form-section__meta"><strong>Perpindahan &amp; Keterangan</strong><small>Alamat asal/tujuan dan alasan perpindahan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <!-- Muncul saat 'Pindah Masuk' -->
                    <div class="col-md-6 cond-group @if($val('jenis_mutasi') === 'Pindah Masuk') show @endif" id="condAsal">
                      <div class="w-100">
                        <label class="form-label" for="fmAsal">Alamat Asal</label>
                        <input type="text" class="form-control @error('asal') is-invalid @enderror" id="fmAsal" name="asal" placeholder="mis. Desa Sukamaju, Kec. Cibeber, Cianjur" value="{{ $val('asal') }}" />
                        <x-ferr for="asal" pesan="Alamat asal wajib diisi untuk Pindah Masuk." />
                        <div class="form-hint">Desa/kelurahan asal penduduk yang pindah masuk.</div>
                      </div>
                    </div>
                    <!-- Muncul saat 'Pindah Keluar' -->
                    <div class="col-md-6 cond-group @if($val('jenis_mutasi') === 'Pindah Keluar') show @endif" id="condTujuan">
                      <div class="w-100">
                        <label class="form-label" for="fmTujuan">Alamat Tujuan</label>
                        <input type="text" class="form-control @error('tujuan') is-invalid @enderror" id="fmTujuan" name="tujuan" placeholder="mis. Kel. Antapani, Kota Bandung" value="{{ $val('tujuan') }}" />
                        <x-ferr for="tujuan" pesan="Alamat tujuan wajib diisi untuk Pindah Keluar." />
                        <div class="form-hint">Desa/kelurahan tujuan penduduk yang pindah keluar.</div>
                      </div>
                    </div>
                    <!-- Muncul saat kedua jenis -->
                    <div class="col-md-6 cond-group @if(in_array($val('jenis_mutasi'), ['Pindah Masuk', 'Pindah Keluar'])) show @endif" id="condAlasan">
                      <div class="w-100">
                        <label class="form-label" for="fmAlasan">Alasan Pindah</label>
                        <select class="form-select @error('alasan') is-invalid @enderror" id="fmAlasan" name="alasan">
                          <option value="">- Pilih Alasan -</option>
                          @foreach (($referensi['alasan_mutasi'] ?? []) as $a)
                            <option @selected($val('alasan') === $a)>{{ $a }}</option>
                          @endforeach
                        </select>
                        <x-ferr for="alasan" pesan="Pilih alasan pindah." />
                      </div>
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmKeterangan">Keterangan</label>
                      <textarea class="form-control @error('keterangan') is-invalid @enderror" id="fmKeterangan" name="keterangan" rows="2" placeholder="Opsional">{{ $val('keterangan') }}</textarea>
                      <x-ferr for="keterangan" pesan="Keterangan tidak valid." />
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('mutasi.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $mutasi->exists ? 'Perbarui Mutasi' : 'Simpan Mutasi' }}</span></button>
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
  <script src="{{ asset('assets/js/mutasi-form.js') }}"></script>
@endpush

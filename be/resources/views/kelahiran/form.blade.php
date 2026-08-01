@extends('layouts.app')

@section('title', ($kelahiran->exists ? 'Ubah' : 'Tambah').' Kelahiran — Smart Desa')

@push('styles')
  <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" />
@endpush

@php
  $val = fn (string $f, $d = '') => old($f, $kelahiran->getAttribute($f) ?? $d);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $kelahiran->exists ? 'Ubah' : 'Tambah' }} <span>Kelahiran</span></h1>
            <p>Catat kelahiran; bayi otomatis terdaftar sebagai penduduk baru (mengikuti KK ibu).</p>
          </div>
          <a href="{{ route('kelahiran.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> Kembali
          </a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" novalidate data-entity="Kelahiran" data-title-html="Kelahiran"
              action="{{ $kelahiran->exists ? route('kelahiran.update', $kelahiran) : route('kelahiran.store') }}">
          @csrf
          @if ($kelahiran->exists) @method('PUT') @endif
          <div class="form-layout">

            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-anak" data-nav class="active"><i class="bi bi-balloon-heart"></i> Data Anak</a>
              <a href="#sec-ortu" data-nav><i class="bi bi-people"></i> Orang Tua</a>
            </nav>

            <div class="form-sections">

              <!-- 1. DATA ANAK -->
              <section class="card form-section mb-3" id="sec-anak">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-balloon-heart"></i></span>
                  <div class="form-section__meta"><strong>Data Anak</strong><small>Identitas bayi &amp; kelahiran</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmNoAkta">No. Akta Kelahiran</label>
                      <input type="text" class="form-control @error('no_akta') is-invalid @enderror" id="fmNoAkta" name="no_akta" value="{{ $val('no_akta') }}" />
                      <x-ferr for="no_akta" pesan="Nomor akta tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmNikAnak">NIK Anak</label>
                      <input type="text" class="form-control mono @error('nik_anak') is-invalid @enderror" id="fmNikAnak" name="nik_anak" inputmode="numeric" maxlength="16" placeholder="16 digit angka" required value="{{ $val('nik_anak') }}" />
                      <x-ferr for="nik_anak" pesan="NIK anak wajib diisi, 16 digit angka." />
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
                    <div class="col-md-6">
                      <label class="form-label req" for="fmNamaAnak">Nama Anak</label>
                      <input type="text" class="form-control @error('nama_anak') is-invalid @enderror" id="fmNamaAnak" name="nama_anak" placeholder="Nama lengkap" required value="{{ $val('nama_anak') }}" />
                      <x-ferr for="nama_anak" pesan="Nama anak wajib diisi." />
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
                    <div class="col-md-3">
                      <label class="form-label" for="fmAnakKe">Anak Ke-</label>
                      <input type="number" class="form-control @error('anak_ke') is-invalid @enderror" id="fmAnakKe" name="anak_ke" min="1" placeholder="1" value="{{ $val('anak_ke') }}" />
                      <x-ferr for="anak_ke" pesan="Nomor anak tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTempatLahir">Tempat Lahir</label>
                      <input type="text" class="form-control @error('tempat_lahir') is-invalid @enderror" id="fmTempatLahir" name="tempat_lahir" placeholder="mis. Cianjur" value="{{ $val('tempat_lahir') }}" />
                      <x-ferr for="tempat_lahir" pesan="Tempat lahir tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmTglLahir">Tanggal Lahir</label>
                      <x-datepicker id="fmTglLahir" name="tanggal_lahir" :value="old('tanggal_lahir', $kelahiran->tanggal_lahir?->format('Y-m-d'))" :required="true" pesan="Tanggal lahir wajib diisi." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmJamLahir">Jam Lahir</label>
                      <x-timepicker id="fmJamLahir" name="jam_lahir" :value="old('jam_lahir', substr($kelahiran->jam_lahir ?? '', 0, 5))" pesan="Jam lahir tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmBerat">Berat (kg)</label>
                      <input type="number" class="form-control @error('berat_kg') is-invalid @enderror" id="fmBerat" name="berat_kg" step="0.1" placeholder="3.2" value="{{ $val('berat_kg') }}" />
                      <x-ferr for="berat_kg" pesan="Berat tidak valid (kg)." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPanjang">Panjang (cm)</label>
                      <input type="number" class="form-control @error('panjang_cm') is-invalid @enderror" id="fmPanjang" name="panjang_cm" placeholder="49" value="{{ $val('panjang_cm') }}" />
                      <x-ferr for="panjang_cm" pesan="Panjang tidak valid (cm)." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPenolong">Penolong Kelahiran</label>
                      <select class="form-select @error('penolong') is-invalid @enderror" id="fmPenolong" name="penolong">
                        <option value="">- Pilih -</option>
                        @foreach (($penolongList) as $p)
                          <option @selected($val('penolong') === $p)>{{ $p }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="penolong" pesan="Pilih penolong kelahiran." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 2. DATA ORANG TUA -->
              <section class="card form-section mb-3" id="sec-ortu">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-people"></i></span>
                  <div class="form-section__meta"><strong>Data Orang Tua</strong><small>Ayah, ibu, dan domisili</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmNikAyah">NIK Ayah</label>
                      @php $nikAyah = $val('nik_ayah'); @endphp
                      <select class="form-select js-penduduk-select @error('nik_ayah') is-invalid @enderror" id="fmNikAyah" name="nik_ayah"
                              data-url="{{ route('penduduk.cari') }}" data-placeholder="Ketik nama atau NIK…">
                        <option value=""></option>
                        @if ($nikAyah)<option value="{{ $nikAyah }}" selected>{{ $val('nama_ayah') ? $val('nama_ayah').' - '.$nikAyah : $nikAyah }}</option>@endif
                      </select>
                      <x-ferr for="nik_ayah" pesan="Ayah harus penduduk terdaftar." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmNamaAyah">Nama Ayah</label>
                      <input type="text" class="form-control @error('nama_ayah') is-invalid @enderror" id="fmNamaAyah" name="nama_ayah" placeholder="Nama ayah" value="{{ $val('nama_ayah') }}" />
                      <x-ferr for="nama_ayah" pesan="Nama ayah tidak valid." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmNikIbu">NIK Ibu</label>
                      @php $nikIbu = $val('nik_ibu'); @endphp
                      <select class="form-select js-penduduk-select @error('nik_ibu') is-invalid @enderror" id="fmNikIbu" name="nik_ibu"
                              data-url="{{ route('penduduk.cari') }}" data-placeholder="Ketik nama atau NIK…" required>
                        <option value=""></option>
                        @if ($nikIbu)<option value="{{ $nikIbu }}" selected>{{ $val('nama_ibu') ? $val('nama_ibu').' - '.$nikIbu : $nikIbu }}</option>@endif
                      </select>
                      <x-ferr for="nik_ibu" pesan="Ibu wajib dipilih (bayi mengikuti KK ibu)." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmNamaIbu">Nama Ibu</label>
                      <input type="text" class="form-control @error('nama_ibu') is-invalid @enderror" id="fmNamaIbu" name="nama_ibu" placeholder="Nama ibu" value="{{ $val('nama_ibu') }}" />
                      <x-ferr for="nama_ibu" pesan="Nama ibu tidak valid." />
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

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('kelahiran.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $kelahiran->exists ? 'Perbarui Kelahiran' : 'Simpan Kelahiran' }}</span></button>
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

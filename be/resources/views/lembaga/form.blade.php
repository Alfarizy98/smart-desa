@extends('layouts.app')

@section('title', ($lembaga->exists ? 'Ubah' : 'Tambah') . ' Lembaga — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\Lembaga;
  $edit = $lembaga->exists;
  $val = fn (string $f, $d = '') => old($f, $lembaga->getAttribute($f) ?? $d);
  $tgl = fn (string $f) => old($f, $lembaga->getAttribute($f)?->format('Y-m-d') ?? '');
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $kembali = $edit ? route('lembaga.show', $lembaga) : route('lembaga.index');
@endphp

@push('styles')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $edit ? 'Ubah' : 'Tambah' }} <span>Lembaga</span></h1>
            <p id="pageSubtitle">Isi profil lembaga. Pengurus dan anggota ditambahkan di halaman rincian setelah disimpan.</p>
          </div>
          <a href="{{ $kembali }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate
              data-mode="{{ $edit ? 'edit' : 'create' }}" data-entity="Lembaga" data-title-html="Lembaga"
              action="{{ $edit ? route('lembaga.update', $lembaga) : route('lembaga.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-profil" data-nav class="active"><i class="bi bi-diagram-3"></i> Profil Lembaga</a>
              <a href="#sec-sk" data-nav><i class="bi bi-file-earmark-text"></i> SK &amp; Kontak</a>
              <a href="#sec-logo" data-nav><i class="bi bi-image"></i> Logo</a>
            </nav>

            <div>
              <section class="card form-section mb-3" id="sec-profil">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-diagram-3"></i></span>
                  <div class="form-section__meta"><strong>Profil Lembaga</strong><small>Kode, nama, kategori, status, dan deskripsi</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmKode">Kode</label>
                      <input type="text" class="form-control mono text-uppercase {{ $err('kode') }}" id="fmKode" name="kode" value="{{ $val('kode') }}" maxlength="20" required />
                      <x-ferr for="kode" pesan="Kode wajib diisi." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label req" for="fmNama">Nama Lembaga</label>
                      <input type="text" class="form-control {{ $err('nama') }}" id="fmNama" name="nama" value="{{ $val('nama') }}" maxlength="150" placeholder="mis. Karang Taruna Tunas Harapan" required />
                      <x-ferr for="nama" pesan="Nama lembaga wajib diisi." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label req" for="fmKategori">Kategori</label>
                      <select class="form-select {{ $err('kategori') }}" id="fmKategori" name="kategori" required>
                        <option value="" disabled @selected(! $val('kategori'))>- Pilih Kategori -</option>
                        @foreach (Lembaga::KATEGORI as $k)
                          <option @selected($val('kategori') === $k)>{{ $k }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="kategori" pesan="Pilih kategori." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req d-block">Status</label>
                      <div class="segmented" role="radiogroup" aria-label="Status lembaga">
                        <input type="radio" name="status" id="fmStAktif" value="Aktif" @checked($val('status', 'Aktif') === 'Aktif') />
                        <label for="fmStAktif">Aktif</label>
                        <input type="radio" name="status" id="fmStNon" value="Nonaktif" @checked($val('status', 'Aktif') === 'Nonaktif') />
                        <label for="fmStNon">Nonaktif</label>
                      </div>
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmDeskripsi">Deskripsi / Tugas Pokok</label>
                      <textarea class="form-control {{ $err('deskripsi') }}" id="fmDeskripsi" name="deskripsi" rows="3" maxlength="3000">{{ $val('deskripsi') }}</textarea>
                      <x-ferr for="deskripsi" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-sk">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-file-earmark-text"></i></span>
                  <div class="form-section__meta"><strong>SK Pembentukan &amp; Kontak</strong><small>Dasar hukum pembentukan, sekretariat, dan nomor yang bisa dihubungi</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-7">
                      <label class="form-label" for="fmNoSk">Nomor SK Pembentukan</label>
                      <input type="text" class="form-control {{ $err('no_sk') }}" id="fmNoSk" name="no_sk" value="{{ $val('no_sk') }}" maxlength="100" placeholder="mis. 141/05/SK/2026" />
                      <x-ferr for="no_sk" />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label" for="fmTglSk">Tanggal SK</label>
                      <x-datepicker id="fmTglSk" name="tanggal_sk" :value="$tgl('tanggal_sk')" />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmAlamat">Alamat Sekretariat</label>
                      <input type="text" class="form-control {{ $err('alamat') }}" id="fmAlamat" name="alamat" value="{{ $val('alamat') }}" maxlength="200" />
                      <x-ferr for="alamat" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTelepon">Telepon</label>
                      <input type="tel" class="form-control mono {{ $err('telepon') }}" id="fmTelepon" name="telepon" value="{{ $val('telepon') }}" maxlength="20" />
                      <x-ferr for="telepon" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-logo">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-image"></i></span>
                  <div class="form-section__meta"><strong>Logo</strong><small>Opsional</small></div>
                </div>
                <div class="card-body">
                  @include('pembangunan._foto', ['foto' => $lembaga->logo_url, 'punya' => (bool) $lembaga->logo, 'id' => 'fm', 'field' => 'logo'])
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ $kembali }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Lembaga' : 'Simpan Lembaga' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('modals')
  @can('artikel.lihat')
    @include('media._pemilih')
  @endcan
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  @can('artikel.lihat')
    <script src="{{ asset('assets/js/media-pemilih.js') }}"></script>
  @endcan
  <script src="{{ asset('assets/js/pembangunan-form.js') }}?v={{ filemtime(public_path('assets/js/pembangunan-form.js')) }}"></script>
@endpush

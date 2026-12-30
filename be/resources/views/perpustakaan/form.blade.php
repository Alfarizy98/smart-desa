@extends('layouts.app')

@section('title', ($buku->exists ? 'Ubah' : 'Tambah') . ' Buku — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@use('App\Models\PerpustakaanBuku', 'Buku')

@php
  $edit = $buku->exists;
  $val = fn (string $f, $d = '') => old($f, $buku->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $maksKb = Buku::maksUnggahKb();
  $maksMb = number_format($maksKb / 1024, 0, ',', '.');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $edit ? 'Ubah' : 'Tambah' }} <span>Buku</span></h1>
            <p id="pageSubtitle">Lengkapi data buku dan lampirkan berkas PDF-nya.</p>
          </div>
          <a href="{{ route('perpustakaan.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate
              data-mode="{{ $edit ? 'edit' : 'create' }}" data-entity="Buku" data-title-html="Buku"
              action="{{ $edit ? route('perpustakaan.update', $buku) : route('perpustakaan.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-berkas" data-nav class="active"><i class="bi bi-file-earmark-pdf"></i> Berkas PDF</a>
              <a href="#sec-data" data-nav><i class="bi bi-book"></i> Data Buku</a>
              <a href="#sec-sampul" data-nav><i class="bi bi-image"></i> Sampul</a>
            </nav>

            <div>
              <section class="card form-section mb-3" id="sec-berkas">
                <div class="card-header">
                  <span class="form-section__icon tint-rose"><i class="bi bi-file-earmark-pdf"></i></span>
                  <div class="form-section__meta"><strong>Berkas PDF</strong><small>Pilih dari Media &amp; Library atau unggah berkas baru</small></div>
                </div>
                <div class="card-body">
                  @if ($edit)
                    <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2">
                      <span class="small"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> <strong>{{ $buku->file_nama_asli }}</strong> · {{ $buku->ukuran_label }}</span>
                      <a href="{{ route('perpustakaan.berkas', $buku) }}" target="_blank" rel="noopener" class="btn btn-soft btn-sm"><i class="bi bi-eye"></i> Lihat PDF</a>
                    </div>
                  @endif
                  <input type="hidden" id="ppFileMedia" name="file_media" value="{{ old('file_media') }}" />
                  @can('artikel.lihat')
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                      <button type="button" class="btn btn-soft btn-sm d-inline-flex align-items-center gap-2" id="ppPilihPdf"
                              data-pilih-media data-jenis="pdf" data-folder="PDF" data-input="#ppFileMedia">
                        <i class="bi bi-file-earmark-pdf text-danger"></i> Pilih PDF dari Media &amp; Library
                      </button>
                      <span class="text-muted-2 small">atau unggah langsung:</span>
                    </div>
                  @endcan
                  <label class="visually-hidden" for="ppPdf">Unggah PDF</label>
                  <input type="file" class="form-control {{ $err('file_pdf') }}" id="ppPdf" name="file_pdf" accept="application/pdf,.pdf" data-maks-kb="{{ $maksKb }}" />
                  <div class="form-hint mt-1"><i class="bi bi-info-circle"></i> PDF maksimal {{ $maksMb }} MB per unggahan. Berkas otomatis tercatat di Media &amp; Library.{{ $edit ? ' Kosongkan bila berkas tidak diganti.' : '' }}</div>
                  <div class="text-danger small mt-1" id="ppBesar" role="alert" hidden></div>
                  <x-ferr for="file_pdf" />
                  <x-ferr for="file_media" />
                  <div id="ppTerpilih" hidden>
                    <div class="alert alert-success d-flex align-items-center justify-content-between gap-2 mt-2 mb-0">
                      <span class="small"><i class="bi bi-check-circle-fill"></i> Dipilih dari Media &amp; Library: <strong id="ppTerpilihNama">-</strong></span>
                      <button type="button" class="btn btn-ghost btn-sm" id="ppBatal"><i class="bi bi-x-lg"></i> Batal</button>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-data">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-book"></i></span>
                  <div class="form-section__meta"><strong>Data Buku</strong><small>Judul, penulis, kategori, dan ringkasan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req" for="fmJudul">Judul Buku</label>
                      <input type="text" class="form-control {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ $val('judul') }}" maxlength="200" required />
                      <x-ferr for="judul" pesan="Judul wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmPenulis">Penulis</label>
                      <input type="text" class="form-control {{ $err('penulis') }}" id="fmPenulis" name="penulis" value="{{ $val('penulis') }}" maxlength="150" />
                      <x-ferr for="penulis" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmPenerbit">Penerbit</label>
                      <input type="text" class="form-control {{ $err('penerbit') }}" id="fmPenerbit" name="penerbit" value="{{ $val('penerbit') }}" maxlength="150" />
                      <x-ferr for="penerbit" />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label req" for="fmKategori">Kategori</label>
                      <select class="form-select {{ $err('kategori') }}" id="fmKategori" name="kategori" required>
                        <option value="" disabled @selected(! $val('kategori'))>- Pilih Kategori -</option>
                        @foreach (Buku::KATEGORI as $k)<option @selected($val('kategori') === $k)>{{ $k }}</option>@endforeach
                      </select>
                      <x-ferr for="kategori" pesan="Pilih kategori." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmTahun">Tahun Terbit</label>
                      <input type="number" class="form-control mono {{ $err('tahun') }}" id="fmTahun" name="tahun" value="{{ $val('tahun') }}" min="1800" max="{{ now()->year + 1 }}" />
                      <x-ferr for="tahun" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmIsbn">ISBN</label>
                      <input type="text" class="form-control mono {{ $err('isbn') }}" id="fmIsbn" name="isbn" value="{{ $val('isbn') }}" maxlength="20" />
                      <x-ferr for="isbn" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmDeskripsi">Ringkasan</label>
                      <textarea class="form-control {{ $err('deskripsi') }}" id="fmDeskripsi" name="deskripsi" rows="4" maxlength="5000">{{ $val('deskripsi') }}</textarea>
                      <x-ferr for="deskripsi" />
                    </div>
                    <div class="col-12">
                      <label class="form-label req d-block">Status</label>
                      <div class="segmented" role="radiogroup" aria-label="Status buku">
                        <input type="radio" name="status" id="fmTerbit" value="Terbit" @checked($val('status', 'Terbit') === 'Terbit') />
                        <label for="fmTerbit"><i class="bi bi-globe2"></i> Terbit</label>
                        <input type="radio" name="status" id="fmDraf" value="Draf" @checked($val('status', 'Terbit') === 'Draf') />
                        <label for="fmDraf"><i class="bi bi-file-earmark"></i> Draf</label>
                      </div>
                      <div class="form-hint mt-1">Terbitkan hanya buku yang boleh disebarluaskan (karya sendiri, buku pemerintah, lisensi terbuka, atau sudah berizin).</div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-sampul">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-image"></i></span>
                  <div class="form-section__meta"><strong>Sampul</strong><small>Opsional. Tanpa gambar, sampul dibuat dari judul</small></div>
                </div>
                <div class="card-body">
                  @include('pembangunan._foto', ['foto' => $buku->sampul_url, 'punya' => (bool) $buku->sampul, 'id' => 'fm', 'field' => 'sampul'])
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('perpustakaan.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Buku' : 'Simpan Buku' }}</span></button>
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
  <script src="{{ asset('assets/js/perpustakaan-form.js') }}?v={{ filemtime(public_path('assets/js/perpustakaan-form.js')) }}"></script>
@endpush

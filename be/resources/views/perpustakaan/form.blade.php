@extends('layouts.app')

@section('title', ($buku->exists ? 'Ubah' : 'Tambah') . ' Buku — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@use('App\Models\PerpustakaanBuku', 'Buku')

@php
  $edit = $buku->exists;
  $val = fn (string $f, $d = '') => old($f, $buku->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $maksKb = Buku::maksUnggahKb();
  $maksMb = (int) floor($maksKb / 1024);
  // pilihan sebelumnya dipertahankan bila validasi gagal
  $pdfPilihan = old('file_media') ? \App\Models\Media::find(old('file_media')) : null;
  $sampulPilihan = old('sampul_media') ? \App\Models\Media::find(old('sampul_media')) : null;
  $namaPdf = $pdfPilihan?->nama_file ?: ($edit ? $buku->file_nama_asli : null);
  $ukuranPdf = $pdfPilihan ? (new Buku(['file_ukuran' => $pdfPilihan->ukuran]))->ukuran_label : ($edit ? $buku->ukuran_label : null);
  $kosong = 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 120"><rect width="90" height="120" fill="#eef2ee"/><path d="M27 70l12-14 8 9 6-6 12 11z" fill="#c5d0c8"/><circle cx="34" cy="46" r="5" fill="#c5d0c8"/></svg>');
  $sampulUrl = $sampulPilihan ? \Illuminate\Support\Facades\Storage::disk('public')->url($sampulPilihan->path) : $buku->sampul_url;@endphp

@push('styles')
  <link href="{{ asset('assets/css/perpustakaan.css') }}?v={{ filemtime(public_path('assets/css/perpustakaan.css')) }}" rel="stylesheet" />
@endpush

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

        <form id="dataForm" method="post" novalidate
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
                  <div class="form-section__meta"><strong>Berkas PDF</strong><small>Diambil dari Media &amp; Library</small></div>
                </div>
                <div class="card-body">
                  <input type="hidden" id="ppFileMedia" name="file_media" value="{{ old('file_media') }}" />
                  <div class="pp-pilih @error('file_media') is-invalid @enderror">
                    <i class="bi bi-file-earmark-pdf-fill pp-pilih__ikon @if(! $namaPdf) is-kosong @endif" id="ppIkon" aria-hidden="true"></i>
                    <div class="pp-pilih__teks" aria-live="polite">
                      <strong id="ppNama">{{ $namaPdf ?? 'Belum ada berkas dipilih' }}</strong>
                      <small id="ppUkuran">{{ $namaPdf ? $ukuranPdf : 'Pilih PDF yang sudah ada, atau unggah dari komputer lewat tombol di samping.' }}</small>
                    </div>
                    <div class="d-flex gap-2">
                      @if ($edit)
                        <a href="{{ route('perpustakaan.berkas', $buku) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><i class="bi bi-eye"></i> Lihat PDF</a>
                      @endif
                      <button type="button" class="btn btn-soft btn-sm d-inline-flex align-items-center gap-2" id="ppPilihPdf"
                              data-pilih-media data-satu data-jenis="pdf" data-folder="PDF" data-input="#ppFileMedia">
                        <i class="bi bi-collection"></i> Pilih dari Media &amp; Library
                      </button>
                    </div>
                  </div>
                  <x-ferr for="file_media" />
                  <div class="form-hint mt-2"><i class="bi bi-info-circle"></i> Belum ada di library? Tekan <strong>Unggah PDF dari Komputer</strong> di jendela pilihan (maks. {{ $maksMb }} MB). Berkasnya tersimpan di Media &amp; Library.</div>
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
                  <input type="hidden" id="ppSampulMedia" name="sampul_media" value="{{ old('sampul_media') }}" />
                  <div class="d-flex flex-wrap align-items-start gap-3">
                    <span class="pp-sampul pp-sampul--form"><img id="ppSampulPratinjau" alt="Pratinjau sampul" src="{{ $sampulUrl ?: $kosong }}" /></span>
                    <div>
                      <button type="button" class="btn btn-soft btn-sm" id="ppPilihSampul"
                              data-pilih-media data-satu data-folder="Gambar" data-input="#ppSampulMedia" data-preview="#ppSampulPratinjau">
                        <i class="bi bi-collection"></i> Pilih dari Media &amp; Library
                      </button>
                      @if ($buku->sampul)
                        <div class="form-check mt-2">
                          <input class="form-check-input" type="checkbox" id="ppHapusSampul" name="hapus_sampul" value="1" @checked(old('hapus_sampul')) />
                          <label class="form-check-label small text-danger" for="ppHapusSampul">Hapus sampul</label>
                        </div>
                      @endif
                      <div class="form-hint mt-2">Belum ada di library? Unggah dari komputer di jendela pilihan (gambar maks. {{ (int) (min(\App\Models\Media::MAKS_KB, $maksKb) / 1024) }} MB).</div>
                      <x-ferr for="sampul_media" />
                    </div>
                  </div>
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
  @include('media._pemilih', [
    'urlPilih' => route('perpustakaan.media'),
    'urlUnggah' => route('perpustakaan.media.unggah'),
    'bisaUnggah' => auth()->user()?->can('perpustakaan.tambah'),
    'maksPdfKb' => $maksKb,
    'maksGambarKb' => min(\App\Models\Media::MAKS_KB, $maksKb),
  ])
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/media-pemilih.js') }}?v={{ filemtime(public_path('assets/js/media-pemilih.js')) }}"></script>
  <script src="{{ asset('assets/js/perpustakaan-form.js') }}?v={{ filemtime(public_path('assets/js/perpustakaan-form.js')) }}"></script>
@endpush

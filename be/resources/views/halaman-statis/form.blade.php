@extends('layouts.app')

@php
  $ubah = $halaman->exists;
  $val = fn (string $f, $d = '') => old($f, $halaman->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $status = old('status', $halaman->status ?? 'Terbit');
@endphp

@section('title', ($ubah ? 'Ubah' : 'Tambah').' Halaman Statis — Smart Desa')

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $ubah ? 'Ubah' : 'Tambah' }} <span>Halaman Statis</span></h1>
            <p>{{ $ubah ? 'Perbarui isi halaman lalu simpan.' : 'Buat halaman tetap untuk web publik, mis. profil atau visi & misi desa.' }}</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @if ($ubah && $halaman->isTerbit())
              <a href="{{ $halaman->url }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            <a href="{{ route('halaman-statis.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
          </div>
        </div>

        <form id="halamanForm" method="post" novalidate action="{{ $ubah ? route('halaman-statis.update', $halaman) : route('halaman-statis.store') }}">
          @csrf
          @if ($ubah) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-info" data-nav class="active"><i class="bi bi-info-circle"></i> Informasi</a>
              <a href="#sec-konten" data-nav><i class="bi bi-file-text"></i> Konten</a>
            </nav>

            <div>
              <section class="card form-section mb-3" id="sec-info">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-info-circle"></i></span>
                  <div class="form-section__meta"><strong>Informasi Halaman</strong><small>Judul, alamat (slug), dan status</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req" for="fmJudul">Judul Halaman</label>
                      <input type="text" class="form-control {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ $val('judul') }}" maxlength="150" placeholder="mis. Visi & Misi" required />
                      <x-ferr for="judul" pesan="Judul halaman wajib diisi." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label req" for="fmSlug">Slug (URL)</label>
                      <div class="input-group has-validation">
                        <span class="input-group-text">/halaman/</span>
                        <input type="text" class="form-control mono {{ $err('slug') }}" id="fmSlug" name="slug" value="{{ $val('slug') }}" maxlength="170"
                               pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="terisi-otomatis-dari-judul" data-manual="{{ $ubah ? '1' : '' }}" required />
                        <x-ferr for="slug" pesan="Slug wajib diisi (huruf kecil, angka, tanda hubung)." />
                      </div>
                      <div class="form-hint">Harus unik.@if ($ubah) Tautan Menu Navbar ke halaman ini ikut diperbarui bila slug diubah.@endif</div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req d-block">Status</label>
                      <div class="segmented" role="radiogroup" aria-label="Status halaman">
                        <input type="radio" name="status" id="fmStDraf" value="Draf" @checked($status === 'Draf') />
                        <label for="fmStDraf"><i class="bi bi-pencil-square"></i> Draf</label>
                        <input type="radio" name="status" id="fmStTerbit" value="Terbit" @checked($status === 'Terbit') />
                        <label for="fmStTerbit"><i class="bi bi-globe2"></i> Terbit</label>
                      </div>
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmRingkasan">Ringkasan</label>
                      <textarea class="form-control {{ $err('ringkasan') }}" id="fmRingkasan" name="ringkasan" rows="2" maxlength="300" placeholder="Satu kalimat di bawah judul halaman (opsional).">{{ $val('ringkasan') }}</textarea>
                      <x-ferr for="ringkasan" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-konten">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-file-text"></i></span>
                  <div class="form-section__meta"><strong>Isi Halaman</strong><small>Teks, gambar, dan tabel</small></div>
                </div>
                <div class="card-body">
                  <label class="form-label req" for="fmIsi">Isi Halaman</label>
                  <textarea id="fmIsi" name="isi" rows="14" placeholder="Tulis isi halaman…">{{ $val('isi') }}</textarea>
                  <div class="invalid-feedback {{ $errors->has('isi') ? 'd-block' : '' }}" id="isiError">{{ $errors->first('isi') ?: 'Isi halaman wajib diisi.' }}</div>
                  <div class="form-hint">Skrip, formulir, dan sematan (iframe) otomatis dibuang saat disimpan.</div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('halaman-statis.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> {{ $ubah ? 'Perbarui Halaman' : 'Simpan Halaman' }}</button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('styles')
  <meta name="sd-konten-css" content="{{ asset('assets/css/konten.css') }}" />
  <link href="{{ asset('assets/css/konten.css') }}" rel="stylesheet" />
@endpush

@push('modals')
  @include('media._pemilih')
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
  <script src="{{ asset('assets/js/media-pemilih.js') }}"></script>
  <script src="{{ asset('assets/js/editor-komponen.js') }}"></script>
  <script src="{{ asset('assets/js/artikel-form.js') }}"></script>
@endpush

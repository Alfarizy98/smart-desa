@extends('layouts.app')

@php
  $ubah = $artikel->exists;
  $val = fn (string $f, $d = '') => old($f, $artikel->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $tglTerbit = old('tanggal_terbit', $artikel->tanggal_terbit?->toDateString());
  $status = old('status', $artikel->status ?? 'Draf');
@endphp

@section('title', ($ubah ? 'Ubah' : 'Tulis').' Artikel — Smart Desa')

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $ubah ? 'Ubah' : 'Tulis' }} <span>Artikel</span></h1>
            <p id="pageSubtitle">{{ $ubah ? 'Perbarui artikel lalu simpan. Perubahan langsung tampil di web bila artikel sudah terbit.' : 'Tulis berita, pengumuman, atau artikel untuk web publik desa.' }}</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @if ($ubah && $artikel->isTayang())
              <a href="{{ $artikel->url }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            <a href="{{ route('artikel.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
          </div>
        </div>

        <form id="artikelForm" method="post" enctype="multipart/form-data" novalidate
              action="{{ $ubah ? route('artikel.update', $artikel) : route('artikel.store') }}">
          @csrf
          @if ($ubah) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-info" data-nav class="active"><i class="bi bi-info-circle"></i> Informasi</a>
              <a href="#sec-gambar" data-nav><i class="bi bi-image"></i> Gambar Sampul</a>
              <a href="#sec-konten" data-nav><i class="bi bi-file-text"></i> Konten</a>
            </nav>

            <div>
              {{-- 1. INFORMASI ARTIKEL --}}
              <section class="card form-section mb-3" id="sec-info">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-info-circle"></i></span>
                  <div class="form-section__meta"><strong>Informasi Artikel</strong><small>Judul, kategori, dan status penerbitan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req" for="fmJudul">Judul Artikel</label>
                      <input type="text" class="form-control {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ $val('judul') }}" maxlength="200"
                             placeholder="mis. Musyawarah Desa Bahas APBDes 2026" required />
                      <x-ferr for="judul" pesan="Mohon masukkan judul artikel." />
                    </div>
                    <div class="col-12">
                      <label class="form-label req" for="fmSlug">Slug (URL)</label>
                      <div class="input-group has-validation">
                        <span class="input-group-text">/artikel/</span>
                        <input type="text" class="form-control mono {{ $err('slug') }}" id="fmSlug" name="slug" value="{{ $val('slug') }}" maxlength="220"
                               placeholder="terisi-otomatis-dari-judul" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-manual="{{ $ubah ? '1' : '' }}" required />
                        <x-ferr for="slug" pesan="Slug wajib diisi (huruf kecil, angka, tanda hubung)." />
                      </div>
                      <div class="form-hint">Terisi otomatis dari judul; boleh diubah manual. Harus unik.@if ($ubah) Mengubah slug akan mengubah alamat artikel.@endif</div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmKategori">Kategori</label>
                      <select class="form-select {{ $err('kategori_id') }}" id="fmKategori" name="kategori_id" required>
                        <option value="" disabled @selected(! $val('kategori_id'))>- Pilih Kategori -</option>
                        @foreach ($kategori as $k)
                          <option value="{{ $k->id }}" @selected((int) $val('kategori_id') === $k->id)>{{ $k->nama }}{{ $k->isAktif() ? '' : ' (nonaktif)' }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="kategori_id" pesan="Pilih kategori." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPenulis">Penulis</label>
                      <input type="text" class="form-control {{ $err('penulis') }}" id="fmPenulis" name="penulis" value="{{ $val('penulis') }}" maxlength="100" />
                      <x-ferr for="penulis" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTglTerbit">Tanggal Terbit</label>
                      <div class="input-group js-datepicker has-validation" id="dp-fmTglTerbit" data-td-target-input="nearest" data-td-target-toggle="nearest">
                        <input type="text" class="form-control {{ $err('tanggal_terbit') }}" id="fmTglTerbit" name="tanggal_terbit" value="{{ $tglTerbit }}" data-td-target="#dp-fmTglTerbit" autocomplete="off" placeholder="yyyy-mm-dd" />
                        <span class="input-group-text" data-td-target="#dp-fmTglTerbit" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
                        <x-ferr for="tanggal_terbit" />
                      </div>
                      <div class="form-hint">Kosongkan untuk memakai tanggal saat diterbitkan. Tanggal mendatang = terbit terjadwal.</div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req d-block">Status</label>
                      <div class="segmented" role="radiogroup" aria-label="Status artikel">
                        <input type="radio" name="status" id="fmStDraf" value="Draf" @checked($status === 'Draf') />
                        <label for="fmStDraf"><i class="bi bi-pencil-square"></i> Draf</label>
                        <input type="radio" name="status" id="fmStTerbit" value="Terbit" @checked($status === 'Terbit') />
                        <label for="fmStTerbit"><i class="bi bi-globe2"></i> Terbit</label>
                      </div>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                      <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmUtama" name="utama" value="1" @checked((bool) old('utama', $artikel->utama)) />
                        <label class="form-check-label" for="fmUtama">Jadikan artikel utama (tampil di sorotan beranda web)</label>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              {{-- 2. GAMBAR SAMPUL --}}
              <section class="card form-section mb-3" id="sec-gambar">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-image"></i></span>
                  <div class="form-section__meta"><strong>Gambar Sampul</strong><small>Tampil di daftar artikel dan bagian atas halaman</small></div>
                </div>
                <div class="card-body">
                  <div class="photo-upload">
                    <img class="photo-preview article-cover-preview" id="coverPreview" alt="Pratinjau gambar sampul"
                         data-kosong="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='240' height='150'><rect width='240' height='150' rx='16' fill='%23f0f2f4'/><circle cx='86' cy='62' r='18' fill='%23c7ced6'/><path d='M36 122l48-42 36 30 30-24 54 36z' fill='%23c7ced6'/></svg>"
                         src="{{ $artikel->gambar ? $artikel->sampul_url : "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='240' height='150'><rect width='240' height='150' rx='16' fill='%23f0f2f4'/><circle cx='86' cy='62' r='18' fill='%23c7ced6'/><path d='M36 122l48-42 36 30 30-24 54 36z' fill='%23c7ced6'/></svg>" }}" />
                    <div>
                      <div class="d-flex flex-wrap gap-2 mb-1">
                        <button type="button" class="btn btn-soft btn-sm btn-media-pilih" data-pilih-media data-input="#fmGambarMedia" data-preview="#coverPreview" data-folder="Artikel"><i class="bi bi-images"></i> Pilih dari Media Library</button>
                        <label class="btn btn-ghost btn-sm mb-0" for="fmGambar"><i class="bi bi-upload"></i> {{ $artikel->gambar ? 'Unggah Gambar Lain' : 'Unggah dari Komputer' }}</label>
                      </div>
                      <input type="file" id="fmGambar" name="gambar" accept="image/jpeg,image/png,image/webp" class="d-none" />
                      <input type="hidden" id="fmGambarMedia" name="gambar_media" value="{{ old('gambar_media') }}" />
                      <div class="photo-upload__hint">Format JPG/PNG/WEBP, maks. 2 MB. Rasio 16:10 disarankan. Gambar yang diunggah otomatis tersimpan di Media Library (folder Artikel). Tanpa gambar, sampul dibuat otomatis dari warna kategori.</div>
                      @if ($artikel->gambar)
                        <div class="form-check mt-2">
                          <input class="form-check-input" type="checkbox" id="fmHapusGambar" name="hapus_gambar" value="1" @checked(old('hapus_gambar')) />
                          <label class="form-check-label small" for="fmHapusGambar">Hapus gambar sampul</label>
                        </div>
                      @endif
                      @error('gambar')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                  </div>
                </div>
              </section>

              {{-- 3. KONTEN --}}
              <section class="card form-section mb-3" id="sec-konten">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-file-text"></i></span>
                  <div class="form-section__meta"><strong>Konten Artikel</strong><small>Ringkasan dan isi lengkap</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label" for="fmRingkasan">Ringkasan</label>
                      <textarea class="form-control {{ $err('ringkasan') }}" id="fmRingkasan" name="ringkasan" rows="2" maxlength="300"
                                placeholder="Ringkasan singkat untuk ditampilkan di daftar artikel (maks. ±160 karakter). Kosongkan untuk memakai awal isi.">{{ $val('ringkasan') }}</textarea>
                      <x-ferr for="ringkasan" />
                    </div>
                    <div class="col-12">
                      <label class="form-label req" for="fmIsi">Isi Artikel</label>
                      <textarea id="fmIsi" name="isi" rows="12" placeholder="Tulis isi artikel di sini…">{{ $val('isi') }}</textarea>
                      <div class="invalid-feedback {{ $errors->has('isi') ? 'd-block' : '' }}" id="isiError">{{ $errors->first('isi') ?: 'Isi artikel wajib diisi.' }}</div>
                      <div class="form-hint">Skrip, formulir, dan sematan (iframe) otomatis dibuang saat disimpan demi keamanan pengunjung web.</div>
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('artikel.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                    <i class="bi bi-save"></i> <span id="submitText">{{ $ubah ? 'Perbarui Artikel' : 'Simpan Artikel' }}</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('modals')
  @include('media._pemilih')
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
  <script src="{{ asset('assets/js/media-pemilih.js') }}"></script>
  <script src="{{ asset('assets/js/artikel-form.js') }}"></script>
@endpush

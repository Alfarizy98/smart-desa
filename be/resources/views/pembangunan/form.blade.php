@extends('layouts.app')

@section('title', ($kegiatan->exists ? 'Ubah' : 'Tambah') . ' Kegiatan Pembangunan — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\Pembangunan;
  $edit = $kegiatan->exists;
  $val = fn (string $f, $d = '') => old($f, $kegiatan->getAttribute($f) ?? $d);
  $tgl = fn (string $f) => old($f, $kegiatan->getAttribute($f)?->format('Y-m-d') ?? '');
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $kembali = $edit ? route('pembangunan.show', $kegiatan) : route('pembangunan.index');
  $anggaran = old('anggaran', $kegiatan->anggaran !== null ? number_format((int) $kegiatan->anggaran, 0, ',', '.') : '');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $edit ? 'Ubah' : 'Tambah' }} <span>Kegiatan Pembangunan</span></h1>
            <p id="pageSubtitle">Isi data kegiatan, anggaran, dan lokasinya. Progres dicatat terpisah di halaman rincian (Dokumentasi Progres).</p>
          </div>
          <a href="{{ $kembali }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate
              data-mode="{{ $edit ? 'edit' : 'create' }}" data-entity="Kegiatan Pembangunan" data-title-html="Kegiatan Pembangunan"
              action="{{ $edit ? route('pembangunan.update', $kegiatan) : route('pembangunan.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-kegiatan" data-nav class="active"><i class="bi bi-cone-striped"></i> Kegiatan</a>
              <a href="#sec-anggaran" data-nav><i class="bi bi-cash-stack"></i> Anggaran &amp; Waktu</a>
              <a href="#sec-lokasi" data-nav><i class="bi bi-geo-alt"></i> Lokasi &amp; Peta</a>
              <a href="#sec-foto" data-nav><i class="bi bi-image"></i> Foto &amp; Publikasi</a>
            </nav>

            <div>
              {{-- 1. Kegiatan --}}
              <section class="card form-section mb-3" id="sec-kegiatan">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-cone-striped"></i></span>
                  <div class="form-section__meta"><strong>Data Kegiatan</strong><small>Nama, bidang, volume, pelaksana, dan manfaat</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req" for="fmJudul">Nama Kegiatan</label>
                      <input type="text" class="form-control {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ $val('judul') }}" maxlength="150" placeholder="mis. Pengaspalan Jalan Dusun Melati RT 02" required />
                      <x-ferr for="judul" pesan="Nama kegiatan wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmBidang">Bidang Kegiatan</label>
                      <select class="form-select {{ $err('bidang') }}" id="fmBidang" name="bidang">
                        <option value="">- Pilih Bidang -</option>
                        @foreach (Pembangunan::BIDANG as $b)
                          <option @selected($val('bidang') === $b)>{{ $b }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="bidang" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req d-block">Sifat Proyek</label>
                      <div class="segmented" role="radiogroup" aria-label="Sifat proyek">
                        @foreach (Pembangunan::SIFAT as $i => $s)
                          <input type="radio" name="sifat_proyek" id="fmSifat{{ $i }}" value="{{ $s }}" @checked($val('sifat_proyek', 'Baru') === $s) />
                          <label for="fmSifat{{ $i }}">{{ $s }}</label>
                        @endforeach
                      </div>
                      <x-ferr for="sifat_proyek" />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label" for="fmVolume">Volume</label>
                      <input type="text" class="form-control {{ $err('volume') }}" id="fmVolume" name="volume" value="{{ $val('volume') }}" maxlength="60" placeholder="mis. 350 m × 3 m" />
                      <x-ferr for="volume" />
                    </div>
                    <div class="col-md-7">
                      <label class="form-label" for="fmPelaksana">Pelaksana Kegiatan</label>
                      <input type="text" class="form-control {{ $err('pelaksana') }}" id="fmPelaksana" name="pelaksana" value="{{ $val('pelaksana') }}" maxlength="150" placeholder="mis. TPK Desa Sukamaju" />
                      <x-ferr for="pelaksana" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmManfaat">Manfaat</label>
                      <textarea class="form-control {{ $err('manfaat') }}" id="fmManfaat" name="manfaat" rows="2" maxlength="2000" placeholder="mis. Memperlancar akses hasil panen warga ke pasar desa">{{ $val('manfaat') }}</textarea>
                      <x-ferr for="manfaat" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmKet">Keterangan</label>
                      <textarea class="form-control {{ $err('keterangan') }}" id="fmKet" name="keterangan" rows="2" maxlength="2000">{{ $val('keterangan') }}</textarea>
                      <x-ferr for="keterangan" />
                    </div>
                  </div>
                </div>
              </section>

              {{-- 2. Anggaran & Waktu --}}
              <section class="card form-section mb-3" id="sec-anggaran">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-cash-stack"></i></span>
                  <div class="form-section__meta"><strong>Anggaran &amp; Waktu Pelaksanaan</strong><small>Tahun anggaran, sumber dana, nilai anggaran, dan jadwal</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-3">
                      <label class="form-label req" for="fmTahun">Tahun Anggaran</label>
                      <input type="number" class="form-control mono {{ $err('tahun_anggaran') }}" id="fmTahun" name="tahun_anggaran" value="{{ $val('tahun_anggaran', now()->year) }}" min="2000" max="{{ now()->year + 2 }}" required />
                      <x-ferr for="tahun_anggaran" pesan="Tahun anggaran wajib diisi." />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label req" for="fmSumber">Sumber Dana</label>
                      <select class="form-select {{ $err('sumber_dana') }}" id="fmSumber" name="sumber_dana" required>
                        @foreach (Pembangunan::SUMBER_DANA as $s)
                          <option @selected($val('sumber_dana') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="sumber_dana" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmAnggaran">Anggaran (Rp)</label>
                      <div class="input-group has-validation">
                        <span class="input-group-text">Rp</span>
                        <input type="text" inputmode="numeric" class="form-control mono text-end {{ $err('anggaran') }}" id="fmAnggaran" name="anggaran" value="{{ $anggaran }}" placeholder="0" required data-rupiah />
                        <x-ferr for="anggaran" pesan="Anggaran wajib diisi (boleh 0)." />
                      </div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmMulai">Tanggal Mulai</label>
                      <x-datepicker id="fmMulai" name="tanggal_mulai" :value="$tgl('tanggal_mulai')" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmSelesai">Target Selesai</label>
                      <x-datepicker id="fmSelesai" name="tanggal_selesai" :value="$tgl('tanggal_selesai')" />
                    </div>
                  </div>
                </div>
              </section>

              {{-- 3. Lokasi & Peta --}}
              <section class="card form-section mb-3" id="sec-lokasi">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-geo-alt"></i></span>
                  <div class="form-section__meta"><strong>Lokasi &amp; Titik Peta</strong><small>Dusun, rincian lokasi, dan titik koordinat (tampil di Peta Desa)</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3 mb-3">
                    <div class="col-md-5">
                      <label class="form-label" for="fmDusun">Dusun</label>
                      <select class="form-select {{ $err('wilayah_id') }}" id="fmDusun" name="wilayah_id">
                        <option value="">- Pilih Dusun -</option>
                        @foreach ($dusun as $w)
                          <option value="{{ $w->id }}" @selected((string) $val('wilayah_id') === (string) $w->id)>{{ $w->nama }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="wilayah_id" />
                    </div>
                    <div class="col-md-7">
                      <label class="form-label" for="fmLokasi">Rincian Lokasi</label>
                      <input type="text" class="form-control {{ $err('lokasi') }}" id="fmLokasi" name="lokasi" value="{{ $val('lokasi') }}" maxlength="150" placeholder="mis. Jl. Kenanga RT 02/RW 01" />
                      <x-ferr for="lokasi" />
                    </div>
                  </div>
                  @include('peta._editor', ['mode' => 'titik', 'warna' => '#f59e0b', 'tengah' => $tengah, 'inLat' => '#fmLat', 'inLng' => '#fmLng'])
                  <div class="row g-3 mt-1">
                    <div class="col-6">
                      <label class="form-label" for="fmLat">Latitude</label>
                      <input type="text" inputmode="decimal" class="form-control mono {{ $err('latitude') }}" id="fmLat" name="latitude" value="{{ $val('latitude') }}" placeholder="-6.9175000" />
                      <x-ferr for="latitude" />
                    </div>
                    <div class="col-6">
                      <label class="form-label" for="fmLng">Longitude</label>
                      <input type="text" inputmode="decimal" class="form-control mono {{ $err('longitude') }}" id="fmLng" name="longitude" value="{{ $val('longitude') }}" placeholder="107.6191000" />
                      <x-ferr for="longitude" />
                    </div>
                  </div>
                  <div class="form-hint mt-1"><i class="bi bi-info-circle"></i> Opsional. Klik peta atau ketik koordinat. Kegiatan bertitik akan tampil di Peta Desa.</div>
                </div>
              </section>

              {{-- 4. Foto & Publikasi --}}
              <section class="card form-section mb-3" id="sec-foto">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-image"></i></span>
                  <div class="form-section__meta"><strong>Foto Utama &amp; Publikasi</strong><small>Foto kegiatan (sebelum/rencana) dan tampil tidaknya di situs publik</small></div>
                </div>
                <div class="card-body">
                  @include('pembangunan._foto', ['foto' => $kegiatan->foto_url, 'punya' => (bool) $kegiatan->foto, 'id' => 'fm'])
                  <div class="mt-3">
                    <label class="form-label req d-block">Status Publikasi</label>
                    <div class="segmented" role="radiogroup" aria-label="Status publikasi">
                      <input type="radio" name="status_publikasi" id="fmPubTerbit" value="Terbit" @checked($val('status_publikasi', 'Terbit') === 'Terbit') />
                      <label for="fmPubTerbit"><i class="bi bi-globe2"></i> Terbit</label>
                      <input type="radio" name="status_publikasi" id="fmPubDraf" value="Draf" @checked($val('status_publikasi', 'Terbit') === 'Draf') />
                      <label for="fmPubDraf"><i class="bi bi-file-earmark"></i> Draf</label>
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ $kembali }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Kegiatan' : 'Simpan Kegiatan' }}</span></button>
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

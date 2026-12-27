@extends('layouts.app')

@section('title', ($tanah->exists ? 'Ubah' : 'Tambah') . ' Bidang Tanah — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\TanahDesa;
  $edit = $tanah->exists;
  $val = fn (string $f, $d = '') => old($f, $tanah->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $kas = $val('kategori') === TanahDesa::KAS_DESA;
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $edit ? 'Ubah' : 'Tambah' }} <span>Bidang Tanah</span></h1>
            <p>Tanah Kas Desa = milik/dikuasai desa. Tanah di Desa = bidang milik perorangan atau badan hukum di wilayah desa.</p>
          </div>
          <a href="{{ route('tanah-desa.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" novalidate data-entity="Bidang Tanah" data-title-html="Bidang Tanah"
              action="{{ $edit ? route('tanah-desa.update', $tanah) : route('tanah-desa.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-bidang" data-nav class="active"><i class="bi bi-bounding-box"></i> Data Bidang</a>
              <a href="#sec-lokasi" data-nav><i class="bi bi-geo-alt"></i> Lokasi &amp; Keterangan</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-bidang">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-bounding-box"></i></span>
                  <div class="form-section__meta"><strong>Data Bidang</strong><small>Kategori, pemilik, status hak, sertifikat, dan luas</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req d-block">Kategori</label>
                      <div class="segmented" role="radiogroup" aria-label="Kategori tanah">
                        @foreach (TanahDesa::KATEGORI as $n => $k)
                          <input type="radio" name="kategori" id="fmKat{{ $n }}" value="{{ $k }}" @checked($val('kategori') === $k) data-kategori-tanah />
                          <label for="fmKat{{ $n }}">{{ $k }}</label>
                        @endforeach
                      </div>
                    </div>
                    <div class="col-md-6" data-hanya="{{ TanahDesa::DI_DESA }}" @if($kas) hidden @endif>
                      <label class="form-label req" for="fmPemilik">Nama Pemilik (perorangan/badan hukum)</label>
                      <input type="text" class="form-control {{ $err('pemilik') }}" id="fmPemilik" name="pemilik" value="{{ $kas ? '' : $val('pemilik') }}" maxlength="150" />
                      <x-ferr for="pemilik" pesan="Nama pemilik wajib diisi." />
                    </div>
                    <div class="col-md-6" data-hanya="{{ TanahDesa::KAS_DESA }}" @unless($kas) hidden @endunless>
                      <label class="form-label req" for="fmAsal">Asal Perolehan</label>
                      <select class="form-select {{ $err('asal_perolehan') }}" id="fmAsal" name="asal_perolehan" data-search="false">
                        <option value="">- Pilih -</option>
                        @foreach (TanahDesa::ASAL_PEROLEHAN as $a)<option @selected($val('asal_perolehan') === $a)>{{ $a }}</option>@endforeach
                      </select>
                      <x-ferr for="asal_perolehan" pesan="Pilih asal perolehan." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmHak">Status Hak</label>
                      <select class="form-select {{ $err('status_hak') }}" id="fmHak" name="status_hak" required data-search="false">
                        @foreach (TanahDesa::STATUS_HAK as $h)<option @selected($val('status_hak') === $h)>{{ $h }}</option>@endforeach
                      </select>
                      <x-ferr for="status_hak" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmSertifikat">Nomor Sertifikat/Persil</label>
                      <input type="text" class="form-control mono {{ $err('nomor_sertifikat') }}" id="fmSertifikat" name="nomor_sertifikat" value="{{ $val('nomor_sertifikat') }}" maxlength="100" />
                      <x-ferr for="nomor_sertifikat" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label req" for="fmLuas">Luas</label>
                      <div class="input-group has-validation">
                        <input type="text" inputmode="decimal" class="form-control mono {{ $err('luas') }}" id="fmLuas" name="luas" value="{{ old('luas', $tanah->luas !== null ? rtrim(rtrim(number_format((float) $tanah->luas, 2, ',', ''), '0'), ',') : '') }}" required />
                        <span class="input-group-text">m²</span>
                        <x-ferr for="luas" pesan="Isi luas tanah." />
                      </div>
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmKelas">Kelas Tanah</label>
                      <input type="text" class="form-control {{ $err('kelas') }}" id="fmKelas" name="kelas" value="{{ $val('kelas') }}" maxlength="20" placeholder="mis. S-III / D-II" />
                      <x-ferr for="kelas" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmGuna">Penggunaan</label>
                      <select class="form-select {{ $err('penggunaan') }}" id="fmGuna" name="penggunaan" required>
                        <option value="" disabled @selected(! $val('penggunaan'))>- Pilih -</option>
                        @foreach (TanahDesa::PENGGUNAAN as $g)<option @selected($val('penggunaan') === $g)>{{ $g }}</option>@endforeach
                      </select>
                      <x-ferr for="penggunaan" pesan="Pilih penggunaan tanah." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmTgl">Tanggal Perolehan</label>
                      <x-datepicker id="fmTgl" name="tanggal_perolehan" :value="old('tanggal_perolehan', $tanah->tanggal_perolehan?->format('Y-m-d'))" />
                    </div>
                    <div class="col-md-6 d-flex align-items-end gap-4" data-hanya="{{ TanahDesa::KAS_DESA }}" @unless($kas) hidden @endunless>
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmPatok" name="patok_batas" value="1" @checked(old('patok_batas', $tanah->patok_batas)) />
                        <label class="form-check-label" for="fmPatok">Ada patok tanda batas</label>
                      </div>
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmPapan" name="papan_nama" value="1" @checked(old('papan_nama', $tanah->papan_nama)) />
                        <label class="form-check-label" for="fmPapan">Ada papan nama</label>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-lokasi">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-geo-alt"></i></span>
                  <div class="form-section__meta"><strong>Lokasi &amp; Keterangan</strong><small>Letak bidang dan catatan perubahan (mutasi)</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label" for="fmLokasi">Lokasi</label>
                      <input type="text" class="form-control {{ $err('lokasi') }}" id="fmLokasi" name="lokasi" value="{{ $val('lokasi') }}" maxlength="200" placeholder="mis. Blok Sawah Lebak, Dusun Melati" />
                      <x-ferr for="lokasi" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmMutasi">Mutasi</label>
                      <input type="text" class="form-control {{ $err('mutasi') }}" id="fmMutasi" name="mutasi" value="{{ $val('mutasi') }}" maxlength="200" placeholder="mis. Tukar guling dengan ... (2024)" />
                      <x-ferr for="mutasi" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmKet">Keterangan</label>
                      <textarea class="form-control {{ $err('keterangan') }}" id="fmKet" name="keterangan" rows="2" maxlength="1000">{{ $val('keterangan') }}</textarea>
                      <x-ferr for="keterangan" />
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('tanah-desa.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Bidang' : 'Simpan Bidang' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script>
    // Tampilkan kolom sesuai kategori (Tanah Kas Desa ↔ Tanah di Desa)
    document.addEventListener("DOMContentLoaded", function () {
      var atur = function () {
        var pilih = document.querySelector("[data-kategori-tanah]:checked");
        document.querySelectorAll("[data-hanya]").forEach(function (el) { el.hidden = !pilih || el.dataset.hanya !== pilih.value; });
      };
      document.querySelectorAll("[data-kategori-tanah]").forEach(function (r) { r.addEventListener("change", atur); });
      atur();
    });
  </script>
@endpush

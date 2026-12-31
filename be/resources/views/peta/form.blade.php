@extends('layouts.app')

@section('title', ($objek->exists ? 'Ubah' : 'Tambah') . ' Objek Peta — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\PetaKategori;
  use App\Models\PetaObjek;
  $edit = $objek->exists;
  $val = fn (string $f, $d = '') => old($f, $objek->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $katAktif = $kategori->firstWhere('id', (int) $val('peta_kategori_id')) ?? $kategori->first();
  $jenis = $katAktif?->jenis ?? 'titik';
  // Titik: koordinat dari kolom lat/lng. Area/garis: GeoJSON dari kolom geometri.
  $latAwal = old('latitude', $edit && $jenis === 'titik' ? $objek->latitude : '');
  $lngAwal = old('longitude', $edit && $jenis === 'titik' ? $objek->longitude : '');
  $geoAwal = old('geometri', $edit && $jenis !== 'titik' ? json_encode($objek->geometri) : '');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $edit ? 'Ubah' : 'Tambah' }} <span>Objek Peta</span></h1>
            <p id="pageSubtitle">Pilih kategori, lalu tentukan lokasinya di peta: klik satu titik untuk lokasi, atau beberapa titik untuk area dan garis.</p>
          </div>
          <a href="{{ route('peta.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate
              data-mode="{{ $edit ? 'edit' : 'create' }}" data-entity="Objek Peta" data-title-html="Objek Peta"
              action="{{ $edit ? route('peta.update', $objek) : route('peta.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-objek" data-nav class="active"><i class="bi bi-tag"></i> Objek</a>
              <a href="#sec-peta" data-nav><i class="bi bi-map"></i> Lokasi di Peta</a>
              <a href="#sec-info" data-nav><i class="bi bi-info-circle"></i> Keterangan &amp; Foto</a>
            </nav>

            <div>
              <section class="card form-section mb-3" id="sec-objek">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-tag"></i></span>
                  <div class="form-section__meta"><strong>Data Objek</strong><small>Kategori menentukan bentuk (titik/area/garis), warna, dan ikon</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label req" for="fmKategori">Kategori</label>
                      <select class="form-select {{ $err('peta_kategori_id') }}" id="fmKategori" name="peta_kategori_id" required data-search="false">
                        @foreach (PetaKategori::JENIS as $j => [$labelJenis])
                          <optgroup label="{{ $labelJenis }}">
                            @foreach ($kategori->where('jenis', $j) as $k)
                              <option value="{{ $k->id }}" data-jenis="{{ $k->jenis }}" data-warna="{{ $k->warna }}" @selected($katAktif?->id === $k->id)>{{ $k->nama }}</option>
                            @endforeach
                          </optgroup>
                        @endforeach
                      </select>
                      <x-ferr for="peta_kategori_id" />
                      @if ($edit)<div class="form-hint mt-1">Mengganti ke jenis lain (mis. titik → area) mengharuskan menggambar ulang lokasinya.</div>@endif
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmNama">Nama Objek</label>
                      <input type="text" class="form-control {{ $err('nama') }}" id="fmNama" name="nama" value="{{ $val('nama') }}" maxlength="150" placeholder="mis. SD Negeri 1 Sukamaju" required />
                      <x-ferr for="nama" pesan="Nama objek wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmDusun">Dusun</label>
                      <select class="form-select {{ $err('wilayah_id') }}" id="fmDusun" name="wilayah_id">
                        <option value="">- Pilih Dusun -</option>
                        @foreach ($dusun as $w)
                          <option value="{{ $w->id }}" @selected((string) $val('wilayah_id') === (string) $w->id)>{{ $w->nama }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="wilayah_id" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req d-block">Tampil di Peta Publik</label>
                      <div class="segmented" role="radiogroup" aria-label="Status tampil">
                        <input type="radio" name="status" id="fmStAktif" value="Aktif" @checked($val('status', 'Aktif') === 'Aktif') />
                        <label for="fmStAktif"><i class="bi bi-eye"></i> Tampil</label>
                        <input type="radio" name="status" id="fmStNon" value="Nonaktif" @checked($val('status', 'Aktif') === 'Nonaktif') />
                        <label for="fmStNon"><i class="bi bi-eye-slash"></i> Sembunyikan</label>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-peta">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-map"></i></span>
                  <div class="form-section__meta"><strong>Lokasi di Peta</strong><small data-pf-petunjuk>Klik peta untuk menentukan lokasi</small></div>
                </div>
                <div class="card-body">
                  <input type="hidden" id="fmGeometri" name="geometri" value="{{ $geoAwal }}" />
                  @include('peta._editor', ['mode' => $jenis, 'warna' => $katAktif?->warna, 'tengah' => $tengah, 'inLat' => '#fmLat', 'inLng' => '#fmLng', 'inGeo' => '#fmGeometri', 'acuan' => '#petaAcuan', 'kecuali' => $objek->id])
                  @error('geometri')<div class="text-danger small mt-2"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>@enderror
                  <div class="row g-3 mt-1" data-pf-titik @if ($jenis !== 'titik') hidden @endif>
                    <div class="col-6">
                      <label class="form-label req" for="fmLat">Latitude</label>
                      <input type="text" inputmode="decimal" class="form-control mono {{ $err('latitude') }}" id="fmLat" name="latitude" value="{{ $latAwal }}" placeholder="-6.9175000" />
                      <x-ferr for="latitude" />
                    </div>
                    <div class="col-6">
                      <label class="form-label req" for="fmLng">Longitude</label>
                      <input type="text" inputmode="decimal" class="form-control mono {{ $err('longitude') }}" id="fmLng" name="longitude" value="{{ $lngAwal }}" placeholder="107.6191000" />
                      <x-ferr for="longitude" />
                    </div>
                  </div>
                  <div class="form-hint mt-2"><i class="bi bi-lightbulb"></i> Garis putus-putus abu-abu = objek lain sebagai acuan. Nyalakan <strong>Citra satelit</strong> untuk menelusuri batas lahan atau jalan.</div>
                </div>
              </section>
              <script type="application/json" id="petaAcuan">@json($acuan)</script>

              <section class="card form-section mb-3" id="sec-info">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-info-circle"></i></span>
                  <div class="form-section__meta"><strong>Keterangan &amp; Foto</strong><small>Tampil di jendela info saat objek diklik di peta</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3 mb-3">
                    <div class="col-12">
                      <label class="form-label" for="fmAlamat">Alamat / Lokasi Singkat</label>
                      <input type="text" class="form-control {{ $err('alamat') }}" id="fmAlamat" name="alamat" value="{{ $val('alamat') }}" maxlength="200" placeholder="mis. Jl. Pendidikan No. 3, RT 01/RW 02" />
                      <x-ferr for="alamat" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmKet">Keterangan</label>
                      <textarea class="form-control {{ $err('keterangan') }}" id="fmKet" name="keterangan" rows="3" maxlength="2000">{{ $val('keterangan') }}</textarea>
                      <x-ferr for="keterangan" />
                    </div>
                  </div>
                  @include('pembangunan._foto', ['foto' => $objek->foto_url, 'punya' => (bool) $objek->foto, 'id' => 'fm'])
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('peta.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Objek' : 'Simpan Objek' }}</span></button>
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
  <script @nonce>
    /* Ganti kategori → ganti mode editor (titik/area/garis) + tampil/sembunyi isian koordinat */
    document.addEventListener("DOMContentLoaded", function () {
      var sel = document.getElementById("fmKategori");
      var editor = document.querySelector("[data-peta-editor]");
      var titik = document.querySelector("[data-pf-titik]");
      var petunjuk = document.querySelector("[data-pf-petunjuk]");
      var teks = { titik: "Klik peta untuk menentukan titik lokasi", area: "Klik sudut-sudut area di peta (minimal 3 titik)", garis: "Klik sepanjang jalur di peta (minimal 2 titik)" };
      function terapkan(kirim) {
        var opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        var jenis = opt.dataset.jenis;
        titik.hidden = jenis !== "titik";
        petunjuk.textContent = teks[jenis] || "";
        if (kirim) editor.dispatchEvent(new CustomEvent("peta:mode", { detail: { mode: jenis, warna: opt.dataset.warna } }));
      }
      sel.addEventListener("change", function () { terapkan(true); });
      terapkan(false);
    });
  </script>
@endpush

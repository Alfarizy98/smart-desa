@extends('layouts.app')

@section('title', ($item->exists ? 'Ubah' : 'Tambah') . ' Barang Inventaris — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\InventarisDesa;
  $edit = $item->exists;
  $val = fn (string $f, $d = '') => old($f, $item->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $edit ? 'Ubah' : 'Tambah' }} <span>Barang Inventaris</span></h1>
            <p>Catat barang/bangunan milik desa beserta asal, nilai, dan kondisinya.</p>
          </div>
          <a href="{{ route('inventaris.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" novalidate data-entity="Barang Inventaris" data-title-html="Barang Inventaris"
              action="{{ $edit ? route('inventaris.update', $item) : route('inventaris.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-barang" data-nav class="active"><i class="bi bi-box-seam"></i> Data Barang</a>
              <a href="#sec-perolehan" data-nav><i class="bi bi-cash-stack"></i> Perolehan</a>
              <a href="#sec-kondisi" data-nav><i class="bi bi-clipboard-check"></i> Kondisi &amp; Penghapusan</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-barang">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-box-seam"></i></span>
                  <div class="form-section__meta"><strong>Data Barang</strong><small>Kode register, nama, golongan, dan jumlah</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmKode">Kode Barang</label>
                      <input type="text" class="form-control mono text-uppercase {{ $err('kode_barang') }}" id="fmKode" name="kode_barang" value="{{ $val('kode_barang') }}" maxlength="30" required />
                      <x-ferr for="kode_barang" pesan="Kode barang wajib diisi." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label req" for="fmNama">Nama Barang/Bangunan</label>
                      <input type="text" class="form-control {{ $err('nama_barang') }}" id="fmNama" name="nama_barang" value="{{ $val('nama_barang') }}" maxlength="150" placeholder="mis. Laptop Operator, Balai Desa, Tenda Pleton" required />
                      <x-ferr for="nama_barang" pesan="Nama barang wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmGol">Golongan</label>
                      <select class="form-select {{ $err('golongan') }}" id="fmGol" name="golongan" required data-search="false">
                        <option value="" disabled @selected(! $val('golongan'))>- Pilih Golongan -</option>
                        @foreach (InventarisDesa::GOLONGAN as $g)<option @selected($val('golongan') === $g)>{{ $g }}</option>@endforeach
                      </select>
                      <x-ferr for="golongan" pesan="Pilih golongan." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmMerk">Merk/Tipe/Ukuran</label>
                      <input type="text" class="form-control {{ $err('merk_tipe') }}" id="fmMerk" name="merk_tipe" value="{{ $val('merk_tipe') }}" maxlength="100" />
                      <x-ferr for="merk_tipe" />
                    </div>
                    <div class="col-6 col-md-3">
                      <label class="form-label req" for="fmJumlah">Jumlah</label>
                      <input type="number" class="form-control mono {{ $err('jumlah') }}" id="fmJumlah" name="jumlah" value="{{ $val('jumlah', 1) }}" min="1" required />
                      <x-ferr for="jumlah" pesan="Minimal 1." />
                    </div>
                    <div class="col-6 col-md-3">
                      <label class="form-label req" for="fmSatuan">Satuan</label>
                      <input type="text" class="form-control {{ $err('satuan') }}" id="fmSatuan" name="satuan" value="{{ $val('satuan', 'Unit') }}" maxlength="30" list="daftarSatuan" required />
                      <datalist id="daftarSatuan">@foreach (['Unit', 'Buah', 'Set', 'Paket', 'Lembar', 'Meter', 'm²', 'Gedung'] as $s)<option value="{{ $s }}"></option>@endforeach</datalist>
                      <x-ferr for="satuan" pesan="Satuan wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmLokasi">Lokasi/Penempatan</label>
                      <input type="text" class="form-control {{ $err('lokasi') }}" id="fmLokasi" name="lokasi" value="{{ $val('lokasi') }}" maxlength="150" placeholder="mis. Ruang Pelayanan Kantor Desa" />
                      <x-ferr for="lokasi" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-perolehan">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-cash-stack"></i></span>
                  <div class="form-section__meta"><strong>Perolehan</strong><small>Tahun, asal barang, dan nilai perolehan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-3">
                      <label class="form-label req" for="fmTahun">Tahun Perolehan</label>
                      <input type="number" class="form-control mono {{ $err('tahun_perolehan') }}" id="fmTahun" name="tahun_perolehan" value="{{ $val('tahun_perolehan') }}" min="1945" max="{{ now()->year }}" required />
                      <x-ferr for="tahun_perolehan" pesan="Isi tahun perolehan." />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label req" for="fmAsal">Asal Barang</label>
                      <select class="form-select {{ $err('asal') }}" id="fmAsal" name="asal" required data-search="false">
                        @foreach (InventarisDesa::ASAL as $a)<option @selected($val('asal') === $a)>{{ $a }}</option>@endforeach
                      </select>
                      <x-ferr for="asal" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmHarga">Nilai Perolehan (total)</label>
                      <div class="input-group has-validation">
                        <span class="input-group-text">Rp</span>
                        <input type="text" inputmode="numeric" class="form-control mono {{ $err('harga') }}" id="fmHarga" name="harga" value="{{ number_format((int) preg_replace('/\D/', '', (string) $val('harga', 0)), 0, ',', '.') }}" data-rupiah required />
                        <x-ferr for="harga" />
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-kondisi">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-clipboard-check"></i></span>
                  <div class="form-section__meta"><strong>Kondisi &amp; Penghapusan</strong><small>Isi penghapusan bila barang rusak total, dijual, disumbangkan, atau hilang</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req d-block">Kondisi</label>
                      <div class="segmented" role="radiogroup" aria-label="Kondisi barang">
                        @foreach (InventarisDesa::KONDISI as $n => $k)
                          <input type="radio" name="kondisi" id="fmKondisi{{ $n }}" value="{{ $k }}" @checked($val('kondisi', 'Baik') === $k) />
                          <label for="fmKondisi{{ $n }}">{{ $k }}</label>
                        @endforeach
                      </div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmTglHapus">Tanggal Penghapusan</label>
                      <x-datepicker id="fmTglHapus" name="tanggal_hapus" :value="old('tanggal_hapus', $item->tanggal_hapus?->format('Y-m-d'))" />
                      <div class="form-hint">Kosongkan bila barang masih dimiliki desa.</div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmAlasan">Alasan Penghapusan</label>
                      <select class="form-select {{ $err('alasan_hapus') }}" id="fmAlasan" name="alasan_hapus" data-search="false">
                        <option value="">-</option>
                        @foreach (InventarisDesa::ALASAN_HAPUS as $a)<option @selected($val('alasan_hapus') === $a)>{{ $a }}</option>@endforeach
                      </select>
                      <x-ferr for="alasan_hapus" />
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
                  <a href="{{ route('inventaris.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Barang' : 'Simpan Barang' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/pembangunan-form.js') }}?v={{ filemtime(public_path('assets/js/pembangunan-form.js')) }}"></script>
@endpush

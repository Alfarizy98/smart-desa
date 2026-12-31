@extends('layouts.app')

@section('title', ($item->exists ? 'Ubah' : 'Tambah') . ' Aset Inventaris — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\InventarisDesa;
  $edit = $item->exists;
  $val = fn (string $f, $d = '') => old($f, $item->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $tanah = $val('golongan') === InventarisDesa::TANAH;
  $hapus = (bool) old('dihapuskan', $item->tanggal_hapus !== null);
  $kembali = $edit ? route('inventaris.show', $item) : route('inventaris.index');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $edit ? 'Ubah' : 'Tambah' }} <span>Aset Inventaris</span></h1>
            <p>Catat aset milik desa beserta asal, nilai, dan kondisinya. Untuk golongan Tanah, isi juga rincian bidangnya.</p>
          </div>
          <a href="{{ $kembali }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" novalidate data-entity="Aset Inventaris" data-title-html="Aset Inventaris"
              action="{{ $edit ? route('inventaris.update', $item) : route('inventaris.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-barang" data-nav class="active"><i class="bi bi-box-seam"></i> Data Aset</a>
              <a href="#sec-tanah" data-nav data-tanah @unless($tanah) hidden @endunless><i class="bi bi-bounding-box"></i> Rincian Bidang</a>
              <a href="#sec-perolehan" data-nav><i class="bi bi-cash-stack"></i> Perolehan &amp; Kondisi</a>
              <a href="#sec-hapus" data-nav><i class="bi bi-archive"></i> Penghapusan</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-barang">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-box-seam"></i></span>
                  <div class="form-section__meta"><strong>Data Aset</strong><small>Kode register, nama, golongan, dan jumlah</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmKode">Kode Register</label>
                      <input type="text" class="form-control mono text-uppercase {{ $err('kode_barang') }}" id="fmKode" name="kode_barang" value="{{ $val('kode_barang') }}" maxlength="30" required />
                      <x-ferr for="kode_barang" pesan="Kode register wajib diisi." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label req" for="fmNama">Nama Aset</label>
                      <input type="text" class="form-control {{ $err('nama_barang') }}" id="fmNama" name="nama_barang" value="{{ $val('nama_barang') }}" maxlength="150" placeholder="mis. Laptop Operator, Balai Desa, Tanah Kas Desa — Sawah Bengkok" required />
                      <x-ferr for="nama_barang" pesan="Nama aset wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmGol">Golongan</label>
                      <select class="form-select {{ $err('golongan') }}" id="fmGol" name="golongan" required data-search="false">
                        <option value="" disabled @selected(! $val('golongan'))>- Pilih Golongan -</option>
                        @foreach (InventarisDesa::GOLONGAN as $g)<option @selected($val('golongan') === $g)>{{ $g }}</option>@endforeach
                      </select>
                      <x-ferr for="golongan" pesan="Pilih golongan." />
                    </div>
                    <div class="col-md-6" data-bukan-tanah @if($tanah) hidden @endif>
                      <label class="form-label" for="fmMerk">Merk/Tipe/Ukuran</label>
                      <input type="text" class="form-control {{ $err('merk_tipe') }}" id="fmMerk" name="merk_tipe" value="{{ $val('merk_tipe') }}" maxlength="100" />
                      <x-ferr for="merk_tipe" />
                    </div>
                    <div class="col-6 col-md-3" data-bukan-tanah @if($tanah) hidden @endif>
                      <label class="form-label req" for="fmJumlah">Jumlah</label>
                      <input type="number" class="form-control mono {{ $err('jumlah') }}" id="fmJumlah" name="jumlah" value="{{ $val('jumlah', 1) }}" min="1" required />
                      <x-ferr for="jumlah" pesan="Minimal 1." />
                    </div>
                    <div class="col-6 col-md-3" data-bukan-tanah @if($tanah) hidden @endif>
                      <label class="form-label req" for="fmSatuan">Satuan</label>
                      <input type="text" class="form-control {{ $err('satuan') }}" id="fmSatuan" name="satuan" value="{{ $val('satuan', 'Unit') }}" maxlength="30" list="daftarSatuan" required />
                      <datalist id="daftarSatuan">@foreach (['Unit', 'Buah', 'Set', 'Paket', 'Lembar', 'Meter', 'm²', 'Gedung'] as $s)<option value="{{ $s }}"></option>@endforeach</datalist>
                      <x-ferr for="satuan" pesan="Satuan wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmLokasi">Lokasi/Penempatan</label>
                      <input type="text" class="form-control {{ $err('lokasi') }}" id="fmLokasi" name="lokasi" value="{{ $val('lokasi') }}" maxlength="150" placeholder="mis. Ruang Pelayanan Kantor Desa / Blok Sawah Lebak" />
                      <x-ferr for="lokasi" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-tanah" data-tanah @unless($tanah) hidden @endunless>
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-bounding-box"></i></span>
                  <div class="form-section__meta"><strong>Rincian Bidang Tanah</strong><small>Untuk Buku Tanah Kas Desa: luas, status hak, sertifikat, dan penggunaan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmLuas">Luas</label>
                      <div class="input-group has-validation">
                        <input type="text" inputmode="decimal" class="form-control mono {{ $err('luas') }}" id="fmLuas" name="luas" value="{{ old('luas', $item->luas !== null ? rtrim(rtrim(number_format((float) $item->luas, 2, ',', ''), '0'), ',') : '') }}" />
                        <span class="input-group-text">m²</span>
                        <x-ferr for="luas" pesan="Isi luas tanah." />
                      </div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmHak">Status Hak</label>
                      <select class="form-select {{ $err('status_hak') }}" id="fmHak" name="status_hak" data-search="false">
                        @foreach (InventarisDesa::STATUS_HAK as $h)<option @selected($val('status_hak', 'Hak Pakai') === $h)>{{ $h }}</option>@endforeach
                      </select>
                      <x-ferr for="status_hak" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmKelas">Kelas Tanah</label>
                      <input type="text" class="form-control {{ $err('kelas') }}" id="fmKelas" name="kelas" value="{{ $val('kelas') }}" maxlength="20" placeholder="mis. S-III / D-II" />
                      <x-ferr for="kelas" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmSertifikat">Nomor Sertifikat/Persil</label>
                      <input type="text" class="form-control mono {{ $err('nomor_sertifikat') }}" id="fmSertifikat" name="nomor_sertifikat" value="{{ $val('nomor_sertifikat') }}" maxlength="100" />
                      <x-ferr for="nomor_sertifikat" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmGuna">Penggunaan</label>
                      <select class="form-select {{ $err('penggunaan') }}" id="fmGuna" name="penggunaan">
                        <option value="" @selected(! $val('penggunaan'))>- Pilih -</option>
                        @foreach (InventarisDesa::PENGGUNAAN as $g)<option @selected($val('penggunaan') === $g)>{{ $g }}</option>@endforeach
                      </select>
                      <x-ferr for="penggunaan" pesan="Pilih penggunaan tanah." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmMutasi">Mutasi</label>
                      <input type="text" class="form-control {{ $err('mutasi') }}" id="fmMutasi" name="mutasi" value="{{ $val('mutasi') }}" maxlength="200" placeholder="mis. Tukar guling dengan … (2024)" />
                      <x-ferr for="mutasi" />
                    </div>
                    <div class="col-md-6 d-flex align-items-end gap-4 flex-wrap">
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmPatok" name="patok_batas" value="1" @checked(old('patok_batas', $item->patok_batas)) />
                        <label class="form-check-label" for="fmPatok">Ada patok tanda batas</label>
                      </div>
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmPapan" name="papan_nama" value="1" @checked(old('papan_nama', $item->papan_nama)) />
                        <label class="form-check-label" for="fmPapan">Ada papan nama</label>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-perolehan">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-cash-stack"></i></span>
                  <div class="form-section__meta"><strong>Perolehan &amp; Kondisi</strong><small>Tahun, asal, nilai perolehan, dan kondisi aset saat ini</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-3">
                      <label class="form-label req" for="fmTahun">Tahun Perolehan</label>
                      <input type="number" class="form-control mono {{ $err('tahun_perolehan') }}" id="fmTahun" name="tahun_perolehan" value="{{ $val('tahun_perolehan') }}" min="1900" max="{{ now()->year }}" required />
                      <x-ferr for="tahun_perolehan" pesan="Isi tahun perolehan." />
                    </div>
                    <div class="col-md-4" data-tanah @unless($tanah) hidden @endunless>
                      <label class="form-label" for="fmTglOleh">Tanggal Perolehan</label>
                      <x-datepicker id="fmTglOleh" name="tanggal_perolehan" :value="old('tanggal_perolehan', $item->tanggal_perolehan?->format('Y-m-d'))" />
                      <div class="form-hint">Bila diisi, tahun perolehan mengikuti tanggal ini.</div>
                    </div>
                    <div class="col-md-5">
                      <label class="form-label req" for="fmAsal">Asal Perolehan</label>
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
                      <div class="form-hint" data-tanah @unless($tanah) hidden @endunless>Boleh 0 bila tanah asli milik desa tanpa nilai perolehan.</div>
                    </div>
                    <div class="col-12" data-bukan-tanah @if($tanah) hidden @endif>
                      <label class="form-label req d-block">Kondisi</label>
                      <div class="segmented" role="radiogroup" aria-label="Kondisi barang">
                        @foreach (InventarisDesa::KONDISI as $n => $k)
                          <input type="radio" name="kondisi" id="fmKondisi{{ $n }}" value="{{ $k }}" @checked($val('kondisi', 'Baik') === $k) />
                          <label for="fmKondisi{{ $n }}">{{ $k }}</label>
                        @endforeach
                      </div>
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmKet">Keterangan</label>
                      <textarea class="form-control {{ $err('keterangan') }}" id="fmKet" name="keterangan" rows="2" maxlength="1000">{{ $val('keterangan') }}</textarea>
                      <x-ferr for="keterangan" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-hapus">
                <div class="card-header">
                  <span class="form-section__icon tint-rose"><i class="bi bi-archive"></i></span>
                  <div class="form-section__meta"><strong>Penghapusan Aset</strong><small>Aktifkan bila aset rusak total, dijual, disumbangkan, ditukar, atau hilang</small></div>
                </div>
                <div class="card-body">
                  <input type="hidden" name="dihapuskan" value="0" />
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="fmDihapuskan" name="dihapuskan" value="1" @checked($hapus) aria-controls="blokHapus" />
                    <label class="form-check-label" for="fmDihapuskan">Aset ini dihapuskan dari kekayaan desa</label>
                  </div>
                  <div class="row g-3 mt-1" id="blokHapus" @unless($hapus) hidden @endunless>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmTglHapus">Tanggal Penghapusan</label>
                      <x-datepicker id="fmTglHapus" name="tanggal_hapus" :value="old('tanggal_hapus', $item->tanggal_hapus?->format('Y-m-d'))" />
                      <x-ferr for="tanggal_hapus" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmAlasan">Alasan Penghapusan</label>
                      <select class="form-select {{ $err('alasan_hapus') }}" id="fmAlasan" name="alasan_hapus" data-search="false">
                        <option value="">- Pilih -</option>
                        @foreach (InventarisDesa::ALASAN_HAPUS as $a)<option @selected($val('alasan_hapus') === $a)>{{ $a }}</option>@endforeach
                      </select>
                      <x-ferr for="alasan_hapus" />
                    </div>
                    <div class="col-12"><div class="form-hint"><i class="bi bi-info-circle"></i> Aset yang dihapuskan tetap tersimpan sebagai riwayat dan tercatat di kolom penghapusan Buku Inventaris serta rekap tahun tersebut.</div></div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ $kembali }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Aset' : 'Simpan Aset' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/pembangunan-form.js') }}?v={{ filemtime(public_path('assets/js/pembangunan-form.js')) }}"></script>
  <script @nonce>
    // Golongan Tanah: tampilkan rincian bidang, sembunyikan merk/jumlah/satuan/kondisi (diisi otomatis di server)
    document.addEventListener("DOMContentLoaded", function () {
      var gol = document.getElementById("fmGol");
      var atur = function () {
        var tanah = gol.value === @json(InventarisDesa::TANAH);
        document.querySelectorAll("[data-tanah]").forEach(function (el) { el.hidden = !tanah; });
        document.querySelectorAll("[data-bukan-tanah]").forEach(function (el) {
          el.hidden = tanah;
          el.querySelectorAll("input").forEach(function (i) { if (i.type !== "radio") i.required = !tanah && i.closest(".col-6") !== null; });
        });
      };
      gol.addEventListener("change", atur);
      atur();

      // Penghapusan: isian tanggal & alasan hanya tampil saat switch aktif
      var sw = document.getElementById("fmDihapuskan"), blok = document.getElementById("blokHapus");
      sw.addEventListener("change", function () { blok.hidden = !sw.checked; });
    });
  </script>
@endpush

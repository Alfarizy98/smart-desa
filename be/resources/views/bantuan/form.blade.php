@extends('layouts.app')

@section('title', ($program->exists ? 'Ubah' : 'Tambah') . ' Program Bantuan — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\BantuanProgram;
  $edit = $program->exists;
  $val = fn (string $f, $d = '') => old($f, $program->getAttribute($f) ?? $d);
  $tgl = fn (string $f) => old($f, $program->getAttribute($f)?->format('Y-m-d') ?? '');
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $kembali = $edit ? route('bantuan.show', $program) : route('bantuan.index');
  $nilai = old('nilai', $program->nilai !== null ? number_format((int) $program->nilai, 0, ',', '.') : '');
  $adaPenerima = $edit && $program->penerima()->exists();
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $edit ? 'Ubah' : 'Tambah' }} <span>Program Bantuan</span></h1>
            <p id="pageSubtitle">Data program. Penerima ditambahkan di halaman rincian program setelah disimpan.</p>
          </div>
          <a href="{{ $kembali }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" novalidate
              data-mode="{{ $edit ? 'edit' : 'create' }}" data-entity="Program Bantuan" data-title-html="Program Bantuan"
              action="{{ $edit ? route('bantuan.update', $program) : route('bantuan.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-program" data-nav class="active"><i class="bi bi-box2-heart"></i> Program</a>
              <a href="#sec-periode" data-nav><i class="bi bi-calendar-range"></i> Nilai &amp; Periode</a>
            </nav>

            <div>
              <section class="card form-section mb-3" id="sec-program">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-box2-heart"></i></span>
                  <div class="form-section__meta"><strong>Program</strong><small>Nama, sasaran, asal dana, dan bentuk bantuan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req" for="fmNama">Nama Program</label>
                      <input type="text" class="form-control {{ $err('nama') }}" id="fmNama" name="nama" value="{{ $val('nama') }}" maxlength="150" list="daftarProgram" placeholder="mis. BLT Dana Desa {{ now()->year }}" required />
                      <datalist id="daftarProgram">@foreach (BantuanProgram::CONTOH as $c)<option value="{{ $c }}"></option>@endforeach</datalist>
                      <x-ferr for="nama" pesan="Nama program wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmSasaran">Sasaran</label>
                      <select class="form-select {{ $err('sasaran') }}" id="fmSasaran" name="sasaran" data-search="false" required>
                        @foreach (BantuanProgram::SASARAN as $s)
                          <option value="{{ $s }}" @selected($val('sasaran') === $s)>{{ $s === 'Keluarga' ? 'Keluarga (per KK)' : 'Penduduk (per orang)' }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="sasaran" pesan="Pilih sasaran." />
                      <div class="form-hint">{{ $adaPenerima ? 'Tidak bisa diubah karena sudah ada penerima.' : 'Keluarga: satu KK hanya sekali terdaftar di program ini.' }}</div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmStatus">Status</label>
                      <select class="form-select {{ $err('status') }}" id="fmStatus" name="status" data-search="false" required>
                        @foreach (BantuanProgram::STATUS as $s)
                          <option @selected($val('status') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="status" pesan="Pilih status." />
                      <div class="form-hint">Hanya program <strong>Aktif</strong> yang dihitung dalam cek tumpang tindih penerima.</div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmAsal">Asal Dana</label>
                      <select class="form-select {{ $err('asal_dana') }}" id="fmAsal" name="asal_dana" data-search="false" required>
                        @foreach (BantuanProgram::ASAL_DANA as $s)
                          <option @selected($val('asal_dana') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="asal_dana" pesan="Pilih asal dana." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmBentuk">Bentuk Bantuan</label>
                      <select class="form-select {{ $err('bentuk') }}" id="fmBentuk" name="bentuk" data-search="false" required>
                        @foreach (BantuanProgram::BENTUK as $s)
                          <option @selected($val('bentuk') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="bentuk" pesan="Pilih bentuk bantuan." />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmDeskripsi">Deskripsi</label>
                      <textarea class="form-control {{ $err('deskripsi') }}" id="fmDeskripsi" name="deskripsi" rows="3" maxlength="2000" placeholder="Kriteria penerima, jadwal penyaluran, dasar hukum, dll.">{{ $val('deskripsi') }}</textarea>
                      <x-ferr for="deskripsi" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-periode">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-calendar-range"></i></span>
                  <div class="form-section__meta"><strong>Nilai &amp; Periode</strong><small>Nilai per penerima dan masa berlaku program</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label" for="fmNilai">Nilai per Penerima (Rp)</label>
                      <input type="text" inputmode="numeric" class="form-control mono text-end {{ $err('nilai') }}" id="fmNilai" name="nilai" value="{{ $nilai }}" placeholder="mis. 300.000" data-rupiah />
                      <x-ferr for="nilai" />
                      <div class="form-hint">Per penyaluran. Kosongkan bila berupa barang/layanan.</div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmMulai">Tanggal Mulai</label>
                      <x-datepicker id="fmMulai" name="tanggal_mulai" :value="$tgl('tanggal_mulai')" required pesan="Tanggal mulai wajib diisi." />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmSelesai">Tanggal Selesai</label>
                      <x-datepicker id="fmSelesai" name="tanggal_selesai" :value="$tgl('tanggal_selesai')" />
                      <div class="form-hint">Kosongkan bila masih berjalan.</div>
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ $kembali }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Program' : 'Simpan Program' }}</span></button>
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

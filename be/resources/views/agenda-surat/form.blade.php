@extends('layouts.app')

@section('title', ($agenda->exists ? 'Ubah' : 'Catat') . ' Surat ' . $agenda->jenis . ' — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  $edit = $agenda->exists;
  $masuk = $agenda->jenis === 'Masuk';
  $val = fn (string $f, $d = '') => old($f, $agenda->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $edit ? 'Ubah' : 'Catat' }} <span>Surat {{ $agenda->jenis }}</span></h1>
            <p>Nomor agenda: <strong class="mono">{{ $agenda->nomor_agenda }}/{{ $edit ? $agenda->tahun : now()->year }}</strong> @unless($edit)(diberikan otomatis saat disimpan, berurutan per tahun)@endunless</p>
          </div>
          <a href="{{ route('agenda-surat.index', ['jenis' => $agenda->jenis]) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" novalidate data-entity="Agenda Surat" data-title-html="Agenda Surat"
              action="{{ $edit ? route('agenda-surat.update', $agenda) : route('agenda-surat.store') }}">
          @csrf
          @if ($edit) @method('PUT') @else <input type="hidden" name="jenis" value="{{ $agenda->jenis }}" /> @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-surat" data-nav class="active"><i class="bi bi-envelope-paper"></i> Data Surat</a>
              <a href="#sec-tindak" data-nav><i class="bi bi-signpost"></i> {{ $masuk ? 'Disposisi' : 'Pengiriman' }}</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-surat">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-envelope-paper"></i></span>
                  <div class="form-section__meta"><strong>Data Surat</strong><small>{{ $masuk ? 'Tanggal diterima, asal surat, dan isinya' : 'Tanggal dikirim, tujuan, dan isinya' }}</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmTgl">{{ $masuk ? 'Tanggal Diterima' : 'Tanggal Dikirim' }}</label>
                      <x-datepicker id="fmTgl" name="tanggal" :value="old('tanggal', $agenda->tanggal?->format('Y-m-d'))" required />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmNo">Nomor Surat</label>
                      <input type="text" class="form-control mono {{ $err('nomor_surat') }}" id="fmNo" name="nomor_surat" value="{{ $val('nomor_surat') }}" maxlength="100" />
                      <x-ferr for="nomor_surat" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTglSurat">Tanggal Surat</label>
                      <x-datepicker id="fmTglSurat" name="tanggal_surat" :value="old('tanggal_surat', $agenda->tanggal_surat?->format('Y-m-d'))" />
                    </div>
                    <div class="col-12">
                      <label class="form-label req" for="fmPihak">{{ $masuk ? 'Pengirim' : 'Ditujukan Kepada' }}</label>
                      <input type="text" class="form-control {{ $err('pihak') }}" id="fmPihak" name="pihak" value="{{ $val('pihak') }}" maxlength="150" placeholder="{{ $masuk ? 'mis. Camat ' . (\App\Models\IdentitasDesa::ambil()->nama_kecamatan ?? '') : 'mis. Kepala Puskesmas' }}" required />
                      <x-ferr for="pihak" pesan="Wajib diisi." />
                    </div>
                    <div class="col-12">
                      <label class="form-label req" for="fmPerihal">Isi Singkat/Perihal</label>
                      <input type="text" class="form-control {{ $err('perihal') }}" id="fmPerihal" name="perihal" value="{{ $val('perihal') }}" maxlength="255" required />
                      <x-ferr for="perihal" pesan="Perihal wajib diisi." />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-tindak">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-signpost"></i></span>
                  <div class="form-section__meta"><strong>{{ $masuk ? 'Disposisi' : 'Pengiriman' }}</strong><small>{{ $masuk ? 'Tindak lanjut surat' : 'Catatan pengiriman/tanda terima (Buku Ekspedisi)' }}</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    @if ($masuk)
                      <div class="col-12">
                        <label class="form-label" for="fmDisposisi">Disposisi</label>
                        <input type="text" class="form-control {{ $err('disposisi') }}" id="fmDisposisi" name="disposisi" value="{{ $val('disposisi') }}" maxlength="255" placeholder="mis. Kasi Pemerintahan — untuk ditindaklanjuti" />
                        <x-ferr for="disposisi" />
                      </div>
                    @endif
                    <div class="col-12">
                      <label class="form-label" for="fmKet">Keterangan</label>
                      <textarea class="form-control {{ $err('keterangan') }}" id="fmKet" name="keterangan" rows="2" maxlength="1000" placeholder="{{ $masuk ? '' : 'mis. Diterima oleh staf TU Puskesmas (paraf)' }}">{{ $val('keterangan') }}</textarea>
                      <x-ferr for="keterangan" />
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('agenda-surat.index', ['jenis' => $agenda->jenis]) }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Agenda' : 'Simpan Agenda' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
@endpush

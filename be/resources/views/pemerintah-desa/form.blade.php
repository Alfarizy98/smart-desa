@extends('layouts.app')

@section('title', ($p->exists ? 'Ubah' : 'Tambah').' Perangkat — Smart Desa')

@php
  $val = fn (string $f, $d = '') => old($f, $p->getAttribute($f) ?? $d);
  $tgl = fn (string $f) => old($f, $p->getAttribute($f)?->format('Y-m-d') ?? '');
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $fotoAwal = $p->exists && $p->foto ? $p->foto_url
      : "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='92' height='92'><rect width='92' height='92' rx='16' fill='%23f0f2f4'/><circle cx='46' cy='36' r='16' fill='%23c7ced6'/><path d='M18 82c0-15 12-24 28-24s28 9 28 24' fill='%23c7ced6'/></svg>";
@endphp

@section('content')
        <div class="page-head">
          <div><h1 id="pageTitle">{{ $p->exists ? 'Ubah' : 'Tambah' }} <span>Perangkat</span></h1><p id="pageSubtitle">Data lengkap aparatur pemerintah desa: identitas, kepegawaian/SK, jabatan &amp; bagan organisasi.</p></div>
          <a href="{{ route('pemerintah-desa.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" novalidate enctype="multipart/form-data" data-entity="Perangkat Desa" data-title-html="Perangkat"
              action="{{ $p->exists ? route('pemerintah-desa.update', $p) : route('pemerintah-desa.store') }}">
          @csrf
          @if ($p->exists) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-identitas" data-nav class="active"><i class="bi bi-person-badge"></i> Identitas</a>
              <a href="#sec-kepegawaian" data-nav><i class="bi bi-file-earmark-text"></i> Kepegawaian &amp; SK</a>
              <a href="#sec-bagan" data-nav><i class="bi bi-diagram-3"></i> Jabatan</a>
            </nav>
            <div>
              <!-- 1. IDENTITAS -->
              <section class="card form-section mb-3" id="sec-identitas">
                <div class="card-header"><span class="form-section__icon tint-green"><i class="bi bi-person-badge"></i></span><div class="form-section__meta"><strong>Identitas Pegawai</strong><small>Data diri (diambil dari data penduduk)</small></div></div>
                <div class="card-body">
                  <div class="photo-upload mb-4">
                    <img class="photo-preview" id="fotoPreview" alt="Pratinjau foto" src="{{ $fotoAwal }}" />
                    <div><label class="btn btn-soft btn-sm mb-1" for="fmFoto"><i class="bi bi-upload"></i> Unggah Foto</label><input type="file" id="fmFoto" name="foto" accept="image/png,image/jpeg" class="d-none js-photo {{ $err('foto') }}" data-preview="#fotoPreview" /><div class="photo-upload__hint">Format JPG/PNG, maks. 2 MB.</div><x-ferr for="foto" pesan="Foto harus JPG/PNG maks. 2 MB." /></div>
                  </div>
                  <div class="row g-3">
                    <div class="col-md-5">
                      <label class="form-label req" for="fmNik">Nomor Induk Kependudukan (NIK)</label>
                      <select class="form-select js-penduduk-select {{ $err('nik') }}" id="fmNik" name="nik" data-url="{{ route('penduduk.cari') }}" data-detail-url="{{ route('penduduk.cari', ['detail' => 1]) }}" data-placeholder="Cari &amp; pilih penduduk…" required>
                        <option value=""></option>
                        @if ($val('nik'))
                          <option value="{{ $val('nik') }}" selected>{{ $pendudukLama?->nama ?? $val('nama') }} - {{ $val('nik') }}</option>
                        @endif
                      </select>
                      <x-ferr for="nik" pesan="Pilih penduduk." />
                    </div>
                    <div class="col-md-4"><label class="form-label req" for="fmNama">Nama</label><input type="text" class="form-control {{ $err('nama') }}" id="fmNama" name="nama" value="{{ $val('nama') }}" placeholder="Nama tanpa gelar" maxlength="150" required /><x-ferr for="nama" pesan="Mohon masukkan nama." /></div>
                    <div class="col-md-3"><label class="form-label" for="fmTagId">Tag ID Card</label><input type="text" class="form-control mono {{ $err('tag_id_card') }}" id="fmTagId" name="tag_id_card" value="{{ $val('tag_id_card') }}" placeholder="Opsional" maxlength="30" /><x-ferr for="tag_id_card" /></div>
                    <div class="col-md-2"><label class="form-label" for="fmGelarDepan">Gelar Depan</label><input type="text" class="form-control {{ $err('gelar_depan') }}" id="fmGelarDepan" name="gelar_depan" value="{{ $val('gelar_depan') }}" placeholder="mis. H." maxlength="30" /><x-ferr for="gelar_depan" /></div>
                    <div class="col-md-3"><label class="form-label" for="fmGelarBelakang">Gelar Belakang</label><input type="text" class="form-control {{ $err('gelar_belakang') }}" id="fmGelarBelakang" name="gelar_belakang" value="{{ $val('gelar_belakang') }}" placeholder="mis. S.Sos" maxlength="50" /><x-ferr for="gelar_belakang" /></div>
                    <div class="col-md-7"><label class="form-label" for="fmNamaGelar">Nama dengan Gelar</label><input type="text" class="form-control {{ $err('nama_dengan_gelar') }}" id="fmNamaGelar" name="nama_dengan_gelar" value="{{ $val('nama_dengan_gelar') }}" placeholder="mis. H. Sudirman, S.Sos" maxlength="200" /><x-ferr for="nama_dengan_gelar" /><div class="form-hint">Kosongkan untuk disusun otomatis dari gelar &amp; nama.</div></div>
                    <div class="col-md-4"><label class="form-label" for="fmTempat">Tempat Lahir</label><input type="text" class="form-control {{ $err('tempat_lahir') }}" id="fmTempat" name="tempat_lahir" value="{{ $val('tempat_lahir') }}" placeholder="mis. Cianjur" maxlength="100" /><x-ferr for="tempat_lahir" /></div>
                    <div class="col-md-4"><label class="form-label" for="fmTgl">Tanggal Lahir</label><x-datepicker id="fmTgl" name="tanggal_lahir" :value="$tgl('tanggal_lahir')" pesan="Tanggal lahir tidak valid / di masa depan." /></div>
                    <div class="col-md-4">
                      <label class="form-label req d-block">Jenis Kelamin</label>
                      <div class="segmented" role="radiogroup" aria-label="Jenis kelamin"><input type="radio" name="jenis_kelamin" id="fmSexL" value="L" @checked($val('jenis_kelamin') === 'L') required /><label for="fmSexL"><i class="bi bi-gender-male"></i> Laki-laki</label><input type="radio" name="jenis_kelamin" id="fmSexP" value="P" @checked($val('jenis_kelamin') === 'P') /><label for="fmSexP"><i class="bi bi-gender-female"></i> Perempuan</label></div>
                      <div class="form-hint text-danger @unless($errors->has('jenis_kelamin')) d-none @endunless" id="sexError">Pilih jenis kelamin.</div>
                    </div>
                    <div class="col-md-6"><label class="form-label" for="fmPend">Pendidikan</label><select class="form-select {{ $err('pendidikan') }}" id="fmPend" name="pendidikan"><option value="">— Pilih —</option>@foreach ($opsiPendidikan as $o)<option @selected($val('pendidikan') === $o)>{{ $o }}</option>@endforeach</select><x-ferr for="pendidikan" pesan="Pilih pendidikan dari daftar." /></div>
                    <div class="col-md-6"><label class="form-label" for="fmAgama">Agama</label><select class="form-select {{ $err('agama') }}" id="fmAgama" name="agama"><option value="">— Pilih —</option>@foreach ($opsiAgama as $o)<option @selected($val('agama') === $o)>{{ $o }}</option>@endforeach</select><x-ferr for="agama" pesan="Pilih agama dari daftar." /></div>
                  </div>
                </div>
              </section>

              <!-- 2. KEPEGAWAIAN & SK -->
              <section class="card form-section mb-3" id="sec-kepegawaian">
                <div class="card-header"><span class="form-section__icon tint-amber"><i class="bi bi-file-earmark-text"></i></span><div class="form-section__meta"><strong>Kepegawaian &amp; SK</strong><small>Nomor induk, pangkat, dan surat keputusan</small></div></div>
                <div class="card-body"><div class="row g-3">
                  <div class="col-md-4"><label class="form-label" for="fmNipd">NIPD</label><input type="text" class="form-control mono {{ $err('nipd') }}" id="fmNipd" name="nipd" value="{{ $val('nipd') }}" placeholder="Nomor Induk Perangkat Desa" maxlength="30" /><x-ferr for="nipd" /></div>
                  <div class="col-md-4"><label class="form-label" for="fmNip">NIP</label><input type="text" class="form-control mono {{ $err('nip') }}" id="fmNip" name="nip" value="{{ $val('nip') }}" placeholder="Opsional (bagi PNS)" maxlength="30" /><x-ferr for="nip" pesan="NIP hanya angka." /></div>
                  <div class="col-md-4"><label class="form-label" for="fmPangkat">Pangkat / Golongan</label><input type="text" class="form-control {{ $err('pangkat_golongan') }}" id="fmPangkat" name="pangkat_golongan" value="{{ $val('pangkat_golongan') }}" placeholder="mis. III/b" maxlength="30" /><x-ferr for="pangkat_golongan" /></div>
                  <div class="col-md-8"><label class="form-label" for="fmNoAngkat">Nomor Keputusan Pengangkatan</label><input type="text" class="form-control mono {{ $err('no_sk_pengangkatan') }}" id="fmNoAngkat" name="no_sk_pengangkatan" value="{{ $val('no_sk_pengangkatan') }}" placeholder="141/…/Kep-DS/2022" maxlength="100" /><x-ferr for="no_sk_pengangkatan" /></div>
                  <div class="col-md-4"><label class="form-label" for="fmTglAngkat">Tanggal Keputusan Pengangkatan</label><x-datepicker id="fmTglAngkat" name="tanggal_sk_pengangkatan" :value="$tgl('tanggal_sk_pengangkatan')" /></div>
                  <div class="col-md-8"><label class="form-label" for="fmNoBerhenti">Nomor Keputusan Pemberhentian</label><input type="text" class="form-control mono {{ $err('no_sk_pemberhentian') }}" id="fmNoBerhenti" name="no_sk_pemberhentian" value="{{ $val('no_sk_pemberhentian') }}" placeholder="Opsional" maxlength="100" /><x-ferr for="no_sk_pemberhentian" /></div>
                  <div class="col-md-4"><label class="form-label" for="fmTglBerhenti">Tanggal Keputusan Pemberhentian</label><x-datepicker id="fmTglBerhenti" name="tanggal_sk_pemberhentian" :value="$tgl('tanggal_sk_pemberhentian')" /></div>
                  <div class="col-md-8"><label class="form-label" for="fmMasa">Masa Jabatan (Usia/Periode)</label><input type="text" class="form-control {{ $err('masa_jabatan') }}" id="fmMasa" name="masa_jabatan" value="{{ $val('masa_jabatan') }}" placeholder="Contoh: 6 Tahun Periode Pertama (2015 s/d 2021)" maxlength="150" /><x-ferr for="masa_jabatan" /></div>
                  <div class="col-md-4"><label class="form-label" for="fmStatus">Status Pegawai Desa</label><select class="form-select {{ $err('status_pegawai') }}" id="fmStatus" name="status_pegawai" data-search="false">@foreach (\App\Models\PemerintahDesa::STATUS as $s)<option @selected($val('status_pegawai', 'Aktif') === $s)>{{ $s }}</option>@endforeach</select><x-ferr for="status_pegawai" /><div class="form-hint">Otomatis Nonaktif bila tanggal pemberhentian sudah berlaku.</div></div>
                </div></div>
              </section>

              <!-- 3. JABATAN & PENEMPATAN -->
              <section class="card form-section mb-3" id="sec-bagan">
                <div class="card-header"><span class="form-section__icon tint-blue"><i class="bi bi-diagram-3"></i></span><div class="form-section__meta"><strong>Jabatan &amp; Penempatan</strong><small>Posisi perangkat dalam pemerintahan desa</small></div></div>
                <div class="card-body"><div class="row g-3">
                  <div class="col-md-8">
                    <label class="form-label req" for="fmJabatan">Jabatan</label>
                    <select class="form-select {{ $err('jabatan_id') }}" id="fmJabatan" name="jabatan_id" required><option value="" @selected(! $val('jabatan_id')) disabled>Pilih Jabatan</option>@foreach ($opsiJabatan as $o)<option value="{{ $o->id }}" @selected((string) $val('jabatan_id') === (string) $o->id)>{{ $o->nama }}{{ $o->status === 'Aktif' ? '' : ' (nonaktif)' }}</option>@endforeach</select>
                    <x-ferr for="jabatan_id" pesan="Pilih jabatan." />
                    <div class="form-hint">Atasan &amp; konfigurasi bagan organisasi diatur pada modul <a href="{{ route('jabatan.index') }}">Jabatan</a>.</div>
                  </div>
                  <div class="col-md-4"><label class="form-label" for="fmUrutan">Urutan Tampil</label><input type="number" class="form-control {{ $err('urutan') }}" id="fmUrutan" name="urutan" value="{{ $val('urutan') }}" min="1" placeholder="{{ $p->exists ? $p->urutan : 'Otomatis (paling akhir)' }}" /><x-ferr for="urutan" pesan="Urutan minimal 1." /></div>
                </div></div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2"><a href="{{ route('pemerintah-desa.index') }}" class="btn btn-ghost">Batal</a><button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button><button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $p->exists ? 'Perbarui Perangkat' : 'Simpan Perangkat' }}</span></button></div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/pemerintah-desa-form.js') }}"></script>
@endpush

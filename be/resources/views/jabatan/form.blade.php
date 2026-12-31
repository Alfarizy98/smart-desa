@extends('layouts.app')

@section('title', ($jabatan->exists ? 'Ubah' : 'Tambah').' Jabatan — Smart Desa')

@php
  $val = fn (string $f, $d = '') => old($f, $jabatan->getAttribute($f) ?? $d);
@endphp

@section('content')
        <div class="page-head">
          <div><h1 id="pageTitle">{{ $jabatan->exists ? 'Ubah' : 'Tambah' }} <span>Jabatan</span></h1><p id="pageSubtitle">Definisi jabatan, tupoksi, dan konfigurasi bagan organisasi.</p></div>
          <a href="{{ route('jabatan.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" novalidate data-entity="Jabatan" data-title-html="Jabatan"
              action="{{ $jabatan->exists ? route('jabatan.update', $jabatan) : route('jabatan.store') }}">
          @csrf
          @if ($jabatan->exists) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-data" data-nav class="active"><i class="bi bi-diagram-3"></i> Data Jabatan</a>
              <a href="#sec-bagan" data-nav><i class="bi bi-diagram-2"></i> Bagan Organisasi</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-data">
                <div class="card-header"><span class="form-section__icon tint-green"><i class="bi bi-diagram-3"></i></span><div class="form-section__meta"><strong>Data Jabatan</strong><small>Nama, kode, atasan, dan tupoksi</small></div></div>
                <div class="card-body"><div class="row g-3">
                  <div class="col-md-7"><label class="form-label req" for="fmNama">Nama Jabatan</label><input type="text" class="form-control @error('nama') is-invalid @enderror" id="fmNama" name="nama" value="{{ $val('nama') }}" placeholder="mis. Kaur Keuangan" maxlength="100" required /><x-ferr for="nama" pesan="Mohon masukkan nama jabatan." /></div>
                  <div class="col-md-5"><label class="form-label" for="fmKode">Kode Jabatan</label><input type="text" class="form-control mono @error('kode') is-invalid @enderror" id="fmKode" name="kode" value="{{ $val('kode') }}" placeholder="mis. KAUR-KEU" maxlength="20" /><x-ferr for="kode" pesan="Kode hanya huruf, angka, titik, dan tanda hubung." /></div>
                  <div class="col-md-7"><label class="form-label" for="fmAtasan">Atasan (Jabatan)</label><select class="form-select @error('jabatan_atasan_id') is-invalid @enderror" id="fmAtasan" name="jabatan_atasan_id"><option value="">— Tidak ada (Puncak) —</option>@foreach ($opsiAtasan as $o)<option value="{{ $o->id }}" @selected((string) $val('jabatan_atasan_id') === (string) $o->id)>{{ $o->nama }}{{ $o->status === 'Aktif' ? '' : ' (nonaktif)' }}</option>@endforeach</select><x-ferr for="jabatan_atasan_id" pesan="Pilih atasan dari daftar." /><div class="form-hint">Menentukan posisi pada bagan struktur organisasi.</div></div>
                  <div class="col-md-5"><label class="form-label req" for="fmStatus">Status</label><select class="form-select @error('status') is-invalid @enderror" id="fmStatus" name="status" data-search="false" required>@foreach (\App\Models\Jabatan::STATUS as $s)<option @selected($val('status', 'Aktif') === $s)>{{ $s }}</option>@endforeach</select><x-ferr for="status" pesan="Pilih status." /></div>
                  <div class="col-12"><label class="form-label" for="fmTupoksi">Tugas Pokok &amp; Fungsi (Tupoksi)</label><textarea class="form-control @error('tupoksi') is-invalid @enderror" id="fmTupoksi" name="tupoksi" rows="3" maxlength="2000" placeholder="Uraian tugas pokok dan fungsi jabatan…">{{ $val('tupoksi') }}</textarea><x-ferr for="tupoksi" pesan="Tupoksi maksimal 2000 karakter." /></div>
                </div></div>
              </section>
              <section class="card form-section mb-3" id="sec-bagan">
                <div class="card-header"><span class="form-section__icon tint-blue"><i class="bi bi-diagram-2"></i></span><div class="form-section__meta"><strong>Bagan Organisasi</strong><small>Tampilan pada bagan struktur</small></div></div>
                <div class="card-body"><div class="row g-3">
                  <div class="col-md-3"><label class="form-label" for="fmTingkat">Bagan — Tingkat</label><input type="number" class="form-control @error('bagan_tingkat') is-invalid @enderror" id="fmTingkat" name="bagan_tingkat" value="{{ $val('bagan_tingkat') }}" min="1" max="20" placeholder="mis. 2" /><x-ferr for="bagan_tingkat" pesan="Tingkat berupa angka 1–20." /><div class="form-hint">Tingkat di bagan organisasi.</div></div>
                  <div class="col-md-3"><label class="form-label" for="fmOffset">Bagan — Offset</label><input type="text" class="form-control @error('bagan_offset') is-invalid @enderror" id="fmOffset" name="bagan_offset" value="{{ $val('bagan_offset') }}" placeholder="mis. 75%" maxlength="5" /><x-ferr for="bagan_offset" pesan="Offset berupa persen, mis. 75% atau -10%." /><div class="form-hint">Geser kiri (-n) / kanan (+n).</div></div>
                  <div class="col-md-3"><label class="form-label" for="fmLayout">Bagan — Layout</label><select class="form-select @error('bagan_layout') is-invalid @enderror" id="fmLayout" name="bagan_layout" data-search="false">@foreach (\App\Models\Jabatan::LAYOUT as $l)<option @selected($val('bagan_layout', 'Tidak Ada Layout') === $l)>{{ $l }}</option>@endforeach</select><x-ferr for="bagan_layout" pesan="Pilih layout bagan." /></div>
                  <div class="col-md-3"><label class="form-label" for="fmWarna">Bagan — Warna</label><input type="color" class="form-control form-control-color w-100 @error('bagan_warna') is-invalid @enderror" id="fmWarna" name="bagan_warna" value="{{ $val('bagan_warna', '#FFFFFF') }}" title="Warna kotak bagan" /><x-ferr for="bagan_warna" pesan="Pilih warna bagan." /></div>
                  <div class="col-md-3"><label class="form-label" for="fmUrutan">Urutan Tampil</label><input type="number" class="form-control @error('urutan') is-invalid @enderror" id="fmUrutan" name="urutan" value="{{ $val('urutan') }}" min="1" placeholder="{{ $jabatan->exists ? '' : 'otomatis (paling akhir)' }}" /><x-ferr for="urutan" pesan="Urutan berupa angka mulai 1." /></div>
                  <div class="col-12">
                    <label class="form-label d-flex flex-wrap align-items-center justify-content-between gap-1">
                      <span><i class="bi bi-diagram-3 text-success"></i> Pratinjau Struktur Organisasi</span>
                      <span class="form-hint mb-0">Node putus-putus = jabatan yang sedang diisi</span>
                    </label>
                    <div class="org-preview"><div id="orgChart" role="img" aria-label="Bagan struktur organisasi pemerintah desa"></div></div>
                    <script type="application/json" id="orgData">@json($bagan)</script>
                    <details class="mt-2">
                      <summary class="small text-muted-2" style="cursor:pointer">Lihat sebagai tabel (aksesibilitas)</summary>
                      <div class="table-wrap mt-2"><table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Jabatan</th><th>Atasan</th><th class="num-cell">Tingkat</th></tr></thead>
                        <tbody>
                          @foreach ($semua as $s)
                            <tr><td>{{ $s->nama }}@unless ($s->isAktif()) <span class="text-soft">(nonaktif)</span>@endunless</td><td>{{ $s->atasan?->nama ?? '—' }}</td><td class="num-cell">{{ $s->bagan_tingkat ?? '-' }}</td></tr>
                          @endforeach
                        </tbody>
                      </table></div>
                    </details>
                  </div>
                </div></div>
              </section>
              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2"><a href="{{ route('jabatan.index') }}" class="btn btn-ghost">Batal</a><button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button><button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $jabatan->exists ? 'Perbarui Jabatan' : 'Simpan Jabatan' }}</span></button></div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/highcharts@12.6.2/highcharts.js" integrity="sha384-/HGbdmoSlRtfmBzDcqYxyT86040gFFFalhmj92Fry1SKkiqwdovRrxxfj4Fb1isO" crossorigin="anonymous" @nonce></script>
  <script src="https://cdn.jsdelivr.net/npm/highcharts@12.6.2/modules/sankey.js" integrity="sha384-6K6LRIXyZwrcfNUx7Mq+ycTuKfoplB2IZKSgEtqe4zl1P5/tK2K8l5LvXrY3V4JZ" crossorigin="anonymous" @nonce></script>
  <script src="https://cdn.jsdelivr.net/npm/highcharts@12.6.2/modules/organization.js" integrity="sha384-JLeuCKURePCLd2AByfULm/99j42FHlIO2R2XANI7E3HtDOiIBymlgIz2mQr5KAKN" crossorigin="anonymous" @nonce></script>
  <script src="https://cdn.jsdelivr.net/npm/highcharts@12.6.2/modules/accessibility.js" integrity="sha384-qnvl2+/REtKEeCmDwvQypFQFTjZgc5oIjtUGNcpwf5JR3nPBUfBHBWHrH902opcx" crossorigin="anonymous" @nonce></script>
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/jabatan-org.js') }}"></script>
@endpush
